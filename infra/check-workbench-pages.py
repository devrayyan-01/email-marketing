"""Read-only page and layout regression for an existing local workbench account.

Usage:
    $env:WORKBENCH_EMAIL = "existing-user@example.test"
    $env:WORKBENCH_PASSWORD = "..."
    py -3 infra/check-workbench-pages.py --base-url https://localhost:8443

This opens pages and disclosures only. It never submits application forms,
switches workspaces, changes preferences, or creates records.
"""

import argparse
import os
from urllib.parse import urljoin

from playwright.sync_api import expect, sync_playwright


def open_page(page, url, shell=True):
    response = page.goto(url, wait_until="domcontentloaded")
    assert response and response.status < 400, f"GET {url}: {response.status if response else 'no response'}"
    if shell:
        expect(page.locator("[data-workbench]")).to_be_visible(timeout=15000)
        expect(page.locator(".wb-header h1")).to_be_visible()
    return response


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
                        box.left < innerWidth && !el.closest('.overview-data-scroll');
                }).slice(0, 5).map(el => el.tagName.toLowerCase() + '.' + el.className)
        })"""
    )
    assert result["document"] <= result["viewport"] + 2, f"{label} horizontal overflow: {result}"


def verify_font_and_header(page, reference_font=None):
    values = page.evaluate(
        """() => ({font: getComputedStyle(document.body).fontFamily,
            header: getComputedStyle(document.querySelector('.wb-header h1')).fontFamily,
            title: document.querySelector('.wb-header h1').textContent.trim()})"""
    )
    assert values["title"], "Header title is empty"
    assert "inter" in values["font"].lower(), f"Desk font differs: {values}"
    assert values["font"] == values["header"], f"Header font differs: {values}"
    if reference_font:
        assert values["font"] == reference_font, f"Font changed across pages: {values}"
    return values["font"]


def verify_dashboard(page, base_url):
    open_page(page, base_url + "/")
    expect(page.locator(".overview-kpis .overview-kpi")).to_have_count(4)
    for title, canvas_id in (("Subscriber growth", "growthChart"), ("Campaign reach", "campaignComparisonChart")):
        panel = page.get_by_role("region", name=title)
        expect(panel).to_be_visible()
        if panel.locator("canvas").count():
            expect(panel.locator("#" + canvas_id)).to_be_visible()
            page.wait_for_function(
                "id => !!window.Chart && Object.values(Chart.instances || {}).some(chart => chart.canvas?.id === id)",
                arg=canvas_id,
            )
            details = panel.locator(".overview-data-details")
            expect(details).not_to_have_attribute("open", "")
            details.locator("summary").click()
            expect(details).to_have_attribute("open", "")
            expect(details.locator("table")).to_be_visible()
            details.locator("summary").click()
            expect(details.locator("table")).to_be_hidden()
        else:
            expect(panel.locator(".overview-empty-chart")).to_be_visible()
    for label in ("Completed campaigns", "Recent subscribers"):
        disclosure = page.locator(".overview-table-disclosure").filter(has=page.locator("summary", has_text=label))
        expect(disclosure).to_have_count(1)
        expect(disclosure.locator("table")).to_be_hidden()
        disclosure.locator("summary").click()
        expect(disclosure.locator("table")).to_be_visible()
        disclosure.locator("summary").click()
        expect(disclosure.locator("table")).to_be_hidden()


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
    if "Audience tools" in nav:
        open_page(page, urljoin(base_url, nav["Audience tools"]))
        form = page.locator("details.wb-disclosure").filter(has=page.locator("summary", has_text="Create signup form"))
        expect(form).to_have_count(1)
        form.locator("summary").click()
        expect(form.get_by_label("Internal name")).to_be_visible()
        expect(form.get_by_label("Consent statement")).to_be_visible()
        placeholder = form.locator("input[placeholder]").first
        assert placeholder.get_attribute("placeholder"), "Audience placeholder is empty"
        placeholder_style = placeholder.evaluate("el => getComputedStyle(el, '::placeholder').color")
        assert placeholder_style not in ("", "rgba(0, 0, 0, 0)"), f"Audience placeholder is invisible: {placeholder_style}"
        form.locator("summary").click()
        segments = page.locator("details.wb-disclosure").filter(has=page.locator("summary", has_text="Create segment"))
        segments.locator("summary").click()
        expect(segments.get_by_label("Segment name")).to_be_visible()
        segments.locator("summary").click()

    if "Outreach" in nav:
        open_page(page, urljoin(base_url, nav["Outreach"]))
        for label, field in (("Add sender profile", "From name"), ("Create sequence", "Sequence name")):
            disclosure = page.locator("details.wb-disclosure").filter(has=page.locator("summary", has_text=label))
            expect(disclosure).to_have_count(1)
            if disclosure.get_attribute("open") is None:
                disclosure.locator("summary").click()
            expect(disclosure.get_by_label(field)).to_be_visible()
            disclosure.locator("summary").click()
        filters = page.get_by_role("navigation", name="Filter follow-up sequences")
        if filters.count():
            for label in ("Active", "Paused"):
                link = filters.get_by_role("link", name=label)
                open_page(page, urljoin(base_url, link.get_attribute("href")))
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
        print(f"Guest computed surfaces: {style}")
    finally:
        context.close()


def verify(base_url, email, password, channel):
    with sync_playwright() as runtime:
        browser = runtime.chromium.launch(channel=channel)
        context = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
        page = context.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        try:
            open_page(page, base_url + "/login", shell=False)
            page.locator('[name="email"]').fill(email)
            page.locator('[name="password"]').fill(password)
            page.locator('button[type="submit"]').click()
            verify_dashboard(page, base_url)
            font = verify_font_and_header(page)
            assert_no_visible_overflow(page, "dashboard desktop")
            nav = {link.get_attribute("aria-label"): link.get_attribute("href") for link in page.locator(".mail-sidebar-nav .wb-nav-link").all()}
            assert "Dashboard" in nav and "Live activity" in nav, f"Main navigation incomplete: {nav}"
            menu_links = verify_menus(page)
            for label, href in {**nav, **menu_links}.items():
                if label == "Dashboard":
                    continue
                open_page(page, urljoin(base_url, href))
                verify_font_and_header(page, font)
                assert_no_visible_overflow(page, f"{label} desktop")
            verify_forms(page, base_url, nav)
            page.set_viewport_size({"width": 390, "height": 844})
            for label, href in {**nav, **menu_links}.items():
                open_page(page, urljoin(base_url, href))
                assert_no_visible_overflow(page, f"{label} at 390px")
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
