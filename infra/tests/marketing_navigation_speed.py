"""Read-only Edge navigation measurements in the seeded volume QA workspace."""
from pathlib import Path
from statistics import median

from playwright.sync_api import expect, sync_playwright

base = "https://localhost:19443"
paths = ["/", "/templates", "/templates?view=forms", "/audience", "/audience?view=lists",
         "/subscribers", "/campaigns", "/campaigns/150/report/recipients", "/outreach"]

with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True, viewport={"width": 1500, "height": 940})
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1")
    samples = {path: [] for path in paths}
    for _ in range(3):
        for path in paths:
            response = page.goto(base + path)
            assert response.status == 200 and "/login" not in page.url
            page.wait_for_function("performance.getEntriesByType('navigation')[0].loadEventEnd > 0")
            samples[path].append(page.evaluate("""() => {
                const entry = performance.getEntriesByType('navigation')[0];
                return [Math.round(entry.responseStart), Math.round(entry.loadEventEnd)];
            }"""))
    for path, results in samples.items():
        first, load = map(median, zip(*results))
        print(path, "median first byte", first, "ms, load", load, "ms", results)
    browser.close()
