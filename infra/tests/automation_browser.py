"""Read-only Edge test for automation editor, inbox, mailbox settings and notifications."""
import sys
sys.stdout.reconfigure(encoding="utf-8")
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
    page.wait_for_load_state("domcontentloaded")
    print("Signed in page", page.url.split("?")[0], page.title(), page.locator("main").count(),flush=True)
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
    def visit(path):
        result = page.goto(base + path)
        assert result.status == 200, (path, result.status)
        print("PASS", path, flush=True)


    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)[:100]))
    for path, title, route in [
        ("/automations", "Automation journeys", "automations.index"),
        ("/users", "People & access", "users.index"),
        ("/permissions/managers", "Automation managers", "users.managers"),
        ("/mailboxes/domains", "Sending domains", "mailboxes.domains"),
    ]:
        visit(path)
        expect(page.locator("#workspace-main table")).to_have_count(1)
        expect(page.get_by_label(title, exact=True).locator("table")).to_be_visible()
        expect(page.locator(f'[data-secondary-link="{route}"][aria-current="page"]')).to_have_count(1)
        expect(page.locator("#workspace-main .wb-grid-tools")).to_have_count(1)
        for width in [1366, 390]:
            page.set_viewport_size({"width":width, "height":844})
            if not main:
                page.screenshot(path=f".local/{route}-{width}.png")
            assert page.evaluate("document.documentElement.scrollWidth") <= width, (path, width)
            page.wait_for_function("""() => {
                const list = document.querySelector('#workspace-main .wb-list-page');
                const records = list?.querySelector('.wb-records');
                return records && records.clientWidth >= list.clientWidth - 2;
            }""", timeout=5000)
        page.set_viewport_size({"width":1366,"height":900})
    for path in ["/permissions/roles", "/users?view=invitations", "/permissions/reviews"]:
        visit(path)
    expect(page.locator("input[name=campaign_review_required][type=checkbox]")).to_be_visible()
    if not main:
        expect(page.locator("[data-people=team] input[type=search]")).to_be_visible()
        page.screenshot(path=".local/review-settings.png")
    visit("/outreach")
    expect(page.locator('[data-secondary-link="automations.index"]')).to_have_count(0)
    for path in ["/automations/templates", "/conversations", "/mailboxes", "/notifications", "/automations/new"]:
        result = page.goto(base + path)
        print(path,result.status,flush=True)
        assert result.status == 200
        if path == "/automations/new":
            expect(page.locator("#ae-flow")).to_contain_text("Wait 3 days")
            page.screenshot(path=".local/automation-review.png")
            import json
            options = json.loads(page.locator("#automation-options").text_content())
            if not main:
                campaign = str(next(c["id"] for c in options["campaigns"] if c["draft"]))
            page.set_viewport_size({"width":390,"height":844})
            print("mobile width",page.evaluate("document.documentElement.scrollWidth"))
            assert page.evaluate("document.documentElement.scrollWidth") <= 390
            page.locator("#ae-start").select_option("tag_added")
            expect(page.locator("#ae-start-tag")).to_be_visible()
            expect(page.locator("#ae-existing")).to_be_hidden()
            page.locator("#ae-start-tag").fill("Interested")
            page.locator("#ae-start").select_option("signup")
            expect(page.locator("#ae-start-tag")).to_be_hidden()
            expect(page.locator("#ae-flow")).to_contain_text("Signup confirmed")
            page.locator("#ae-start").select_option("listed")
            expect(page.locator("#ae-existing")).to_be_visible()
    page.set_viewport_size({"width":1366,"height":900})
    visit("/subscribers")
    expect(page.locator(".wb-lead-list thead")).to_contain_text("Score")
    visit("/conversations")
    if page.locator("tbody a",has_text="Open").count():
        page.locator("tbody a",has_text="Open").first.click()
        page.locator("#score-mode").select_option("0")
        expect(page.locator("#lead-score")).not_to_be_editable()
        page.locator("#score-mode").select_option("1")
        expect(page.locator("#lead-score")).to_be_editable()
        expect(page.locator("#parent-message")).to_be_visible()
    if not main:
        page.set_viewport_size({"width":1366,"height":900})
        visit("/campaigns/"+campaign+"/preview")
        page.locator(".wb-people input[type=search]").first.click(timeout=5000)
        page.locator(".wb-people [data-all]").first.click(timeout=7000)
        with page.expect_response(lambda response: "/readiness" in response.url, timeout=8000) as report:
            page.locator("[data-readiness-run]").first.click(timeout=5000)
        assert report.value.status == 200,report.value.status
        print("PASS readiness",report.value.json()['audience'],flush=True)
        expect(page.locator("[data-readiness-result]")).to_contain_text("Eligible now")
    print("Errors",errors[:6])
    assert not errors
    browser.close()
