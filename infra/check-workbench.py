"""Read-only Playwright regression for the local Email Marketing workbench.

Usage:
    $env:WORKBENCH_EMAIL = "existing-user@example.test"
    $env:WORKBENCH_PASSWORD = "..."
    py -3 infra/check-workbench.py --base-url https://localhost:8443

The script uses an existing account. It changes only preferences in its fresh
browser context; it does not create, edit, or send application data.
"""

import argparse
import os
import re

from playwright.sync_api import expect, sync_playwright


def chart_id(page, canvas_id):
    return page.evaluate(
        """id => {
            if (!window.Chart || !Chart.instances) return null;
            const chart = Object.values(Chart.instances).find(item => item.canvas?.id === id);
            return chart ? chart.id : null;
        }""",
        canvas_id,
    )


def verify_chart_panel(page, canvas_id, panel_title):
    panel = page.get_by_role("region", name=panel_title)
    expect(panel).to_be_visible()
    canvas = panel.locator(f"#{canvas_id}")
    if canvas.count():
        expect(canvas).to_be_visible()
        page.wait_for_function(
            "id => !!window.Chart && Object.values(Chart.instances || {}).some(chart => chart.canvas?.id === id)",
            arg=canvas_id,
        )
        return chart_id(page, canvas_id)
    expect(panel.locator(".overview-empty-chart")).to_be_visible()
    return None


def assert_rail_width(sidebar, expected):
    width = sidebar.bounding_box()["width"]
    assert abs(width - expected) <= 1, f"Expected {expected}px sidebar, got {width}px"


def verify_secondary_rail(page, sidebar):
    root = page.locator("html")
    rail = sidebar.locator("#workspace-secondary-navigation")
    expect(sidebar.locator("#wb-secondary-toggle")).to_have_count(0)
    expect(root).to_have_attribute("data-secondary", "open")
    expect(rail).to_be_visible()
    expect(rail.locator(".wb-secondary-header h2")).not_to_be_empty()
    expect(rail.locator(".wb-page-tree").first).to_be_visible()
    assert rail.locator(".wb-secondary-link[data-secondary-link][href]").count(), "Section navigation has no links"
    assert rail.evaluate("el => el.closest('.mail-sidebar') !== null")
    boxes = page.evaluate("""() => {
        const box = selector => {
            const rect = document.querySelector(selector).getBoundingClientRect();
            return {left: rect.left, right: rect.right};
        };
        return {primary: box('.mail-sidebar'), secondary: box('.mail-secondary'), header: box('.wb-header')};
    }""")
    assert boxes["secondary"]["left"] >= boxes["primary"]["right"] - 1, f"Rails overlap: {boxes}"
    assert boxes["header"]["left"] >= boxes["secondary"]["right"] - 1, f"Section navigation overlaps header: {boxes}"

    rail.locator(".wb-secondary-close").click()
    expect(root).to_have_attribute("data-secondary", "closed")
    expect(rail).to_be_hidden()
    assert_rail_width(sidebar, 164)
    page.reload(wait_until="domcontentloaded")
    expect(root).to_have_attribute("data-secondary", "closed")
    current = sidebar.locator(".wb-nav-link[aria-current=page]")
    current.focus()
    page.keyboard.press("Enter")
    expect(root).to_have_attribute("data-secondary", "open")
    expect(page.locator("#workspace-secondary-navigation")).to_be_visible()
    rail.locator(".wb-secondary-close").click()
    sidebar.locator(".wb-nav-link").get_by_text("Analytics", exact=True).click()
    expect(rail.locator("h2")).to_have_text("Analytics")
    expect(rail).to_be_visible()
    page.get_by_role("button", name="Go back", exact=True).click()
    expect(page.locator(".wb-header h1")).to_have_text("Dashboard")
    direct = page.context.new_page()
    direct.goto(page.url.split("?")[0].rstrip("/") + "/campaigns/create")
    direct.get_by_role("button", name="Go back", exact=True).click()
    expect(direct).to_have_url(re.compile(r"/campaigns$"))
    direct.close()


def assert_cyan_cta(page):
    colors = page.locator(".overview-primary-link").evaluate(
        """element => {
            const root = getComputedStyle(document.documentElement);
            const cta = getComputedStyle(element);
            return { accent: root.getPropertyValue('--ui-accent').trim().toLowerCase(),
                     foreground: root.getPropertyValue('--ui-on-accent').trim().toLowerCase(),
                     background: cta.backgroundColor, color: cta.color };
        }"""
    )
    assert colors == {
        "accent": "#22d3ee",
        "foreground": "#000000",
        "background": "rgb(34, 211, 238)",
        "color": "rgb(0, 0, 0)",
    }, f"Cyan primary action differs from appearance tokens: {colors}"


def verify(base_url, email, password, channel):
    with sync_playwright() as runtime:
        browser = runtime.chromium.launch(channel=channel)
        context = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
        page = context.new_page()
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        try:
            page.goto(base_url + "/login", wait_until="domcontentloaded")
            page.locator('[name="email"]').fill(email)
            page.locator('[name="password"]').fill(password)
            page.locator('button[type="submit"]').click()
            page.goto(base_url + "/", wait_until="domcontentloaded")
            expect(page.locator("[data-workbench]")).to_be_visible(timeout=15000)
            expect(page.locator(".workbench-overview[data-dashboard]")).to_be_visible()
            expect(page.locator('.dashboard-metric[data-metric]')).to_have_count(4)
            expect(page.get_by_role("navigation", name="Main navigation")).to_be_visible()
            expect(page.locator(".mail-sidebar-nav").get_by_role("link", name="Campaigns")).to_be_visible()
            expect(page.locator(".mail-sidebar-nav").get_by_role("link", name="Campaign editor")).to_have_count(0)

            # The compact rail is visible on click, persists, and stays compact on pointer hover.
            sidebar = page.locator(".mail-sidebar")
            toggle = sidebar.locator("#wb-nav-toggle")
            assert_rail_width(sidebar, 164)
            verify_secondary_rail(page, sidebar)
            sidebar = page.locator(".mail-sidebar")
            toggle = sidebar.locator("#wb-nav-toggle")
            toggle.click()
            expect(page.locator("html")).to_have_attribute("data-nav", "compact")
            page.wait_for_function("Math.abs(document.querySelector('.mail-sidebar').getBoundingClientRect().width - 60) <= 1")
            assert_rail_width(sidebar, 60)
            page.reload(wait_until="domcontentloaded")
            expect(page.locator("html")).to_have_attribute("data-nav", "compact")
            sidebar = page.locator(".mail-sidebar")
            page.mouse.move(1100, 300)
            page.wait_for_function("Math.abs(document.querySelector('.mail-sidebar').getBoundingClientRect().width - 60) <= 1")
            assert_rail_width(sidebar, 60)
            link = sidebar.locator(".wb-nav-link").first
            link.hover()
            tip = page.get_by_role("tooltip")
            assert tip.is_visible() and tip.inner_text() == link.get_attribute("aria-label")
            second = sidebar.locator(".wb-nav-link").nth(1)
            second.hover()
            assert tip.count() == 1 and tip.inner_text() == second.get_attribute("aria-label")
            assert tip.bounding_box()["x"] >= second.bounding_box()["x"] + second.bounding_box()["width"] - 1
            page.keyboard.press("Escape")
            expect(tip).to_have_count(0)
            expect(link.locator(".wb-nav-label")).to_be_hidden()
            assert_rail_width(sidebar, 60)
            expect(toggle).to_have_attribute("aria-expanded", "false")
            page.set_viewport_size({"width": 1440, "height": 520})
            nav = sidebar.get_by_role("navigation", name="Main navigation")
            assert nav.evaluate("el => el.scrollHeight > el.clientHeight && getComputedStyle(el).scrollbarWidth === 'none'")
            box = nav.bounding_box()
            page.mouse.move(box["x"] + box["width"] - 2, box["y"] + box["height"] / 2)
            page.mouse.wheel(0, 360)
            page.wait_for_function("document.querySelector('.mail-sidebar-nav').scrollTop > 0")
            expect(page.locator('.mail-scroll-handle:visible')).to_have_count(0)
            for icon in sidebar.locator(".wb-brand, .wb-rail-toggle, .wb-nav-link, .wb-account summary").all():
                icon.hover()
                label = icon.get_attribute("aria-label")
                expect(tip, f"Hovered sidebar icon should show {label}").to_have_text(label)
            assert_rail_width(sidebar, 60)
            page.set_viewport_size({"width": 1440, "height": 900})
            page.mouse.move(1100, 300)
            toggle.focus()
            page.keyboard.press("Tab")
            expect(link).to_be_focused()
            expect(tip).to_have_text(link.get_attribute("aria-label"))
            assert_rail_width(sidebar, 60)
            sidebar.locator("#wb-nav-toggle").click()
            expect(page.locator("html")).to_have_attribute("data-nav", "expanded")
            link.hover()
            expect(tip).to_have_count(0)
            page.wait_for_function("Math.abs(document.querySelector('.mail-sidebar').getBoundingClientRect().width - 164) <= 1")

            # The top handle reveals the controls for hover and keyboard users.
            dock = page.locator("[data-workbench-appearance]")
            trigger = dock.get_by_role("button", name="Appearance")
            trigger.hover()
            expect(dock).to_have_attribute("data-open", "true")
            expect(dock.locator(".workbench-appearance__toolbar")).to_be_visible()
            page.mouse.move(1100, 300)
            trigger.focus()
            expect(dock).to_have_attribute("data-open", "true")
            dock.get_by_role("button", name="Theme mode").click()
            dock.get_by_role("button", name="Dark", exact=True).click()
            expect(page.locator("html")).to_have_attribute("data-theme", "dark")
            dock.get_by_role("button", name="Theme colors").click()
            dock.get_by_role("button", name="Cyan", exact=True).click()
            expect(page.locator("html")).to_have_attribute("data-palette", "cyan")
            assert_cyan_cta(page)

            page.goto(base_url + "/campaign-reports", wait_until="domcontentloaded")
            expect(page.locator(".workbench-overview:not([data-dashboard])")).to_be_visible()
            growth_before = verify_chart_panel(page, "growthChart", "Subscriber growth")
            reach_before = verify_chart_panel(page, "campaignComparisonChart", "Campaign reach")
            trigger.hover()
            dock.get_by_role("button", name="Theme mode").click()
            dock.get_by_role("button", name="Light", exact=True).click()
            expect(page.locator("html")).to_have_attribute("data-theme", "light")
            assert_cyan_cta(page)
            if growth_before is not None:
                page.wait_for_function(
                    "id => Object.values(Chart.instances).some(chart => chart.canvas?.id === 'growthChart' && chart.id !== id)",
                    arg=growth_before,
                )
            if reach_before is not None:
                page.wait_for_function(
                    "id => Object.values(Chart.instances).some(chart => chart.canvas?.id === 'campaignComparisonChart' && chart.id !== id)",
                    arg=reach_before,
                )
            page.reload(wait_until="domcontentloaded")
            expect(page.locator("html")).to_have_attribute("data-theme", "light")
            expect(page.locator("html")).to_have_attribute("data-palette", "cyan")
            assert_cyan_cta(page)

            dock = page.locator("[data-workbench-appearance]")
            dock.get_by_role("button", name="Appearance").hover()
            dock.get_by_role("button", name="Theme mode").click()
            dock.get_by_role("button", name="Automatic", exact=True).click()
            expect(dock.get_by_role("button", name="Automatic", exact=True)).to_have_attribute("aria-pressed", "true")
            page.emulate_media(color_scheme="dark")
            expect(page.locator("html")).to_have_attribute("data-theme", "dark")
            assert_cyan_cta(page)
            page.emulate_media(color_scheme="light")
            expect(page.locator("html")).to_have_attribute("data-theme", "light")
            assert_cyan_cta(page)
            page.reload(wait_until="domcontentloaded")
            expect(page.locator("html")).to_have_attribute("data-palette", "cyan")
            expect(page.locator("html")).to_have_attribute("data-theme", "light")

            # A real fine-pointer move at the viewport edge reveals the page handle.
            page.wait_for_function("document.scrollingElement.scrollHeight > innerHeight + 20")
            edge_x = page.viewport_size["width"] - 3
            page.mouse.move(edge_x, 350)
            vertical_handle = page.get_by_role("scrollbar", name="Scroll vertically")
            expect(vertical_handle).to_be_visible()
            vertical_handle.focus()
            page.keyboard.press("End")
            page.wait_for_function(
                "document.scrollingElement.scrollTop >= document.scrollingElement.scrollHeight - document.scrollingElement.clientHeight - 2"
            )
            page.keyboard.press("Home")
            page.wait_for_function("document.scrollingElement.scrollTop <= 2")
            vertical_handle.evaluate("element => element.blur()")
            page.mouse.move(700, 300)
            expect(vertical_handle).to_be_hidden()

            # The custom color chooser updates the active palette and survives reload.
            dock = page.locator("[data-workbench-appearance]")
            dock.get_by_role("button", name="Appearance").hover()
            dock.get_by_role("button", name="Theme colors").click()
            dock.get_by_role("textbox", name="Custom color", exact=True).fill("#2277aa")
            expect(page.locator("html")).to_have_attribute("data-palette", "custom")
            assert page.evaluate("getComputedStyle(document.documentElement).getPropertyValue('--ui-accent').trim()") == "#2277aa"
            page.reload(wait_until="domcontentloaded")
            expect(page.locator("html")).to_have_attribute("data-palette", "custom")
            assert page.evaluate("getComputedStyle(document.documentElement).getPropertyValue('--ui-accent').trim()") == "#2277aa"

            # The mobile drawer opens above content, then Escape restores focus.
            page.set_viewport_size({"width": 390, "height": 844})
            page.reload(wait_until="domcontentloaded")
            shell = page.locator("[data-workbench]")
            expect(shell).to_have_attribute("data-drawer", "closed")
            toggle = page.locator(".wb-mobile-toggle")
            expect(toggle).to_have_attribute("aria-label", "Open navigation")
            toggle.click()
            expect(shell).to_have_attribute("data-drawer", "open")
            expect(page.locator(".wb-backdrop")).to_be_visible()
            expect(page.locator(".mail-sidebar")).to_be_visible()
            expect(page.locator("#workspace-secondary-navigation")).to_be_visible()
            page.keyboard.press("Escape")
            expect(shell).to_have_attribute("data-drawer", "closed")
            expect(toggle).to_be_focused()
            assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), "Mobile page overflows horizontally"

            # A separate touch context reuses the authenticated origin state.
            phone_context = browser.new_context(
                ignore_https_errors=True,
                viewport={"width": 390, "height": 844},
                is_mobile=True,
                has_touch=True,
                storage_state=context.storage_state(),
            )
            try:
                phone = phone_context.new_page()
                phone.on("pageerror", lambda error: errors.append(str(error)))
                phone.goto(base_url + "/", wait_until="domcontentloaded")
                expect(phone.locator("[data-workbench]")).to_be_visible()
                assert not phone.locator("html").evaluate("element => element.classList.contains('mail-custom-scrollbars')")
                phone.locator(".wb-mobile-toggle").tap()
                expect(phone.locator("[data-workbench]")).to_have_attribute("data-drawer", "open")
                assert phone.locator(".mail-sidebar-nav").evaluate("el => getComputedStyle(el).scrollbarWidth === 'none'")
                phone.get_by_role("navigation", name="Main navigation").get_by_role("link", name="Analytics", exact=True).tap()
                phone.wait_for_url("**/analytics")
                expect(phone.locator("[data-workbench]")).to_have_attribute("data-drawer", "open")
                expect(phone.locator(".wb-secondary-header h2")).to_be_in_viewport()
                phone.keyboard.press("Escape")
                phone.locator("#analytics-filter").tap()
                phone.get_by_role("button", name="Last 7 days", exact=True).tap()
                phone.wait_for_url("**/analytics?days=7")
                expect(phone.locator("[data-workbench]")).to_have_attribute("data-drawer", "closed")
                expect(phone.locator("[data-workbench]")).to_be_visible()
                expect(phone.locator(".wb-header h1")).to_contain_text("Analytics")
                for region in (".analytics-campaign-card", ".analytics-signal-groups"):
                    expect(phone.locator(region)).to_be_visible()
                phone.evaluate("document.fonts.ready")
                for selector in (".analytics-summary-card strong", ".analytics-axis-label"):
                    el = phone.locator(selector).first
                    expect(el).to_have_css("font-variant-numeric", "tabular-nums")
                widths = phone.locator(".analytics-summary-card strong").first.evaluate("""el => {
                    const probe = document.createElement('span');
                    el.appendChild(probe);
                    const widths = [...'0123456789'].map(digit => {
                        probe.textContent = digit.repeat(4);
                        return probe.getBoundingClientRect().width;
                    });
                    probe.remove();
                    return widths;
                }""")
                assert min(widths) > 0 and max(widths) - min(widths) < 0.1, f"Digit widths differ: {widths}"
                for mode in ("light", "dark"):
                    for palette in ("cyan", "custom"):
                        phone.evaluate("value => WorkbenchAppearance.set(value)", {"mode": mode, "palette": palette, "custom": "#2277aa"})
                        for selector, prop, token in (
                            ("#analytics-filter", "background-color", "accent"),
                            ("#analytics-filter", "color", "on-accent"),
                            (".analytics-comparison-target", "color", "text"),
                            (".analytics-panel-heading p", "color", "muted"),
                            (".wb-nav-link[aria-current=page]", "color", "text"),
                            (".analytics-series-sent", "stroke", "accent"),
                        ):
                            expected = phone.evaluate("""token => {
                                const probe = document.createElement('span');
                                probe.style.color = 'var(--ui-' + token + ')';
                                document.body.appendChild(probe);
                                const value = getComputedStyle(probe).color;
                                probe.remove();
                                return value;
                            }""", token)
                            expect(phone.locator(selector).first).to_have_css(prop, expected)
                phone.locator(".wb-mobile-toggle").tap()
                phone.get_by_role("link", name="Campaigns", exact=True).tap()
                phone.wait_for_url("**/campaigns")
                phone.get_by_role("navigation", name="Campaigns destinations").get_by_role("link", name="Draft campaigns").tap()
                expect(phone.locator("[data-workbench]")).to_have_attribute("data-drawer", "closed")
                expect(phone.locator("a.campaign-editor-link")).to_be_visible()
                toggle_filters = phone.locator(".wb-filter-menu:has(#campaign-search) > summary")
                toggle_filters.tap()
                search = phone.locator("#campaign-search")
                border = search.evaluate("el => getComputedStyle(el).borderTopColor")
                search.tap()
                expect(search).to_have_css("outline-style", "none")
                expect(search).to_have_css("box-shadow", "none")
                expect(search).to_have_css("border-top-color", border)
                apply = phone.locator(".campaign-filters button")
                expect(apply).to_be_hidden()
                toggle_filters.tap()
                expect(search).to_be_hidden()
                toggle_filters.tap()
                search.tap()
                phone.keyboard.press("Tab")
                expect(phone.locator("#campaign-status-filter")).to_be_focused()
                expect(phone.locator("#campaign-status-filter")).not_to_have_css("outline-style", "none")
            finally:
                phone_context.close()

            assert not errors, f"Browser JavaScript errors: {errors}"
            print("Workbench UI passed: dashboard metrics, sidebar widths, appearance and cyan CTA in all modes, report charts, scroll handle, mobile drawer and touch navigation.")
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
