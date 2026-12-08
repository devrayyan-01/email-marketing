"""Two real browser sessions against a disposable recovery stack. Uses synthetic accounts only."""
import argparse
import json
import secrets
import subprocess
import time

from playwright.sync_api import sync_playwright, expect


def verify(project, port):
    if not project.startswith("email-marketing-recovery-"):
        raise ValueError("This test creates disposable users and requires a recovery stack")
    base = f"https://localhost:{port}"
    run = secrets.token_hex(6)
    password = secrets.token_urlsafe(24)

    def fixture(side, action):
        result = subprocess.run(
            ["docker", "compose", "-p", project, "exec", "-T", "backend", "php", "infra/activity-fixture.php"],
            input=json.dumps(dict(run=run, password=password, side=side, action=action)),
            text=True, capture_output=True, check=True,
        )
        return json.loads(result.stdout) if result.stdout else None

    with sync_playwright() as runtime:
        browser = runtime.chromium.launch(channel="msedge")
        accounts = []
        pages = []
        for side in ["left", "right"]:
            account = fixture(side, "user")
            accounts.append(account)
            context = browser.new_context(ignore_https_errors=True)
            page = context.new_page()
            page.goto(base + "/login", wait_until="domcontentloaded")
            page.locator('[name=email]').fill(account["email"])
            page.locator('[name=password]').fill(password)
            page.locator('button[type=submit]').click()
            page.goto(base + "/live-activity", wait_until="domcontentloaded")
            expect(page.locator("#activity-status")).to_have_text("Live", timeout=15000)
            pages.append(page)

        left, right = pages
        contacts = '[data-count=contacts]'
        mirror = left.context.new_page()
        mirror.goto(base + "/live-activity", wait_until="domcontentloaded")
        expect(mirror.locator("#activity-status")).to_have_text("Live")
        other = accounts[1]["workspace"]
        assert left.request.get(f"{base}/live-activity/{other}").status == 403
        csrf = left.locator("#workspace-activity").get_attribute("data-token")
        forbidden = left.request.post(base + "/broadcasting/auth", form={
            "_token": csrf, "socket_id": "123.456",
            "channel_name": f"private-workspaces.{other}.users.{accounts[0]['id']}",
        })
        assert forbidden.status == 403
        assert left.request.get(base + "/preview-inbox/").status == 403
        print("Verified workspace membership on snapshots, private subscriptions and the global preview inbox.", flush=True)

        requests = []
        left.on("request", lambda req: requests.append(req.url) if "/live-activity/" in req.url else None)
        start = time.monotonic()
        fixture("left", "contact")
        expect(left.locator(contacts)).to_have_text("1", timeout=5000)
        expect(mirror.locator(contacts)).to_have_text("1", timeout=5000)
        elapsed = time.monotonic() - start
        expect(right.locator(contacts)).to_have_text("0")
        left.wait_for_timeout(5500)
        assert not requests, "Live update made a snapshot request"
        print(f"Committed contact update appeared in {elapsed:.2f}s via WebSocket; other workspace stayed at zero.", flush=True)

        # Stop only the disposable stack's socket server. HTTP and PostgreSQL stay available.
        supervisor = ["docker", "compose", "-p", project, "exec", "-T", "backend", "supervisorctl"]
        try:
            subprocess.run(supervisor + ["stop", "reverb"], check=True, capture_output=True)
            expect(left.locator("#activity-status")).to_have_text("Reconnecting…", timeout=20000)
            fixture("left", "contact")
        finally:
            subprocess.run(supervisor + ["start", "reverb"], check=True, capture_output=True)
        expect(left.locator("#activity-status")).to_have_text("Live", timeout=30000)
        expect(left.locator(contacts)).to_have_text("2")
        expect(mirror.locator(contacts)).to_have_text("2")
        assert len(requests) == 1, "Expected exactly one catch-up snapshot"
        print("Verified reconnect catches up the missed change with one snapshot.", flush=True)
        browser.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    options = parser.parse_args()
    verify(options.project, options.port)
