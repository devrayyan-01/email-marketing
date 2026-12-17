"""Read-only Edge test for initial dashboard hydration and report pages."""
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
base = "https://localhost:19443"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    for path in ["/", "/?period=3", "/campaigns/150/report/recipients"]:
        dashboard = path.startswith("/?") or path == "/"
        with page.expect_response(lambda r: "/dashboard/overview/" in r.url if dashboard
                                  else "x-workspace-snapshot" in r.request.headers, timeout=25000) as response:
            page.goto(base + path)
        result = response.value
        print(path, "initial check", result.status, flush=True)
        assert result.status == 204 and "no-store" in result.headers["cache-control"]
        if dashboard:
            expect(page.locator("#overview-status")).to_have_text("Live")
            full = page.request.get(result.url, headers={"Accept": "text/html"})
            assert full.status == 200 and "data-dashboard" in full.text()
        else:
            expect(page.locator("main table thead")).to_contain_text("Confirmed signup")
    browser.close()
