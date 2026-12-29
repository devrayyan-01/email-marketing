# Local readiness checks

## 29 December 2026

### Campaign navigation and automation coverage

- Edge verified seven stage filters without replacing the sidebar, calendar switching, Back, the mobile drawer, individual campaign tools, the Reports section, both delivery queues and the Add mailbox link. Campaign row checks covered five sizes with wheel, keyboard and end-of-table scrolling. The main layout sweep covered six screens in both themes. The wider inspection covered fifteen destinations between 320 and 1280 px.
- Edge saved a reusable template, a starter journey and a blank journey with approval and email steps. A separate test looked up a lead in Simulation and checked the resulting table. No saved journey was activated. The empty runs page had no lead history to open. The separate transactional test rendered populated history.
- Run `php infra/tests/automation_inventory.php` in the local QA backend. It checked nine saved journeys and eight templates in a read-only database transaction. Templates used a temporary in-memory list selection. Each simulation samples one member and traverses a predicted path.
- The QA engine fixture passed 48 checks, including enrollment, waits, decisions, approval and role restrictions, published revisions, replies, opt-outs, goals and duplicate prevention. The independent PostgreSQL scale test passed 17 checks including event triggers, 100,000 unique enrollments across two journeys and 600 contested runs with one alert each. These are simulated runs, not delivered emails.
- Local Outreach sequence 108 completed. Mailpit received Welcome and Next steps for a synthetic recipient. Both counters were checked and the sequence was left paused. External delivery remains untested.

### Campaign controls and local journeys

- PHP 8.4.29 and PostgreSQL 16 passed 60 tests with 282 assertions. Coverage includes campaign-specific holds, owner and manager permissions, foreign workspaces, stale workspace submissions, the workspace stop, sender filtering and the campaign table?s rendered status.
- In Edge, the Business owner opened Controls for a synthetic draft, paused it, verified the Paused badge, filtered by Delivered, resumed and confirmed the draft remained unsent. The initial check found a raw Blade directive in the status column. The corrected page displays Draft.
- Run `py -3 infra/tests/responsive_records.py` on the seeded local QA app. The test covers light and dark mode at 1280, 768, 500, 390 and 320 px on six screens. It also checks the campaign actions menu, long subjects and simulated touch scrolling.
- The Business journey used `marketing_journey.py --workspace Business` and created synthetic list, email template, signup form, confirmed lead and targeted draft records containing `e268949f`. The separate `QA onboarding 4b1f5d73` sequence delivered Welcome and Next steps once each to local Mailpit. No provider was connected.
- The three-run navigation medians on the QA build with controls were 763 ms for Leads and 1,031 ms for Campaigns. Earlier measurements were 450 ms and 584 ms on this machine. Host load varied and the sample is small. Keep performance work open and compare under controlled conditions.

The [automation fix](https://github.com/devrayyan-01/email-marketing/actions/runs/52365948591) passed CI on PHP 8.3, 8.4 and 8.5. Local PHPUnit passed 51 tests with 175 assertions. Before this change, resuming a three-day wait made it due immediately and could retry other leads' queued messages. Both cases now have regression tests.

### Isolated startup and mail recovery

The Windows Git archive reproduced a startup failure. Removing the preview service also removed the backup and workspace activity programs because the section delimiter contained a carriage return. The startup filter now normalizes line endings and Git preserves LF for the supervisor configuration. The same filter retained all six required programs on the failing file. A fresh private boot passed health and the live delivery block.

The local TLS fixture interrupted a PHP sending process after acceptance and before completion. A replacement PHP process retained the original hold and refused to submit a second copy. This check uses a private relay. A supervised worker restart with real queue delays remains on the release checklist.

### Disposable browser run

Edge passed with 103 synthetic drafts. A status change in another tab reached the original list without duplicate controls. Only draft 005 on row 99 changed folder and status. The assigned reviewer persisted, the keyboard opened the row menu and page two contained three drafts. The waiting lead retained its deadline across pause and resume, removal appeared in history and the customer exited at the goal.

Use an isolated local Compose preview at https://localhost:19448 with a fresh database, generated local credentials, no email services and the backend restricted to the private network. Give it a unique Compose project name and separate volumes. Use a clean build containing both test files. Never target an existing workspace. The PHP fixture checks the app URL, the external flag, the simulation flag and the absence of contacts, campaigns and sending accounts.

1. Run `php infra/tests/control_fixture.php` in the preview backend with `QA_SIMULATION=1` for this command only.
2. On the host run `py -3 infra/tests/preview_controls.py PATH_TO_PREVIEW_PASSWORD_FILE` using the ignored password file for this disposable installation. The script requires local Edge and Playwright.
3. Run `py -3 infra/tests/preview_mailboxes.py PATH_TO_PREVIEW_PASSWORD_FILE` against the same disposable installation. The two placeholder mailboxes have no SMTP service. Check selection, limits, restart during pause, workspace stop and release, contact caps, audit and layout from 320 to 1920 pixels. Local Edge passed these checks. The expanded PHP suite passed 57 tests with 244 assertions on PHP 8.4.29 and PostgreSQL 16.
4. Use a fresh preview for another run. This check makes real changes to the synthetic campaigns and automation runs. It sends no emails.

### Responsive layout

Edge loaded the staged shell script and styles against the populated local QA app. The dashboard, Campaigns, Leads, sending control centre, Mailboxes, new automation, Audience, Templates, Outreach and mailbox creation passed document overflow checks at widths 320, 390, 768, 1024, 1080, 1440 and 1920. Wide tables remain independently scrollable. The campaign table check passed after wheel, Page Down and End navigation at 390, 1024, 1366, 1536 and 1920 pixels. These checks cover resizing in desktop Edge. Physical phones and other browser engines still need verification.

### Navigation baseline

Median of three Edge navigations at 1500 by 940 on the existing volume QA instance before the dependency upgrade. Times are in milliseconds. The rendering column measures style recalculation and layout. It overlaps load time. This is a local diagnostic sample, not a production speed estimate.

| Page | First byte | Load | Rendering |
|---|---:|---:|---:|
| Dashboard | 301 | 536 | 185 |
| Templates | 238 | 490 | 52 |
| Signup forms | 348 | 532 | 42 |
| Audience | 446 | 667 | 48 |
| Lists | 352 | 621 | 94 |
| Leads | 579 | 1318 | 583 |
| Campaigns | 665 | 1778 | 797 |
| Campaign recipients | 365 | 518 | 54 |
| Outreach | 204 | 389 | 61 |

A browser trace showed multiple layout passes on Campaigns and repeated style recalculation on Leads. Profile each change on the same fixture before altering worker counts or adding caching.

## 24 December 2026

[Local QA](https://localhost:19443/login) · [Hostinger and VPS setup](hostinger-setup.md) · [External delivery](external-delivery.md) · [Automation guide](automation-and-inbox.md)

## What was tested

| Area | Evidence | Result |
| --- | --- | --- |
| Browser navigation | Edge on the two local previews, including a 390 px mobile viewport | Folder and page icons, role navigation, campaign pages, operations and insights opened successfully. |
| Journey builder | `new_journey_views.py` and `automation_editor.py` | Full-screen canvas, panning, zoom controls, resetting, adding steps and canceling replacement worked. Saved and reopened a scratch-built QA draft with approval and email steps. Saved a reusable template and branching draft. |
| Templates and reports | `marketing_builders.py`, `campaign_sent_emails.py` and `automation_browser.py` | Email and animated signup previews, campaign sent-email details, pagination and Back worked. Reviewed eligibility for 50,515 selected leads without dispatching that audience. |
| Follow-up delivery | `marketing_followup.py` with Mailpit | One synthetic recipient received both messages in [QA onboarding 60525113](https://localhost:19443/outreach/sequences/97). Verified content, unsubscribe links and completion. The sequence was paused again. |
| Application logic | 19 standalone feature checks and six additional PHP checks | All 25 passed. Coverage included targeting, permissions, opt-outs, CRM, inbox, signup, campaign, reporting, journey and delivery rules. |
| Mail transport and recovery | `external_boot.py` with a disposable database, simulated SMTP and interrupted handoff checks | Passed password and OAuth SMTP fixtures, implicit TLS and STARTTLS. Rejected missing TLS or authentication. Tested temporary rejection and lost responses. |
| Provider and deployment checks | Provider bridge, feedback, simulated IMAP replies, token rotation, mailbox reconnect, external profile and VPS installer guard tests | Passed locally. Temporary bounces were recorded separately from permanent failures. |

## Consolidated navigation checks

Edge opened the 17 owner-visible directory entries on both local instances. The campaign report now has 12 metric filters in place of separate metric pages. Verified message previews, delivery history, campaign selection, isolation, export and paging through 1,501 sent messages. Delivery history and activity remain available from the report. The panel blocks remote assets in email previews.

Edge also checked the seven list filters, switching to Calendar and back, opening the new folder dialog, switching Lead List and Board with active criteria, and retaining a Messages search across the Drafts switch. Transactional QA tests exercised folder creation and assignment, schedule and archive rules, lead filters, workflow labels and emergency controls. They rolled back their changes.

## Before live use

The external profile was exercised locally with a cached application image and updated sources. The installer checks used simulated refusal cases. No public server was installed. The journey selected for one browser run had no enrollments, so that run skipped its individual execution-history check.

1. Provision a VPS and build the release image. Verify DNS, HTTPS, resource limits, worker health and restores on that server.
2. Choose a supported SMTP submission endpoint and configure reply collection separately. Presets suggest settings. They do not grant provider access. API-only providers need their own integration.
3. Test sender authentication, opt-outs, feedback, reply collection and inbox placement with approved pilot addresses. Measure load and adjust worker limits on the target VPS.
4. Authorize live sending only after reviewing the pilot. No real provider or public deployment was used in these checks.
