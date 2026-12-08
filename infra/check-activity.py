"""Two real browser sessions against a disposable recovery stack. Uses synthetic accounts only."""
import argparse
import json
import secrets
import subprocess
import time
from urllib.parse import parse_qs, urlparse

from playwright.sync_api import sync_playwright, expect


def verify_overview(page, workspace, subscribers, own_email=None, other_email=None):
    overview = page.locator(".workbench-overview")
    live = page.locator("#overview-live")
    expect(overview).to_have_attribute("data-workspace", str(workspace))
    expect(live).to_have_attribute("data-workspace", str(workspace))
    assert live.get_attribute("data-snapshot").endswith(f"/dashboard/overview/{workspace}")
    assert live.get_attribute("data-channel") and live.get_attribute("data-key") and live.get_attribute("data-token")
    expect(live.locator("#overview-status")).to_have_text("Live")
    expect(overview.locator(".overview-kpi").first.locator("strong")).to_have_text(str(subscribers), timeout=15000)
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


def verify_dashboard(page, workspace, subscribers):
    dashboard = page.locator(".workbench-overview[data-dashboard]")
    live = dashboard.locator("#overview-live")
    expect(dashboard).to_have_attribute("data-workspace", str(workspace))
    expect(live).to_have_attribute("data-workspace", str(workspace))
    snapshot = urlparse(live.get_attribute("data-snapshot"))
    assert snapshot.path.endswith(f"/dashboard/overview/{workspace}")
    assert parse_qs(snapshot.query).get("dashboard") == ["1"]
    expect(live.locator("#overview-status")).to_have_text("Live", timeout=15000)
    for metric in ("sent", "delivered", "subscribed", "unsubscribed"):
        expect(dashboard.locator(f'.dashboard-metric[data-metric="{metric}"]')).to_be_visible()
    expect(dashboard.locator('.dashboard-metric[data-metric="subscribed"] strong')).to_have_text(str(subscribers), timeout=15000)


def verify_analytics(page, workspace):
    root = page.locator("#workspace-activity")
    content = page.locator("#analytics-content")
    expect(root).to_have_attribute("data-workspace", str(workspace))
    expect(root.locator("#activity-status")).to_have_text("Live", timeout=15000)
    assert urlparse(root.get_attribute("data-snapshot")).path.endswith(f"/live-activity/{workspace}")
    assert urlparse(root.get_attribute("data-analytics-snapshot")).path.endswith(f"/analytics/content/{workspace}")
    expect(content).to_have_attribute("data-workspace", str(workspace))
    for selector in (".analytics-trend-chart", ".analytics-delivery-card", ".analytics-engagement-card",
                     ".analytics-forms-card", ".analytics-campaign-card"):
        expect(content.locator(selector).first).to_be_visible()
    expect(content.locator(".analytics-trend-chart svg polyline")).to_have_count(4)
    expect(content.locator("#analytics-chart-data tbody tr")).to_have_count(30)


def wait_analytics_revision(page, previous):
    page.wait_for_function(
        "previous => Number(document.querySelector('#analytics-content')?.dataset.revision) > previous",
        arg=previous, timeout=15000,
    )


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
        dashboards = []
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
            with page.expect_response(lambda response: "/analytics/content/" in response.url) as fragment:
                page.goto(base + "/analytics", wait_until="domcontentloaded")
            assert fragment.value.ok and 'id="analytics-content"' in fragment.value.text()
            verify_analytics(page, account["workspace"])
            pages.append(page)
            overview = context.new_page()
            overview.goto(base + "/campaign-reports", wait_until="domcontentloaded")
            expect(overview.locator("#overview-status")).to_have_text("Live", timeout=15000)
            verify_overview(overview, account["workspace"], 0)
            overview.evaluate("window.__overviewTestMarker = true")
            overviews.append(overview)
            dashboard = context.new_page()
            dashboard.goto(base + "/", wait_until="domcontentloaded")
            verify_dashboard(dashboard, account["workspace"], 0)
            dashboard.evaluate("window.__dashboardTestMarker = true")
            dashboards.append(dashboard)

        left, right = pages
        if replies_only:
            fixture("left", "contact")
            verify_replies(left, right, fixture, base, accounts)
            browser.close()
            return
        left_overview, right_overview = overviews
        left_dashboard, right_dashboard = dashboards
        contacts = '[data-count=contacts]'
        mirror = left.context.new_page()
        with mirror.expect_response(lambda response: "/analytics/content/" in response.url) as fragment:
            mirror.goto(base + "/analytics", wait_until="domcontentloaded")
        assert fragment.value.ok and 'id="analytics-content"' in fragment.value.text()
        verify_analytics(mirror, accounts[0]["workspace"])
        other = accounts[1]["workspace"]
        assert left.request.get(f"{base}/live-activity/{other}").status == 403
        assert left.request.get(f"{base}/analytics/content/{other}").status == 403
        assert left.request.get(f"{base}/dashboard/overview/{other}").status == 403
        csrf = left.locator("#workspace-activity").get_attribute("data-token")
        forbidden = left.request.post(base + "/broadcasting/auth", form={
            "_token": csrf, "socket_id": "123.456",
            "channel_name": f"private-workspaces.{other}.users.{accounts[0]['id']}",
        })
        assert forbidden.status == 403
        assert left.request.get(base + "/preview-inbox/").status == 403
        print("Verified workspace membership on analytics, activity and overview snapshots, private subscriptions and the global preview inbox.", flush=True)

        requests = []
        left.on("request", lambda req: requests.append(req.url) if "/live-activity/" in req.url else None)
        analytics_requests = [[], []]
        for index, page in enumerate(pages):
            page.on("request", lambda req, index=index: analytics_requests[index].append(req.url)
                    if "/analytics/content/" in req.url else None)
        overview_requests = [[], []]
        for index, overview in enumerate(overviews):
            overview.on("request", lambda req, index=index: overview_requests[index].append(req.url)
                        if "/dashboard/overview/" in req.url else None)
        dashboard_requests = [[], []]
        for index, dashboard in enumerate(dashboards):
            dashboard.on("request", lambda req, index=index: dashboard_requests[index].append(req.url)
                         if "/dashboard/overview/" in req.url else None)
        left.wait_for_timeout(5500)
        assert not requests and not any(overview_requests) and not any(dashboard_requests) and not any(analytics_requests), "Idle page made a periodic snapshot request"
        analytics_revisions = [int(page.locator("#analytics-content").get_attribute("data-revision")) for page in pages]
        left_overview.bring_to_front()
        start = time.monotonic()
        left_contact = fixture("left", "contact")["email"]
        expect(left.locator(contacts)).to_have_text("1", timeout=5000)
        expect(mirror.locator(contacts)).to_have_text("1", timeout=5000)
        wait_analytics_revision(left, analytics_revisions[0])
        verify_analytics(left, accounts[0]["workspace"])
        verify_overview(left_overview, accounts[0]["workspace"], 1, left_contact)
        verify_dashboard(left_dashboard, accounts[0]["workspace"], 1)
        assert left_dashboard.evaluate("window.__dashboardTestMarker"), "Dashboard page reloaded after push"
        assert left_overview.evaluate("window.__overviewTestMarker"), "Overview page reloaded after push"
        elapsed = time.monotonic() - start
        expect(right.locator(contacts)).to_have_text("0")
        verify_overview(right_overview, other, 0, other_email=left_contact)
        verify_dashboard(right_dashboard, other, 0)
        assert len(overview_requests[0]) == 1, "Expected one overview fetch after push"
        assert not overview_requests[1], "Other workspace fetched an overview after left push"
        assert len(dashboard_requests[0]) == 1 and not dashboard_requests[1], "Dashboard workspace isolation failed after left push"
        assert len(analytics_requests[0]) == 1 and not analytics_requests[1], "Analytics workspace isolation failed after left push"
        assert int(right.locator("#analytics-content").get_attribute("data-revision")) == analytics_revisions[1]
        left.wait_for_timeout(5500)
        assert not requests, "Live update made a snapshot request"
        assert len(overview_requests[0]) == 1 and not overview_requests[1], "Overview polled while idle"
        assert len(dashboard_requests[0]) == 1 and not dashboard_requests[1], "Dashboard polled while idle"
        assert len(analytics_requests[0]) == 1 and not analytics_requests[1], "Analytics polled while idle"
        print(f"Committed contact update appeared in {elapsed:.2f}s via WebSocket; overview metric, list and chart refreshed without navigation.", flush=True)

        right_overview.bring_to_front()
        right_contact = fixture("right", "contact")["email"]
        expect(right.locator(contacts)).to_have_text("1", timeout=5000)
        wait_analytics_revision(right, analytics_revisions[1])
        verify_analytics(right, other)
        verify_overview(right_overview, other, 1, right_contact, left_contact)
        verify_dashboard(right_dashboard, other, 1)
        assert right_dashboard.evaluate("window.__dashboardTestMarker"), "Other dashboard page reloaded after push"
        assert right_overview.evaluate("window.__overviewTestMarker"), "Other overview page reloaded after push"
        verify_overview(left_overview, accounts[0]["workspace"], 1, left_contact, right_contact)
        verify_dashboard(left_dashboard, accounts[0]["workspace"], 1)
        assert len(overview_requests[1]) == 1 and len(overview_requests[0]) == 1, "Workspace overview isolation failed"
        assert len(dashboard_requests[1]) == 1 and len(dashboard_requests[0]) == 1, "Workspace dashboard isolation failed"
        assert len(analytics_requests[1]) == 1 and len(analytics_requests[0]) == 1, "Workspace analytics isolation failed"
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
        verify_analytics(left, accounts[0]["workspace"])
        verify_overview(left_overview, accounts[0]["workspace"], 2, missed_contact, right_contact)
        verify_dashboard(left_dashboard, accounts[0]["workspace"], 2)
        assert left_overview.evaluate("window.__overviewTestMarker"), "Overview page reloaded on reconnect"
        verify_overview(right_overview, other, 1, right_contact, missed_contact)
        verify_dashboard(right_dashboard, other, 1)
        assert len(requests) == 1, "Expected exactly one catch-up snapshot"
        assert len(overview_requests[0]) == 2, "Expected exactly one overview catch-up fetch"
        assert len(overview_requests[1]) == 2, "Other workspace should refresh once on reconnect"
        assert len(dashboard_requests[0]) == 2 and len(dashboard_requests[1]) == 2, "Dashboards should refresh once on reconnect"
        assert len(analytics_requests[0]) == 2 and len(analytics_requests[1]) == 2, "Analytics should refresh once on reconnect"
        print("Verified reconnect catches up the missed change with one snapshot.", flush=True)

        browser.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    parser.add_argument("--replies", action="store_true", help="Verify signed ingestion and the Replies inbox")
    options = parser.parse_args()
    verify(options.project, options.port, options.replies)
