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
        expect(overview.locator('#growthChart-values li').last).to_contain_text(f"Subscribers {subscribers}")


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
    expect(content.locator(".analytics-conversion-counts strong")).to_have_count(2)
    expect(content.locator(".analytics-campaign-bars")).to_be_visible()
    expect(content.locator(".analytics-summary-grid a.analytics-summary-card[href]")).to_have_count(4)
    expect(content.locator("a.analytics-conversion-summary")).to_be_visible()
    assert content.locator(".analytics-dial-label strong").text_content().strip()
    for link in content.locator(".analytics-campaign-bars a.analytics-campaign-bar-row").all():
        assert urlparse(link.get_attribute("href")).path.startswith("/campaigns/")
    expect(content.locator(".analytics-forms-card table:visible, .analytics-campaign-card table:visible")).to_have_count(0)
    expect(page.locator(".analytics-live-totals .analytics-signal-group")).to_have_count(3)
    expect(page.locator(".analytics-live-totals [data-meter]")).to_have_count(10)
    expect(content.locator(".analytics-trend-chart svg polyline")).to_have_count(4)
    expect(content.locator(".analytics-trend-chart [data-analytics-day]")).to_have_count(30)
    expect(content.locator(".analytics-trend-chart [data-analytics-day] desc")).to_have_count(30)


def wait_analytics_revision(page, previous):
    page.wait_for_function(
        "previous => Number(document.querySelector('#analytics-content')?.dataset.revision) > previous",
        arg=previous, timeout=15000,
    )


def verify_campaigns(page, workspace):
    workbench = page.locator(".campaign-workbench")
    live = workbench.locator("#campaigns-live")
    content = workbench.locator("#campaign-list-content")
    expect(workbench).to_have_attribute("data-tab", "draft")
    expect(live).to_have_attribute("data-workspace", str(workspace))
    expect(live.locator("#campaigns-status")).to_have_text("Live", timeout=15000)
    snapshot = urlparse(live.get_attribute("data-snapshot"))
    assert snapshot.path.endswith(f"/campaigns/workbench/live/{workspace}")
    assert parse_qs(snapshot.query).get("tab") == ["draft"]
    expect(content).to_have_attribute("data-workspace", str(workspace))
    expect(content.locator(".campaign-trend-chart")).to_be_visible()
    expect(content.locator(".campaign-engagement-chart")).to_be_visible()
    expect(content.locator(".campaign-table")).to_be_visible()
    expect(content.locator(".campaign-health-card")).to_have_count(4)


def wait_campaign_revision(page, previous):
    page.wait_for_function(
        "previous => Number(document.querySelector('#campaign-list-content')?.dataset.revision) > previous",
        arg=previous, timeout=15000,
    )


def verify_generic_page(page, workspace, user):
    main = page.locator("#workspace-main")
    expect(main).to_have_attribute("data-live-workspace", str(workspace))
    expect(main).to_have_attribute("data-live-user", str(user))
    expect(main).to_have_attribute("data-live-state", "live", timeout=15000)
    assert int(main.get_attribute("data-live-revision")) >= 0


def wait_generic_revision(page, previous):
    page.wait_for_function(
        "previous => Number(document.querySelector('#workspace-main')?.dataset.liveRevision) > previous",
        arg=previous, timeout=15000,
    )


def verify_replies(left, right, fixture, base, accounts):
    # Enter through the shared navigation and receive a signed reply while the inbox is open.
    left.get_by_role("link", name="Replies", exact=True).click()
    expect(left.locator("#replies-status")).to_have_text("Live", timeout=15000)
    expect(left.locator("#reply-list .wb-empty-record")).to_be_visible()
    signed = fixture("left", "reply-history")
    pager = left.locator("#reply-list .wb-record-pages")
    expect(pager).to_have_attribute("data-total", "25")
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
    left.locator("main").get_by_role("link", name="All replies", exact=True).click()
    expect(pager).to_have_attribute("data-total", "26")
    expect(pager).to_have_attribute("data-fitted", "true")
    size = int(pager.get_attribute("data-page-size"))
    pager.get_by_role("link", name="2", exact=True).click()
    expect(pager).to_have_attribute("data-page", "2")
    expect(left.locator("#reply-list tbody tr")).to_have_count(min(size, 26 - size))
    left.locator("#reply-list tbody a").first.click()
    expect(left.locator(".wb-reply-text")).to_have_text("\u2014")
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
        campaign_ids = []
        pages = []
        overviews = []
        dashboards = []
        campaigns = []
        subscribers = []
        outreach = None
        editor = None
        for side in ["left", "right"]:
            account = fixture(side, "user")
            accounts.append(account)
            if not replies_only:
                campaign_ids.append(fixture(side, "campaign")["campaign"])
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
            campaign_page = context.new_page()
            fragments = []
            campaign_page.on("response", lambda response: fragments.append(response)
                             if "/campaigns/workbench/live/" in response.url else None)
            loaded = campaign_page.goto(base + "/campaigns", wait_until="domcontentloaded")
            assert loaded and loaded.status < 400, f"Campaigns page returned {loaded.status if loaded else 'no response'}"
            verify_campaigns(campaign_page, account["workspace"])
            assert len(fragments) == 1 and fragments[0].ok and 'id="campaign-list-content"' in fragments[0].text(), \
                "Campaigns did not receive a valid initial HTML fragment"
            campaign_page.evaluate("window.__campaignTestMarker = true")
            campaigns.append(campaign_page)
            subscriber_page = context.new_page()
            subscriber_page.goto(base + "/subscribers", wait_until="domcontentloaded")
            verify_generic_page(subscriber_page, account["workspace"], account["id"])
            subscriber_page.evaluate("window.__genericDocument = document")
            subscribers.append(subscriber_page)
            if side == "left":
                outreach = context.new_page()
                outreach.goto(base + "/outreach", wait_until="domcontentloaded")
                verify_generic_page(outreach, account["workspace"], account["id"])
                outreach.get_by_role("link", name="Add sender profile", exact=True).click()
                profile = outreach.frame_locator("iframe[data-workbench-form-frame]")
                profile.get_by_label("From name").fill("Unsaved local sender")
                profile.get_by_label("From name").focus()
                outreach.evaluate("window.__genericDocument = document")
                editor = context.new_page()
                editor.goto(base + f"/editor/campaigns/{campaign_ids[0]}", wait_until="domcontentloaded")
                verify_generic_page(editor, account["workspace"], account["id"])
                expect(editor.locator("#gjs")).to_be_visible(timeout=15000)
                editor.evaluate("window.__genericDocument = document; window.__gjsNode = document.querySelector('#gjs')")

        left, right = pages
        if replies_only:
            fixture("left", "contact")
            verify_replies(left, right, fixture, base, accounts)
            browser.close()
            return
        left_overview, right_overview = overviews
        left_dashboard, right_dashboard = dashboards
        left_campaigns, right_campaigns = campaigns
        left_subscribers, right_subscribers = subscribers
        generic_pages = {"left subscribers": left_subscribers, "right subscribers": right_subscribers,
                         "left outreach": outreach, "left editor": editor}
        contacts = '[data-count=contacts]'
        mirror = left.context.new_page()
        with mirror.expect_response(lambda response: "/analytics/content/" in response.url) as fragment:
            mirror.goto(base + "/analytics", wait_until="domcontentloaded")
        assert fragment.value.ok and 'id="analytics-content"' in fragment.value.text()
        verify_analytics(mirror, accounts[0]["workspace"])
        other = accounts[1]["workspace"]
        assert left.request.get(f"{base}/live-activity/{other}").status == 403
        assert left.request.get(f"{base}/analytics/content/{other}").status == 403
        assert left.request.get(f"{base}/campaigns/workbench/live/{other}").status == 403
        thumbnail_url = f"{base}/campaigns/workbench/thumbnail/{campaign_ids[0]}"
        thumbnail = left.request.get(thumbnail_url)
        assert thumbnail.ok and thumbnail.headers.get("content-type", "").startswith("image/svg+xml")
        assert b"<script" not in thumbnail.body().lower()
        assert b"&lt;script&gt;" in thumbnail.body().lower(), "Thumbnail did not escape subject markup"
        assert b"https://example.invalid/never-load.png" not in thumbnail.body()
        assert right.request.get(thumbnail_url).status == 404
        guest = browser.new_context(ignore_https_errors=True)
        try:
            assert urlparse(guest.request.get(thumbnail_url).url).path == "/login"
        finally:
            guest.close()
        expect(left_campaigns.locator(f'.campaign-table tr[data-campaign-id="{campaign_ids[0]}"] .campaign-thumbnail img')).to_be_visible()
        expect(right_campaigns.locator(f'.campaign-table tr[data-campaign-id="{campaign_ids[1]}"] .campaign-thumbnail img')).to_be_visible()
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
        campaign_requests = [[], []]
        for index, campaign_page in enumerate(campaigns):
            campaign_page.on("request", lambda req, index=index: campaign_requests[index].append(req.url)
                             if "/campaigns/workbench/live/" in req.url else None)
        generic_requests = {name: [] for name in generic_pages}
        for name, generic_page in generic_pages.items():
            generic_page.on("request", lambda req, name=name: generic_requests[name].append(req)
                            if req.headers.get("x-workspace-snapshot") else None)
        left.wait_for_timeout(5500)
        assert not requests and not any(overview_requests) and not any(dashboard_requests) and not any(analytics_requests) and not any(campaign_requests) and not any(generic_requests.values()), "Idle page made a periodic snapshot request"
        analytics_revisions = [int(page.locator("#analytics-content").get_attribute("data-revision")) for page in pages]
        campaign_revisions = [int(page.locator("#campaign-list-content").get_attribute("data-revision")) for page in campaigns]
        generic_revisions = {name: int(generic_page.locator("#workspace-main").get_attribute("data-live-revision"))
                             for name, generic_page in generic_pages.items()}
        left_meter_before = left.locator('[data-meter="contacts"]').evaluate("el => el.style.getPropertyValue('--share')")
        outreach.bring_to_front()
        profile.get_by_label("From name").focus()
        start = time.monotonic()
        left_contact = fixture("left", "contact")["email"]
        expect(left.locator(contacts)).to_have_text("1", timeout=5000)
        expect(mirror.locator(contacts)).to_have_text("1", timeout=5000)
        assert left.locator('[data-meter="contacts"]').evaluate("el => el.style.getPropertyValue('--share')") != left_meter_before, \
            "Analytics signal meter did not update with the live count"
        for name in ("left subscribers", "left outreach", "left editor"):
            wait_generic_revision(generic_pages[name], generic_revisions[name])
            assert generic_pages[name].evaluate("document === window.__genericDocument"), f"{name} reloaded after push"
        expect(left_subscribers.locator("#workspace-main")).to_contain_text(left_contact)
        expect(profile.get_by_label("From name")).to_have_value("Unsaved local sender")
        expect(profile.get_by_label("From name")).to_be_focused()
        assert editor.evaluate("document.querySelector('#gjs') === window.__gjsNode"), "Editor canvas was replaced"
        wait_analytics_revision(left, analytics_revisions[0])
        verify_analytics(left, accounts[0]["workspace"])
        wait_campaign_revision(left_campaigns, campaign_revisions[0])
        verify_campaigns(left_campaigns, accounts[0]["workspace"])
        assert left_campaigns.evaluate("window.__campaignTestMarker"), "Campaigns page reloaded after push"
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
        assert len(campaign_requests[0]) == 1 and not campaign_requests[1], "Campaign workspace isolation failed after left push"
        assert all(len(generic_requests[name]) == 1 for name in ("left subscribers", "left outreach", "left editor")), \
            f"Generic pages missed a private refresh: {generic_requests}"
        assert not generic_requests["right subscribers"], "Other workspace fetched a generic snapshot after left push"
        for name in ("left subscribers", "left outreach", "left editor"):
            req = generic_requests[name][0]
            assert req.headers.get("accept", "").startswith("text/html")
            assert req.headers.get("x-workspace-snapshot") == str(accounts[0]["workspace"])
            assert urlparse(req.url).path == urlparse(generic_pages[name].url).path
        assert int(right.locator("#analytics-content").get_attribute("data-revision")) == analytics_revisions[1]
        assert int(right_campaigns.locator("#campaign-list-content").get_attribute("data-revision")) == campaign_revisions[1]
        assert int(right_subscribers.locator("#workspace-main").get_attribute("data-live-revision")) == generic_revisions["right subscribers"]
        expect(right_subscribers.locator("#workspace-main")).not_to_contain_text(left_contact)
        left.wait_for_timeout(5500)
        assert not requests, "Live update made a snapshot request"
        assert len(overview_requests[0]) == 1 and not overview_requests[1], "Overview polled while idle"
        assert len(dashboard_requests[0]) == 1 and not dashboard_requests[1], "Dashboard polled while idle"
        assert len(analytics_requests[0]) == 1 and not analytics_requests[1], "Analytics polled while idle"
        assert len(campaign_requests[0]) == 1 and not campaign_requests[1], "Campaigns polled while idle"
        assert all(len(generic_requests[name]) == 1 for name in ("left subscribers", "left outreach", "left editor")) and \
            not generic_requests["right subscribers"], "Generic pages polled while idle"
        print(f"Committed contact update appeared in {elapsed:.2f}s via WebSocket; overview metric, list and chart refreshed without navigation.", flush=True)

        right_overview.bring_to_front()
        right_contact = fixture("right", "contact")["email"]
        expect(right.locator(contacts)).to_have_text("1", timeout=5000)
        wait_generic_revision(right_subscribers, generic_revisions["right subscribers"])
        expect(right_subscribers.locator("#workspace-main")).to_contain_text(right_contact)
        expect(left_subscribers.locator("#workspace-main")).not_to_contain_text(right_contact)
        wait_analytics_revision(right, analytics_revisions[1])
        verify_analytics(right, other)
        wait_campaign_revision(right_campaigns, campaign_revisions[1])
        verify_campaigns(right_campaigns, other)
        assert right_campaigns.evaluate("window.__campaignTestMarker"), "Other Campaigns page reloaded after push"
        verify_overview(right_overview, other, 1, right_contact, left_contact)
        verify_dashboard(right_dashboard, other, 1)
        assert right_dashboard.evaluate("window.__dashboardTestMarker"), "Other dashboard page reloaded after push"
        assert right_overview.evaluate("window.__overviewTestMarker"), "Other overview page reloaded after push"
        verify_overview(left_overview, accounts[0]["workspace"], 1, left_contact, right_contact)
        verify_dashboard(left_dashboard, accounts[0]["workspace"], 1)
        assert len(overview_requests[1]) == 1 and len(overview_requests[0]) == 1, "Workspace overview isolation failed"
        assert len(dashboard_requests[1]) == 1 and len(dashboard_requests[0]) == 1, "Workspace dashboard isolation failed"
        assert len(analytics_requests[1]) == 1 and len(analytics_requests[0]) == 1, "Workspace analytics isolation failed"
        assert len(campaign_requests[1]) == 1 and len(campaign_requests[0]) == 1, "Workspace Campaigns isolation failed"
        assert len(generic_requests["right subscribers"]) == 1 and \
            all(len(generic_requests[name]) == 1 for name in ("left subscribers", "left outreach", "left editor")), \
            "Generic workspace isolation failed"
        print("Verified scoped private refresh on Subscribers, Outreach and editor without losing the active input or canvas.", flush=True)
        print("Verified both workspaces keep their own recent subscriber rows and overview snapshots.", flush=True)

        # Stop only the disposable stack's socket server. HTTP and PostgreSQL stay available.
        generic_before_reconnect = {name: int(generic_page.locator("#workspace-main").get_attribute("data-live-revision"))
                                    for name, generic_page in generic_pages.items()}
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
        for name in ("left subscribers", "left outreach", "left editor"):
            wait_generic_revision(generic_pages[name], generic_before_reconnect[name])
        expect(left_subscribers.locator("#workspace-main")).to_contain_text(missed_contact)
        expect(profile.get_by_label("From name")).to_have_value("Unsaved local sender")
        assert editor.evaluate("document.querySelector('#gjs') === window.__gjsNode"), "Editor canvas was replaced on reconnect"
        verify_analytics(left, accounts[0]["workspace"])
        verify_campaigns(left_campaigns, accounts[0]["workspace"])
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
        assert len(campaign_requests[0]) == 2 and len(campaign_requests[1]) == 2, "Campaigns should refresh once on reconnect"
        assert all(len(events) == 2 for events in generic_requests.values()), \
            "Generic pages should catch up once on reconnect"
        print("Verified reconnect catches up the missed change with one snapshot per subscribed page.", flush=True)

        browser.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--project", required=True)
    parser.add_argument("--port", type=int, default=18443)
    parser.add_argument("--replies", action="store_true", help="Verify signed ingestion and the Replies inbox")
    options = parser.parse_args()
    verify(options.project, options.port, options.replies)
