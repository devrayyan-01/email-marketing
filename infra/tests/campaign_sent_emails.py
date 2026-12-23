"""Read-only checks for campaign-scoped sent email history and previews."""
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
    page.set_viewport_size({"width":1500,"height":940})
    visit("/browse/campaigns/report")
    report = page.url
    picker = page.locator("main .wb-record-picker strong")
    campaign = picker.inner_text()
    tab = page.locator('main a[href$="/sent-emails"]').first
    assert tab.count(), "Missing Sent emails in campaign report"
    tab.click()
    expect(picker).to_have_text(campaign)
    rows = page.locator("main tr[data-sent-message]")
    expect(rows.first).to_be_visible(timeout=10000)
    sent_url = page.url
    assert sent_url.endswith("/sent-emails") and sent_url.startswith(report.rstrip("/") + "/")
    ids = rows.evaluate_all("rr=>rr.map(r=>r.dataset.sentMessage)")
    assert len(ids)==len(set(ids)) and len(ids)<=100
    recipient = rows.first.locator("td").first.inner_text()
    subject = rows.first.locator("td").nth(1).inner_text()
    rows.first.locator("td").nth(2).click()
    dialog = page.locator("#wb-form-dialog")
    expect(dialog).to_be_visible()
    detail = dialog.frame_locator("iframe").first
    expect(detail.locator("main")).to_contain_text(campaign)
    expect(detail.locator("main")).to_contain_text(recipient)
    expect(detail.locator("main")).to_contain_text(subject)
    expect(detail.locator("iframe[title='Message body']")).to_be_visible()
    dialog.locator(".wb-form-back").click()
    expect(dialog).to_be_hidden()
    assert page.url == sent_url
    print("PASS",len(ids),"rows, campaign, recipient, message preview and Back",flush=True)
    page.locator('main a[href$="/recipients"]').first.click()
    expect(page.locator('main tbody')).to_contain_text(recipient)
    assert not errors,errors
    print("PASS recipient report retained",flush=True)
    visit("/campaigns/sent")
    sent_campaign = page.locator('main .campaign-name-link[href$="/sent-emails"]').first
    expect(sent_campaign).to_be_visible()
    name = sent_campaign.inner_text()
    sent_campaign.click()
    expect(picker).to_have_text(name)
    expect(page.locator('table[aria-label="Sent emails"]')).to_be_visible()
    print("PASS campaign name opens its sent emails",flush=True)

    def message_ids(campaign_id, number=1):
        visit(f"/campaigns/{campaign_id}/report/sent-emails?page={number}")
        return set(rows.evaluate_all("rr=>rr.map(r=>r.dataset.sentMessage)"))

    if main:
        # The local Business fixture has one sent and one unsent message in campaign 5.
        assert len(message_ids(5)) == 1
        assert page.request.get(base + "/campaigns/4/report/sent-emails").status == 404
        print("PASS unsent message excluded and other workspace inaccessible",flush=True)
    else:
        # The QA volume fixture contains 1,501 sent messages in each campaign.
        first = message_ids(42)
        second = message_ids(42, 2)
        last = message_ids(42, 16)
        other = message_ids(41)
        assert len(first) == len(second) == len(other) == 100
        assert len(last) == 1 and len(first | second | last | other) == 301
        print("PASS separate campaigns and 100-row paging through the final send",flush=True)
    assert not errors, errors
    browser.close()
