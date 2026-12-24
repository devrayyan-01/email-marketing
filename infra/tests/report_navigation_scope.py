from pathlib import Path
from playwright.sync_api import expect, sync_playwright
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel='msedge')
    page = browser.new_page(ignore_https_errors=True, viewport={'width':1536, 'height':860})
    base='https://localhost:19443'
    page.goto(base + '/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(Path('.local/qa-owner-password').read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator('main')).to_have_attribute('data-live-workspace','1')
    errors=[]
    page.on('pageerror', lambda e: errors.append(str(e)))
    assert not page.locator('#workspace-secondary-navigation a').count(), "Dashboard should have no other sections"
    assert not page.locator('header .dashboard-header-activity,header .dashboard-header-search').count()
    page.goto(base+'/reports')
    expect(page.locator('.mail-sidebar-nav a[aria-current=page]')).to_have_attribute('href',base+'/reports')
    page.locator('main a[href$="/reports/performance"]').first.click()
    expect(page.locator('.campaign-trend-chart')).to_be_visible()
    page.locator('main select[name=days]').select_option('7')
    page.locator('main button[type=submit]').first.click()
    expect(page.locator('.campaign-date-pill')).to_have_text('7 days')
    expect(page.locator('.mail-sidebar-nav a[aria-current=page]')).to_have_attribute('href',base+'/reports')
    page.goto(base+'/campaigns/150/report/recipients')
    expect(page.locator('.campaign-report-insights')).to_be_visible()
    page.locator('.campaign-report-insights summary').click()
    expect(page.locator('#campaign-report-interval.form-control')).to_be_visible()
    page.locator('#campaign-report-interval').select_option('48')
    page.wait_for_url('**/*interval=48*')
    expect(page.locator('.campaign-report-open-bars')).to_be_visible()
    for width in [1366,390]:
        page.set_viewport_size({'width':width,'height':850})
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth+1')
    assert not errors, errors
    browser.close()
