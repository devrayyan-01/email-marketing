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
    page.locator('.campaign-report-metric').filter(has_text='Sent').first.click()
    expect(picker).to_have_text(campaign)
    rows = page.locator("main tr[data-report-message]")
    expect(rows.first).to_be_visible(timeout=10000)
    sent_url = page.url
    assert "metric=sent" in sent_url and sent_url.startswith(report.rstrip("/"))
    ids = rows.evaluate_all("rr=>rr.map(r=>r.dataset.reportMessage)")
    assert len(ids)==len(set(ids)) and len(ids)<=100
    recipient = rows.first.locator("td").first.inner_text()
    subject = rows.first.locator("td").nth(1).inner_text()
    rows.first.locator('[data-report-open]').click()
    panel = page.locator('[data-report-panel]')
    expect(panel).to_be_visible()
    expect(panel.locator('[data-report-history]')).to_contain_text('Sent')
    expect(panel.locator('[data-report-email]')).to_have_text(recipient)
    expect(panel.locator('[data-report-subject]')).to_have_text(subject)
    detail = panel.frame_locator("iframe").first
    expect(detail.locator("body")).not_to_be_empty()
    assert panel.locator('iframe').get_attribute('sandbox') == ''
    assert detail.locator('main').count() == 0, 'Email preview should not contain another app shell'
    panel.locator('[data-report-close]').click()
    expect(panel).to_be_hidden()
    assert page.url == sent_url
    print("PASS",len(ids),"rows, campaign, recipient, message preview and Back",flush=True)
    page.locator('.campaign-report-metric').filter(has_text='All recipients').click()
    expect(page.locator('main tbody')).to_contain_text(recipient)
    assert not errors,errors
    print("PASS recipient report retained",flush=True)
    visit("/campaigns/sent")
    sent_campaign = page.locator('main .campaign-name-link').first
    expect(sent_campaign).to_be_visible()
    name = sent_campaign.inner_text()
    sent_campaign.click()
    expect(page.get_by_role("heading",name="Campaign details",exact=True)).to_be_visible()
    expect(page.locator('#campaign-status-name')).to_have_text(name)
    page.get_by_role("link", name="View report", exact=True).click()
    expect(picker).to_have_text(name)
    expect(page.locator('table[aria-label="Campaign recipients"]')).to_be_visible()
    print("PASS campaign details open the matching report",flush=True)

    def message_ids(campaign_id, number=1):
        visit(f"/campaigns/{campaign_id}/report?metric=sent&page={number}")
        return set(rows.evaluate_all("rr=>rr.map(r=>r.dataset.reportMessage)"))

    if main:
        # The local Business fixture has one sent and one unsent message in campaign 5.
        assert len(message_ids(5)) == 1
        assert page.request.get(base + "/campaigns/4/report?metric=sent").status == 404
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
