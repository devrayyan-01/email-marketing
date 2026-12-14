"""Test uploaded images and a real queued welcome email in the isolated Agency workspace."""
import html
import re
from secrets import randbelow

from playwright.sync_api import expect, sync_playwright
from marketing_journey import frame, mailpit_message, PASSWORD_FILE

BASE = "https://localhost:19443"
NAME = "Northstar monthly performance"
HEADLINE = "Your monthly email report"
SUBJECT = "Welcome to Northstar"


def template(page):
    image = page.locator(".dashboard-metrics").screenshot()
    page.goto(BASE + "/templates")
    row = page.locator("tr").filter(has_text=NAME)
    if not row.count():
        page.locator(".wb-section-heading").get_by_role("link", name="New template").click()
        builder = frame(page)
        builder.locator('[name="name"]').fill(NAME)
        canvas = builder.frame_locator("#gjs iframe.gjs-frame")
        canvas.locator("h1").dblclick()
        page.keyboard.press("Control+a")
        page.keyboard.insert_text(HEADLINE)
        builder.locator("#tb-search").fill("Image")
        builder.locator(".gjs-block:visible").first.click()
        canvas.locator("img").first.click()
        upload = builder.locator("[data-image-upload]")
        expect(upload).to_be_visible()
        upload.set_input_files(dict(name="monthly.png", mimeType="image/png", buffer=image))
        expect(builder.locator('[data-attribute="src"]')).to_have_value(re.compile("^https://localhost:19443/"))
        builder.locator('[data-attribute="alt"]').fill("Monthly email metrics")
        builder.locator('[data-attribute="alt"]').press("Tab")
        builder.locator("[data-preview]").click()
        preview = builder.frame_locator("iframe.tb-preview")
        expect(preview.get_by_text(HEADLINE)).to_be_visible()
        expect(preview.locator("img")).to_have_js_property("complete", True)
        assert preview.locator("img").evaluate("img => img.naturalWidth > 0")
        builder.get_by_role("button", name="Save template").click()
        expect(page.locator("#wb-form-dialog")).to_be_hidden()
        page.reload()
    expect(row).to_be_visible()
    saved = row.frame_locator("iframe")
    expect(saved.get_by_text(HEADLINE)).to_be_attached()
    expect(saved.locator("img")).to_have_attribute("alt", "Monthly email metrics")
    expect(saved.locator("img")).to_have_js_property("complete", True)
    assert saved.locator("img").evaluate("img => img.naturalWidth > 0")
    print("PASS uploaded dashboard snapshot rendered in template preview and saved template")


def welcome(page, browser, owner):
    form = page.locator("tr").filter(has_text="Northstar summer signup").first
    expect(form).to_be_visible()
    if form.locator("td").nth(1).inner_text().strip() == "0":
        form.get_by_text("Add welcome step").click()
        dialog = frame(page)
        for field, value in {
            "step_number": "1", "delay_minutes": "0", "subject": SUBJECT,
            "content": '<h1>Welcome, {{first_name}}!</h1><p>Your first summer guide arrives next Friday.</p>'
                       '<p><a href="{{unsubscribe_url}}">Unsubscribe</a></p>',
        }.items():
            dialog.locator(f'[name="{field}"]').fill(value)
        dialog.get_by_role("button", name="Save step").click()
        expect(page.locator("#wb-form-dialog")).to_be_hidden()
        page.reload()
    expect(form.locator("td").nth(1)).to_have_text("1")
    url = form.get_by_role("link", name="Open signup form").get_attribute("href")
    assert url.startswith(BASE + "/join/")
    visitor = browser.new_context(ignore_https_errors=True)
    public = visitor.new_page()
    public.goto(url)
    # Use a second workspace's existing synthetic contact to verify isolated opt-out.
    member = browser.new_context(ignore_https_errors=True)
    business = member.new_page()
    business.goto(BASE + "/login")
    business.locator('[name="email"]').fill("qa-user-06@example.test")
    business.locator('[name="password"]').fill(PASSWORD_FILE.with_name("qa-password").read_text().strip())
    business.locator('button[type="submit"]').click()
    number = randbelow(9999) + 1
    lead = f"qa-lead-{number + (number % 47 == 0):06d}@example.test"
    search = BASE + "/subscribers?name=" + lead
    business.goto(search)
    business_row = business.locator("tbody tr").filter(has_text=lead)
    expect(business_row.get_by_text("Subscribed", exact=True)).to_be_visible()
    public.get_by_label("Email", exact=True).fill(lead)
    public.get_by_label("First name").fill("Mira")
    public.locator('[name="consent"]').check()
    public.get_by_role("button", name="Subscribe").click()
    expect(public.get_by_text("Check your inbox for a confirmation link.")).to_be_visible()
    message = mailpit_message(owner, BASE, lead, "confirm")
    link = re.search(re.escape(BASE) + r'/join/confirm/[A-Za-z0-9_-]+', html.unescape(message["HTML"]))
    assert link
    public.goto(link.group())
    public.get_by_role("button", name="Confirm subscription").click()
    expect(public.get_by_text("Your subscription is confirmed.")).to_be_visible()
    print("PASS public signup and confirmation")
    body = mailpit_message(owner, BASE, lead, SUBJECT)["HTML"]
    assert "Mira" in body and "Friday" in body and "Unsubscribe" in body and "{{" not in body
    print("PASS queued welcome, personalized content, unsubscribe link and local inbox delivery")
    opt_out = re.search(r'href=["\x27]([^"\x27]+)["\x27][^>]*>\s*Unsubscribe', body, re.I)
    assert opt_out and opt_out[1].startswith(BASE + "/"), "Expected a local unsubscribe URL"
    public.goto(html.unescape(opt_out[1]))
    public.get_by_role("button", name="Unsubscribe now").click()
    expect(public.get_by_text("You have been successfully removed", exact=False)).to_be_visible()
    page.goto(search)
    expect(page.locator("tbody tr").filter(has_text=lead).get_by_text("Unsubscribed", exact=True)).to_be_visible()
    business.reload()
    expect(business_row.get_by_text("Subscribed", exact=True)).to_be_visible()
    print("PASS opt-out in Agency leaves the same address subscribed in Business")


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge")
        owner = browser.new_context(ignore_https_errors=True, viewport=dict(width=1440, height=920))
        page = owner.new_page()
        page.goto(BASE + "/login")
        page.locator('[name="email"]').fill("owner@example.test")
        page.locator('[name="password"]').fill(PASSWORD_FILE.read_text().strip())
        page.locator('button[type="submit"]').click()
        expect(page.get_by_text("Agency", exact=True).first).to_be_attached()
        template(page)
        welcome(page, browser, owner)
        browser.close()
