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
    def check_tree(*expected):
        active = page.locator(".wb-secondary-link[aria-current=page]")
        expect(active).to_have_count(1)
        tree = active.evaluate("""link => {
            const path = [];
            for (let item = link.parentElement; item; item = item.parentElement.closest('li')) {
                path.unshift(item.querySelector(':scope > a').dataset.secondaryLink);
            }
            return path;
        }""")
        assert tree == list(expected), (tree, expected)
        expect(page.locator("#workspace-main .wb-table-tabs, #workspace-main .access-steps")).to_have_count(0)

    visit("/users")
    check_tree("users.index")
    page.evaluate("document.fonts.ready")
    expect(page.locator(".mail-sidebar-nav [aria-current=page]")).to_be_in_viewport(ratio=0.99)
    expect(page.locator("#workspace-main a[href*='/permissions/']")).to_have_count(0)
    page.locator(".wb-secondary-close").click()
    page.get_by_role("button", name="Show section navigation").click()
    expect(page.locator(".wb-secondary-nav")).to_be_visible()
    page.locator('[data-secondary-link="users.managers"]').click()
    check_tree("users.index", "users.managers")
    for path, title, route in [
        ("/automations", "Automation journeys", "automations.index"),
        ("/users", "People & access", "users.index"),
        ("/permissions/managers", "Automation managers", "users.managers"),
        ("/mailboxes", "Mailbox connections", "mailboxes.index"),
        ("/conversations/saved-replies", "Saved replies", "conversations.saved"),
        ("/mailboxes/domains", "Sending domains", "mailboxes.domains"),
    ]:
        visit(path)
        if path == "/mailboxes" and page.get_by_text("No mailboxes saved yet.", exact=True).count():
            expect(page.locator('main a[href$="/mailboxes/new"]')).to_be_visible()
            expect(page.locator('main a[href$="/mailboxes/domains"]')).to_be_visible()
            expect(page.locator('[data-secondary-link="mailboxes.index"][aria-current="page"]')).to_have_count(1)
            continue
        expect(page.locator("#workspace-main table")).to_have_count(1)
        expect(page.get_by_label(title, exact=True).locator("table")).to_be_visible()
        expect(page.locator(f'[data-secondary-link="{route}"][aria-current="page"]')).to_have_count(1)
        expect(page.locator("#workspace-main .wb-grid-tools")).to_have_count(1)
        for width in [1366, 390]:
            page.set_viewport_size({"width":width, "height":844})
            if width > 900:
                expect(page.locator(".mail-sidebar-nav [aria-current=page]")).to_be_in_viewport(ratio=0.99)
            if not main:
                page.screenshot(path=f".local/{route}-{width}.png")
            assert page.evaluate("document.documentElement.scrollWidth") <= width, (path, width)
            page.wait_for_function("""() => {
                const list = document.querySelector('#workspace-main .wb-list-page');
                const records = list?.querySelector('.wb-records');
                return records && records.clientWidth >= list.clientWidth - 2;
            }""", timeout=5000)
        page.set_viewport_size({"width":1366,"height":900})
    visit("/permissions/roles")
    check_tree("users.index", "users.guide")
    visit("/users?view=invitations")
    check_tree("users.index", "users.index")
    visit("/users")
    expect(page.locator('[href*="/permissions/reviews"]')).to_have_count(0)
    page.get_by_role("link",name="Approval settings").click()
    expect(page.frame_locator("#wb-form-dialog iframe").locator("input[name=campaign_review_required][type=checkbox]")).to_be_visible()
    page.locator(".wb-form-close").click()
    for path in ["/campaigns", "/editor"]:
        visit(path)
        if page.locator("[data-review-open]").count():
            page.locator("[data-review-open]").first.click()
            expect(page.locator("#campaign-reviewers")).to_be_visible()
            expect(page.locator("#campaign-reviewers form:visible, #campaign-reviewers [role=alert]:visible")).to_have_count(1)
            expect(page.locator("#campaign-reviewers [data-review-name]")).not_to_have_text("Campaign unavailable")
            page.keyboard.press("Escape")
    visit("/automations")
    runs = page.locator("tbody a", has_text="Runs")
    if runs.count():
        runs.first.click()
        check_tree("automations.index","automations.runs")
        page.locator('[data-secondary-link="automations.edit"]').click()
        check_tree("automations.index","automations.edit")
    visit("/conversations/saved-replies")
    check_tree("conversations.index","conversations.saved")
    page.get_by_role("link",name="New reply").click()
    expect(page.frame_locator("#wb-form-dialog iframe").locator("#reply-title")).to_be_visible()
    page.locator(".wb-form-close").click()
    visit("/mailboxes/new")
    check_tree("sendportal.email_services.index","mailboxes.index","mailboxes.create")
    provider = page.locator("#provider")
    host = page.locator("#imap_host")
    hint = page.locator("#provider-settings")
    for key, domain in [("hostinger","hostinger.com"), ("titan","titan.email")]:
        provider.select_option(key)
        expect(host).to_have_value("imap." + domain)
        expect(page.locator("#imap_port")).to_have_value("993")
        expect(hint).to_contain_text("smtp." + domain)
        expect(hint).to_contain_text("465")
    for key, smtp, imap in [
        ("gmail","smtp.gmail.com","imap.gmail.com"), ("microsoft","smtp.office365.com","outlook.office365.com"),
        ("ses","regional",""), ("sendgrid","smtp.sendgrid.net",""), ("mailgun","smtp.mailgun.org",""),
        ("brevo","smtp-relay.brevo.com",""), ("postmark","smtp-broadcasts.postmarkapp.com","")
    ]:
        provider.select_option(key)
        expect(host).to_have_value(imap)
        expect(hint).to_contain_text(smtp)
        expect(hint).to_contain_text("587")
    provider.select_option("custom")
    expect(host).to_have_value("")
    expect(hint).to_be_hidden()
    host.fill("imap.custom.test")
    provider.select_option("hostinger")
    expect(host).to_have_value("imap.custom.test")
    page.set_viewport_size({"width":390,"height":844})
    page.locator(".wb-mobile-toggle").click()
    page.locator('[data-secondary-link="mailboxes.domains"]').click()
    check_tree("sendportal.email_services.index","mailboxes.index","mailboxes.domains")
    page.set_viewport_size({"width":1366,"height":900})
    visit("/campaigns?q=sidebar-check&days=7")
    expect(page.locator("main [data-campaign-tab]")).to_have_count(7)
    page.evaluate("window.initialShell = document.querySelector('.mail-sidebar')")
    for tab in ["sent", "draft", "scheduled", "active", "archived", "cancelled", "all"]:
        page.locator(f'[data-campaign-tab="{tab}"]:visible').first.click()
        expect(page.locator(".campaign-workbench")).to_have_attribute("data-tab",tab,timeout=15000)
        expect(page.locator(f'main [data-campaign-tab="{tab}"]')).to_have_attribute("aria-current","page")
        expect(page.locator("#campaign-search")).to_have_value("sidebar-check")
        expect(page.locator("#campaign-days-filter")).to_have_value("7")
        assert page.evaluate("window.initialShell === document.querySelector('.mail-sidebar')")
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
        check_tree("conversations.index","conversations.show")
        page.locator('[data-secondary-link="conversations.details"]').click()
        check_tree("conversations.index","conversations.show","conversations.details")
        page.locator("#score-mode").select_option("0")
        expect(page.locator("#lead-score")).not_to_be_editable()
        page.locator("#score-mode").select_option("1")
        expect(page.locator("#lead-score")).to_be_editable()
        page.locator('[data-secondary-link="conversations.compose"]').click()
        check_tree("conversations.index","conversations.show","conversations.compose")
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
