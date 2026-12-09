"""Exercise the local visual editor in an isolated recovery installation."""
import argparse
import json
import secrets
import subprocess

from playwright.sync_api import sync_playwright, expect


def verify(project: str, port: int) -> None:
    if not project.startswith("email-marketing-recovery-"):
        raise ValueError("Editor browser test requires a disposable recovery stack")
    base = f"https://localhost:{port}"
    run = secrets.token_hex(6)
    password = secrets.token_urlsafe(24)

    def fixture(action: str):
        result = subprocess.run(
            ["docker", "compose", "-p", project, "exec", "-T", "backend", "php", "infra/editor-fixture.php"],
            input=json.dumps({"run": run, "password": password, "action": action}),
            text=True,
            capture_output=True,
            check=False,
        )
        if result.returncode:
            raise RuntimeError(f"Fixture {action} failed: {result.stderr.strip()}")
        return json.loads(result.stdout)

    account = fixture("create")
    try:
        with sync_playwright() as runtime:
            browser = runtime.chromium.launch(channel="msedge")
            context = browser.new_context(ignore_https_errors=True)
            page = context.new_page()
            failures = []
            page.on("pageerror", lambda error: failures.append(str(error)))
            page.goto(base + "/login", wait_until="domcontentloaded")
            page.locator('[name="email"]').fill(account["email"])
            page.locator('[name="password"]').fill(password)
            page.locator('button[type="submit"]').click()
            url = f"{base}/editor/campaigns/{account['campaign']}"
            page.goto(base + "/campaigns?days=7")
            page.locator("main .campaign-editor-link").click()
            content = page.frame_locator("iframe[data-workbench-form-frame]")
            content.get_by_role("link", name="Open editor").click()
            expect(page.get_by_role("dialog", name="Design campaign")).to_be_visible()
            expect(content.locator("#gjs")).to_be_visible(timeout=15000)
            expect(content.locator(".gjs-block").first).to_be_visible(timeout=15000)
            assert not failures, f"Editor JavaScript errors: {failures}"

            for mode in ("light", "dark"):
                page.evaluate("m => WorkbenchAppearance.set({mode:m})", mode)
                for width in (1440,390):
                    page.set_viewport_size({"width":width,"height":850})
                    design = content.locator(".wb-editor-canvas").bounding_box()
                    review = content.locator(".wb-editor-review").bounding_box()
                    assert design and review
                    if width == 1440:
                        assert review["x"] >= design["x"] + design["width"] - 1
                    else:
                        assert review["y"] >= design["y"] + design["height"] - 1
                    expect(page.get_by_role("button", name="Close form")).to_be_in_viewport()
                    assert content.locator("html").evaluate("el => el.scrollWidth <= el.clientWidth + 1")
            page.set_viewport_size({"width":1440,"height":850})

            for asset in ["grapes.min.js", "grapes.min.css", "newsletter.min.js"]:
                response = context.request.get(f"{base}/vendor/email-editor/{asset}")
                assert response.status == 200 and len(response.body()) > 1000, f"Local asset missing: {asset}"

            before = content.locator("#gjs").evaluate("() => editor.getHtml()")
            text_block = content.locator(".gjs-block").first
            expect(text_block).to_be_visible()
            canvas = content.frame_locator("iframe.gjs-frame").locator('[data-gjs-type="wrapper"]')
            source = text_block.bounding_box()
            target = canvas.bounding_box()
            assert source and target
            page.mouse.move(source["x"] + source["width"] / 2, source["y"] + source["height"] / 2)
            page.mouse.down()
            page.mouse.move(target["x"] + 180, target["y"] + 160, steps=25)
            page.mouse.up()
            after = content.locator("#gjs").evaluate("() => editor.getHtml()")
            if after == before:
                print("Blocks:", content.locator(".gjs-block").all_text_contents()[:15], flush=True)
                print("Canvas:", content.frame_locator("iframe.gjs-frame").locator("body").inner_html()[:600], flush=True)
                page.screenshot(path=".test-tmp/editor-debug.png", full_page=True)
            assert after != before, "Dragging a text block did not change the design"
            content.locator('#design-form button[type="submit"]').click()
            expect(content.locator(".alert-success").filter(has_text="Design saved.").last).to_be_visible(timeout=10000)
            expect(content.get_by_text("Version 1")).to_be_visible()
            page.get_by_role("button", name="Close form").click()
            expect(page.locator("#wb-form-dialog")).to_be_hidden()
            assert page.url == base + "/campaigns?days=7"
            page.goto(url, wait_until="networkidle")
            expect(page.get_by_text("Version 1")).to_be_visible()
            assert page.evaluate("editor.getHtml()") == after, "Saved design did not reload"
            assert not failures, f"Editor JavaScript errors: {failures}"
            # A server-side validation round trip must stay in the popup. Use the fixture account.
            page.goto(base + "/profile")
            page.locator("main a[href$='/profile/edit']").click()
            name = content.locator("input[name=name]")
            original = name.input_value()
            name.fill("")
            content.locator('input[type="submit"]').click()
            expect(content.locator("[data-form-errors]")).to_be_visible()
            name.fill(original)
            content.locator('input[type="submit"]').click()
            expect(page.locator("#wb-form-dialog")).to_be_hidden()
            assert page.url == base + "/profile"
            expect(page.get_by_role("status").filter(has_text="Your profile was updated")).to_be_visible()
            page.set_viewport_size({"width":390, "height":844})
            page.goto(base + "/campaigns?days=7")
            page.locator("main .campaign-new-link").click()
            for key, value in (("name", "Popup draft"), ("subject", "Preview only"), ("from_name", "Local test"),
                               ("from_email", "test@example.invalid")):
                content.locator(f'input[name="{key}"]').fill(value)
            rich_text = content.locator(".note-editable")
            if rich_text.count():
                rich_text.fill("A draft for the local preview.")
            else:
                content.locator("textarea[name=content]").fill("A draft for the local preview.")
            content.get_by_role("button", name="Save and continue").click()
            expect(page.get_by_role("dialog", name="Campaign preview and sending")).to_be_visible()
            bounds = page.locator("#wb-form-dialog").bounding_box()
            assert bounds and bounds["x"] >= 0 and bounds["x"] + bounds["width"] <= 390
            page.get_by_role("button", name="Close form").click()
            expect(page.locator("#campaign-list-content").get_by_text("Popup draft", exact=True).first).to_be_visible()
            assert page.url == base + "/campaigns?days=7"
            assert not failures, f"Dialog JavaScript errors: {failures}"
            page.goto(base + "/users")
            page.locator("main .wb-form-launch").click()
            address = content.locator("#create-invitation-email")
            address.fill("invalid-address")
            content.locator("input[type=submit]").click()
            expect(content.locator(".alert-danger")).to_be_visible()
            expect(address).to_have_value("invalid-address")
            print("Popup checks passed: editor drag, save and reopen; mobile draft and preview; profile save; invitation validation.")
            browser.close()
    finally:
        fixture("destroy")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    args = parser.parse_args()
    verify(args.project, args.port)
