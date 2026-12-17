"""Normal navigation from campaign list to report in the seeded local QA workspace."""
from pathlib import Path
from playwright.sync_api import sync_playwright,expect
base='https://localhost:19443'
with sync_playwright() as pw:
    browser=pw.chromium.launch(channel='msedge')
    page=browser.new_page(ignore_https_errors=True,viewport={'width':1500,'height':940})
    page.goto(base+'/login')
    page.locator('[name=email]').fill('owner@example.test')
    page.locator('[name=password]').fill(Path('.local/qa-owner-password').read_text().strip())
    page.locator('button[type=submit]').click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace","1")
    requests=[]
    page.on("request",lambda req: requests.append(req.url) if "thumbnail" in req.url else None)
    with page.expect_response(lambda r: '/campaigns/workbench/live/' in r.url) as first:
        page.goto(base+'/campaigns')
    assert first.value.status == 204, first.value.status
    assert 'no-store' in first.value.headers['cache-control']
    page.wait_for_timeout(1200)
    imgs=page.locator('.campaign-thumbnail img')
    assert imgs.count() >= 10
    visible=imgs.evaluate_all("imgs=>imgs.filter(i=>i.offsetHeight && i.getBoundingClientRect().top<=innerHeight+100).length")
    print("campaigns",imgs.count(),"near viewport",visible,"thumbnail requests",len(requests),flush=True)
    assert len(requests) <= visible+2
    for img in (imgs.first, imgs.last):
        img.scroll_into_view_if_needed()
        expect(img).to_have_js_property('complete',True,timeout=10000)
        page.wait_for_function('img=>img.naturalWidth>0',arg=img.element_handle(),timeout=10000)
    browser.close()
    print("PASS first and last previews loaded")
