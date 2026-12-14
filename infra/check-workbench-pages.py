"""Read-only page and layout regression for an existing local workbench account.

Usage:
    $env:WORKBENCH_EMAIL = "existing-user@example.test"
    $env:WORKBENCH_PASSWORD = "..."
    py -3 infra/check-workbench-pages.py --base-url https://localhost:8443

This opens pages and checks local scroll areas. It never submits application forms,
switches workspaces, changes preferences, or creates records.
"""

import argparse
import csv
import json
import os
import re
import time
from urllib.parse import parse_qs, urljoin, urlparse

from playwright.sync_api import expect, sync_playwright


def open_page(page, url, shell=True):
    response = page.goto(url, wait_until="domcontentloaded")
    assert response and response.status < 400, f"GET {url}: {response.status if response else 'no response'}"
    if shell:
        expect(page.locator("[data-workbench]")).to_be_visible(timeout=15000)
        expect(page.locator(".wb-header h1")).to_be_visible()
        secondary = page.locator(".mail-sidebar #workspace-secondary-navigation")
        if not secondary.count():
            assert urlparse(page.url).path.rstrip("/") in ("/notifications", "/outreach", "/audience", "/email-services", "/email_services", "/users")
            expect(page.locator("html")).to_have_attribute("data-secondary", "closed")
            assert_header_geometry(page, url)
            return response
        expect(secondary).to_have_count(1)
        expect(secondary.locator(".wb-secondary-header h2")).not_to_be_empty()
        form_routes = json.loads(page.locator("#wb-form-routes").text_content())
        form_paths = [re.escape(path).replace("__record__", r"\d+") for path, _, _ in form_routes]
        destinations = secondary.locator("a[href]").evaluate_all("(links) => links.map(link => link.href)")
        assert len(destinations) == len(set(destinations)), f"Repeated secondary destination: {url}"
        for href in destinations:
            target = urlparse(href)
            assert not target.fragment and not any(re.fullmatch(pattern, target.path) for pattern in form_paths), href
        assert secondary.locator(".wb-secondary-group .wb-secondary-link[data-secondary-link][href]").count(), \
            f"{url}: section navigation has no destinations"
        assert_header_geometry(page, url)
    return response


def assert_header_geometry(page, label):
    boxes = page.evaluate("""() => {
        const rect = selector => {
            const box = document.querySelector(selector)?.getBoundingClientRect();
            return box && {left: box.left, right: box.right, top: box.top, bottom: box.bottom, width: box.width};
        };
        return {viewport: innerWidth, header: rect('.wb-header'), heading: rect('.wb-header h1'),
            switcher: rect('.wb-header .wb-switcher summary'),
            toggle: rect('.wb-header .wb-mobile-toggle')};
    }""")
    header, heading, switcher = boxes["header"], boxes["heading"], boxes["switcher"]
    assert header and heading, f"{label}: header element is missing: {boxes}"
    assert header["left"] >= -1 and header["right"] <= boxes["viewport"] + 1 and header["width"] > 100, \
        f"{label}: header escapes viewport: {boxes}"
    for name, box in (("heading", heading), ("switcher", switcher)):
        if box is None:
            continue
        assert box["left"] >= header["left"] - 1 and box["right"] <= header["right"] + 1 and \
            box["top"] >= header["top"] - 1 and box["bottom"] <= header["bottom"] + 1, \
            f"{label}: {name} escapes header: {boxes}"
    if switcher:
        assert heading["right"] <= switcher["left"] + 1, f"{label}: title overlaps workspace switcher: {boxes}"
    toggle = boxes["toggle"]
    if toggle and toggle["width"] > 0:
        assert toggle["right"] <= heading["left"] + 1, f"{label}: mobile toggle overlaps title: {boxes}"


def assert_no_visible_overflow(page, label):
    result = page.evaluate(
        """() => ({ viewport: innerWidth,
            document: document.documentElement.scrollWidth,
            visible: [...document.querySelectorAll('body *')]
                .filter(el => {
                    const style = getComputedStyle(el);
                    const box = el.getBoundingClientRect();
                    return style.display !== 'none' && style.visibility !== 'hidden' &&
                        box.width && box.height && box.right > innerWidth + 2 &&
                        box.left < innerWidth && !el.closest('.wb-records');
                }).slice(0, 5).map(el => el.tagName.toLowerCase() + '.' + el.className)
        })"""
    )
    assert result["document"] <= result["viewport"] + 2, f"{label} horizontal overflow: {result}"


def verify_font_and_header(page, reference_font=None):
    page.evaluate("document.fonts.ready")
    values = page.evaluate(
        """() => ({body: getComputedStyle(document.body).fontFamily,
            header: getComputedStyle(document.querySelector('.wb-header h1')).fontFamily,
            brand: getComputedStyle(document.querySelector('.mail-sidebar .wb-brand')).fontFamily,
            nav: getComputedStyle(document.querySelector('.mail-sidebar-nav .wb-nav-link')).fontFamily,
            main: getComputedStyle(document.querySelector('.main-content')).fontFamily,
            title: document.querySelector('.wb-header h1').textContent.trim()})"""
    )
    assert values["title"], "Header title is empty"
    for key in ("body", "nav", "main"):
        assert "space grotesk" in values[key].lower(), f"{key} typography differs: {values}"
    for key in ("header", "brand"):
        assert "orbitron" in values[key].lower(), f"{key} typography differs: {values}"
    if reference_font:
        assert {key: values[key] for key in reference_font} == reference_font, f"Fonts changed across pages: {values}"
    return {key: values[key] for key in ("body", "header", "brand", "nav", "main")}


def verify_records(panel, label, expect_rows=False):
    """Check a visible five-row table and scroll its loaded records in place."""
    records = panel.locator(".wb-records")
    expect(records).to_have_count(1)
    expect(records).to_be_visible()
    table = records.locator("table")
    expect(table).to_be_visible()
    expect(table).to_have_css("font-family", re.compile("Space Grotesk", re.I))
    expect(table.locator("thead tr:not(.wb-column-filters)")).to_have_count(1)
    rows = table.locator("tbody tr")
    assert rows.count(), f"{label}: table has no body or empty-state row"
    expect(table).to_have_css("font-variant-numeric", "tabular-nums")
    expect(table.locator("thead th").first).to_have_css("font-size", "12px")
    assert rows.first.bounding_box()["height"] >= 39, f"{label}: row is shorter than the compact ERP list row"
    empty_row = table.locator(".overview-empty-row")
    if empty_row.count():
        expect(empty_row).to_be_visible()
        expect(empty_row.locator('span[aria-hidden="true"]')).to_have_text("—")
        assert empty_row.locator('.sr-only').text_content().strip()
    if expect_rows:
        assert not empty_row.count(), f"{label}: expected loaded records"

    assert_unboxed(records)
    assert records.evaluate("el => el.scrollHeight <= el.clientHeight + 2"), f"{label}: rows are clipped"
    visible_rows = table.locator("tbody tr:visible")
    visible_rows.last.scroll_into_view_if_needed()
    expect(visible_rows.last).to_be_in_viewport()
    assert records.evaluate("el => el.scrollTop === 0"), f"{label}: records scroll vertically inside the page"


def assert_unboxed(element):
    expect(element).to_have_css("background-color", "rgba(0, 0, 0, 0)")
    expect(element).to_have_css("background-image", "none")
    expect(element).to_have_css("border-top-width", "0px")
    expect(element).to_have_css("box-shadow", "none")


def verify_radar(page, report_path, period):
    diagram = page.locator(".rate-radar")
    expect(diagram.get_by_role("heading", name="Performance overview")).to_be_visible()
    for shape in diagram.locator(".rate-shape").all():
        expect(shape).to_have_css("stroke-dasharray", "none")
    expect(diagram.locator(".rate-legend .is-previous i")).to_have_css("border-top-style", "solid")
    expect(diagram.locator(".rate-grid")).to_have_count(4)
    expect(diagram.locator(".rate-legend span")).to_have_count(2)
    axes = diagram.locator("[data-rate]")
    expect(axes).to_have_count(6)
    for axis in axes.all():
        target = urlparse(axis.get_attribute("href"))
        assert target.path == f"{report_path}/{axis.get_attribute('data-rate')}"
        assert parse_qs(target.query) == {"basis":["sent"], **period}
        expect(axis).to_be_visible()
        expect(axis.locator("strong")).to_have_text(re.compile(r"^(—|\d+\.\d%)$"))


def verify_dashboard(page, base_url):
    open_page(page, base_url + "/")
    expect(page.locator("#workspace-secondary-navigation").get_by_role("link", name="Analytics", exact=True)).to_have_count(0)
    for label in ("Overview", "Campaign history"):
        expect(page.locator("#workspace-secondary-navigation").get_by_role("link", name=label, exact=True, include_hidden=True)).to_have_count(1)
    expect(page.locator(".workbench-overview[data-dashboard]")).to_be_visible()
    for metric in ("sent", "delivered", "subscribed", "unsubscribed"):
        card = page.locator(f'.dashboard-metric[data-metric="{metric}"]')
        expect(card).to_be_visible()
        expect(card.locator("strong")).to_have_css("font-family", re.compile("Space Grotesk", re.I))
        assert card.inner_text().strip(), f"{metric} metric is empty"
    expect(page.locator(".dashboard-chart")).to_be_visible()
    expect(page.locator(".dashboard-performance-table")).to_have_count(0)
    expect(page.locator(".dashboard-geography")).to_be_visible()
    month = parse_qs(urlparse(page.locator('.dashboard-metric[data-metric="sent"]').get_attribute("href")).query)["month"]
    verify_radar(page, "/dashboard/records", {"month":month})
    geo = page.locator(".dashboard-geography")
    country = geo.get_by_role("combobox", name="Map country")
    expect(country).to_be_enabled()
    country.click()
    country.press("Escape")
    assert country.locator("option").count() > 200
    country.select_option("JP")
    chart = geo.locator("[data-geo-map]")
    expect(chart).to_have_attribute("aria-label", "Lead locations: Japan")
    before = chart.get_attribute("viewBox")
    chart.focus()
    chart.press("ArrowRight")
    expect(chart).not_to_have_attribute("viewBox", before)
    country.select_option("")
    expect(geo.locator("[data-geo-map] rect")).to_have_attribute("fill", "url(#geo-dots)")
    expect(geo.locator("mask image")).to_have_attribute("href", re.compile("world-land.svg"))
    geo.get_by_role("button", name="Zoom in").click()
    expect(geo.locator("[data-geo-map]")).not_to_have_attribute("viewBox", "0 0 360 180")
    geo.get_by_role("button", name="Zoom out").click()
    expect(geo.locator("[data-geo-map]")).to_have_attribute("viewBox", "0 0 360 180")
    expect(page.locator(".rate-picker summary")).to_be_visible()
    expect(page.locator(".dashboard-period-form select[name=period]")).to_be_visible()
    expect(page.locator(".dashboard-export-link")).to_be_visible()


def open_filters(page, selector=".wb-filter-menu"):
    menu = page.locator(selector).first
    if not menu.evaluate("el => el.open"):
        menu.locator("summary").click()
    return menu


def assert_report_navigation(page, section, label=None):
    primary = page.locator('.mail-sidebar-nav [aria-current="page"]')
    secondary = page.locator('.wb-secondary-nav [aria-current="page"]')
    expect(primary).to_have_count(1)
    expect(primary).to_have_attribute("aria-label", section)
    expect(secondary).to_have_count(1)
    expect(secondary).to_have_text(label or ("Records" if "/dashboard/records" in page.url else page.locator(".wb-header h1").inner_text()))
    current = urlparse(page.url)
    target = urlparse(secondary.get_attribute("href"))
    if secondary.inner_text() == "Records":
        assert target.path == "/dashboard/records" and current.path.startswith(target.path)
        return
    assert target.path.rstrip("/") == current.path.rstrip("/"), (target.path, current.path)
    assert parse_qs(target.query) == {k:v for k,v in parse_qs(current.query).items() if k not in ("per_page","page")}, (target.query, current.query)


def verify_recipient_picker(page):
    radar = page.locator(".rate-radar")
    picker = radar.locator(".rate-picker")
    picker.locator("summary").click()
    results = picker.locator(".rate-results button[data-email]")
    if not results.count():
        page.wait_for_function("""() => document.querySelector('.rate-results button[data-email]') ||
            document.querySelector('.rate-menu small')?.textContent === 'No matching recipients'""")
    if not results.count():
        picker.locator("summary").click()
        return None
    address = results.first.get_attribute("data-email")
    picker.locator("input").fill("no-such-recipient@example.invalid")
    expect(picker.locator("small")).to_have_text("No matching recipients")
    picker.locator("input").fill(address)
    results.first.click()
    expect(radar).to_have_attribute("data-recipient", address)
    assert parse_qs(urlparse(page.url).query)["recipient"] == [address]
    for axis in radar.locator("[data-rate]").all():
        assert parse_qs(urlparse(axis.get_attribute("href")).query)["recipient"] == [address]
    radar.locator('[data-rate="opened"]').click()
    page.wait_for_url("**/records/opened?**")
    assert parse_qs(urlparse(page.url).query)["recipient"] == [address]
    page.go_back(wait_until="domcontentloaded")
    expect(radar).to_have_attribute("data-recipient", address)
    return address


def verify_dashboard_actions(page, base_url):
    """Use read-only filters and download; no application records are changed."""
    page.get_by_role("button", name="Hide section navigation").click()
    for metric in ("sent", "delivered", "subscribed", "unsubscribed"):
        page.locator(f'.dashboard-metric[data-metric="{metric}"]').click()
        assert urlparse(page.url).path.endswith("/records/" + metric) and "month=" in page.url
        expect(page.locator("main table")).to_be_visible()
        assert_report_navigation(page, "Dashboard")
        expect(page.locator(".wb-secondary-nav [aria-current]")).to_be_visible()
        page.go_back(wait_until="domcontentloaded")
        assert_report_navigation(page, "Dashboard", "Overview")
    page.locator(".wb-secondary-nav").get_by_role("link", name="Records", exact=True).click()
    section = page.locator(".wb-table-section")
    expect(section.locator(".wb-record-pages")).to_have_attribute("data-fitted", "true")
    assert_unboxed(section)
    grid = section.locator(".wb-records")
    expect(page.locator(".wb-heading-count")).to_be_visible()
    expect(section.get_by_text("All time", exact=True)).to_have_count(0)
    assert_unboxed(grid)
    cells = grid.locator("thead th")
    expect(cells.first).to_have_css("border-right-width", "0px")
    tools = section.locator(".wb-grid-tools")
    controls = tools.locator(":scope > .wb-grid-search, :scope > .wb-filter-menu, :scope > .wb-view")
    assert controls.evaluate_all("els => els.length === 3 && els[0].matches('.wb-grid-search') && els[1].matches('.wb-filter-menu') && els[2].matches('.wb-view')")
    search = tools.locator(".wb-grid-search input")
    search.fill("no-quick-match@example.invalid")
    assert page.evaluate("""() => new Promise(resolve => {
        document.addEventListener('workspace:records-updated', () => resolve(true), {once:true});
        document.dispatchEvent(new Event('workspace:form-saved'));
        setTimeout(() => resolve(false), 5000);
    })"""), "Live records refresh timed out"
    expect(search).to_be_focused()
    expect(search).to_have_value("no-quick-match@example.invalid")
    grid.get_by_role("button", name="Clear search and filters").click()
    expect(search).to_have_value("")
    tools.locator(".wb-view > summary").click()
    choice = tools.get_by_role("checkbox", name="Subject", exact=True)
    choice.uncheck()
    expect(grid.get_by_role("columnheader", name="Subject")).to_have_count(0)
    choice.check()
    expect(grid.get_by_role("columnheader", name="Subject")).to_be_visible()
    choice.press("Escape")
    expect(tools.locator(".wb-view-options")).to_be_hidden()
    expect(page.get_by_label("Record type")).to_be_hidden()
    open_filters(page)
    expect(page.get_by_label("Record type")).to_have_value("all")
    expect(page.get_by_label("Email address", exact=True)).to_have_count(1)
    expect(grid.locator(".wb-column-filters")).to_have_count(0)
    page.get_by_label("Record type").select_option("subscribed")
    page.wait_for_url("**/dashboard/records?type=subscribed**")
    expect(page.get_by_label("Record type")).to_have_value("subscribed")
    assert_report_navigation(page, "Dashboard", "Records")
    open_filters(page)
    page.get_by_role("link", name="Clear filters").click()
    expect(page.get_by_label("Record type")).to_have_value("all")
    open_page(page, base_url + "/")
    month = page.locator(".dashboard-chart-month-label").first
    expected = month.get_attribute("href")
    month.click()
    expect(page).to_have_url(expected)
    page.go_back(wait_until="domcontentloaded")
    segment = page.locator(".dashboard-chart-stack a").first
    if segment.count():
        expected = segment.get_attribute("href")
        segment.click()
        expect(page).to_have_url(expected)
        page.go_back(wait_until="domcontentloaded")
    recipient = verify_recipient_picker(page)
    if recipient:
        period = page.locator(".dashboard-period-form select[name=period]")
        period.select_option("3")
        page.wait_for_function("new URL(location.href).searchParams.get('period') === '3'")
        expect(page.locator(".rate-radar")).to_have_attribute("data-recipient", recipient)
        export = page.locator(".dashboard-export-link")
        assert parse_qs(urlparse(export.get_attribute("href")).query)["recipient"] == [recipient]
        with page.expect_download() as downloaded:
            export.click()
        with open(downloaded.value.path(), newline="", encoding="utf-8-sig") as stream:
            assert all(row["Email"].lower() == recipient for row in csv.DictReader(stream))
    search = page.locator(".dashboard-header-search input[name=q]")
    search.fill("no-such-recipient@example.invalid")
    search.press("Enter")
    page.wait_for_url("**/dashboard/records/sent?**")
    expect(page.get_by_text("No matching records.")).to_be_visible()
    verify_dashboard(page, base_url)


def verify_reports(page, base_url):
    open_page(page, base_url + "/campaign-reports")
    expect(page.locator("#overview-status")).to_have_text("Live", timeout=15000)
    expect(page.locator(".workbench-overview:not([data-dashboard])")).to_be_visible()
    expect(page.locator(".overview-kpis .overview-kpi")).to_have_count(4)
    for title, canvas_id in (("Subscriber growth", "growthChart"), ("Campaign reach", "campaignComparisonChart")):
        panel = page.get_by_role("region", name=title)
        expect(panel).to_be_visible()
        if panel.locator("canvas").count():
            canvas = panel.locator("#" + canvas_id)
            expect(canvas).to_be_visible()
            page.wait_for_function(
                "id => !!window.Chart && Object.values(Chart.instances || {}).some(chart => chart.canvas?.id === id)",
                arg=canvas_id,
            )
            values_id = canvas_id + "-values"
            expect(canvas).to_have_attribute("aria-describedby", values_id)
            assert panel.locator(f"#{values_id} li").count(), f"{title}: chart values missing"
            options = page.evaluate(
                "id => { const chart = Object.values(Chart.instances).find(item => item.canvas?.id === id); "
                "return {legend: chart.options.legend.position, tooltip: chart.options.tooltips.enabled}; }",
                canvas_id,
            )
            assert options == {"legend": "bottom", "tooltip": False}, f"{title}: chart options differ: {options}"
            expect(panel.locator("table:visible")).to_have_count(0)
        else:
            expect(panel.locator(".overview-empty-chart")).to_be_visible()
            expect(panel.locator(".wb-records")).to_have_count(0)
    for label in ("Completed campaigns", "Recent leads"):
        panel = page.get_by_role("region", name=label, exact=True)
        expect(panel).to_be_visible()
        expect(panel.get_by_role("heading", name=label)).to_be_visible()
        verify_records(panel, label)

    actions = page.locator(".overview-row-actions a:visible")
    if actions.count():
        geometry = actions.evaluate_all("""buttons => buttons.map(button => {
            const css = getComputedStyle(button);
            return [button.getBoundingClientRect().height, css.display, css.alignItems, css.justifyContent];
        })""")
        assert len({tuple(row) for row in geometry}) == 1, geometry
        assert geometry[0][0] <= 40 and geometry[0][1:] == ["inline-flex", "center", "center"], geometry


def verify_record_row_colors(page):
    row = page.locator("main .table tbody tr:has(th)").first
    value = row.locator("td").first
    root = page.locator("html")
    try:
        for theme in ("dark", "light"):
            page.emulate_media(color_scheme=theme)
            expect(root).to_have_attribute("data-theme", theme)
            for hover in (False, True):
                (value if hover else page.locator(".wb-header h1")).hover()
                assert row.evaluate("""row => {
                    const heading = getComputedStyle(row.querySelector('th'));
                    const value = getComputedStyle(row.querySelector('td'));
                    return heading.color === value.color && heading.backgroundColor === value.backgroundColor;
                }"""), f"{theme} row heading differs from data cells, hover={hover}"
    finally:
        page.emulate_media(color_scheme="no-preference")


def verify_analytics(page, base_url, filters=False):
    open_page(page, base_url + "/analytics")
    secondary = page.locator("#workspace-secondary-navigation")
    for label in ("Last 7 days", "Last 30 days", "Last 90 days"):
        expect(secondary.get_by_role("link", name=label, exact=True, include_hidden=True)).to_have_count(0)
    root = page.locator("#workspace-activity")
    expect(root).to_be_visible()
    expect(root.locator("#activity-status")).to_have_text("Live", timeout=15000)
    assert "/analytics/content/" in (root.get_attribute("data-analytics-snapshot") or "")
    content = page.locator("#analytics-content")
    expect(content).to_be_visible()
    assert content.get_attribute("data-workspace") == root.get_attribute("data-workspace")
    for selector in (".analytics-trend-chart", ".analytics-delivery-card", ".analytics-engagement-card",
                     ".analytics-forms-card", ".analytics-campaign-card"):
        expect(content.locator(selector).first).to_be_visible()
    expect(content.locator(".analytics-conversion-counts strong")).to_have_count(2)
    for line in content.locator(".analytics-trend-chart polyline").all():
        expect(line).to_have_css("stroke-dasharray", "none")
    verify_radar(page, "/dashboard/records", {"days":["30"]})
    expect(content.locator(".analytics-summary-grid a.analytics-summary-card[href]")).to_have_count(4)
    form_link = content.locator(".analytics-conversion-summary")
    expect(form_link).to_be_visible()
    assert urlparse(form_link.get_attribute("href")).path == "/analytics/forms"
    rows = content.locator(".analytics-campaign-bar-row")
    counts = [int(value.split()[0].replace(",", "")) for value in rows.locator("strong").all_text_contents()]
    assert len(counts) <= 3 and counts == sorted(counts, reverse=True) and all(counts)
    for link in rows.all():
        assert urlparse(link.get_attribute("href")).path.endswith("/report")
    expect(content.locator(".analytics-insight-grid table")).to_have_count(0)
    for selector, title in [(".analytics-conversion-summary", "Form conversion"), (".analytics-comparison-target", "Campaign comparison")]:
        detail = page.context.new_page()
        try:
            detail.goto(content.locator(selector).get_attribute("href"), wait_until="domcontentloaded")
            expect(detail.locator(".wb-header h1")).to_have_text(title)
            assert_report_navigation(detail, "Analytics")
            expect(detail.locator("main table")).to_be_visible()
            assert "days=" in detail.url
            form = detail.locator('main a[href*="#audience-form-"]').first
            if title == "Form conversion" and form.count():
                form.click()
                expect(detail.locator('.mail-sidebar-nav [aria-current="page"]')).to_have_attribute("aria-label", "Templates")
                expect(detail.locator(detail.evaluate("location.hash"))).to_be_visible()
        finally:
            detail.close()
    totals = page.locator(".analytics-live-totals")
    expect(totals.locator(".analytics-signal-group")).to_have_count(3)
    assert_unboxed(totals.locator(".analytics-signal-group").first)
    expect(totals.locator(".analytics-signal-row")).to_have_count(10)
    expect(totals.locator("[data-meter]")).to_have_count(10)
    for row in totals.locator("[data-signal]").all():
        number = row.locator(".analytics-signal-numbers")
        expect(number.locator("[data-signal-total]")).to_be_visible()
        expect(number.locator("[data-signal-total]")).to_have_text(f"{int(row.get_attribute('data-total')):,}")
    for track in totals.locator("[data-meter]").all():
        expect(track.locator("i")).to_have_count(12)
        assert track.evaluate("""el => {
            const marks = [...el.children].map(node => node.getBoundingClientRect());
            const gap = marks[1].left - marks[0].right;
            return Math.abs(gap - 3) < .1 &&
                Math.abs(el.getBoundingClientRect().right - marks[11].right - 3) < .1;
        }"""), "Signal dashes must span the row with 3px gaps"
    expect(totals.locator("button")).to_have_count(0)
    for link in totals.locator("a:has([data-count])").all():
        assert urlparse(link.get_attribute("href")).path in ("/subscribers", "/campaigns", "/replies", *(f"/dashboard/records/{metric}" for metric in ("unsubscribed", "sent", "delivered", "bounced", "complained")))
    for key, status in (("queued", "2"), ("sending", "3")):
        href = totals.locator(f'a:has([data-count="{key}"])').get_attribute("href")
        assert urlparse(href).path == "/campaigns"
        assert f"status={status}" in urlparse(href).query and "days=all" in urlparse(href).query
    expect(content.locator(".analytics-trend-chart svg polyline")).to_have_count(4)
    expect(content.locator(".analytics-trend-chart [data-analytics-day]")).to_have_count(30)
    expect(content.locator(".analytics-trend-chart [data-analytics-day] desc")).to_have_count(30)
    expect(content.locator(".analytics-trend-chart table:visible")).to_have_count(0)
    range_button = content.locator(".analytics-trend-chart #analytics-filter")
    expect(range_button).to_have_accessible_name("Filter date range, last 30 days")
    if filters:
        if verify_recipient_picker(page):
            page.locator(".rate-picker summary").click()
            page.locator('.rate-picker [data-email=""]').click()
            expect(page.locator(".rate-radar")).to_have_attribute("data-recipient", "")
        if rows.count():
            rows.first.click()
            assert_report_navigation(page, "Campaigns", "Campaign report")
            page.go_back(wait_until="domcontentloaded")
            assert_report_navigation(page, "Analytics", "Overview")
        for index, metric in enumerate(("sent", "delivered", "opened", "clicked")):
            card = content.locator(".analytics-summary-card").nth(index)
            card.click()
            assert urlparse(page.url).path.endswith("/records/" + metric)
            assert parse_qs(urlparse(page.url).query) == {"days": ["30"], "basis": ["sent"]}
            expect(page.locator("main table")).to_be_visible()
            assert_report_navigation(page, "Dashboard", "Records")
            expect(page.get_by_label("Record type")).to_have_value(metric)
            if metric == "sent" and page.locator("main tbody th").count():
                verify_record_row_colors(page)
            page.go_back(wait_until="domcontentloaded")
            expect(card).to_be_visible()
        content.locator(".analytics-chart-scroll").click()
        assert_report_navigation(page, "Analytics")
        pager = page.locator(".wb-record-pages")
        expect(pager).to_have_attribute("data-fitted", "true")
        expect(pager).to_have_attribute("data-total", "30")
        expect(page.locator("main .wb-filter-menu > summary")).to_have_count(1)
        expect(pager.get_by_role("link", name="2", exact=True)).to_be_visible()
        initial_size = int(pager.get_attribute("data-page-size"))
        viewport = page.viewport_size
        page.set_viewport_size({"width":viewport["width"], "height":viewport["height"] - 200})
        page.wait_for_function("old => Number(document.querySelector('.wb-record-pages').dataset.pageSize) < old", arg=initial_size)
        assert page.locator("main tbody tr").last.bounding_box()["y"] < page.viewport_size["height"]
        page.set_viewport_size(viewport)
        expect(pager).to_have_attribute("data-page-size", str(initial_size))
        first_date = page.locator("main tbody th").first.inner_text()
        pager.get_by_role("link", name="2", exact=True).click()
        expect(page.locator("main tbody th").first).not_to_have_text(first_date)
        page.go_back(wait_until="domcontentloaded")
        verify_record_row_colors(page)
        first_row = page.locator("main tbody tr").first
        day = first_row.locator("th").inner_text()
        sent = first_row.locator("td").first
        count = sent.inner_text()
        sent.get_by_role("link").click()
        assert parse_qs(urlparse(page.url).query) == {"days": ["30"], "day": [day]}
        expect(page.locator(".wb-heading-count")).to_have_text(count)
        assert_report_navigation(page, "Dashboard", "Records")
        page.go_back(wait_until="domcontentloaded")
        page.go_back(wait_until="domcontentloaded")
        for days in ("7", "90", "30"):
            range_button.click()
            page.get_by_role("button", name=f"Last {days} days", exact=True).click()
            page.wait_for_function("days => new URL(location.href).searchParams.get('days') === days", arg=days)
            expect(range_button).to_have_accessible_name(f"Filter date range, last {days} days")
            verify_radar(page, "/dashboard/records", {"days":[days]})
            for card in content.locator(".analytics-summary-card").all():
                assert parse_qs(urlparse(card.get_attribute("href")).query)["days"] == [days]
            expect(secondary.get_by_role("link", name="Records", exact=True)).to_have_count(0)
            expect(page.locator("#analytics-content .analytics-trend-chart")).to_be_visible()
            expect(page.locator(".analytics-trend-chart [data-analytics-day]")).to_have_count(int(days))


def verify_campaign_status(page, base_url):
    open_page(page, base_url + "/campaigns/sent?days=all&status=4")
    row = page.locator(".campaign-table tr[data-campaign-id]").first
    if not row.count():
        return
    name = row.locator(".campaign-name-link").inner_text()
    report_url = row.locator(".campaign-name-link").get_attribute("href")
    row.locator(".campaign-name-link").click()
    expect(page).to_have_url(report_url)
    sidebar = page.locator("#workspace-secondary-navigation")
    status = sidebar.get_by_role("link", name="Campaign status", exact=True)
    status_url = status.get_attribute("href")
    response = page.request.get(status_url, max_redirects=0)
    assert response.status == 200, f"Campaign status returned HTTP {response.status}"
    status.click()
    expect(page).to_have_url(status_url)
    expect(page.locator(".wb-header h1")).to_have_text("Campaign status")
    expect(page.get_by_role("heading", name=name, exact=True)).to_be_visible()
    expect(status).to_have_attribute("aria-current", "page")
    picker = open_filters(page, "main > .wb-record-picker")
    expect(picker.locator("summary strong")).to_have_text(name)
    alternatives = picker.locator(".wb-filter-choice:not([aria-current])")
    expect(picker.locator(".wb-filter-choice").first).to_be_visible()
    if alternatives.count():
        different = alternatives.first.inner_text()
        alternatives.first.click()
        expect(page.get_by_role("heading", name=different, exact=True)).to_be_visible()
        expect(page.locator(".wb-header h1")).to_have_text("Campaign status")
        expect(page.locator("main > .wb-record-picker summary strong")).to_have_text(different)
        page.go_back(wait_until="domcontentloaded")
        expect(page).to_have_url(status_url)
    report = sidebar.get_by_role("link", name="Campaign report", exact=True)
    report.click()
    expect(page).to_have_url(report_url)
    expect(report).to_have_attribute("aria-current", "page")
    expect(page.locator(".wb-header h1")).to_have_text("Campaign report")
    report_picker = open_filters(page, "main > .wb-record-picker")
    expect(report_picker.locator('[aria-current="page"]')).to_have_text(name)
    expect(report_picker.locator("summary strong")).to_have_text(name)
    alternatives = report_picker.locator(".wb-filter-choice:not([aria-current])")
    if alternatives.count():
        other = alternatives.first.inner_text()
        alternatives.first.click()
        expect(page.locator(".wb-header h1")).to_have_text("Campaign report")
        expect(page.locator("main > .wb-record-picker summary strong")).to_have_text(other)
        page.go_back(wait_until="domcontentloaded")
        expect(page).to_have_url(report_url)
    page.go_back(wait_until="domcontentloaded")
    expect(page).to_have_url(status_url)
    expect(status).to_have_attribute("aria-current", "page")


def verify_record_selectors(page, base_url):
    for section, label in (("subscribers", "Lead"), ("messages", "Message"), ("templates", "Template"), ("replies", "Reply"), ("outreach", "Sequence")):
        if section == "outreach" and not page.locator('a[aria-label="Outreach"]').count():
            continue
        browse = f"{base_url}/outreach/browse/details" if section == "outreach" else f"{base_url}/browse/{section}/details"
        response = page.request.get(browse, headers={"Accept": "application/json"})
        assert response.ok, f"Could not list {section}"
        records = response.json()["items"]
        open_page(page, browse)
        if not records:
            expect(page.locator("main [data-record-picker]")).to_have_count(0)
            continue
        picker = open_filters(page, "main [data-record-picker]")
        expect(picker.locator(".wb-picker-label")).to_have_text(label)
        expect(picker.locator("summary strong")).to_have_text(records[0]["label"])
        expect(picker.locator("[aria-current=page]")).to_have_attribute("href", records[0]["url"])
        if len(records) > 1:
            other = records[1]
            if not other["label"].startswith(label + " #"):
                picker.locator("input").fill(other["label"])
            picker.locator(f'a[href="{other["url"]}"]').click()
            expect(page).to_have_url(other["url"])
            expect(picker.locator("summary strong")).to_have_text(other["label"])


def verify_campaigns(page, base_url, filters=False):
    if filters:
        verify_campaign_status(page, base_url)
    open_page(page, base_url + "/campaigns")
    secondary = page.locator("#workspace-secondary-navigation")
    for report in ("Campaign report", "Recipients", "Opens", "Clicks", "Bounces", "Unsubscribes"):
        dest = secondary.get_by_role("link", name=report, exact=True, include_hidden=True)
        expect(dest).to_have_count(1)
        if filters:
            assert page.request.get(dest.get_attribute("href")).ok
    report_branch = secondary.locator("li").filter(has=page.locator(':scope > a[data-secondary-link]')).locator(
        ':scope > a:text-is("Campaign report") + details')
    expect(report_branch.locator("a")).to_have_text(["Recipients", "Opens", "Clicks", "Bounces", "Unsubscribes"])
    if filters:
        report_branch.locator("summary").click()
        expect(report_branch.get_by_role("link", name="Recipients")).to_be_hidden()
        report_branch.locator("summary").click()
        expect(report_branch.get_by_role("link", name="Recipients")).to_be_visible()
    for line in page.locator(".campaign-trend-line").all():
        expect(line).to_have_css("stroke-dasharray", "none")
    for label in ("Draft campaigns", "Sent campaigns"):
        expect(secondary.get_by_role("link", name=label, exact=True, include_hidden=True)).to_have_count(1)
    expect(secondary.get_by_role("link", name="Campaign editor", include_hidden=True)).to_have_count(0)
    workbench = page.locator(".campaign-workbench")
    expect(workbench.locator(".campaign-filters")).to_be_hidden()
    assert_unboxed(workbench.locator(".campaign-list-panel"))
    assert_unboxed(workbench.locator(".campaign-list-scroll"))
    assert workbench.locator(".campaign-chart-scroll").evaluate("el => el.scrollWidth <= el.clientWidth + 1"), "Campaign chart is wider than its panel"
    expect(workbench).to_have_attribute("data-tab", "draft")
    tabs = workbench.get_by_role("navigation", name="Campaign status")
    expect(tabs.get_by_role("link", name="Draft")).to_have_attribute("aria-current", "page")
    for tab in tabs.get_by_role("link").all():
        expect(tab).to_be_visible()
        expect(tab).to_have_css("color", workbench.evaluate("el => getComputedStyle(el).color"))
        expect(tab).to_have_css("border-bottom-width", "0px")
        expect(tab).to_have_css("text-decoration-line", "none")
    live = workbench.locator("#campaigns-live")
    expect(live.locator("#campaigns-status")).to_have_text("Live", timeout=15000)
    assert "/campaigns/workbench/live/" in (live.get_attribute("data-snapshot") or "")
    content = workbench.locator("#campaign-list-content")
    expect(content).to_have_attribute("data-workspace", live.get_attribute("data-workspace"))
    for selector in (".campaign-trend-chart", ".campaign-engagement-chart", ".campaign-table"):
        expect(content.locator(selector)).to_be_visible()
    expect(content.locator(".campaign-health-card")).to_have_count(4)
    expect(content.locator(".campaign-trend-line")).to_have_count(4)
    expect(content.locator(".campaign-trend-chart table:visible")).to_have_count(0)
    chart = content.locator('.campaign-trend-chart svg[aria-describedby="campaign-chart-values"]')
    expect(chart).to_be_visible()
    expect(content.locator(".campaign-chart-legend")).to_be_visible()
    assert content.locator("#campaign-chart-values").text_content().strip(), "Chart values are missing"
    expect(content.locator(".campaign-table thead th").filter(has_text="Type")).to_have_count(1)
    nav = workbench.locator(".nav-pills a.nav-link")
    assert nav.count() >= 2, "Native Draft/Sent navigation is missing"
    editor = workbench.locator("a.campaign-editor-link")
    expect(editor).to_be_visible()
    assert urlparse(editor.get_attribute("href")).path == "/editor"
    assert page.request.get(urljoin(base_url, editor.get_attribute("href"))).ok
    new_campaign = workbench.locator("a.campaign-new-link")
    expect(new_campaign).to_be_visible()
    assert urlparse(new_campaign.get_attribute("href")).path.startswith("/campaigns/")
    for row in content.locator(".campaign-table tbody tr[data-campaign-id]").all():
        expect(row.locator(".campaign-name-link")).to_be_visible()
        expect(row.locator(".campaign-type")).to_be_visible()
        expect(row.locator(".campaign-rate-bars")).to_have_count(2)
        thumbnail = row.locator(".campaign-thumbnail img")
        if thumbnail.count():
            src = thumbnail.get_attribute("src")
            assert urlparse(src).path.startswith("/campaigns/workbench/thumbnail/")
            response = page.request.get(urljoin(base_url, src))
            assert response.ok and response.headers.get("content-type", "").startswith("image/svg+xml")
            assert b"<script" not in response.body().lower(), "Thumbnail contains script"
    first_row = content.locator(".campaign-table tbody tr[data-campaign-id]").first
    if first_row.count():
        actions = first_row.locator(".wb-row-actions")
        actions.click()
        menu = first_row.locator(".dropdown-menu")
        expect(menu).to_be_visible()
        expect(menu.get_by_role("link", name="Duplicate")).to_be_visible()
        page.keyboard.press("Escape")
        expect(menu).to_be_hidden()
        href = first_row.locator(".campaign-name-link").get_attribute("href")
        assert urlparse(href).path.startswith("/campaigns/")
        assert page.request.get(urljoin(base_url, href)).ok, "Campaign row detail link failed"

    if filters:
        page.evaluate("window.__campaignDocument = document; window.__campaignSidebar = document.querySelector('.mail-sidebar')")
        original_nav = page.locator("html").get_attribute("data-nav")
        document_requests = []
        page.on("request", lambda request: document_requests.append(request.url) if request.is_navigation_request() else None)

        def assert_in_place(label):
            assert page.evaluate("document === window.__campaignDocument && document.querySelector('.mail-sidebar') === window.__campaignSidebar"), \
                f"{label}: full document or sidebar was replaced"
            assert page.locator("html").get_attribute("data-nav") == original_nav, f"{label}: sidebar state changed"
            assert not document_requests, f"{label}: document navigation occurred: {document_requests}"
            expect(page.locator("#campaigns-status")).to_have_text("Live", timeout=15000)
            assert_header_geometry(page, label)

        query = "no-such-campaign-for-workbench-check"
        open_filters(page)
        page.locator(".wb-grid-search input").first.fill(query)
        page.locator("#campaign-days-filter").select_option("7")
        page.wait_for_function("q => new URL(location.href).searchParams.get('q') === q", arg=query)
        assert_in_place("Draft filters")
        expect(page.locator("#campaign-search")).to_have_value(query)
        expect(page.locator("#campaign-days-filter")).to_have_value("7")
        expect(page.locator(".campaign-trend-chart svg")).to_be_visible()
        expect(page.locator(".campaign-table tbody .campaign-empty")).to_be_visible()

        sent_tab = tabs.locator('[data-campaign-tab="sent"]')
        sent_tab.click()
        page.wait_for_function("location.pathname === '/campaigns/sent'")
        assert_in_place("Sent tab")
        expect(sent_tab).to_have_attribute("aria-current", "page")
        expect(sent_tab).to_have_class(re.compile(r"\bactive\b"))
        expect(sent_tab).to_be_focused()
        expect(page.locator("#campaign-search")).to_have_value(query)
        expect(page.locator(".campaign-workbench")).to_have_attribute("data-tab", "sent")
        expect(page.locator("#campaign-days-filter")).to_have_value("7")
        expect(page.locator("#campaign-status-filter")).to_have_value("all")
        expect(page.locator("#campaign-status-filter option[value='4']")).to_have_count(1)

        page.go_back(wait_until="domcontentloaded")
        page.wait_for_function("location.pathname === '/campaigns'")
        assert_in_place("Browser Back")
        expect(page.locator(".campaign-workbench")).to_have_attribute("data-tab", "draft")
        expect(page.locator("#campaign-search")).to_have_value(query)
        page.go_forward()
        page.wait_for_function("location.pathname === '/campaigns/sent'")
        assert_in_place("Browser Forward")
        expect(page.locator(".campaign-workbench")).to_have_attribute("data-tab", "sent")

        secondary = page.locator("#workspace-secondary-navigation")
        secondary.locator('[data-secondary-link="sendportal.campaigns.index"]').click()
        page.wait_for_function("location.pathname === '/campaigns'")
        assert_in_place("Secondary Draft link")
        expect(secondary.locator('[data-secondary-link="sendportal.campaigns.index"]')).to_have_attribute("aria-current", "page")
        secondary.locator('[data-secondary-link="sendportal.campaigns.sent"]').click()
        page.wait_for_function("location.pathname === '/campaigns/sent'")
        assert_in_place("Secondary Sent link")
        expect(secondary.locator('[data-secondary-link="sendportal.campaigns.sent"]')).to_have_attribute("aria-current", "page")

        open_filters(page)
        page.locator(".wb-grid-search input").first.fill("")
        page.locator("#campaign-status-filter").select_option("4")
        page.locator("#campaign-days-filter").select_option("90")
        page.wait_for_function("new URL(location.href).searchParams.get('days') === '90'")
        assert_in_place("Sent filters")
        assert urlparse(page.url).path == "/campaigns/sent"
        expect(page.locator("#campaign-status-filter")).to_have_value("4")
        expect(page.locator(".campaign-trend-chart svg")).to_be_visible()

        page.locator("#campaign-status-filter").select_option("all")
        page.locator("#campaign-days-filter").select_option("all")
        page.wait_for_function("new URL(location.href).searchParams.get('days') === 'all'")
        assert_in_place("All dates")
        expect(page.locator("#campaign-days-filter")).to_have_value("all")
        expect(page.locator(".campaign-trend-chart")).to_contain_text("90 days")
        expect(page.locator(".campaign-table")).to_be_visible()


def verify_action_alignment(page, label):
    """Measure rendered controls so inline margins cannot lift a dialog trigger."""
    issues = page.locator("main").evaluate("""main => {
        const issues = [];
        for (const panel of main.querySelectorAll('#workspace-list, #workspace-invitations, .wb-section-heading')) {
            if (!panel.offsetWidth || panel.closest('[data-form-section]')) continue;
            const r = panel.getBoundingClientRect();
            const parent = main.getBoundingClientRect();
            const css = getComputedStyle(main);
            if (Math.abs(r.left - parent.left - parseFloat(css.paddingLeft)) > 1 ||
                Math.abs(r.right - parent.right + parseFloat(css.paddingRight)) > 1) {
                issues.push(['Section inset', panel.innerText.slice(0, 25), r.left, r.right]);
            }
        }
        for (const trigger of main.querySelectorAll('.wb-form-launch')) {
            if (!trigger.offsetWidth || trigger.closest('td, [data-form-section]')) continue;
            const group = trigger.parentElement;
            const peers = group.querySelectorAll(':scope > .btn, :scope > .btn-group > button, :scope > .wb-filter-menu > summary');
            const a = trigger.getBoundingClientRect();
            const style = getComputedStyle(trigger);
            for (const peer of peers) {
                if (peer === trigger || !peer.offsetWidth) continue;
                const b = peer.getBoundingClientRect();
                const other = getComputedStyle(peer);
                const gapX = Math.max(a.left - b.right, b.left - a.right);
                const gapY = Math.max(a.top - b.bottom, b.top - a.bottom);
                if (Math.abs(a.height - b.height) > 1 || style.fontSize !== other.fontSize ||
                    (gapY < 0 && (gapX < 6 || Math.abs(a.top - b.top) > 1)) ||
                    (gapY >= 0 && gapY < 6)) {
                    issues.push([trigger.innerText, peer.innerText, gapX, gapY, a.top, b.top]);
                }
            }
        }
        return issues;
    }""")
    assert not issues, f"{label} toolbar controls misaligned: {issues}"


def verify_native_tables(page, label):
    verify_action_alignment(page, label)
    for container in page.locator(".card-table:visible").all():
        if not container.locator("table thead tr").count():
            continue
        expect(container).to_be_visible()
        expect(container.locator("table")).to_be_visible()
        expect(container.locator("table")).to_have_css("font-family", re.compile("Space Grotesk", re.I))
        assert container.locator(".wb-records").count() or "wb-records" in (container.get_attribute("class") or "").split(), \
            f"{label}: native table has no scroll container"
        for empty in container.locator(".empty-table-text").all():
            if empty.locator("a, button").count():
                continue
            expect(empty.locator('span[aria-hidden="true"]')).to_have_text("—")
            assert empty.locator(".sr-only").inner_text().strip(), f"{label}: empty records lost their explanation"


def verify_menus(page):
    switcher = page.locator(".wb-switcher")
    expect(switcher.locator("summary")).to_be_visible()
    switcher.locator("summary").click()
    expect(switcher.get_by_role("link", name="Manage workspaces")).to_be_visible()
    assert switcher.locator(".wb-popover a[aria-current='true']").count() == 1, "Current workspace absent from switcher"
    switcher.locator("summary").click()

    account = page.locator(".wb-account")
    account.locator("summary").click()
    expect(account.get_by_role("link", name="My profile")).to_be_visible()
    expect(account.get_by_role("link", name="Workspaces", exact=True)).to_be_visible()
    links = {name: account.get_by_role("link", name=name).get_attribute("href") for name in ("My profile", "Workspaces")}
    token = account.get_by_role("link", name="API tokens")
    if token.count():
        links["API tokens"] = token.get_attribute("href")
    account.locator("summary").click()
    return links


def verify_forms(page, base_url, nav):
    def open_form(trigger, title):
        origin = page.url
        trigger.click()
        dialog = page.get_by_role("dialog", name=title, exact=True)
        expect(dialog).to_be_visible()
        frame = dialog.frame_locator("iframe")
        expect(frame.locator("#workspace-main")).to_be_visible()
        expect(frame.locator(".mail-sidebar")).to_be_hidden()
        assert page.url == origin
        return frame

    def close_form(trigger):
        page.get_by_role("button", name="Close form", exact=True).click()
        expect(page.locator("#wb-form-dialog")).to_be_hidden()
        expect(trigger).to_be_focused()

    open_page(page, urljoin(base_url, nav["Campaigns"]) + "?days=7")
    campaign = page.locator("main .campaign-new-link")
    form = open_form(campaign, "New campaign")
    name = form.locator('input[name=name]')
    name.fill("Unsaved browser check")
    page.once("dialog", lambda prompt: prompt.dismiss())
    name.press("Escape")
    expect(name).to_have_value("Unsaved browser check")
    page.once("dialog", lambda prompt: prompt.accept())
    close_form(campaign)
    editor = page.locator("main .campaign-editor-link")
    picker = open_form(editor, "Campaign editor")
    drafts = picker.get_by_role("heading", name="Draft campaigns", exact=True)
    expect(drafts).to_have_count(1)
    create = picker.get_by_role("link", name="Create campaign")
    expect(create).to_be_visible()
    if picker.locator("html").evaluate("el => innerWidth >= 832"):
        title, action = drafts.bounding_box(), create.bounding_box()
        assert abs(title["y"] + title["height"]/2 - action["y"] - action["height"]/2) < 2, "Misaligned campaign picker"
    if picker.locator("#editor-review").count():
        expect(picker.get_by_role("checkbox", name="Require design approval")).to_be_visible()
        expect(picker.get_by_role("heading", name="Team review access")).to_be_visible()
    create.click()
    expect(page.get_by_role("dialog", name="New campaign")).to_be_visible()
    close_form(editor)

    if "Audience tools" in nav:
        open_page(page, urljoin(base_url, nav["Audience tools"]))
        for title, field in (("Create signup form", "Internal name"), ("Create segment", "Segment name")):
            open_page(page, urljoin(base_url, nav["Templates"] if title == "Create signup form" else nav["Audience tools"]))
            trigger = page.locator(".wb-section-heading").get_by_role("link", name=title, exact=True)
            form = open_form(trigger, title)
            expect(form.get_by_label(field)).to_be_visible()
            if title == "Create signup form":
                expect(form.get_by_label("Consent statement")).to_be_visible()
                placeholder = form.locator("input[placeholder]").first
                assert placeholder.get_attribute("placeholder")
                assert placeholder.evaluate("el => getComputedStyle(el, '::placeholder').color") != "rgba(0, 0, 0, 0)"
            close_form(trigger)

    if "Outreach" in nav:
        open_page(page, urljoin(base_url, nav["Outreach"]))
        for title, field in (("Add sender profile", "From name"), ("Create sequence", "Sequence name")):
            trigger = page.get_by_role("link", name=title, exact=True)
            form = open_form(trigger, title)
            expect(form.get_by_label(field)).to_be_visible()
            close_form(trigger)
        filters = page.get_by_role("navigation", name="Filter follow-up sequences")
        toggle = page.locator("#outreach-sequences .wb-filter-menu > summary")
        if toggle.count():
            toggle.click()
            for label in ("Active", "Paused"):
                link = filters.get_by_role("link", name=label)
                open_page(page, urljoin(base_url, link.get_attribute("href")))
                toggle.click()
                expect(page.get_by_role("navigation", name="Filter follow-up sequences").get_by_role("link", name=label)).to_have_attribute("aria-current", "page")
                if page.get_by_text(f"No {label.lower()} sequences.").count():
                    expect(page.get_by_role("link", name="Show all sequences")).to_be_visible()
            print("Outreach status filters opened; empty state checked when present.")
        else:
            print("Outreach has no sequences, so status filters are absent by design.")


def verify_guest(browser, base_url):
    context = browser.new_context(ignore_https_errors=True, viewport={"width": 390, "height": 844})
    try:
        page = context.new_page()
        open_page(page, base_url + "/login", shell=False)
        card = page.locator(".wb-auth .card")
        expect(card).to_be_visible()
        expect(page.locator(".wb-header h1")).to_be_visible()
        assert_header_geometry(page, "guest login at 390px")
        page.evaluate("document.fonts.ready")
        guest_fonts = page.evaluate("""() => ({body: getComputedStyle(document.body).fontFamily,
            heading: getComputedStyle(document.querySelector('.wb-header h1')).fontFamily,
            brand: getComputedStyle(document.querySelector('.wb-auth .wb-brand')).fontFamily})""")
        assert "space grotesk" in guest_fonts["body"].lower(), f"Guest body typography differs: {guest_fonts}"
        assert all("orbitron" in guest_fonts[key].lower() for key in ("heading", "brand")), \
            f"Guest heading or brand typography differs: {guest_fonts}"
        expect(page.get_by_label("Email address")).to_be_visible()
        expect(page.get_by_label("Password")).to_be_visible()
        style = card.evaluate(
            """el => ({background: getComputedStyle(el).backgroundColor,
                blur: getComputedStyle(el).backdropFilter,
                input: getComputedStyle(el.querySelector('input.form-control')).backgroundColor,
                inputBorder: getComputedStyle(el.querySelector('input.form-control')).borderColor})"""
        )
        assert style["background"] != "rgba(0, 0, 0, 0)", f"Guest card has no surface: {style}"
        assert style["input"] != "rgba(0, 0, 0, 0)", f"Guest input has no surface: {style}"
        assert style["blur"] != "none", f"Guest card has no glass blur: {style}"
        assert style["inputBorder"] != "rgba(0, 0, 0, 0)", f"Guest input border missing: {style}"
        assert_no_visible_overflow(page, "guest login at 390px")
        page.set_viewport_size({"width": 1440, "height": 900})
        assert_header_geometry(page, "guest login desktop")
        assert_no_visible_overflow(page, "guest login desktop")
        print(f"Guest computed surfaces: {style}")
    finally:
        context.close()


def verify(base_url, email, password, channel):
    with sync_playwright() as runtime:
        browser = runtime.chromium.launch(channel=channel)
        context = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
        # Rapid page changes in this sweep share the same 60/minute subscription allowance.
        next_subscription = 0.0
        def pace_subscription(route):
            nonlocal next_subscription
            time.sleep(max(0, next_subscription - time.monotonic()))
            next_subscription = time.monotonic() + 1.1
            route.continue_()
        context.route("**/broadcasting/auth", pace_subscription)
        page = context.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        try:
            open_page(page, base_url + "/login", shell=False)
            page.locator('[name="email"]').fill(email)
            page.locator('[name="password"]').fill(password)
            page.locator('button[type="submit"]').click()
            verify_dashboard(page, base_url)
            assert_no_visible_overflow(page, "dashboard desktop")
            verify_dashboard_actions(page, base_url)
            verify_reports(page, base_url)
            font = verify_font_and_header(page)
            assert_no_visible_overflow(page, "campaign reports desktop")
            nav = {link.get_attribute("aria-label"): link.get_attribute("href") for link in page.locator(".mail-sidebar-nav .wb-nav-link").all()}
            assert "Dashboard" in nav and "Analytics" in nav and "Campaigns" in nav, f"Main navigation incomplete: {nav}"
            assert "Notifications" in nav
            bell = page.locator(".wb-bell")
            bell.locator("summary").click()
            expect(bell.locator("[data-unread]")).to_be_visible()
            expect(bell.locator(".wb-notice-all")).to_have_attribute("href", nav["Notifications"])
            page.keyboard.press("Escape")
            expect(bell.locator(".wb-popover")).not_to_be_visible()
            assert "Campaign editor" not in nav, "Editor still occupies a sidebar slot"
            menu_links = verify_menus(page)
            for label, href in {**nav, **menu_links}.items():
                if label == "Dashboard":
                    continue
                open_page(page, urljoin(base_url, href))
                if label == "Notifications":
                    expect(page.locator('.wb-notices nav a[aria-current="page"]')).to_have_text("All")
                    expect(page.locator('.wb-notices .wb-notice-list')).to_be_visible()
                verify_font_and_header(page, font)
                assert_no_visible_overflow(page, f"{label} desktop")
                if label == "Analytics":
                    verify_analytics(page, base_url, filters=True)
                    assert_no_visible_overflow(page, "Analytics desktop")
                elif label == "Campaigns":
                    verify_campaigns(page, base_url, filters=True)
                    assert_no_visible_overflow(page, "Campaigns desktop")
                verify_native_tables(page, label)
            verify_forms(page, base_url, nav)
            verify_record_selectors(page, base_url)
            page.set_viewport_size({"width": 390, "height": 844})
            for label, href in {**nav, **menu_links}.items():
                open_page(page, urljoin(base_url, href))
                assert_no_visible_overflow(page, f"{label} at 390px")
                if label == "Dashboard":
                    verify_dashboard(page, base_url)
                    assert_no_visible_overflow(page, "dashboard at 390px")
                    page.locator('.dashboard-metric[data-metric="sent"]').click()
                    expect(page.locator(".wb-mobile-toggle")).to_have_attribute("aria-expanded", "false")
                    page.locator(".wb-mobile-toggle").click()
                    assert_report_navigation(page, "Dashboard", "Records")
                    expect(page.locator(".wb-secondary-nav [aria-current]")).to_be_in_viewport()
                    page.locator(".wb-drawer-close").click()
                elif label == "Analytics":
                    verify_analytics(page, base_url)
                    assert_no_visible_overflow(page, "Analytics at 390px")
                elif label == "Campaigns":
                    verify_campaigns(page, base_url)
                    assert_no_visible_overflow(page, "Campaigns at 390px")
                else:
                    verify_native_tables(page, f"{label} at 390px")
            verify_reports(page, base_url)
            assert_no_visible_overflow(page, "campaign reports at 390px")
            verify_guest(browser, base_url)
            assert not errors, f"Browser JavaScript errors: {errors}"
            print("Read-only workbench page checks passed.")
        finally:
            context.close()
            browser.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base-url", default="https://localhost:8443", help="Local HTTPS origin")
    parser.add_argument("--channel", default="msedge", help="Installed Chromium channel")
    args = parser.parse_args()
    email = os.getenv("WORKBENCH_EMAIL")
    password = os.getenv("WORKBENCH_PASSWORD")
    if not email or not password:
        parser.error("Set WORKBENCH_EMAIL and WORKBENCH_PASSWORD for an existing account")
    verify(args.base_url.rstrip("/"), email, password, args.channel)
