"""QA-only Edge test for automation editor, inbox, mailbox settings and notifications."""
import sys
sys.stdout.reconfigure(encoding="utf-8")
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
main = False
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

    import uuid
    key = "QA - Follow-up " + uuid.uuid4().hex[:6]
    page.set_default_timeout(6000)
    visit("/automations/new")
    page.locator("#ae-start").select_option("clicked")
    page.locator("#automation-editor input[name=name]").fill(key)
    page.locator("#ae-list").select_option(index=1)
    for n in range(3):
        page.locator(".ae-node-send").nth(n).click()
        page.locator("#ae-inspector-fields select[name=campaign_id]").select_option(index=1)
        page.locator("#ae-step-dialog [value=apply]").click()
    page.locator(".ae-node-add_tag").first.click()
    page.locator("#ae-inspector-fields input[name=tag_id]").fill("Customer")
    page.locator("#ae-step-dialog [value=apply]").click()
    page.locator(".ae-add").first.click()
    page.locator(".ae-picker button",has_text="Approval").click()
    page.locator("#ae-step-dialog [value=apply]").click()
    assert page.locator(".ae-node-approval").count() == 1
    page.locator("#ae-save-template").click()
    expect(page.locator("main")).to_contain_text(key)
    assert page.url.endswith("/automations/templates"),page.url
    print("PASS saved reusable branch template",flush=True)
    page.locator("tbody tr").filter(has_text=key).first.locator("a").first.click()
    expect(page.locator(".ae-node-approval")).to_have_count(1)
    expect(page.locator("#ae-start")).to_have_value("clicked")
    page.locator("#ae-list").select_option(index=1)
    page.locator("#automation-editor input[name=name]").fill(key)
    page.locator("#automation-editor button[type=submit]").first.click()
    expect(page.locator("main")).to_contain_text(key)
    assert page.url.endswith("/automations"),page.url
    row=page.locator("tbody tr").filter(has_text=key).first
    row.locator("a",has_text="Runs").click()
    expect(page.locator("main")).to_contain_text(key)
    print("PASS saved inactive automation and opened runs",flush=True)
    visit("/conversations")
    if page.locator("a",has_text="Open").count():
        page.locator("a",has_text="Open").first.click()
        page.locator('[data-secondary-link="conversations.details"]').click()
        expect(page.locator("main")).to_contain_text("Pipeline stage")
        print("PASS conversation details",flush=True)
    visit("/campaigns")
    if page.locator("a[href*=preview]").count():
        page.locator("a[href*=preview]").first.click()
        with page.expect_response(lambda response: "/readiness" in response.url) as report:
            page.locator("[data-readiness-run]").first.click()
        print("Readiness empty selection",report.value.status,flush=True)
        assert report.value.status in [200,422]
    print("Errors",errors)
    assert not errors
    browser.close()
