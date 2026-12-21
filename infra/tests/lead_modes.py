"""Read-only Edge test for custom lead tags, audience filters and delivery controls."""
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
    page.wait_for_load_state("domcontentloaded")
    print("Signed in page", page.url.split("?")[0], page.title(), page.locator("main").count(),flush=True)
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
    def visit(path):
        result = page.goto(base + path)
        assert result.status == 200, (path, result.status)
        print("PASS", path, flush=True)

    visit("/subscribers/import")
    def check_tags():
        expect(page.locator("select[name=qualification], select[name=contact_type]")).to_have_count(0)
        field = page.locator("[data-tag-editor] input[type=text]").first
        value = page.locator("[data-tag-editor] input[name=labels]").first
        expect(value).to_have_value("Qualified, Cold outreach")
        expect(page.locator("#wb-tag-options option[value=Unqualified]")).to_have_count(1)
        field.fill("Unqualified")
        field.press("Enter")
        expect(value).to_have_value("Cold outreach, Unqualified")
        field.fill("Retail")
        field.press("Enter")
        expect(value).to_have_value("Cold outreach, Unqualified, Retail")
        page.get_by_role("button", name="Remove tag Retail").first.click()
        expect(value).to_have_value("Cold outreach, Unqualified")
    check_tags()
    visit("/subscribers/create")
    check_tags()
    visit("/subscribers?filter_tags%5B%5D=Qualified")
    expect(page.locator("main table").first).to_be_visible()
    expect(page.locator("main .wb-lead-list select[name=status_id]")).to_have_count(0)
    expect(page.locator(".wb-lead-list th", has_text="Lead status")).to_have_count(0)
    expect(page.locator('input[name="filter_tags[]"][value="Qualified"]').first).to_be_checked()
    if not main:
        expect(page.locator(".wb-lead-list tbody tr").first).to_contain_text("Qualified")
        edit = page.locator(".wb-lead-list tbody tr a[href$='/edit']").first.get_attribute("href")
        visit(edit.removeprefix(base))
        expect(page.locator("[data-tag-editor] button[aria-label='Remove tag Qualified']").first).to_be_visible()
    for kind in ("subscribed","prospect","unsubscribed"):
        visit("/subscribers?status=" + kind)
        expect(page.locator("main table").first).to_be_visible()
    for path in ("/tags","/audience?view=lists"):
        visit(path)
        expect(page.locator("#list-create [name=labels]")).to_have_count(1)
        expect(page.locator("#list-purpose")).to_have_count(0)
        page.locator("a[href='#list-create']").first.click()
        picker = page.frame_locator("#wb-form-dialog iframe").locator("[data-people=leads]").first
        expect(page.frame_locator("#wb-form-dialog iframe").locator("#wb-tag-options option[value=Qualified]")).to_have_count(1)
        picker.locator(".wb-recipient-filters summary").click()
        picker.locator('[name="filter_tags[]"][value="Qualified"]').check()
        if not main:
            expect(picker.locator("[data-all]")).to_be_visible()
            picker.locator("[data-all]").click()
            picker.locator(".wb-people-options input").first.uncheck()
            expect(picker.locator('[name="except_ids[]"]')).to_have_count(1)
        picker.locator("[name=tag_mode]").select_option("all")
        expect(picker.locator('[name="all_matches"]')).to_have_count(0)
    if not main:
        visit("/campaigns/83/preview")
        picker = page.locator("[data-people=campaign]")
        if not picker.locator(".wb-recipient-filters").evaluate("el=>el.open"):
            picker.locator(".wb-recipient-filters summary").click()
        picker.locator('[name="filter_tags[]"][value="Qualified"]').check()
        expect(picker.locator(".wb-people-options")).not_to_contain_text("Searching")
        expect(picker.locator(".wb-people-options")).not_to_contain_text("Could not load")
        expect(picker.locator("[data-all]")).to_be_visible(timeout=15000)
        picker.locator("[data-all]").click()
        expect(picker.locator("[name=all_matches]")).to_have_value("1")
    visit("/email-services")
    expect(page.locator("main")).to_contain_text("External sending off")
    expect(page.locator("form[action$='/delivery-mode']")).to_have_count(0)
    browser.close()
