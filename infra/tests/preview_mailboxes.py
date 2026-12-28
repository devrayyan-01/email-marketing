"""Exercise only the isolated, offline control_fixture.php preview."""
import sys
from pathlib import Path

from playwright.sync_api import expect, sync_playwright

BASE = "https://localhost:19448"


def check_size(page, width):
    page.set_viewport_size({"width": width, "height": 844})
    page.wait_for_timeout(350)
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), (page.url, width)
    title = page.locator(".wb-header h1")
    assert title.evaluate("el => el.scrollWidth <= el.clientWidth + 1"), (page.url, width)
    if width <= 1024:
        expect(page.locator(".wb-mobile-toggle")).to_be_visible()
    if width >= 1920:
        assert page.locator("main").evaluate("el => el.clientWidth > 1440")


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.set_default_timeout(15000)
    page.goto(BASE + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(sys.argv[1]).read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    page.goto(BASE + "/operations")
    expect(page.locator("main")).to_contain_text("External sending off")
    panel = page.locator(".wb-mailbox-panel")
    panel.locator("summary").first.click()
    expect(panel).to_contain_text("qa@example.test")
    expect(panel).to_contain_text("8 of 14 active days")
    for size in [1920, 1366, 1024, 768, 390, 320, 1440]:
        check_size(page, size)

    def submit(label):
        with page.expect_navigation():
            page.get_by_role("button", name=label, exact=True).click()

    submit("Pause")
    expect(panel.locator("#mailbox")).to_be_visible()
    submit("Clear pause")
    panel.locator("#mailbox").select_option(index=1)
    submit("Open mailbox")
    expect(panel.locator(".wb-mailbox-current")).to_contain_text("test@example.test")
    expect(panel).to_contain_text("0 of 14 active days")
    panel.locator("#mailbox").select_option(index=0)
    submit("Open mailbox")
    submit("Pause")
    panel.locator('[name="daily_limit"]').fill("80")
    panel.locator('[name="minute_limit"]').fill("8")
    submit("Save limits")
    expect(panel).to_contain_text("40/day")
    submit("Restart warm-up")
    expect(panel).to_contain_text("20/day")
    expect(panel).to_contain_text("Paused")
    submit("Clear pause")
    submit("Stop workspace sending")
    page.locator("#cap").fill("2")
    submit("Save limit")
    expect(page.locator("#cap")).to_have_value("2")
    submit("Release emergency stop")
    expect(page.locator("main")).to_contain_text("External sending off")
    page.goto(BASE + "/operations/audit")
    expect(page.locator("main")).to_contain_text("daily=80")
    page.goto(BASE + "/mailboxes")
    expect(page.locator("main")).to_contain_text("20/day")
    check_size(page, 390)
    print("PASS responsive controls, mailbox selection, warm-up, pause, stop, limits and audit")
    browser.close()
