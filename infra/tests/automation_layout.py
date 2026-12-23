"""Read-only automation layout checks for both local previews."""
import sys
sys.stdout.reconfigure(encoding="utf-8")
from pathlib import Path
from playwright.sync_api import sync_playwright, expect
main = "--main" in sys.argv
base = "https://localhost:8443" if main else "https://localhost:19443"
with sync_playwright() as pw:
    browser = pw.chromium.launch(channel="msedge")
    page = browser.new_page(ignore_https_errors=True)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(Path(".local/owner-password" if main else ".local/qa-owner-password").read_text().strip())
    page.locator("button[type=submit]").click()
    page.wait_for_load_state("domcontentloaded")
    print("Signed in page", page.url.split("?")[0], page.title(), page.locator("main").count(),flush=True)
    expect(page.locator("main")).to_have_attribute("data-live-workspace", "1", timeout=18000)
    def visit(path):
        result = page.goto(base + path)
        assert result.status == 200, (path, result.status)
        print("PASS", path, flush=True)


    errors = []
    page.on("pageerror", lambda e: errors.append(str(e)[:100]))
    page.set_default_timeout(10000)
    visit("/automations/new")
    page.set_viewport_size({"width": 1920, "height": 900})
    def refresh_workspace():
        page.evaluate("""() => new Promise((resolve, reject) => {
            setTimeout(() => reject(new Error("Missing workspace refresh")), 10000);
            document.addEventListener('workspace:page-updated', () => resolve(true), {once:true});
            document.dispatchEvent(new Event('workspace:form-saved'));
        })""")
    page.evaluate("WorkbenchAppearance.set({mode:'dark',palette:'custom',custom:'#92e600'})")
    page.locator(".wb-secondary-close").click()
    expect(page.locator("#workspace-main")).to_have_attribute("data-live-state", "live", timeout=20000)
    refresh_workspace()
    expect(page.locator(".ae-node-send").first).to_be_in_viewport()
    print("Flow rendered", page.locator(".ae-node").count(), "steps", errors, flush=True)
    expect(page.locator(".ae-inspector, .ae-eyebrow")).to_have_count(0, timeout=750)
    expect(page.locator(".ae-setup")).to_have_css("border-top-width", "0px")
    expect(page.locator(".ae-setup")).to_have_css("box-shadow", "none")
    expect(page.locator(".ae-setup")).to_have_css("padding-left","0px")
    expect(page.locator("#ae-list")).to_be_visible()
    expect(page.locator("#ae-existing")).to_be_visible()
    dialog = page.locator("#ae-step-dialog")
    for width in [1920, 1024, 390]:
        page.set_viewport_size({"width":width,"height":900})
        expect(page.locator(".ae-root")).to_be_in_viewport(ratio=0.95)
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        assert page.evaluate("Math.abs(document.querySelector('.ae-flow-scroll').clientWidth - document.querySelector('#automation-editor').clientWidth) < 4")
        if not main:
            page.screenshot(path=f".local/flow-{width}.png")
        page.locator(".ae-template-menu summary").click()
        expect(page.locator("#ae-template")).to_be_in_viewport(ratio=0.99)
        page.locator(".ae-template-menu summary").click()
        page.locator(".ae-node-wait").first.click()
        expect(dialog).to_be_visible()
        expect(dialog).to_be_in_viewport(ratio=0.99)
        if not main and width == 390:
            page.screenshot(path=".local/flow-dialog-390.png")
        dialog.locator("[name=duration]").fill("7")
        if width == 1920:
            refresh_workspace()
            expect(dialog.locator("[name=duration]")).to_have_value("7")
        page.keyboard.press("Escape")
        expect(page.locator(".ae-node-wait").first).to_contain_text("Wait 3 days")
        page.locator(".ae-node-wait").first.click()
        dialog.locator("[name=duration]").fill("5")
        dialog.get_by_role("button",name="Done").click()
        expect(page.locator(".ae-node-wait").first).to_contain_text("Wait 5 days")
        page.locator(".ae-node-wait").first.click()
        dialog.locator("[name=duration]").fill("3")
        dialog.get_by_role("button",name="Done").click()
        page.locator(".ae-add").first.click()
        page.locator(".ae-picker button",has_text="Approval").click()
        dialog.get_by_role("button",name="Done").click()
        page.locator(".ae-node-approval").click()
        dialog.get_by_role("button",name="Remove step").click()
        expect(page.locator(".ae-node-approval")).to_have_count(0)
        print("PASS layout, edit, cancel, add and remove",width,flush=True)
    page.locator("#ae-start").select_option("tag_added")
    expect(page.locator("#ae-start-tag")).to_be_visible()
    page.locator("#ae-start-tag").fill("Interested")
    page.locator("#ae-start").select_option("listed")
    expect(page.locator("#ae-start-tag")).to_be_hidden()
    page.locator("#ae-zoom-in").click()
    expect(page.locator("#ae-zoom-level")).to_have_text("110%")
    page.locator("#ae-center").click()
    expect(page.locator(".ae-root")).to_be_in_viewport()
    assert not errors,errors
    browser.close()
