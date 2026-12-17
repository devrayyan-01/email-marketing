"""Read-only Edge regression for the QA Business workspace and the volume fixture."""
from pathlib import Path
from playwright.sync_api import expect, sync_playwright

base = 'https://localhost:19443'


def check_fill(page, pager, table):
    expect(pager).to_have_attribute('data-fitted', 'true', timeout=15000)
    metrics = table.evaluate("""t => {
        const rows = [...t.tBodies[0].rows].filter(row => row.offsetHeight);
        const heights = rows.map(r => Math.round(r.getBoundingClientRect().height));
        const panel = t.parentElement;
        const top = panel.getBoundingClientRect().top;
        const bottom = Math.max(panel.getBoundingClientRect().bottom,document.querySelector('.wb-record-pages').getBoundingClientRect().bottom);
        panel.scrollTop = panel.scrollHeight;
        const pinned = Math.abs(t.tHead.getBoundingClientRect().top - top);
        const end = rows.at(-1).getBoundingClientRect().bottom - panel.getBoundingClientRect().bottom;
        const scroll = panel.scrollTop;
        panel.scrollTop = 0;
        return {count:rows.length, min:Math.min(...heights), max:Math.max(...heights),
            scroll, pinned, end, gap:Math.round(innerHeight - bottom)};
    }""")
    print(page.url, metrics, flush=True)
    assert metrics['count'] == (30 if 'trend' in page.url else 100)
    assert -2 <= metrics['gap'] < 40 and metrics['scroll'] > 0
    assert metrics['pinned'] < 2 and metrics['end'] <= 2
    if 'subscribers' in page.url:
        assert metrics['max'] - metrics['min'] <= 2


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel='msedge')
    page = browser.new_page(ignore_https_errors=True, viewport={'width':1536, 'height':700})
    page.goto(base + '/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(Path('.local/qa-owner-password').read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator('main')).to_have_attribute('data-live-workspace','1')
    # Establish workbench styles before the parser reaches any large tables.
    page.add_init_script("""new MutationObserver((changes, observer) => {
        if (!document.querySelector('.wb-lead-list')) return;
        window.earlyStyles = [
            document.body.classList.contains('mail-workbench'),
            !matchMedia('(hover: hover) and (pointer: fine)').matches ||
                document.documentElement.classList.contains('mail-custom-scrollbars')
        ];
        observer.disconnect();
    }).observe(document, {subtree:true, childList:true});""")
    page.goto(base + '/subscribers?per_page=2')
    assert page.evaluate('window.earlyStyles') == [True, True], 'Late workbench styling'
    pager = page.locator('main .wb-record-pages')
    table = page.locator('main .wb-records table').first
    check_fill(page, pager, table)
    # Rendering every offscreen editor eagerly is expensive on large pages.
    rows = table.locator('tbody tr')
    expect(rows.first.locator('select')).to_be_visible()
    last = rows.last
    expect(last.locator('select')).to_have_count(0)
    assert table.locator('select').count() < 40
    assign_url = last.get_attribute('data-pending-controls')
    status_id = last.get_attribute('data-status')
    last.locator('a').first.focus()
    expect(last.locator('select')).to_be_visible()
    expect(last.get_by_role('button', name='Delete')).to_be_visible()
    assert last.locator('select').input_value() == status_id
    assert last.locator('select').evaluate("el => el.form.action") == assign_url
    assert last.locator('form [name=_token]').count() == 2
    assert last.locator('a').first.inner_text().strip() in last.locator('select').get_attribute('aria-label')
    assert last.locator('form.wb-inline-actions').evaluate("el => el.action") == last.locator('a').first.evaluate("el => el.href")
    assert last.get_by_role('link', name='Edit').evaluate("el => el.href") == last.locator('a').first.evaluate("el => el.href") + '/edit'
    assert last.locator('form.wb-inline-actions [name=_method]').input_value() == 'DELETE'
    panel = page.locator('.wb-lead-panel')
    panel.evaluate("el => el.scrollTop = el.scrollHeight / 2")
    expect(rows.nth(52).locator('select')).to_be_visible()
    panel.evaluate("el => el.scrollTop = 0")
    result = page.locator('.wb-lead-list tbody tr:first-child td:first-child a').first.evaluate("""node=>{
        const old=window.getComputedStyle;
        let reads=0;
        window.getComputedStyle=(...args)=>{reads++;return old(...args)};
        try{node.dispatchEvent(new PointerEvent('pointermove',{pointerType:'mouse',bubbles:true,clientX:500,clientY:360}));}
        finally{window.getComputedStyle=old}
        return reads
    }""")
    print("style reads per pointer move",result,flush=True)
    assert 0 < result < 42
    panel = page.locator('.wb-lead-panel')
    rect = panel.bounding_box()
    page.mouse.move(rect['x']+rect['width']-6,rect['y']+100)
    expect(page.locator('.mail-scroll-handle[data-axis=y]')).to_be_visible(timeout=5000)
    print("PASS vertical scroll handle")
    first = table.locator('tbody tr').first
    first.locator('.wb-tags-more').click()
    popup = first.locator('[popover]:popover-open')
    expect(popup).to_be_visible()
    labels = popup.locator('.wb-tag').all_text_contents()
    assert len(labels) >= 2 and len(labels) == len(set(labels)), labels
    page.keyboard.press('Escape')
    expect(popup).to_be_hidden()
    addresses = table.locator('tbody tr td:first-child').all_text_contents()
    pager.get_by_role('link', name='2', exact=True).click()
    expect(pager).to_have_attribute('data-page', '2')
    check_fill(page, pager, table)
    assert not set(addresses).intersection(table.locator('tbody tr td:first-child').all_text_contents())
    for path in ['subscribers', 'messages', 'replies', 'dashboard/records', 'analytics/trend?days=30']:
        page.goto(base + '/' + path)
        check_fill(page, pager, table)
    page.set_viewport_size({'width':1536,'height':1000})
    page.wait_for_function("() => document.querySelector('main .wb-records').clientHeight>670")
    check_fill(page, pager, table)
    page.goto(base + '/browse/subscribers/details')
    expect(page.locator('[data-record-picker]')).to_have_count(0)
    check_fill(page, pager, table)
    first.get_by_role('link', name='Messages', exact=True).click()
    frame = page.frame_locator('#wb-form-dialog iframe')
    expect(frame.locator('#lead-messages-title')).to_be_visible(timeout=15000)
    expect(frame.locator('[data-record-picker]')).to_have_count(0)
    page.locator('.wb-form-close').click()
    expect(pager).to_have_attribute('data-page','1')
    browser.close()
