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
    assert len(targets) == 18 and '/reports/performance' in targets and len(targets) == len(set(targets)), targets
    assert "/browse/campaigns/report" in targets and "/browse/campaigns/sent-emails" not in targets and "/insights/saved" in targets
    for path in targets:
        visit(path)
        check_reports()
        assert page.locator("main").inner_text().strip(), path
        if path == "/browse/campaigns/report" and "/report" in page.url:
            expect(page.locator("main .campaign-report-metric")).to_have_count(12)
            expect(page.locator(".wb-secondary-link[href*='/report/']")).to_have_count(0)
        if path == "/browse/journeys/results" and "/automations/" in page.url:
            expect(page.locator("[data-record-picker]")).to_be_visible()
            response = page.request.get(base+path,headers={"Accept":"application/json"})
            assert response.ok and response.json()["items"]
    visit("/campaigns/sent")
    expect(page.locator(".wb-nav-link[aria-current=page]")).to_have_attribute("aria-label","Campaigns")
    expect(page.locator('.wb-secondary-nav a[href*="/report"]')).to_have_count(0)
    visit('/messages?search=example')
    page.get_by_role('navigation',name='Message view').get_by_text('Drafts').click()
    expect(page.locator('[aria-label="Message view"] [aria-current]')).to_have_text('Drafts')
    assert 'search=example' in page.url
    visit('/leads/manage?stage=new&search=example')
    page.get_by_role('navigation',name='Lead view').get_by_text('Board').click()
    expect(page.locator('#lead-pipeline')).to_be_visible()
    assert 'stage=new' in page.url and 'search=example' in page.url
    page.get_by_role('navigation',name='Lead view').get_by_text('List').click()
    expect(page.locator('[aria-label="Lead view"] [aria-current]')).to_have_text('List')
    assert 'stage=new' in page.url and 'search=example' in page.url
    visit('/campaigns?tab=sent')
    page.get_by_role('navigation',name='Campaign view').get_by_text('Calendar').click()
    expect(page.locator('.campaign-month')).to_be_visible()
    page.get_by_role('navigation',name='Campaign view').get_by_text('List').click()
    expect(page.locator('[data-campaigns]')).to_have_attribute('data-tab','sent')
    page.get_by_role('link',name='New folder').click()
    expect(page.frame_locator('#wb-form-dialog iframe').locator('input[placeholder="Product launches"]')).to_be_visible()
    page.keyboard.press('Escape')
    expect(page.locator('#wb-form-dialog')).to_be_hidden()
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
