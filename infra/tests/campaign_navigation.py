"""Exercise the navigation, campaign filters and owner tools on local QA without sending mail."""
from pathlib import Path
from playwright.sync_api import expect, sync_playwright

BASE = "https://localhost:19443"

with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True, viewport={"width": 1366, "height": 850})
    page.set_default_timeout(15000)
    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)))
    page.goto(BASE + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=20000)

    def visit(path):
        assert page.goto(BASE + path).ok
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 1"), path

    nav = page.locator('[data-secondary-section="campaigns"]')
    active = nav.locator("a[aria-current=page]")
    visit("/campaigns?q=Northstar&days=7")
    expect(nav).to_be_visible()
    expect(active).to_have_text("All campaigns")
    expect(nav.locator("a[href*='/report']")).to_have_count(0)
    page.evaluate("window.firstShell = document.querySelector('.mail-sidebar')")
    for tab in ["draft", "scheduled", "active", "sent", "cancelled", "archived", "all"]:
        nav.locator(f'[data-campaign-tab="{tab}"]').click()
        expect(page.locator("[data-campaigns]")).to_have_attribute("data-tab", tab, timeout=15000)
        expect(active).to_have_attribute("data-campaign-tab", tab)
        expect(page.locator("#campaign-search")).to_have_value("Northstar")
        expect(page.locator("#campaign-days-filter")).to_have_value("7")
        assert page.evaluate("window.firstShell === document.querySelector('.mail-sidebar')")
    page.go_back()
    expect(active).to_have_text("Archived")
    nav.locator(".wb-secondary-close").click()
    expect(nav).to_be_hidden()
    page.locator('main [data-campaign-tab="sent"]').click()
    expect(page.locator("[data-campaigns]")).to_have_attribute("data-tab", "sent")
    page.locator(".wb-section-open").click()
    expect(active).to_have_text("Sent")
    nav.get_by_role("link", name="Calendar").click()
    expect(active).to_have_text("Calendar")
    expect(page.locator(".campaign-month")).to_be_visible()
    assert "tab=sent" in page.url
    page.set_viewport_size({"width": 390, "height": 844})
    page.locator(".wb-mobile-toggle").click()
    nav.get_by_role("link", name="Draft").click()
    expect(page.locator("[data-campaigns]")).to_have_attribute("data-tab", "draft")
    page.locator(".wb-mobile-toggle").click()
    nav.get_by_role("link", name="Scheduled").click()
    expect(page.locator("[data-campaigns]")).to_have_attribute("data-tab", "scheduled")
    expect(page.locator(".wb-mobile-toggle")).to_have_attribute("aria-expanded", "false")
    print("PASS desktop, history, calendar, mobile drawer and all campaign filters", flush=True)

    page.set_viewport_size({"width": 1280, "height": 844})
    visit("/campaigns/150/report/recipients")
    expect(page.locator('[data-secondary-section="reports"] a[aria-current=page]')).to_have_count(1)
    visit("/campaign-tools/150/controls")
    expect(active).to_have_text("Campaign controls")
    for title in ["Campaign details", "Versions", "Team notes", "Testing centre", "Campaign controls"]:
        nav.get_by_role("link", name=title, exact=True).click()
        expect(active).to_have_text(title)
        expect(page.locator("main")).not_to_contain_text("@include(")
    print("PASS campaign tools and report scope", flush=True)
    for path in ["/operations", "/campaign-tools/150/controls"]:
        visit(path)
        statuses = page.locator('nav[aria-label="Delivery status"]')
        for link in statuses.get_by_role("link").all():
            link.click()
            expect(link).to_have_attribute("aria-current", "page")
        expect(page.locator("main")).to_contain_text("External sending off")
    visit("/mailboxes")
    page.locator('main a[href$="/mailboxes/new"]').click()
    expect(page.locator('select[name=provider]')).to_be_visible()
    visit("/operations/audit")
    expect(page.locator("main")).not_to_contain_text("Generated::")
    assert not errors, errors
    print("PASS queue filters, mailbox action and activity labels")
    browser.close()
