from pathlib import Path
import sys
from playwright.sync_api import sync_playwright

main_stack = "--main" in sys.argv
base = "https://localhost:8443" if main_stack else "https://localhost:19443"
password_file = ".local/owner-password" if main_stack else ".local/qa-owner-password"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge", headless=True)
    page = browser.new_page(ignore_https_errors=True, viewport={"width": 1440, "height": 900})
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill((Path(__file__).parents[1] / password_file).read_text().strip())
    page.locator('button[type=submit]').click()
    if main_stack:
        page.goto(base + "/browse/campaigns/recipients")
        assert "/report/recipients" in page.url
        assert page.locator("main thead").get_by_text("Sent", exact=True).count() == 1
        print("Main default recipients report", page.url, "rows", page.locator("main table tbody tr").count())
        browser.close()
        sys.exit()
    for path in ("/campaigns/150/report/recipients", "/campaigns/150/report"):
        page.goto(base + path)
        print("URL", page.url)
        if path.endswith("/recipients"):
            assert page.locator("main thead").get_by_text("Sent", exact=True).count() == 1
            rows = page.locator("main table tbody tr").all_inner_texts()
            assert len(rows) == 2
            assert any("cedar-amir@example.test" in row for row in rows)
            assert any("cedar-lina@example.test" in row for row in rows)
            assert all("2026" in row for row in rows)
    page.goto(base + "/browse/campaigns/recipients")
    assert "/campaigns/150/report/recipients" in page.url
    print("Default recipients report", page.url)
    browser.close()
