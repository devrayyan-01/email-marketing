"""Read-only QA browser checks for campaign management and report tabs."""
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright, expect

sys.stdout.reconfigure(encoding="utf-8")
BASE = "https://localhost:19443"

with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
    page.goto(BASE + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)

    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)[:160]))

    def visit(path):
        response = page.goto(BASE + path)
        assert response and response.status == 200, (path, response.status if response else None)
        expect(page.locator("main")).to_be_visible()
        print("PASS", path, flush=True)

    for section in ("scheduled", "active", "archived", "folders", "calendar"):
        visit("/campaign-tools/" + section)
        expect(page.locator('main table[aria-label]').first).to_be_visible()
    visit('/campaign-tools/calendar?month=2028-02')
    dates = page.get_by_role('navigation',name='Campaign dates').locator('a')
    expect(dates).to_have_count(29)
    dates.last.click()
    assert 'day=2028-02-29' in page.locator('.campaign-month [aria-current=date]').get_attribute('href')
    page.get_by_role('link',name='Next month').click()
    expect(dates).to_have_count(31)

    campaign_id = 42  # QA fixture with sent messages.
    for section in ("versions", "notes", "testing", "resend"):
        visit(f"/campaign-tools/{campaign_id}/{section}")
    expect(page.locator("iframe")).to_have_count(0)
    visit(f"/campaign-tools/{campaign_id}/testing")
    lead = page.locator("#test-lead option").first.get_attribute("value")
    assert lead, "No eligible lead for personalization preview"
    visit(f"/campaign-tools/{campaign_id}/preview?lead={lead}")
    frame = page.locator("#preview-frame")
    expect(frame).to_be_visible()
    assert frame.get_attribute("sandbox") == "", "Preview iframe must be sandboxed"
    preview = page.frame_locator("#preview-frame")
    expect(preview.locator("body")).not_to_be_empty()
    links = preview.locator("a[href]").count()
    images = preview.locator("img").count()
    print("PASS preview content:", links, "links,", images, "images", flush=True)
    page.locator("#preview-width").select_option("390px")
    assert frame.evaluate("el => el.getBoundingClientRect().width") <= 391
    print("PASS sandboxed mobile personalization preview", flush=True)

    report = f"/campaigns/{campaign_id}/report"
    visit(report)
    expect(page.locator('table[aria-label="Campaign recipients"]')).to_be_visible()
    expect(page.locator('.campaign-report-metric')).to_have_count(12)
    for metric in ('opened', 'clicked', 'signedup', 'complained', 'bounced', 'unsubscribed', 'replied', 'converted', 'failed'):
        visit(report + '?metric=' + metric)
        expect(page.locator('.campaign-report-metric.is-active')).to_have_count(1)
        expect(page.locator('table[aria-label="Campaign recipients"]')).to_be_visible()
        selected_count = page.locator('.campaign-report-metric.is-active strong').inner_text().replace(',', '')
        table_count = page.locator('.campaign-report-list-heading p').inner_text().split()[0].replace(',', '')
        assert selected_count == table_count, (metric, selected_count, table_count)
    for section in ("replies", "conversions", "failed"):
        visit(report + "/" + section)
        assert 'metric=' in page.url
        expect(page.locator('table[aria-label="Campaign recipients"]')).to_be_visible()
    for section in ("timeline", "activity"):
        visit(report + "/" + section)
        expect(page.locator('table[aria-label]')).to_be_visible()
        expect(page.locator('main a[href$="/report"]').first).to_be_visible()
    visit(report + "/sent-emails")
    assert 'metric=sent' in page.url
    expect(page.locator('table[aria-label="Campaign recipients"]')).to_be_visible()
    export = page.request.get(BASE + f"/campaign-tools/{campaign_id}/export")
    assert export.status == 200 and "text/csv" in export.headers.get("content-type", "")
    assert b"campaign_id,campaign_name" in export.body()[:300]
    print("PASS complete campaign CSV download", flush=True)

    page.set_viewport_size({"width": 390, "height": 844})
    for path in ("/campaign-tools/calendar", "/campaign-tools/folders", f"/campaign-tools/{campaign_id}/testing", report + "/failed"):
        visit(path)
        assert page.evaluate("document.documentElement.scrollWidth") <= 410, (path, "mobile overflow")
    assert not errors, errors
    print("PASS QA campaign tools, reports, mobile layout; GET only, no mail sent", flush=True)
    browser.close()
