# Local performance and infrastructure review

17 December 2026. Main runs on port 8443. The volume fixture runs on port 19443 with 50,528 leads, 82,536 messages, 91 campaigns and 25 users. All six local containers reported healthy. SHA-256 checks matched the 22 installed application files in each backend to the tested files. The running containers were updated in place. Future image builds need the updated source.

## Browser measurements

Edge, 1500 by 940 pixels, one signed-in browser, three navigations per route in each run. Load times and time to first byte are medians in milliseconds. These small samples include variation from the Windows host, Docker and page caching. The load event precedes some asynchronous updates. These are local observations, unsuitable for a production capacity estimate.

| Page | Earlier load | After changes | Repeat load | Repeat first byte |
| --- | ---: | ---: | ---: | ---: |
| Dashboard | 538 | 325 | 527 | 211 |
| Templates | 177 | 501 | 642 | 274 |
| Signup forms | 201 | 483 | 392 | 172 |
| Audience | 218 | 385 | 405 | 236 |
| Lists | 196 | 317 | 415 | 252 |
| Leads | 798 | 1531 | 1500 | 583 |
| Campaigns | 244 | 578 | 516 | 216 |
| Campaign recipients | 651 | 306 | 546 | 277 |
| Outreach | 192 | 313 | 367 | 207 |

The dashboard and recipients loaded faster in this comparison. The other seven had higher medians. Leads took 1,116 to 2,107 ms across the two post-change runs. A Windows sample showed 1.55 GB free disk space and nearly full CPU utilization across eight logical processors. Docker reported no build cache to reclaim. This sample alone cannot attribute the timing differences to a single cause. Browser traces showed significant style and layout work for 100 rows. Experiments with fixed widths and automatic content visibility gave inconsistent benefits, so the existing responsive table layout stays in place. The next performance check should compare identical browser and host conditions with repeated runs, including separate database, Blade and browser rendering measurements.

## Repeatable improvements

- The second unchanged dashboard read performed zero repeated message or lead aggregate queries, down from seven. Direct and cached totals matched. Entries expire after 60 seconds and are scoped by workspace and period, with revision and month checks. Recipient filters and transaction snapshots bypass this cache. Expired database cache entries are scheduled for hourly cleanup.
- Dashboard, campaign list and recipient pages skipped a duplicate first render with a private, no-store 204 response when the viewer and revision matched. Explicit refreshes still returned data.
- The initial campaign list requested 2 of 16 previews. Before the change it requested all 16. The first and last images loaded on scroll.
- A pointer move on a lead link made 17 computed style reads, down from 87. The scroll handle, tag popover, second page and resize tests passed. Leads, messages, replies and records retained 100 rows per full page.
- The browser tab uses the workbench paper-plane logo. The default icon and a custom lime palette passed browser pixel checks. Public signup pages use the static logo.

## Configuration and focused defensive checks

- Caddy fronts one Apache/PHP backend per local stack. The optional two-web configuration passed isolated round-robin, simulated failure and recovery with two disposable responders. The active deployment has no web or database failover. Enabling the alternative topology requires a planned rollout. The health path now checks database access without creating a login session. The QA probe returned 200 without a session cookie.
- PostgreSQL 16 holds application data, cache, encrypted sessions and the queue. Redis is unused. At inspection each database had four connections out of 100, a cumulative buffer hit rate above 99%, autovacuum enabled, zero deadlocks, zero invalid indexes and no waiting locks. No pending migrations were observed. Buffer hit rate alone cannot demonstrate query speed.
- Both queues were empty. QA had zero failed jobs. Main retained four historical SMTP scheme errors from 7 December. No messages were retried or deleted. Supervisor services were running. Backup checksums passed for the database and file archives. This check omitted a restore drill.
- Offline tests exercised the registered Laravel middleware with dummy identities and in-memory counters. The next request after each allowance returned HTTP 429 with a retry time. The checks cover rule behavior. Distributed enforcement across replicas under concurrent traffic remains unmeasured.

| Policy | Allowance per minute | Key |
| --- | ---: | --- |
| Account actions including login | 12 | IP |
| Broadcast authorization | 60 | User or IP |
| Ordinary writes | 90 | User or IP |
| Editor uploads | 12 | User |
| Outreach events | 120 | IP |

The general web rule exempts ordinary safe reads. Route inspection also showed separate API and signup limits. Debug mode was off, secure session cookies were enabled, and CSRF middleware was configured. The cache regression used isolated dummy workspaces to check filtered requests, periods, stale revisions, expiration and transaction bypass. This review covered selected controls only. It did not include live attack traffic, external delivery, full dependency assurance, a complete application security assessment or a production load test.

## Repeating the checks

Use the local seeded QA workspace for the Edge scripts in `infra/tests`. They read the existing local QA login file and require Playwright and Edge. The fixed report ID in the test belongs to this QA fixture.

```powershell
npm.cmd --prefix resources/live run build
py -3 -B infra/tests/marketing_initial_views.py
py -3 -B infra/tests/marketing_live_lists.py
py -3 -B infra/tests/marketing_table_fill.py
py -3 -B infra/tests/marketing_thumbnails.py
py -3 -B infra/tests/marketing_brand.py
py -3 -B infra/tests/marketing_navigation_speed.py
```

The QA-only `marketing_dashboard_speed.php` compares aggregates and rolls back its revision change. The QA-only `stateless_health.sh` checks the internal readiness response. The isolated checks are `marketing_cache_guards.php`, `isolated_limits.php` and `isolated_balance.sh`. They used disposable read-only containers with networking disabled, limited resources, no application secrets, and a private scratch directory. The load balancing check uses only loopback inside its disposable container.
