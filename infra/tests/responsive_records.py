"""Read-only checks on the seeded, offline Business QA workspace in Edge."""
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


BASE = "https://localhost:19443"
PAGES = ["/operations", "/automations/new", "/campaigns/150/report/recipients",
         "/subscribers", "/campaigns", "/campaign-tools/150/controls"]


def check_page(page, path, mode):
    assert page.goto(BASE + path).ok
    page.evaluate("mode => window.WorkbenchAppearance.set({mode})", mode)
    page.evaluate("document.fonts.ready")
    expect(page.locator("html")).to_have_attribute("data-theme", mode)
    for width in [1280, 768, 500, 390, 320]:
        page.set_viewport_size({"width": width, "height": 844})
        page.wait_for_timeout(300)
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth+1"), (path, width)
        assert page.locator(".wb-header h1").evaluate(
            "n => n.scrollWidth <= n.clientWidth + 1 && n.scrollHeight <= n.clientHeight + 1"
        ), ("clipped title", path, width)
        if path.endswith("/controls") and width <= 390:
            title = page.locator(".wb-header h1")
            assert title.evaluate("n => n.clientHeight <= parseFloat(getComputedStyle(n).lineHeight)*2+1")
            search = page.locator(".wb-grid-search input").first
            assert search.evaluate("n => n.clientWidth >= 150"), ("short search field", path, width)
        if width <= 500 and path in (PAGES[2], "/subscribers"):
            actions = page.locator(".wb-list-actions").first
            assert actions.evaluate("""n => {
                const buttons = Array.from(n.querySelectorAll('.btn')).filter(b => b.offsetWidth);
                const last = buttons.at(-1).getBoundingClientRect();
                return Math.abs(n.getBoundingClientRect().right - last.right) <= 1;
            }"""), ("unbalanced action row", path, width)

    if path != "/campaigns":
        return
    panel = page.locator(".campaign-list-scroll")
    row = panel.locator("tbody tr").first
    row.evaluate("""r => {
        r.querySelector('.campaign-name-link').textContent = 'Very long name '.repeat(15);
        r.querySelector('.campaign-name-cell small').textContent = 'S'.repeat(240);
    }""")
    assert row.evaluate("""r => [...r.querySelectorAll('.campaign-name-link,small')].every(
        n => n.scrollWidth <= n.clientWidth+1 && n.scrollHeight <= n.clientHeight+1)""")
    button = row.locator(".wb-row-actions")
    button.focus()
    button.press("Enter")
    expect(row.locator(".dropdown-menu")).to_be_visible()
    button.press("Escape")
    expect(row.locator(".dropdown-menu")).to_be_hidden()
    panel.evaluate("p => { p.scrollTop = 0; p.scrollLeft = 0 }")
    box = panel.bounding_box()
    touch = page.context.new_cdp_session(page)
    point = {"x": box["x"] + 60, "y": box["y"] + 180}
    for kind, points in [("touchStart", [point]), ("touchMove", [dict(point, y=point["y"]-90)]),
                         ("touchEnd", [])]:
        touch.send("Input.dispatchTouchEvent", {"type": kind, "touchPoints": points})
    page.wait_for_function("document.querySelector('.campaign-list-scroll').scrollTop > 0", timeout=4000)
    touch.detach()


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True, has_touch=True)
    page.goto(BASE + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=15000)
    for mode in ("light", "dark"):
        for path in PAGES:
            check_page(page, path, mode)
            print("PASS", mode, path, flush=True)
    browser.close()
