"""Read-only startup regression for the two volume lists in local QA."""
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


BASE = "https://localhost:19443"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto(BASE + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    fallback = browser.new_context(ignore_https_errors=True, storage_state=page.context.storage_state(),
                                   java_script_enabled=False).new_page()
    for path, selector in [("/campaigns", ".campaign-table"), ("/subscribers", ".wb-lead-list")]:
        url = BASE + path
        response = page.request.get(url)
        assert response.ok
        html = response.text()
        # Force a layout read while rows are still arriving, before deferred scripts.
        start = html.index("</tbody>", html.index(selector[1:]))
        probe = "<script>window.parsingHeight=document.currentScript.closest('tbody').offsetHeight</script>"
        page.route(url, lambda route: route.fulfill(response=response, body=html[:start]+probe+html[start:]))
        page.goto(url)
        assert page.evaluate("window.parsingHeight") == 0, f"{path} lays out unfinished rows"
        rows = page.locator(selector + " tbody tr")
        expect(rows.first).to_be_visible()
        assert rows.count() >= 20
        assert fallback.goto(url).ok
        static_rows = fallback.locator(selector + " tbody tr")
        expect(static_rows.first).to_be_visible()
        assert static_rows.count() == rows.count()
        print("PASS", path, rows.count(), "rows, with and without JavaScript")
    browser.close()
