"""Verify live list hydration and post-save refreshes in the local QA workspace."""
from pathlib import Path
from playwright.sync_api import expect, sync_playwright

base = 'https://localhost:19443'
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel='msedge')
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + '/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(Path('.local/qa-owner-password').read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator('main')).to_have_attribute('data-live-workspace', '1')
    page.add_init_script("""window.patches = 0;
        document.addEventListener('workspace:prepare-snapshot', () => window.patches++);""")
    snapshots = []
    page.on('response', lambda r: snapshots.append(r.status)
            if 'x-workspace-snapshot' in r.request.headers else None)
    for path in ['/subscribers', '/audience', '/templates', '/outreach']:
        snapshots.clear()
        page.goto(base + path)
        main = page.locator('main')
        expect(main).to_have_attribute('data-live-state', 'live', timeout=20000)
        assert int(main.get_attribute('data-live-revision')) >= 0
        assert page.evaluate('window.patches') == 0, path
        assert snapshots == ([200] if path == '/outreach' else [204]), (path, snapshots)
        page.evaluate("document.dispatchEvent(new Event('workspace:form-saved'))")
        page.wait_for_function('window.patches === 1', timeout=20000)
        assert snapshots[-1] == 200
        if path == '/subscribers':
            last = page.locator('.wb-lead-list tbody tr').last
            address = last.locator('a').first.inner_text().strip()
            search = page.locator('.wb-grid-search input')
            search.fill(address)
            expect(last.locator('select')).to_be_visible()
            assert address in last.locator('select').get_attribute('aria-label')
            search.fill('')
        print(path, 'unchanged first connection skipped, explicit refresh applied')
    browser.close()
