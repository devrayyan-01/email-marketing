"""Read-only checks for operations, dashboards and reports."""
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
    visit("/reports")
    def check_reports():
        expect(page.locator(".wb-nav-link[aria-current=page]")).to_have_count(1)
        expect(page.locator(".wb-nav-link[aria-current=page]")).to_have_attribute("aria-label","Reports")
        expect(page.locator('[data-secondary-section="reports"] .wb-secondary-link[aria-current=page]')).to_have_count(1)

    check_reports()
    expect(page.locator("main input[type=search]")).to_be_visible()
    expect(page.locator(".wb-secondary-nav details[open]")).to_have_count(0)
    directory = page.locator("main [data-report-link]")
    targets = directory.evaluate_all("links => links.map(link => link.pathname + link.search)")
    assert len(targets) >= 26 and len(targets) == len(set(targets)), targets
    assert "/browse/campaigns/sent-emails" in targets and "/insights/saved" in targets
    for path in targets:
        visit(path)
        check_reports()
        assert page.locator("main").inner_text().strip(), path
        if path == "/browse/campaigns/sent-emails" and "/report/" in page.url:
            recipients = page.locator('.wb-secondary-link[data-secondary-link="sendportal.campaigns.reports.recipients"]')
            assert recipients.get_attribute("href").split("/report/")[0] == page.url.split("/report/")[0]
        if path == "/browse/journeys/results" and "/automations/" in page.url:
            expect(page.locator("[data-record-picker]")).to_be_visible()
            response = page.request.get(base+path,headers={"Accept":"application/json"})
            assert response.ok and response.json()["items"]
    visit("/campaigns/sent")
    expect(page.locator(".wb-nav-link[aria-current=page]")).to_have_attribute("aria-label","Campaigns")
    expect(page.locator('.wb-secondary-nav a[href*="/report"]')).to_have_count(0)
    for path in ['/reports', '/campaign-tools/calendar?month=2028-02', '/campaign-tools/active',
                 '/campaign-tools/scheduled', '/leads/manage', '/leads/pipeline', '/automations',
                 '/operations', '/operations?state=held', '/operations?state=failed',
                 '/operations?state=scheduled','/operations?state=sent','/operations/health','/operations/audit',
                 '/insights', '/insights/comparison', '/insights/heatmap', '/insights/audience',
                 '/insights/mailboxes','/insights/journeys','/insights/revenue','/insights/saved']:
        visit(path)
        expect(page.locator('main')).to_be_visible()
        assert page.locator('main').inner_text().strip(), path
        if path == '/reports':
            assert page.locator('table.wb-report-directory').evaluate('el => el.getBoundingClientRect().right < innerWidth')
        if path.startswith('/campaign-tools/calendar'):
            expect(page.locator('.campaign-month a')).to_have_count(29)
        if path == '/operations':
            expect(page.get_by_role('button',name='Stop workspace sending')).to_be_visible()
        page.set_viewport_size({'width':390,'height':820})
        page.wait_for_timeout(250)
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+2'),path
        page.set_viewport_size({'width':1500,'height':940})
    assert not errors, errors
    browser.close()
