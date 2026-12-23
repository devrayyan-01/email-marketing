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
    for path in ['/campaign-tools/calendar?month=2028-02', '/campaign-tools/active',
                 '/campaign-tools/scheduled', '/leads/manage', '/leads/pipeline', '/automations',
                 '/operations', '/operations?state=held', '/operations?state=failed',
                 '/operations?state=scheduled','/operations?state=sent','/operations/health','/operations/audit',
                 '/insights', '/insights/comparison', '/insights/heatmap', '/insights/audience',
                 '/insights/mailboxes','/insights/journeys','/insights/revenue','/insights/saved']:
        visit(path)
        expect(page.locator('main')).to_be_visible()
        assert page.locator('main').inner_text().strip(), path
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
