"""Read-only Edge test for lead status, audience type and delivery controls."""
import sys
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
main = "--main" in sys.argv
base = "https://localhost:8443" if main else "https://localhost:19443"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/owner-password" if main else ".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    def visit(path):
        result = page.goto(base + path)
        assert result.status == 200, (path, result.status)
        print("PASS", path, flush=True)

    visit("/subscribers/import")
    status = page.locator("select[name=qualification]")
    expect(status).to_have_value("qualified")
    status.select_option("unqualified")
    expect(status).to_have_value("unqualified")
    kind = page.locator("select[name=contact_type]")
    expect(kind).to_have_value("prospect")
    kind.select_option("subscribed")
    expect(kind).to_have_value("subscribed")
    visit("/subscribers/create")
    expect(page.locator("select[name=contact_type]")).to_have_value("prospect")
    for kind in ("subscribed","prospect","unsubscribed"):
        visit("/subscribers?status=" + kind)
        expect(page.locator("main table").first).to_be_visible()
    for path in ("/tags","/audience?view=lists"):
        visit(path)
        if not main:
            expect(page.locator("select[aria-label^='List type for']").first).to_be_visible()
        expect(page.locator("#list-purpose option")).to_have_count(3)
    visit("/email-services")
    expect(page.locator("main")).to_contain_text("External sending off")
    expect(page.locator("form[action$='/delivery-mode']")).to_have_count(0)
    browser.close()
