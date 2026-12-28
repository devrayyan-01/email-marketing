"""Check visible campaign boundaries after real wheel, key and resize events in Edge."""
from pathlib import Path
import sys

from playwright.sync_api import expect, sync_playwright

main = '--main' in sys.argv
base = 'https://localhost:8443' if main else 'https://localhost:19443'
password = Path('.local') / ('owner-password' if main else 'qa-owner-password')


def visible_rows(panel):
    return panel.evaluate("""panel => {
        const table = panel.querySelector('table');
        const top = table.tHead.getBoundingClientRect().bottom;
        const bottom = panel.getBoundingClientRect().top + panel.clientHeight;
        const visible = [...table.tBodies[0].rows].map(r => r.getBoundingClientRect())
            .filter(r => r.bottom > top + 1 && r.top < bottom - 1);
        return {
            count:visible.length, first:Math.round(visible[0].top-top),
            last:Math.round(bottom-visible.at(-1).bottom),
            gap:Math.round(innerHeight-bottom), scroll:panel.scrollTop,
            clipped:[...table.querySelectorAll('.campaign-name-link, .campaign-name-cell small')]
                .filter(t=>t.scrollWidth>t.clientWidth+1 || t.scrollHeight>t.clientHeight+1).length
        };
    }""")


with sync_playwright() as pw:
    browser = pw.chromium.launch(channel='msedge')
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + '/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(password.read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator('main')).to_have_attribute('data-live-workspace','1')
    page.goto(base + '/campaigns')
    panel = page.locator('.campaign-list-scroll')
    panel.wait_for()
    page.evaluate("document.fonts.ready")
    assert panel.locator('tbody tr').count() >= 20, "Use the campaign volume fixture"
    for width, height in [(1366, 768), (1920, 1080), (1536, 860), (1024, 800), (390, 844)]:
        page.set_viewport_size({'width':width,'height':height})
        panel.evaluate("el => el.scrollTop = 0")
        page.wait_for_timeout(500)
        panel.focus()
        box = panel.bounding_box()
        page.mouse.move(box['x']+30, box['y']+95)
        for action in ['initial','wheel','PageDown','End']:
            if action == 'wheel':
                page.mouse.wheel(0, 173)
            elif action != 'initial':
                page.keyboard.press(action)
            if action == 'End':
                # End can be within a pixel of its destination one frame before
                # scroll snapping finishes. Measure only after the position settles.
                page.wait_for_function("""() => {
                    const p = document.querySelector('.campaign-list-scroll');
                    if (p.scrollHeight - p.scrollTop - p.clientHeight > 1) return false;
                    const y = p.scrollTop;
                    return new Promise(resolve => requestAnimationFrame(() =>
                        requestAnimationFrame(() => resolve(p.scrollTop === y))));
                }""", timeout=5000)
            else:
                page.wait_for_timeout(650)
            m = visible_rows(panel)
            print(width, action, m, flush=True)
            assert abs(m['first']) <= 1 and abs(m['last']) <= 1
            assert not m['clipped'] and m['count'] >= (5 if width >= 1300 else 3)
            assert -2 <= m['gap'] <= 40
            if action != 'initial':
                assert m['scroll'] > 0
        assert panel.evaluate("p=>p.scrollHeight-p.scrollTop-p.clientHeight") <= 1
    browser.close()
