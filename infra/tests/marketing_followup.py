"""Create a paused QA example, test real scheduler delivery, then pause it again.

Only for the isolated Business fixture with the local Mailpit SMTP service.
No changes to the lead's subscription or other sequences.
"""
import re
import time
from uuid import uuid4

from playwright.sync_api import expect, sync_playwright
from marketing_journey import PASSWORD_FILE, frame, mailpit_message

BASE = "https://localhost:19443"
ADDRESS = "qa-lead-000002@example.test"


def change_status(page, status, value):
    action = status.evaluate("s => s.form.action")
    with page.expect_response(lambda r: r.request.method == "POST" and r.url == action) as saved:
        status.select_option(value)
    assert saved.value.status in (302, 303)
    page.wait_for_load_state()
    expect(status).to_have_value(value)


def wait_until_complete(page, url):
    # The scheduler marks enrollment complete on the tick after the final send.
    deadline = time.monotonic() + 100
    while time.monotonic() < deadline:
        page.goto(url + "?view=recipients")
        recipient = page.locator("main table tbody tr").filter(has_text=ADDRESS)
        if recipient.get_by_text("Complete", exact=True).count():
            print("PASS recipient completed", flush=True)
            return
        time.sleep(5)
    raise AssertionError("Enrollment still pending after the final send")


def run_sequence(page):
    suffix = uuid4().hex[:8]
    name = f"QA onboarding {suffix}"
    messages = [(f"Welcome {suffix}", "Welcome to your workspace."),
                (f"Next steps {suffix}", "How was your first visit?")]
    page.goto(BASE + "/outreach")
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    page.get_by_role("link", name="Create sequence", exact=True).click()
    dialog = frame(page)
    dialog.get_by_label("Sequence name").fill(name)
    dialog.get_by_role("button", name="Create sequence", exact=True).click()
    expect(page).to_have_url(re.compile(r"^https://localhost:19443/outreach/sequences/\d+$"), timeout=30000)
    url = page.url
    print(name, url, flush=True)
    status = page.get_by_label(f"Status of {name}", exact=True)
    expect(status).to_have_value("paused")
    expect(status.locator("option[value=active]")).to_be_disabled()
    for subject, body in messages:
        page.get_by_role("link", name="Add step", exact=True).click()
        dialog = frame(page)
        dialog.locator("select[name=email_service_id]").select_option(label="Local preview")
        for field, text in dict(subject=subject, body=body, from_name="QA onboarding",
                                from_email="preview@example.test", delay_hours="0").items():
            dialog.locator(f"[name={field}]").fill(text)
        dialog.get_by_role("button", name="Save step").click()
        expect(page.locator("#wb-form-dialog")).to_be_hidden()
        expect(page.locator("[data-sequence-steps]")).to_contain_text(subject)
    page.locator('.wb-secondary-nav:visible, .wb-table-tabs:visible').get_by_role(
        "link", name="Recipients", exact=True).first.click()
    page.get_by_role("link", name="Add recipients", exact=True).click()
    dialog = frame(page)
    picker = dialog.locator("[data-people=outreach]")
    picker.locator("input[type=search]").fill(ADDRESS)
    expect(picker.locator(".wb-people-options label")).to_have_count(1)
    picker.locator(".wb-people-options label").click()
    expect(picker.locator("input[type=search]")).to_have_value(ADDRESS)
    expect(picker.locator('[name="lead_ids[]"]')).to_have_count(1)
    picker.locator("[data-close]").click()
    dialog.get_by_role("button", name="Enroll recipients").click()
    expect(page.locator("#wb-form-dialog")).to_be_hidden()
    rows = page.locator("main table tbody tr")
    expect(rows).to_have_count(1)
    expect(rows).to_contain_text([ADDRESS])
    expect(rows).to_contain_text([messages[0][0]])
    print("PASS two steps and one recipient while paused", flush=True)
    try:
        change_status(page, status, "active")
        for subject, body in messages:
            preview = mailpit_message(page.context, BASE, ADDRESS, subject, timeout=100)
            assert body in preview["HTML"] and "Unsubscribe" in preview["HTML"]
            assert [item["Address"] for item in preview["To"]] == [ADDRESS]
            print("PASS local SMTP", subject, flush=True)
        wait_until_complete(page, url)
        page.goto(url + "?view=performance")
        expect(rows).to_have_count(2)
        for row in rows.all():
            expect(row.locator("td").nth(1)).to_have_text("1")
        print("PASS both step counts", flush=True)
    finally:
        page.goto(url)
        if status.input_value() == "active":
            change_status(page, status, "paused")
        page.goto(url)
        expect(status).to_have_value("paused")
        print("PASS saved sequence paused", flush=True)


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge")
        page = browser.new_page(ignore_https_errors=True)
        page.set_default_timeout(20000)
        expect.set_options(timeout=15000)
        page.goto(BASE + "/login")
        page.locator("[name=email]").fill("owner@example.test")
        page.locator("[name=password]").fill(PASSWORD_FILE.read_text().strip())
        page.locator("button[type=submit]").click()
        expect(page.locator("main")).to_be_visible()
        run_sequence(page)
        browser.close()
