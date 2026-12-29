"""Read-only Edge regression for journey controls and lead CRM on local QA.

Run after the QA source and migrations are synced. The test never submits an
application form; edits inside the journey dialog remain browser-local.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path
from urllib.parse import urlparse

from playwright.sync_api import expect, sync_playwright


MAIN = "--main" in sys.argv
BASE = "https://localhost:8443" if MAIN else "https://localhost:19443"
ROOT = Path(__file__).resolve().parents[2]
PASSWORD = ROOT / ".local" / ("owner-password" if MAIN else "qa-owner-password")


def main() -> None:
    sys.stdout.reconfigure(encoding="utf-8")
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge", headless=True)
        page = browser.new_page(ignore_https_errors=True, viewport={"width": 1366, "height": 900})
        page.set_default_timeout(10000)
        errors: list[str] = []
        page.on("pageerror", lambda error: errors.append(str(error)))

        response = page.goto(BASE + "/login")
        assert response and response.status == 200
        page.locator("[name=email]").fill("owner@example.test")
        page.locator("[name=password]").fill(PASSWORD.read_text(encoding="utf-8").strip())
        page.locator("button[type=submit]").click()
        expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
        assert urlparse(page.url).path != "/login", "QA login failed"

        def visit(path: str, *, max_ms: float = 15000) -> None:
            result = page.goto(BASE + path, wait_until="domcontentloaded")
            assert result and result.status == 200, (path, result.status if result else None)
            elapsed = page.evaluate("performance.getEntriesByType('navigation')[0]?.duration || 0")
            assert elapsed < max_ms, (path, f"navigation took {elapsed:.0f} ms")
            print(f"PASS {path} ({elapsed:.0f} ms)", flush=True)

        def no_document_overflow() -> None:
            width = page.evaluate("document.documentElement.scrollWidth")
            viewport = page.evaluate("window.innerWidth")
            assert width <= viewport + 1, (page.url, viewport, width)

        visit("/automations/new")
        editor = page.locator("#automation-editor")
        for width, height in [(1440,850), (390,844)]:
            page.set_viewport_size({"width":width,"height":height})
            page.wait_for_timeout(400)
            page.screenshot(path=str(ROOT / ".local" / f"journey-{width}.png"))
            no_document_overflow()
            assert editor.locator('.ae-flow-scroll').bounding_box()["height"] > height * .7
            expect(editor.locator(".ae-root #ae-list")).to_be_in_viewport()
        page.set_viewport_size({"width":1366, "height":900})
        editor.locator('#ae-expand').click()
        expect(editor.locator('#ae-expand')).to_have_attribute("aria-pressed","true")
        page.wait_for_timeout(200)
        bounds = editor.locator(".ae-flow-scroll").bounding_box()
        assert bounds["width"] >= 1365 and bounds["height"] >= 899, bounds
        page.mouse.move(150,320)
        page.mouse.down()
        page.mouse.move(70,180,steps=10)
        page.mouse.up()
        assert editor.locator(".ae-flow-scroll").evaluate("el => el.scrollTop > 80")
        editor.locator('#ae-center').click()
        page.keyboard.press("Escape")
        expect(editor.locator('#ae-expand')).to_have_attribute("aria-pressed","false")
        editor.locator('summary').click()
        editor.locator('#ae-blank').click()
        expect(editor.locator('.ae-node')).to_have_count(0)
        expect(editor.locator('.ae-add')).to_have_count(1)
        editor.locator('.ae-add').click()
        editor.locator('.ae-picker button',has_text="Approval").click()
        page.locator('#ae-step-dialog [value=apply]').click()
        expect(editor.locator(".ae-node-approval")).to_have_count(1)
        page.once('dialog', lambda dialog: dialog.dismiss())
        editor.locator('summary').click()
        editor.locator('#ae-blank').click()
        expect(editor.locator(".ae-node-approval")).to_have_count(1)
        visit("/automations")
        page.get_by_role("link",name="Start from scratch",exact=True).click()
        expect(editor.locator('.ae-add')).to_have_count(1)
        expect(editor.locator('.ae-node')).to_have_count(0)
        expect(page.locator('.wb-secondary-link .wb-tree-icon.fa-folder').first).to_be_attached()
        expect(page.locator('.wb-secondary-link .wb-tree-icon.fa-file-alt').first).to_be_attached()
        print("PASS full canvas, pan, blank journey, reset guard and navigation icons")
        visit("/automations/new")
        expect(page.locator('.wb-header h1')).to_have_text('New automation')
        expect(page.locator('h1')).to_have_count(1)
        # Observe the submit intent without saving a template or starting a journey.
        editor.evaluate("""form => {
            form.addEventListener('submit', event => {
                event.preventDefault();
                form.dataset.testIntent = new FormData(form).get('intent');
            });
        }""")
        editor.locator('#ae-save-template').click()
        expect(editor.locator('#automation-intent')).to_have_value('save')
        assert editor.locator('#ae-list').evaluate('el => el.required')
        editor.locator('[name=name]').fill('Layout test')
        editor.locator('#ae-save-template').click()
        expect(editor).to_have_attribute('data-test-intent','template')
        if editor.locator('#ae-list option').count() > 1:
            editor.locator('#ae-list').select_option(index=1)
            editor.get_by_role("button",name="Save automation",exact=True).click()
            expect(editor).to_have_attribute('data-test-intent','save')
        canvas = page.locator('.ae-flow-scroll')
        expect(canvas).to_be_visible()
        page.wait_for_timeout(250)
        assert canvas.evaluate("el => el.getBoundingClientRect().bottom <= innerHeight")
        settings = page.locator('#ae-settings')
        expect(settings).to_have_attribute('aria-expanded','false')
        settings.click()
        expect(editor.locator("[name=goal]")).to_be_visible()
        expect(editor.locator("[name=workday_start]")).to_have_value(re.compile(r"^\d\d:\d\d$"))
        expect(editor.locator("[name=workday_end]")).to_have_value(re.compile(r"^\d\d:\d\d$"))
        expect(editor.locator("[name=working_hours_only][type=checkbox]")).to_have_count(1)
        expect(editor.locator("[name=weekends_allowed][type=checkbox]")).to_have_count(1)
        settings.click()
        expect(editor.locator("[name=goal]")).to_be_hidden()
        expect(page.locator("#ae-flow .ae-node").first).to_be_visible()
        page.locator(".ae-node-wait").first.click()
        expect(page.locator("#ae-step-dialog")).to_be_visible()
        expect(page.locator("#ae-inspector-fields [name=working_days]")).to_be_visible()
        page.locator("#ae-step-dialog .wb-form-close").click()
        expect(page.locator("#ae-step-dialog")).to_be_hidden()
        page.set_viewport_size({"width": 390, "height": 844})
        no_document_overflow()
        page.wait_for_timeout(350)
        assert canvas.evaluate("el => el.getBoundingClientRect().bottom <= innerHeight")
        settings.click()
        expect(editor.locator("[name=goal]")).to_be_visible()
        no_document_overflow()
        settings.click()
        page.set_viewport_size({"width": 1366, "height": 900})
        print("PASS journey editor settings and mobile layout", flush=True)

        visit("/leads/manage")
        expect(page.locator(".wb-records table")).to_have_count(1)
        expect(page.locator('form[action$="/leads/manage"] [name=search]')).to_have_count(1)
        profile_link = page.locator(".wb-records tbody a[href$='/profile']").first
        expect(profile_link).to_be_visible()
        profile_path = urlparse(profile_link.get_attribute("href")).path
        lead_id = int(profile_path.split("/")[2])
        visit("/leads/pipeline")
        expect(page.locator("#lead-pipeline")).to_be_visible()
        expect(page.locator(".lead-pipeline-column")).to_have_count(6)
        page.set_viewport_size({"width": 390, "height": 844})
        no_document_overflow()
        page.set_viewport_size({"width": 1366, "height": 900})
        visit(profile_path)
        expect(page.locator("#timezone")).to_be_visible()
        expect(page.locator("#daily_cap")).to_be_visible()
        expect(page.locator("#stage")).to_be_visible()
        expect(page.locator("#follow_up_enabled")).to_be_visible()
        expect(page.get_by_text("Communication history", exact=True)).to_be_visible()
        print("PASS lead management, pipeline and profile", flush=True)

        if MAIN:
            assert not errors, errors
            browser.close()
            return
        visit("/automations")
        rows = page.locator(".wb-records tbody tr")
        populated = rows.filter(has=page.locator("a", has_text="Runs"))
        runs_link = populated.locator("a", has_text="Runs").first
        for index in range(populated.count()):
            row = populated.nth(index)
            enrolled = row.locator("td").nth(3).inner_text().replace(",", "").strip()
            if enrolled.isdigit() and int(enrolled) > 0:
                runs_link = row.locator("a", has_text="Runs").first
                break
        expect(runs_link).to_be_visible()
        runs_path = urlparse(runs_link.get_attribute("href")).path
        journey_id = int(runs_path.split("/")[2])
        visit(runs_path)
        expect(page.locator("main")).not_to_contain_text("@if")
        expect(page.locator("main")).not_to_contain_text("@endif")
        results = page.get_by_role("link", name="Step results", exact=True).last
        visit(urlparse(results.get_attribute("href")).path)
        expect(page.get_by_label("Step results")).to_be_visible()
        visit(runs_path)
        expect(page.get_by_label("Automation runs")).to_be_visible()
        expect(page.get_by_text("Goal conversions:")).to_be_visible()
        expect(page.get_by_role("link", name="Simulate a lead")).to_be_visible()
        history = page.get_by_label("Automation runs").get_by_role("link", name="History").first
        if history.count():
            history_path = urlparse(history.get_attribute("href")).path
            visit(history_path)
            expect(page.get_by_label("Journey execution history")).to_be_visible()
            expect(page.get_by_role("link", name="Back to runs")).to_be_visible()
            print("PASS run history", flush=True)
        else:
            print("SKIP run history: no enrolled leads in selected journey", flush=True)
        visit(f"/automations/{journey_id}/simulate?subscriber_id={lead_id}")
        expect(page.get_by_label("Simulated journey")).to_be_visible()
        expect(page.get_by_text("Read-only preview.", exact=False)).to_be_visible()
        expect(page.get_by_role("button", name="Simulate")).to_be_visible()
        picker = page.get_by_role("searchbox", name="Find leads")
        expect(picker).to_be_visible()
        picker.fill("qa")
        option = page.locator(".wb-people-options input:enabled").first
        expect(option).to_be_visible(timeout=12000)
        selected = option.get_attribute("aria-label")
        option.click()
        page.get_by_role("button", name="Simulate").click()
        expect(page.locator("main h3")).to_have_text(selected)
        assert "subscriber_id=" in page.url and "email=" not in page.url
        print("PASS selected lead simulation", flush=True)

        assert not errors, errors
        browser.close()


if __name__ == "__main__":
    main()
