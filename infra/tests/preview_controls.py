"""Run once on a disposable preview seeded by control_fixture.php. No outgoing mail."""
import sys
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


BASE = "https://localhost:19448"


def check_journey(page):
    page.goto(BASE + "/automations/1/runs")
    table = page.get_by_label("Automation runs", exact=True)
    waiting = table.locator("tbody tr").filter(has_text="waiting@example.test")
    customer = table.locator("tbody tr").filter(has_text="customer@example.test")
    expect(customer).to_contain_text("Goal reached")
    expect(waiting).to_contain_text("Waiting")
    due = waiting.locator("td").nth(1).inner_text()
    assert "UTC" in due
    for action, detail in [("Pause", "Paused manually"), ("Resume", "Resumed manually"),
                           ("Remove", "Removed manually")]:
        waiting.get_by_role("button", name=action, exact=True).click()
        expect(waiting).to_contain_text(detail)
        if action != "Remove":
            expect(waiting.locator("td").nth(1)).to_have_text(due)
    expect(waiting).to_contain_text("Stopped")
    expect(customer).to_contain_text("Goal reached")
    waiting.get_by_role("link", name="History").click()
    history = page.get_by_label("Journey execution history")
    for action in ["Pause", "Resume", "Stop"]:
        expect(history.get_by_text(action, exact=True)).to_have_count(1)
    print("PASS goal exit, pause, resume with deadline, removal and history", flush=True)


def check_campaigns(page):
    page.goto(BASE + "/campaigns")
    panel = page.locator(".campaign-list-scroll")
    rows = panel.locator("tbody tr[data-campaign-id]")
    expect(rows).to_have_count(100)
    target = rows.nth(98)
    expect(target.locator(".campaign-name-link")).to_have_text("Test draft 005")
    target.scroll_into_view_if_needed()
    with page.expect_navigation():
        target.locator("select[name=folder_id]").select_option(label="Autumn")
    other = page.context.new_page()
    other.goto(BASE + "/campaigns")
    other_target = other.locator("tbody tr[data-campaign-id]").nth(98)
    other_target.scroll_into_view_if_needed()
    target.scroll_into_view_if_needed()
    expect(target.locator("select[name=workflow_status_id]")).to_have_value("")
    with other.expect_navigation():
        other_target.locator("select[name=workflow_status_id]").select_option(label="Ready")
    other.close()
    page.bring_to_front()
    expect(target.locator("select[name=workflow_status_id] option:checked")).to_have_text("Ready", timeout=30000)
    print("PASS status changed in a second tab reached the original list", flush=True)
    page.reload()
    target.scroll_into_view_if_needed()
    expect(target.locator("select[name=folder_id] option:checked")).to_have_text("Autumn")
    expect(target.locator("select[name=workflow_status_id] option:checked")).to_have_text("Ready")
    changed = rows.evaluate_all("""rows => rows.filter(row =>
        [...row.querySelectorAll('select[data-auto-status], [data-campaign-select]')]
            .some(field => field.value || field.dataset.value)
        ).map(row => row.dataset.campaignId)""")
    assert changed == [target.get_attribute("data-campaign-id")], changed
    print("PASS only row 99 changed folder and status", flush=True)

    dialog = page.locator("#campaign-reviewers")
    target.locator("[data-review-open]").click()
    expect(dialog.locator("[data-review-name]")).to_have_text("Test draft 005")
    dialog.get_by_label("Find teammates").fill("reviewer@example.test")
    dialog.get_by_role("checkbox").check()
    dialog.get_by_role("button", name="Done", exact=True).click()
    dialog.get_by_role("button", name="Save reviewers").click()
    expect(dialog).not_to_be_visible()
    page.reload()
    target.locator("[data-review-open]").click()
    expect(dialog.locator(".wb-people-summary")).to_contain_text("Test reviewer")
    dialog.get_by_label("Close reviewers").click()
    target.get_by_role("button", name="Actions for Test draft 005", exact=True).press("Enter")
    expect(page.get_by_role("link", name="Version history", exact=True)).to_be_visible()
    page.keyboard.press("Escape")
    page.goto(BASE + "/campaigns?page=2")
    expect(rows).to_have_count(3)
    print("PASS persisted reviewer, keyboard menu and short last page", flush=True)


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge")
        context = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
        page = context.new_page()
        page.set_default_timeout(12000)
        errors = []
        page.on("pageerror", lambda error: errors.append(str(error)))
        page.goto(BASE + "/login")
        page.locator("[name=email]").fill("owner@example.test")
        page.locator("[name=password]").fill(Path(sys.argv[1]).read_text().strip())
        page.locator("button[type=submit]").click()
        expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
        check_journey(page)
        check_campaigns(page)
        assert not errors, errors
        browser.close()
