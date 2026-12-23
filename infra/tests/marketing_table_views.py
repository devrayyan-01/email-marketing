from pathlib import Path
import sys
sys.stdout.reconfigure(encoding="utf-8")
from playwright.sync_api import sync_playwright,expect
base='https://localhost:19443'
with sync_playwright() as pw:
    browser=pw.chromium.launch(channel='msedge')
    context=browser.new_context(ignore_https_errors=True,viewport=dict(width=1440,height=950))
    page=context.new_page()
    page.goto(base+'/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(Path('.local/qa-owner-password').read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator('main')).to_be_visible()
    page.set_viewport_size(dict(width=1536,height=700))
    errors = []
    page.on('pageerror',lambda e: errors.append(str(e)))
    def single():
        expect(page.locator("main table:visible")).to_have_count(1)
        expect(page.locator("main .wb-table-tabs")).to_have_count(0)
        expect(page.locator(".wb-secondary-nav a[aria-current]")).to_have_count(1)
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
    for section in ['audience','outreach','outreach/browse/details','templates','users','workspaces']:
        response = page.goto(base+'/'+section, timeout=60000)
        print(section,response.status,flush=True)
        assert response.ok
        single()
        if section == 'audience':
            page.locator('.wb-secondary-close').click()
            page.locator('.wb-section-open').click()
            page.locator('.wb-secondary-nav a[href*="view=lists"]').click()
            single()
            page.get_by_role('link', name='Create list', exact=True).click()
            expect(page.frame_locator('#wb-form-dialog iframe').locator('[aria-label="Find leads"]')).to_be_visible(timeout=15000)
            page.locator('.wb-form-close').click()
            page.locator('a[aria-label="Audience tools"]').first.click()
            expect(page.locator('.wb-secondary-nav')).to_be_visible()
            page.goto(base+'/audience')
        if section == 'outreach/browse/details':
            page.get_by_role('link', name='Add step',exact=True).click()
            frame = page.frame_locator('#wb-form-dialog iframe')
            expect(frame.locator('textarea[name=body]')).to_be_visible(timeout=16000)
            expect(frame.locator('input[name=delay_hours]')).to_be_visible()
            page.locator('.wb-form-close').click()
        titles = page.locator('.wb-secondary-nav a[href*="view="]').all_text_contents()
        assert titles, section
        for title in titles:
            target = page.locator('.wb-secondary-nav').get_by_role('link', name=title, exact=True)
            target.click()
            expect(target).to_have_attribute('aria-current','page',timeout=20000)
            single()
            print(page.url, page.locator("main table tbody tr:visible").count(),flush=True)
    for section in ['messages','templates','replies']:
        page.goto(base + '/browse/' + section + '/details')
        expect(page.locator('[data-record-picker]')).to_have_count(0)
        print(section,page.url,flush=True)
        link = page.locator('main table tbody a[href*="/'+section+'/"]').first
        if link.count():
            link.click()
            expect(page.locator('#wb-form-dialog')).to_be_visible(timeout=10000)
            expect(page.frame_locator('#wb-form-dialog iframe').first.locator('main')).to_be_visible()
            page.locator('.wb-form-close').click()
    page.set_viewport_size(dict(width=390,height=844))
    for section in ['subscribers', 'audience', 'outreach/browse/details', 'templates?view=forms']:
        page.goto(base+'/'+section)
        expect(page.locator("main table:visible")).to_have_count(1)
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
    print('Errors',errors,flush=True)
    assert not errors
    browser.close()
