"""Read-only Edge checks for the shared popup on both local stacks."""
from playwright.sync_api import expect, sync_playwright

from marketing_journey import PASSWORD_FILE, ROOT


def check(browser, base, password_file):
    context = browser.new_context(ignore_https_errors=True, viewport={"width": 1440, "height": 940})
    page = context.new_page()
    page.set_default_timeout(10000)
    page.goto(base + "/login")
    page.locator("[name=email]").fill("owner@example.test")
    page.locator("[name=password]").fill(password_file.read_text(encoding="utf-8").strip())
    page.locator("button[type=submit]").click()
    expect(page.locator("main")).to_be_visible()
    modal = page.locator("#wb-form-dialog")
    back = modal.get_by_role("button", name="Back", exact=True)
    child = modal.frame_locator("iframe")
    page.goto(base + "/subscribers")
    add = page.get_by_role("link", name="Add lead", exact=True)
    add.click()
    field = child.locator("input[name=email]")
    expect(modal.locator(".wb-form-body")).to_have_attribute("aria-busy", "false")
    expect(field).to_be_visible()
    expect(back).to_be_visible()
    field.fill("unsaved@example.test")
    prompts = []

    def decline(dialog):
        prompts.append(dialog.message)
        dialog.dismiss()

    page.once("dialog", decline)
    back.click()
    assert prompts == ["Discard your unsaved changes?"]
    expect(field).to_have_value("unsaved@example.test")
    page.once("dialog", lambda dialog: dialog.accept())
    back.click()
    expect(modal).to_be_hidden()
    expect(add).to_be_focused()
    page.goto(base + "/campaigns")
    editor = page.locator('a[href$="/editor"]:visible').first
    editor.click()
    expect(child.locator("#editor-team")).to_be_visible()
    child.get_by_role("link", name="Create campaign", exact=True).click()
    expect(modal.locator("h2")).to_have_text("New campaign")
    expect(child.locator("[name=subject]")).to_be_visible()
    back.click()
    expect(child.locator("#editor-team")).to_be_visible()
    expect(modal.locator("h2")).to_have_text("Campaign editor")
    back.click()
    expect(modal).to_be_hidden()
    expect(page).to_have_url(base + "/campaigns")
    # Simulate the save redirect using an existing QA draft. No POST reaches the server.
    if password_file == PASSWORD_FILE:
        link = page.locator('main tbody a[href$="/edit"]:visible').first
        draft = link.evaluate("a => a.href").removesuffix("/edit")
        redirects = []

        def intercept(route):
            if route.request.method == "POST":
                redirects.append(route.request.url)
                route.fulfill(status=303, headers={"Location": draft + "/preview"}, body="")
            else:
                route.continue_()

        page.route("**/*", intercept)
        link.click()
        expect(modal.locator("h2")).to_have_text("Edit campaign")
        original = child.locator("[name=subject]").input_value()
        child.get_by_role("button", name="Save and continue", exact=True).click()
        expect(modal.locator("h2")).to_have_text("Campaign preview and sending")
        assert len(redirects) == 1
        back.click()
        expect(modal.locator("h2")).to_have_text("Edit campaign")
        expect(child.locator("[name=subject]")).to_have_value(original)
        assert len(redirects) == 1
        modal.locator(".wb-form-close").click()
        expect(modal).to_be_hidden()
        page.unroute("**/*", intercept)
        print("PASS simulated save redirect and return to existing QA draft", flush=True)
    page.goto(base + "/tags")
    page.locator('a[href="#list-create"]').first.click()
    expect(child.locator("[data-people=leads]")).to_be_visible()
    page.set_viewport_size({"width": 375, "height": 700})
    expect(back).to_be_visible()
    assert modal.locator("header").evaluate("el => el.scrollWidth <= el.clientWidth")
    back.click()
    expect(modal).to_be_hidden()
    context.close()
    print("PASS", base, "unsaved input, focus, nested campaign, mobile list")


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(channel="msedge")
        check(browser, "https://localhost:19443", PASSWORD_FILE)
        check(browser, "https://localhost:8443", ROOT / ".local" / "owner-password")
        browser.close()
