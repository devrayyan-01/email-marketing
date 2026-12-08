"""Two real browser sessions against a disposable recovery stack. Uses synthetic accounts only."""
import argparse
import json
import secrets
import subprocess
import time

from playwright.sync_api import sync_playwright, expect


def verify_overview(page, workspace, subscribers, own_email=None, other_email=None):
    overview = page.locator(".workbench-overview")
    live = page.locator("#overview-live")
    expect(overview).to_have_attribute("data-workspace", str(workspace))
    expect(live).to_have_attribute("data-workspace", str(workspace))
    assert live.get_attribute("data-snapshot").endswith(f"/dashboard/overview/{workspace}")
    assert live.get_attribute("data-channel") and live.get_attribute("data-key") and live.get_attribute("data-token")
    expect(live.locator("#overview-status")).to_have_text("Live")
    expect(overview.locator(".overview-kpi").first.locator("strong")).to_have_text(str(subscribers))
    table = overview.locator('section[aria-labelledby="subscribers-title"] tbody')
    if own_email:
        expect(table).to_contain_text(own_email)
    if other_email:
        expect(table).not_to_contain_text(other_email)
    if subscribers:
        expect(overview.locator("#growthChart")).to_be_visible()
        page.wait_for_function("""expected => {
            const element = document.querySelector('#overview-chart-data');
            if (!element) return false;
            const values = JSON.parse(element.textContent).growthValues;
            return values.length && Number(values[values.length - 1]) === expected;
        }""", arg=subscribers)
        expect(overview.locator('section[aria-labelledby="growth-title"] tbody tr').last).to_contain_text(str(subscribers))


def verify_replies(left, right, fixture, base, accounts):
    # Enter through the shared navigation and receive a signed reply while the inbox is open.
    left.get_by_role("link", name="Replies", exact=True).click()
    expect(left.locator("#replies-status")).to_have_text("Live", timeout=15000)
    expect(left.locator("#reply-list .wb-empty-record")).to_be_visible()
    signed = fixture("left", "reply-history")
    expect(left.locator("#reply-list tbody tr")).to_have_count(25)
    headers = {"Content-Type": "application/json", "X-Outreach-Timestamp": signed["timestamp"],
               "X-Outreach-Signature": signed["signature"]}
    for result in ("recorded", "duplicate"):
        response = left.request.post(base + "/api/outreach/events", headers=headers, data=signed["body"])
        assert response.ok and response.json()["status"] == result
    newest = left.locator("#reply-list tbody tr").first
    expect(newest).to_contain_text("respondent@example.test")
    link = newest.get_by_role("link", name="A new answer")
    assert right.request.get(link.get_attribute("href")).status == 404
    assert right.request.get(base + f"/replies/snapshot/{accounts[0]['workspace']}").status == 403
    other_inbox = right.request.get(base + "/replies")
    assert other_inbox.ok and "A new answer" not in other_inbox.text()
    link.click()
    expect(left.locator(".wb-reply-text")).to_have_text("First line\n<b>Plain text</b>")
    assert left.locator(".wb-reply-text b").count() == 0
    left.get_by_role("link", name="Back to replies").click()
    left.locator('#reply-list .pagination a[href$="page=2"]').first.click()
    expect(left.locator("#reply-list tbody tr")).to_have_count(1)
    left.locator("#reply-list tbody a").click()
    expect(left.get_by_text("This reply was recorded without message text.")).to_be_visible()
    print("Verified signed reply ingestion, live inbox, retry deduplication, historical pagination, message text and workspace isolation.", flush=True)


def verify(project, port, replies_only=False):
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
        overviews = []
        for side in ["left", "right"]:
            account = fixture(side, "user")
            accounts.append(account)
            context = browser.new_context(ignore_https_errors=True)
            page = context.new_page()
            page.goto(base + "/login", wait_until="domcontentloaded")
            page.locator('[name=email]').fill(account["email"])
            page.locator('[name=password]').fill(password)
            page.locator('button[type=submit]').click()
            if replies_only:
                pages.append(page)
                continue
            page.goto(base + "/live-activity", wait_until="domcontentloaded")
            expect(page.locator("#activity-status")).to_have_text("Live", timeout=15000)
            pages.append(page)
            overview = context.new_page()
            overview.goto(base + "/", wait_until="domcontentloaded")
            expect(overview.locator("#overview-status")).to_have_text("Live", timeout=15000)
            verify_overview(overview, account["workspace"], 0)
            overview.evaluate("window.__overviewTestMarker = true")
            overviews.append(overview)

        left, right = pages
        if replies_only:
            fixture("left", "contact")
            verify_replies(left, right, fixture, base, accounts)
            browser.close()
            return
        left_overview, right_overview = overviews
        contacts = '[data-count=contacts]'
        mirror = left.context.new_page()
        mirror.goto(base + "/live-activity", wait_until="domcontentloaded")
        expect(mirror.locator("#activity-status")).to_have_text("Live")
        other = accounts[1]["workspace"]
        assert left.request.get(f"{base}/live-activity/{other}").status == 403
        assert left.request.get(f"{base}/dashboard/overview/{other}").status == 403
        csrf = left.locator("#workspace-activity").get_attribute("data-token")
        forbidden = left.request.post(base + "/broadcasting/auth", form={
            "_token": csrf, "socket_id": "123.456",
            "channel_name": f"private-workspaces.{other}.users.{accounts[0]['id']}",
        })
        assert forbidden.status == 403
        assert left.request.get(base + "/preview-inbox/").status == 403
        print("Verified workspace membership on activity and overview snapshots, private subscriptions and the global preview inbox.", flush=True)

        requests = []
        left.on("request", lambda req: requests.append(req.url) if "/live-activity/" in req.url else None)
        overview_requests = [[], []]
        for index, overview in enumerate(overviews):
            overview.on("request", lambda req, index=index: overview_requests[index].append(req.url)
                        if "/dashboard/overview/" in req.url else None)
        left.wait_for_timeout(5500)
        assert not requests and not any(overview_requests), "Idle page made a periodic snapshot request"
        left_overview.bring_to_front()
        start = time.monotonic()
        left_contact = fixture("left", "contact")["email"]
        expect(left.locator(contacts)).to_have_text("1", timeout=5000)
        expect(mirror.locator(contacts)).to_have_text("1", timeout=5000)
        verify_overview(left_overview, accounts[0]["workspace"], 1, left_contact)
        assert left_overview.evaluate("window.__overviewTestMarker"), "Overview page reloaded after push"
        elapsed = time.monotonic() - start
        expect(right.locator(contacts)).to_have_text("0")
        verify_overview(right_overview, other, 0, other_email=left_contact)
        assert len(overview_requests[0]) == 1, "Expected one overview fetch after push"
        assert not overview_requests[1], "Other workspace fetched an overview after left push"
        left.wait_for_timeout(5500)
        assert not requests, "Live update made a snapshot request"
        assert len(overview_requests[0]) == 1 and not overview_requests[1], "Overview polled while idle"
        print(f"Committed contact update appeared in {elapsed:.2f}s via WebSocket; overview metric, list and chart refreshed without navigation.", flush=True)

        right_overview.bring_to_front()
        right_contact = fixture("right", "contact")["email"]
        expect(right.locator(contacts)).to_have_text("1", timeout=5000)
        verify_overview(right_overview, other, 1, right_contact, left_contact)
        assert right_overview.evaluate("window.__overviewTestMarker"), "Other overview page reloaded after push"
        verify_overview(left_overview, accounts[0]["workspace"], 1, left_contact, right_contact)
        assert len(overview_requests[1]) == 1 and len(overview_requests[0]) == 1, "Workspace overview isolation failed"
        print("Verified both workspaces keep their own recent subscriber rows and overview snapshots.", flush=True)

        # Stop only the disposable stack's socket server. HTTP and PostgreSQL stay available.
        supervisor = ["docker", "compose", "-p", project, "exec", "-T", "backend", "supervisorctl"]
        try:
            subprocess.run(supervisor + ["stop", "reverb"], check=True, capture_output=True)
            expect(left.locator("#activity-status")).to_have_text("Reconnecting…", timeout=20000)
            missed_contact = fixture("left", "contact")["email"]
        finally:
            subprocess.run(supervisor + ["start", "reverb"], check=True, capture_output=True)
        expect(left.locator("#activity-status")).to_have_text("Live", timeout=30000)
        expect(left.locator(contacts)).to_have_text("2")
        expect(mirror.locator(contacts)).to_have_text("2")
        verify_overview(left_overview, accounts[0]["workspace"], 2, missed_contact, right_contact)
        assert left_overview.evaluate("window.__overviewTestMarker"), "Overview page reloaded on reconnect"
        verify_overview(right_overview, other, 1, right_contact, missed_contact)
        assert len(requests) == 1, "Expected exactly one catch-up snapshot"
        assert len(overview_requests[0]) == 2, "Expected exactly one overview catch-up fetch"
        assert len(overview_requests[1]) == 2, "Other workspace should refresh once on reconnect"
        print("Verified reconnect catches up the missed change with one snapshot.", flush=True)

        browser.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    parser.add_argument("--replies", action="store_true", help="Verify signed ingestion and the Replies inbox")
    options = parser.parse_args()
    verify(options.project, options.port, options.replies)
