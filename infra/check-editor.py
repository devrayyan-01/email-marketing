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
            page.goto(url, wait_until="networkidle")
            expect(page.locator("#gjs")).to_be_visible(timeout=15000)
            expect(page.locator(".gjs-block").first).to_be_visible(timeout=15000)
            assert not failures, f"Editor JavaScript errors: {failures}"

            for asset in ["grapes.min.js", "grapes.min.css", "newsletter.min.js"]:
                response = context.request.get(f"{base}/vendor/email-editor/{asset}")
                assert response.status == 200 and len(response.body()) > 1000, f"Local asset missing: {asset}"

            before = page.evaluate("editor.getHtml()")
            text_block = page.locator(".gjs-block").first
            expect(text_block).to_be_visible()
            canvas = page.frame_locator("iframe.gjs-frame").locator('[data-gjs-type="wrapper"]')
            source = text_block.bounding_box()
            target = canvas.bounding_box()
            assert source and target
            page.mouse.move(source["x"] + source["width"] / 2, source["y"] + source["height"] / 2)
            page.mouse.down()
            page.mouse.move(target["x"] + 180, target["y"] + 160, steps=25)
            page.mouse.up()
            after = page.evaluate("editor.getHtml()")
            if after == before:
                print("Blocks:", page.locator(".gjs-block").all_text_contents()[:15], flush=True)
                print("Canvas:", page.frame_locator("iframe.gjs-frame").locator("body").inner_html()[:600], flush=True)
                page.screenshot(path=".test-tmp/editor-debug.png", full_page=True)
            assert after != before, "Dragging a text block did not change the design"
            page.locator('#design-form button[type="submit"]').click()
            expect(page.locator(".alert-success").filter(has_text="Design saved.").last).to_be_visible(timeout=10000)
            expect(page.get_by_text("Version 1")).to_be_visible()
            page.goto(url, wait_until="networkidle")
            expect(page.get_by_text("Version 1")).to_be_visible()
            assert page.evaluate("editor.getHtml()") == after, "Saved design did not reload"
            assert not failures, f"Editor JavaScript errors: {failures}"
            print("Browser editor acceptance passed: local assets, drag, save and reopen.")
            browser.close()
    finally:
        fixture("destroy")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    args = parser.parse_args()
    verify(args.project, args.port)
