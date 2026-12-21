"""Read-only Edge smoke checks after the QA volume and example data fixtures.

Run from the application root with the QA owner in Business. This script
does not submit a list, change reviewer permissions or enroll a recipient.
"""
from pathlib import Path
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
    expect(page.locator('main')).to_be_visible(timeout=20000)
    expect(page.locator("main")).to_have_attribute("data-live-workspace","1")
    errors=[]
    page.on('pageerror',lambda e: errors.append(str(e)[:100]))
    page.set_default_timeout(12000)
    page.on("dialog", lambda d: d.accept())
    def open_table(title):
        # The sidebar replaces the in-page tabs while expanded on desktop.
        page.locator('.wb-secondary-nav:visible, .wb-table-tabs:visible').get_by_role(
            'link', name=title, exact=True
        ).first.click()
        expect(page.locator('.wb-table-tabs a[aria-current]')).to_have_text(title)

    for path,width in [('audience',1440),('tags',390)]:
        page.set_viewport_size(dict(width=width,height=870))
        page.goto(base+'/'+path)
        if path == 'audience':
            open_table('Audience lists')
        page.get_by_role('link', name='Create list', exact=True).click()
        frame=page.frame_locator('#wb-form-dialog iframe')
        root=frame.locator('[data-people=leads]')
        entry=root.locator('input[type=search]')
        entry.click()
        expect(root.locator('[data-all]')).to_be_visible()
        root.locator('[data-more]').click()
        expect(root.locator('.wb-people-options label')).to_have_count(50)
        entry.fill('Report Lead')
        expect(root.locator('.wb-people-options label')).to_have_count(6)
        root.locator('.wb-people-options label').first.click()
        expect(root.locator('[name="lead_ids[]"]')).to_have_count(1)
        root.locator('[data-all]').click()
        root.locator('.wb-people-options label').first.click()
        expect(root.locator('.wb-people-summary')).to_contain_text('5 matching')
        expect(root.locator('[name="except_ids[]"]')).to_have_count(1)
        assert not frame.locator('main').evaluate('e=>e.scrollWidth-e.clientWidth>1')
        root.locator('.wb-people-summary button').last.click()
        expect(root.locator('[data-all]')).to_be_visible()
        root.locator('[data-all]').click()
        expect(root.locator('[name=match_query]')).to_have_value('')
        print(path,width,'all and filtered selections passed',flush=True)
    page.set_viewport_size(dict(width=1320,height=900))
    page.goto(base+'/outreach/browse/details')
    open_table('Recipients')
    page.get_by_role('link', name='Add recipients', exact=True).click()
    root=page.frame_locator('#wb-form-dialog iframe').locator('[data-people=outreach]')
    root.locator('.wb-recipient-filters summary').click()
    root.locator('[name="filter_tags[]"][value="Newsletter"]').check()
    expect(root.locator('[data-all]')).to_be_visible(timeout=15000)
    root.locator('.wb-people-options label').first.click()
    expect(root.locator('[name="lead_ids[]"]')).to_have_count(1)
    root.locator('[data-all]').click()
    expect(root.locator('[name=all_matches]')).to_have_count(1)
    print('outreach tag filtering and multi selection passed',flush=True)
    for width in [1380,390]:
        page.set_viewport_size(dict(width=width,height=860))
        page.goto(base+'/campaigns')
        page.locator('a[href$="/editor"]:visible').first.click()
        frame=page.frame_locator('#wb-form-dialog iframe')
        root=frame.locator('[data-people=team]')
        entry=root.locator('input[type=search]')
        entry.click()
        expect(root.locator('.wb-people-options label').first).to_be_visible()
        entry.fill('qa-user-06')
        expect(root.locator('.wb-people-options label')).to_have_count(1)
        root.locator('.wb-people-options label').click()
        entry.fill('qa-user-07')
        expect(root.locator('.wb-people-options label')).to_contain_text('qa-user-07')
        root.locator('.wb-people-options label').click()
        expect(root.locator('[name="reviewers[]"]')).to_have_count(2)
        root.locator('[data-close]').click()
        assert not frame.locator('main').evaluate('e=>e.scrollWidth-e.clientWidth>1')
        frame.locator('[name=campaign_id]').select_option(index=1)
        expect(root.locator('[name="reviewers[]"]')).to_have_count(0)
        print(width,'two team selections and campaign change passed')
    page.goto(base+'/messages/draft')
    expect(page.locator('main .wb-empty-label')).to_be_visible()
    print('draft empty state:',page.locator('main .wb-empty-label').inner_text())
    page.goto(base+'/subscribers')
    expect(page.locator('select[data-auto-status]')).to_have_count(0)
    expect(page.locator('input[name="filter_tags[]"][value="Qualified"]')).to_have_count(1)
    print('lead tag filter passed')
    assert not errors, errors
    browser.close()
