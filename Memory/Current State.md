---
type: current-state
project: "Email Marketing"
updated: 2026-12-29
---

# Email Marketing Current State

## 2026-12-29 Campaign navigation and journey tests

Restored the Campaigns tree with stage shortcuts and Calendar on the same list. The toolbar supplies stage links when the tree is collapsed. Report links remain under Reports. Automation runs render the held count correctly and Simulation uses the shared lead picker. Edge checked campaign navigation, draft editing, responsive layouts and simulation. All nine QA journeys and eight templates passed read-only simulation. Two concurrent workers enrolled 100,000 runs and produced one alert per contested run. Outreach sequence 108 completed with two messages in local Mailpit and was paused. No external delivery or saved journey activation. See [test notes](../docs/qa-external-readiness.md) and [operating steps](../docs/marketing-operations.md#use-a-campaign-in-a-journey).

## 2026-12-29 Campaign controls and QA

Owners and designated automation managers can inspect, pause and resume an individual campaign. Workspace and mailbox controls remain owner-only. See [operations](../docs/marketing-operations.md#choosing-what-to-pause). A regression test covers raw template text in campaign statuses. The local PostgreSQL suite passed 60 tests with 282 assertions. Edge exercised a draft pause and resume, sender-disabled preview, and six responsive pages across both themes. Synthetic Business records include e268949f and QA onboarding 4b1f5d73. No external delivery was enabled. Windows archive line endings previously removed backup and workspace activity programs from the external supervisor configuration. Startup now normalizes the file and Git preserves LF.

## 2026-12-29 Owner controls and mailbox warm-up

The owner can manage sending and mailbox limits from the sending control centre. Completed active UTC days of successful live campaign SMTP traffic replace elapsed days for the 25%, 50% and 100% stages. Existing mailboxes start at 25% on migration. Pause and usage survive restart. The shared shell uses the available width and a drawer up to 1024 px. Local PHP passed 57 tests with 244 assertions. Edge verified the owner controls and resizing on ten pages. See [operations](../docs/marketing-operations.md#mailbox-warm-up) and [QA evidence](../docs/qa-external-readiness.md). No external delivery or VPS configured.

## 2026-12-29 Dependency and automation checkpoint

One audited lock now passes PHP 8.3 through 8.5, superseding the PHP 8.3 dependency resolution in the 24 December CI repair. Three mailbox tests are included in PHPUnit. Individual resume preserves wait deadlines and only retries the selected lead. CI passed at a9c4947. Local PostgreSQL tests passed 51 tests with 175 assertions. Clean preview builds verified startup and a same-schema upgrade. Edge verified per-lead history and campaign controls on disposable fixtures. See [QA results](../docs/qa-external-readiness.md) and [remaining work](../docs/remaining-implementation.md). Prioritize Campaigns and Leads rendering and the local funnel and restart rehearsal. No external delivery or VPS deployment.

## 2026-12-24 Campaign table and report checkpoint

Campaign performance now opens under Reports. Dashboard no longer lists Campaigns or Leads in its sidebar. Local QA passed the five Edge suites, including 18 report destinations and whole campaign rows after scrolling at four sizes. The isolated PHP suite passed 46 tests with 146 assertions. GitHub confirmed all three PHP jobs for the CI repair at 3d788af. See [remaining implementation](../docs/remaining-implementation.md) for dependency advisories, final UI and automation checks, clean build and separate VPS verification. No launch or provider connection.

## 2026-12-24 Laravel CI repair

Reproduced missing workspace assets, repeated Postgres function creation after db:wipe and an obsolete invitation URL. The isolated PHP 8.4 and PostgreSQL 16 suite passed 46 tests with 146 assertions. CI builds the live asset, checks each PHP version independently and resolves compatible Symfony packages for 8.3 only. The Docker lock remains unchanged. Check the hosted matrix after pushing. A separate dependency update is needed for Composer audit findings.

## 2026-12-24 Consolidated navigation

Both local instances passed browser checks for 17 owner-visible report destinations, campaign List and Calendar, lead List and Board, and Messages. One campaign report now has 12 metrics, email previews and delivery history. Edge checked the 1,501-message QA fixture, CSV export, cross-workspace isolation and the campaign detail flow. Transactional checks covered folder assignment, calendar filters, archive guards, CRM stage and subscription filters, planning labels and send protection. See [handoff](../docs/marketing-system-handoff.md) and [QA notes](../docs/qa-external-readiness.md). Keep provider access and live sending off until the separate VPS and pilot are verified.

## 2026-12-24 Reports directory

Reports has a main sidebar tab with a searchable directory. QA Edge tested its 28 destinations and active navigation, including context links and roles scoped by the server. Next, consolidate campaign views and retain legacy links.

## 2026-12-24 Canvas and delivery checks

Both local previews have the full journey canvas, Start from scratch, folder and document icons, and expanded provider choices. External campaign SMTP now requires confirmed authentication. The external profile bounds worker resources. [Readiness checks](../docs/qa-external-readiness.md) records the Edge runs, 25 PHP checks, local two-message Mailpit sequence and isolated recovery checks. Real provider testing and VPS deployment remain pending. No external mail was enabled.

## 2026-12-24 Hostinger preparation

The existing plan includes web hosting, domain and email only. See [Hostinger setup](../docs/hostinger-setup.md). The Docker and PostgreSQL app needs a separate VPS. infra/prepare_vps.py defaults to a configuration check. Its explicit install path starts only private services. Hostinger Email and Titan mailbox suggestions are available on both local previews. Keep live sending off pending a provider permitting the intended messages and verified authentication, feedback and reply handling.

The Compose dry run, mocked installer guards, private Docker startup rehearsal and simulated SMTP checks passed. Both local Edge previews passed mailbox and navigation checks. No VPS was provisioned, DNS changed, provider connected or real message sent.

## 2026-12-24 pipeline and automation layouts

Sales pipeline pages each stage independently, 30 leads at a time. Search uses name, company and address. Manage leads keeps selections through live updates. The automation editor shares the app heading and fits the available height. Optional settings are under Schedule & goal.

Local main and QA Edge checks passed for the board, saved filters, selection, journey controls and save intent. Stage submissions were intercepted in Edge. The QA rollback suite verified CRM changes. The main operations browser check passed 21 routes and query variants. The selected QA journey had no enrolled leads for its history check.

## 2026-12-23 marketing operations and reporting

[Operations guide](../docs/marketing-operations.md) covers the owner sending controls, health and audit pages, campaign tools, CRM, journeys and analytics. Five migrations are installed on both local previews. Scheduled means future queued. Active includes due queued and sending campaigns. Neither can be archived. Recipient limits apply to the same email over 24 hours with the lower workspace or profile limit. Weekly and monthly reports are saved in-app for completed UTC periods. Conversion values and costs require manual entry.

The seven QA PHP scripts passed including populated journey history, pause and retry guards, workspace isolation, scheduled reports and campaign restoration. Edge checked the local main app at desktop and phone widths across 21 routes and query variants. Separate QA browser tests checked a leap-month calendar, CSV download, journey simulation, profiles and report pages. The QA browser journey had no runs, so populated history was verified in the rollback suite. A new main backup passed checksum and isolated restore checks with 79 tables and two workspaces. The local backup verification task runs at 03:00 while signed in with Docker running. No external delivery, provider onboarding, client portal or public deployment in this milestone.


## 2026-12-23 campaign sent email history

Opening a sent campaign now shows its Sent emails report. The matching report tab, campaign selector and secondary navigation keep the campaign in context. Rows open Message details with the submitted copy or a labeled historical reconstruction, plus recorded activity. Overview and Recipients remain available. The list uses 100 rows per page. Rebuild the route cache on update.

Local main and QA Edge checks passed for opening a campaign, preview and Back. The QA volume check sampled pages 1, 2 and 16 of a 1,501-send campaign and a second campaign. Main verified exclusion of unsent mail and a 404 for a campaign in another workspace. The QA table regression now checks deferred lead row actions instead of obsolete status selects and passed. No emails sent.


## 2026-12-23 table handles

Wide tables reveal a horizontal drag handle near their visible bottom edge, including just above pagination. Edge passed hover, drag, release, Home and no-overflow checks on local QA and main with infra/tests/table_scroll.py.


## 2026-12-23 campaign-specific reviewer assignments

This supersedes the standalone Campaign reviews and Assign reviewers pages described below. Use Reviewers on a saved draft or inside its editor. The owner can search, select multiple workspace members or save an empty selection. Assignment permits feedback only. The separate workspace requirement is now Approval settings under People & access. See [[Requirements]] and docs/automation-and-inbox.md.

Editor acceptance and Edge checks passed. Local QA verified multi-selection, draft isolation, saving, reopening and clearing reviewers. No email was sent.

## 2026-12-23 automation editor

The name, list and entry trigger are setup fields directly on the page. Step settings open on demand. Live workspace refreshes preserve the journey and the step being edited. Edge verified refresh, edit, cancel, add and remove at 1920, 1024 and 390 pixels on both local previews. QA also saved a template and inactive journey. See [[Requirements]].

## 2026-12-23 secondary navigation and separate pages

Permission control puts Role guide, Pending invitations, Automation managers and Campaign reviews under People & access. Assign reviewers is a child of Campaign reviews. Workspace role checks still apply. The editor no longer embeds team settings. Open a journey to see its editor and runs. Inbox separates history, notes and replies, lead details and the saved reply library. Mailbox setup and sending domains have their own pages.

Edge checks passed on the local main and QA previews at desktop and mobile sizes. The QA table and picker checks passed, including campaign filter retention, outreach, audience lists and reviewer selection. PHP editor, conversation and offline automation checks passed. No provider connection or live send was attempted. See [[Requirements]] and the guide in docs/automation-and-inbox.md.

## 2026-12-23 permission control and offline readiness

Supersedes the previous navigation and pending offline work. Main (8443) and QA (19443) have the migrations and refreshed workers. Permissions opens People & access. The workspace owner is Super Admin. Delegated Admins can change ordinary member and reviewer roles only. The owner grants manager authority separately on Permission control > Automation managers. Journeys have a dedicated page, no Outreach shortcut. The one-table rule is in [[Requirements]].

Verified with local Edge, role and delivery rollback checks, fake renewal and reply transports, and isolated PostgreSQL with 100,000 enrollments and 600 contested runs. The application graph was refreshed. [Guide and external work](../docs/automation-and-inbox.md) covers new trigger options, scoring, preferences and domain feedback. Provider authorization, external reputation checks, native outbound integrations and live delivery remain deferred. No external mailbox connection or launch.

## 2026-12-22 visual journeys and inbox

Local previews on 8443 and 19443 have the new migrations and cached routes. Owners and designated managers publish list journeys, approve and queue replies. Existing members enter by default. Revisions can hold existing runs or keep them moving on their saved path. Inbox includes assigned drafts, CRM stages, alerts and away holds. Mailbox setup uses an existing workspace SMTP service. See the [walkthrough and open work](../docs/automation-and-inbox.md).

QA Edge saved an inactive journey and template. A pre-send check counted 50,515 selected, 1,524 opted out and 48,991 eligible. Rollback checks, local provider fixtures, loopback SMTP and isolated PostgreSQL handoff tests passed. App graph refreshed. No external connection or launch. Next work includes provider onboarding, live diagnostics, deliverability, event enrollment and load rehearsal. Keep external delivery off until separately authorized.

## 2026-12-21 external SMTP retry protection

Campaign, follow-up and welcome submissions now reserve the message on an independent connection before SMTP body streaming. The record survives a worker rollback or a lost response. Preflight reports holds. Resolve only confirmed outcomes using the [recovery guide](../docs/external-delivery.md#5-review-uncertain-smtp-submissions) with workspace delivery disabled.

Offline loopback SMTP tests covered password and OAuth authentication, recipient refusal, lost acknowledgment and rollback. Disposable PostgreSQL 16 tests passed for dispatch through a fake relay, duplicate jobs, opt-outs, held attempts, recovery and quota accounting. No live provider or production rollout. Apply the migration before restarting external workers. Real provider validation remains pending.

## 2026-12-21 first contact and subscription state

New API leads and manual entries without tags start as Qualified prospects. The lead API reports prospect, subscribed or unsubscribed. A workspace email index supports case-insensitive matching. Existing duplicate addresses require manual review. A later opt-out invalidates an older pending signup. See the [operator guide](../docs/external-delivery.md).

Both local previews ran the migration and matched the ten changed runtime files. All six containers reported healthy. Main Edge checks covered lead entry, imports, filtering, list pickers and disabled external sending. QA passed API, signup, opt-out, analytics, list, campaign, tag and local Mailpit sequence checks. No external connection or launch.

## 2026-12-21 lead tags and recipient filters

This supersedes the separate lead status, CSV qualification and list type controls described below. Tags now holds Qualified or Unqualified, custom labels and the Cold outreach or Newsletter type. Existing status IDs are preserved. Campaign planning statuses stay separate. Filters offer At least one tag or All selected tags. Campaigns save explicit recipients at scheduling and recheck eligibility at dispatch. See the [beginner guide](../docs/beginners-guide.md).

Both local previews ran the migration. Edge checked Leads, imports, list filters and the disabled external delivery state on both. QA also covered campaign preview and Outreach selection, desktop and mobile list pickers, and rollback tests for tag matching, exceptions, draft recipients and opt-outs. No external delivery or public deployment.

## 2026-12-18 lead types and delivery controls

New leads default to Qualified. The CSV status choice includes matching rows. Cold outreach and Newsletter are separate from qualification. The new contact type defaults to Cold outreach on Add lead and CSV imports, with existing subscriptions preserved on import. List type filters targeting without changing individual subscriptions. The second permission import is optional. Off, Test and Live apply to external workspace mail under server limits. Test is optional before Live.

Both local previews were updated, including additive migrations, route and configuration caches. All six containers reported healthy. Edge checked eight paths on both installations and dashboard and recipient hydration on QA. Rollback checks passed for lead types, opt-outs, eligibility, workflow labels, workspace delivery, signed events, one-click opt-out and replies. A fresh isolated external boot passed with simulated SMTP. No real service was connected. See [handoff](../docs/marketing-system-handoff.md).

## 2026-12-18 external delivery preparation

The [external runbook](../docs/external-delivery.md) supersedes external connection instructions in the mailbox PDF. The separate Compose profile starts disconnected. Existing main and QA remain private preview installations. No external deployment or provider connection was made.

Fresh private boot using the cached PHP image plus updated source passed restricted database initialization, health, blocked preflight, consent import and rollback, STARTTLS with password and XOAUTH2, headers and hot stop. QA rollback tests covered signup, event correlation, alias handling, duplicate prevention, opt-out and ten local Mailpit sequence messages. Offline fixtures covered IMAP cursors, token rotation and SES mapping. The application graph was refreshed. Provider-specific authentication, public DNS and inbox acceptance remain unverified.

## 2026-12-18 mailbox setup guide

[Mailbox setup and your first campaign](../docs/mailbox-setup.md) and its [PDF edition](../docs/mailbox-setup.pdf) cover the preview inbox, Google Workspace and Amazon SES example, external integration work, controlled tests and launch checks. This documentation update leaves live delivery, mailbox synchronization and launch pending.

## 2026-12-18 follow-up on navigation and Leads

Main (8443) and QA (19443) received the workbench, Leads and bootstrap changes in place. Eight checked files matched per backend and all six containers were healthy. Laravel route and configuration caches are local to each container. Regenerate them after in-place route or configuration changes with the startup helper described in [[../docs/performance-checks]]. No Redis or topology change.

Leads keeps 100 rows and creates later controls on approach or focus. QA Edge verified search after live refresh, status and action targets, keyboard focus, row heights, scrolling, pagination, tags and the Messages dialog. The 50,528-lead fixture measured 572 ms median across six final loads versus a fresh 1,110 ms baseline. Host load varied. See the report for both nine-page runs and the separate rendering comparison. Main and QA browser checks also covered campaigns, recipients, outreach and step performance. No external delivery test.

## 2026-12-17 performance, infrastructure and browser icon

Main (8443) and QA (19443) received the tested files in place. All six containers were healthy and SHA-256 checks matched all 22 deployed files per backend. Include these changes on the next image rebuild. One Caddy frontend, one PHP backend and one PostgreSQL database per stack. Database cache, sessions and queue remain in use. The optional two-web configuration passed isolated simulated removal and recovery. No change to active topology.

Dashboard aggregate reuse is bounded by workspace, period, revision, month and a 60-second lifetime. QA confirmed no repeat aggregate queries. Browser tests passed for live first reads, on-demand campaign images, 100-row scrolling, tag display, the themed paper-plane favicon, recipient and follow-up reports. Rate policy and cache isolation passed offline focused checks. No external delivery or production load test. See [measurements and remaining issues](../docs/performance-checks.md). The latest nine-page sample improved dashboard and recipients, while other timings varied upwards. Leads still needs profiling on a quiet host. Four historical main SMTP failures remain untouched.

## Verified state

The local stack is running. The owner logged into the Business workspace over verified HTTPS. A subscribed WebSocket client received a Laravel event. A queued job processed after a service restart and the campaign scheduler resumed. A fresh recovery project matched the original workspace timestamp and queued-job output file, and passed the same login and push checks. Recovery was tested at container level. Windows reboot and external sending were outside this installation drill.

Business and Agency each have a Local preview SMTP service. The optional Mailpit inbox captured exactly three expected messages in a two-campaign test. The worker skipped an address that opted out after queuing in Business and submitted the same address for Agency. The unsubscribe form from a captured message updated only the sending workspace.

Verified three healthy containers and only one published port (frontend HTTPS on 8443). Both workspaces retained their campaigns and contacts, the application file checksum matched, and all seven captured previews survived the cutover. A separate local restore passed login, real-time push and the campaign opt-out check. Supervisor replaced a stopped worker in the recovery test. The temporary recovery containers were removed with their volumes retained. SendPortal now links subjects in Messages to a workspace-scoped body preview. The local operator inbox provides the original captured SMTP copy.

The local dashboard, historical reports, campaign editor, outreach and audience pages passed authenticated checks in the upgraded main installation. The isolated suite passed 44 tests and 137 assertions. Browser checks verified editing and reopening a saved design, private WebSocket updates and catch-up after a Reverb restart. The SMTP pilot verified suppression after queueing, consent confirmation, welcome delivery and invitation-only signup. Saved-segment refresh was tested with 501 contacts. API token values are shown once and new tokens are stored as digests. Both production JavaScript dependency sets and locked production Composer packages returned zero advisory findings at the time of this check.

The optional web-replica rehearsal completed 506 authenticated outreach requests at four concurrent clients with zero errors, including 261 requests after stopping one replica. The upgraded main backup restored into a separate empty database with matching counts for workspaces, campaigns, messages and migrations. The recovery copy passed login, dashboard, WebSocket, bulk enrollment and local SMTP campaign checks. See [[local-load-balancing]] for the measured percentiles and test scope.

Dashboard and sign-in open the campaign overview at /. The Analytics sidebar link opens /analytics; the old /live-activity URL redirects there. The authenticated installation check covers both pages.

The local workbench uses the inventory-style rounded sidebar. It opens with labels and remembers the width selected with the sidebar button. In compact mode, each sidebar icon immediately shows its name beside the rail on hover or keyboard focus. Escape dismisses the label. This replaces the earlier hover and keyboard-focus expansion. The sidebar navigation scrolls with the pointer wheel and hides its scroll handle in both desktop and touch layouts. The top appearance handle saves light, dark or automatic mode, inventory color presets and custom colors in the browser. The dashboard and campaign reports now subscribe to the same private workspace WebSocket channel as Live Activity. A newer revision triggers a scoped snapshot for the overview metrics, charts and lists. The browser also catches up on resubscription. A two-workspace browser test verified isolated recent subscriber lists, no snapshot traffic while idle and recovery after a WebSocket restart. Desktop Edge and emulated phone checks verified chart rendering, color persistence, scroll-handle keyboard control, and opening Live Activity from the touch drawer.

The original inventory-style theme used Inter (superseded by the Savtech typography below), a 164px/60px sidebar and an in-sidebar collapse control. Cyan is #22d3ee in both themes. Shared forms and dialogs use frosted surfaces with solid fallbacks. Audience setup and review settings expand on demand. Dashboard record tables stay open. Active and paused sequence filters were checked with in-memory records. Desktop and 390px mobile navigation, chart and appearance controls, login and WebSocket delivery passed on the rebuilt three-container installation. Future UI work follows the cross-project handbook in docs/ui-ux-design-handbook.txt in the Main Projects workspace.

Record tables flow vertically on the page with horizontal row dividers. All loaded rows are reachable by scrolling the page. Horizontal scrolling is available for wide tables, and template galleries retain their own viewport. Titles, counts and dates are above the table. The toolbar places Search and Filters together on the left and View on the right. This supersedes the five-row framed table layout.

The Replies tab lists individual signed inbound reply events for the current workspace, newest first. The list refreshes on its private WebSocket channel. A local recovery test verified 26 replies across two pages, a duplicate delivery, escaped plain text, a historical event without content and denial of cross-workspace access. An external inbound provider is still needed for actual mailbox replies.

Dashboard now uses the Upmail layout with monthly performance, filtered recipient metrics and CSV export. Historical charts and fixed-height campaign and subscriber lists remain on /campaign-reports. Analytics includes 7/30/90-day event trends, sent-message cohort rates, form submission and confirmation data, per-campaign results and live workspace totals. The local stack passed dashboard filter/export checks, analytics cohort checks and private WebSocket reconnection checks. Geographic information is not collected.

Dashboard, Analytics and Campaigns use labeled chart legends and expose exact values without visible duplicate chart tables or hover popups. Campaigns includes draft and sent views, filters, engagement outcomes, real campaign previews and an in-page Campaign editor. All dates includes older campaigns and keeps the chart at 90 days. Recovery tests verified preview isolation, push updates, reconnection and idle traffic. The campaign acceptance test verified old drafts and actual uploaded image rendering.

The original page background is retained. The workbench uses frosted containers and forms, neutral text, themed rounded actions and a pill-shaped Dashboard header matching the Savtech website. Record panels follow the inventory Desk with a 46px minimum row height, aligned figures and sticky headers. Draft and Sent use a neutral selected state and preserve the search and date range on tab changes. Verified desktop and mobile layouts, light and dark accents, equal rendered digit widths, internal table scrolling and the Dashboard, Analytics and Campaigns chart legends. Shared design preferences are in the Main Projects UI and UX handbook.

The local app now uses the Savtech website's self-hosted Space Grotesk for reading, controls and figures, and Orbitron for the brand and page titles. Figures have equal measured digit widths. Analytics groups form conversion, campaign comparison and workspace signals into linked charts. Shared frosted cards, forms and controls retain the original page canvas in light and dark mode. The ERP-style secondary sidebar follows the active module, supports independent collapse and links to contextual records or specific sections of a page. Dashboard, report pages, campaign filters and the mobile navigation passed both workbench browser suites. A separate local owner check followed 28 distinct secondary destinations and verified a mobile link opened its target form section.

Workspace pages now subscribe to private revision updates. Standard pages refresh after a change or reconnect while retaining edited fields and editor canvas state. Draft and Sent update in place. The isolated two-workspace and Replies browser checks verified private updates, recovery after reconnect and no idle polling.

Selecting a primary sidebar tab opens its section tree. Mobile shows the selected section inside the drawer, and the workspace header offers Back with a parent-page fallback for direct visits. Analytics appears once in the main navigation. Its summary shows the confirmation ring and counts, plus up to three campaigns with the most sends in the selected period. Click a chart to open the period's full breakdown or a campaign bar to open its native report. Page actions use controls and record navigation retains its natural text styling. Desktop and mobile browser checks covered the primary tabs, report destinations and Back, and the analytics calculation acceptance check passed.

The Analytics trend chart now owns the 7/30/90-day Filter control. KPI cards open workspace-scoped records for their own metric and selected send period. The daily trend and its legend use event dates. Dashboard metrics, monthly chart segments and gauges open the corresponding month or period. Email performance opens individual message outcomes, with the clicked row limited to the exact recipient across the selected calendar months. Local checks verified the chart filter at four widths and verified that late events and records from another workspace stay out of the wrong reports.

Dashboard owns one Records page for workspace messages and contacts. Analytics chart drill-downs open Dashboard Records with their date, metric and recipient filters. Older Analytics record URLs redirect there. Records appears once in navigation.

Each send, delivery, open and click in the Analytics trend opens records for that event date. Form conversion opens the matching signup form in Audience tools.

The secondary sidebar contains page destinations. A section with only its already-open page omits the secondary rail. Labels use 0.875rem and section titles use 0.9375rem. Shared table headers and record cells follow the current theme.

Campaign and list filters open from Filters. Selections apply immediately and typing applies after a short pause. Workspace list tables use quiet horizontal dividers, muted sticky headers, and tabular figures. Search this page narrows loaded rows. View changes visible columns. Campaign row actions open from an ellipsis menu. Column fields match the current page. Page-level filters run against the full workspace query.

The local workbench opens campaign creation, preview and design, subscriber, template, service, audience, outreach and account forms as Trivio-style dialogs. Full-page URLs remain available. Isolated browser checks verified mobile draft creation, visual design saves, validation with retained input, focus return and filtered list updates. The Dashboard map follows all preset and custom accents in light and dark modes.

Dashboard and Analytics now share a theme-colored, six-axis performance radar. Each percentage uses outcomes attributed to messages sent in the period. Dashboard compares month to date with last month; Analytics compares the selected 7, 30 or 90 days with the preceding period. Rate labels and chart sectors link to the current period's corresponding messages, including message-attributed unsubscribes. The analytics acceptance test checks cohort arithmetic, workspace isolation, empty denominators and matching report counts. Desktop and mobile browser checks covered the rate destinations and range controls.

Workspace signals use ten fixed-size dashes per row. Accent fill shows the fraction, including part of a dash when needed. The visible label is the exact count. Desktop and phone checks covered 300 of 1,000, 3 of 7, zero and full populations.

The full-width twelve-dash layout supersedes the ten short dashes. Workspace signals use the original 3px gaps, track height, and row padding. Only the fill represents the percentage. The visible label shows count / total, for example 300 / 1,000. Verified at 390px and 1440px.

Dashboard geography supports panning, country selection, and zoom over a theme-colored dotted map. Choosing an unrepresented country shows zero leads. Counted clusters expand to paginated contact names at close zoom. Locations come from each workspace contact's recorded country. The map and Performance overview align on the same desktop row.

Campaign status, campaign reports, and record details open the latest eligible workspace record directly. A searchable selector below the header switches records. An empty workspace shows an empty state. Creation and editing continue to use their parent-page dialogs.

Campaign status stays on the selected campaign for sent records and shows its current state and submitted message count. The campaign report remains a separate sidebar destination. Verified both destinations and browser Back on a local sent campaign.

## Table pages and navigation, December 11

The embedded table layout now uses numbered pages sized to the available viewport. This supersedes displaying every loaded row at once. Records shows the matching count beside its heading and a date range only for a dated report. Report, Duplicate, and Edit share compact row controls. Native lists with page filters omit duplicate column inputs. Daily email activity names the same daily counts in Analytics, the report and the sidebar.

Secondary navigation lists report and detail pages under their owning list or overview. The campaign report is under Sent campaigns and contains Recipients, Opens, Clicks, Bounces and Unsubscribes. Campaign status also applies to drafts and stays at the campaign section level. Page actions open from their existing controls.

Local browser checks covered desktop and phone layouts, light and dark themes, resizing and paging the daily report, and expanding the campaign report branch. The analytics and campaign backend acceptance scripts passed. Verification used the existing local Docker stack and read-only browser interactions.

Campaign status, report tabs and subscriber, message, reply and template details share the record selector. Locally verified campaign switching, historical subscribers, both themes, and server and browser pagination. Template and reply fixture checks used rolled-back transactions. Scroll handling tracks only an open action menu and table searches skip redundant column updates.

The local template editor has a block library, canvas, styling inspector and device previews. An authenticated browser check created a template, added a block, previewed, saved and reopened it, checked the phone layout, and removed the test record. Templates also opens the signup-form dialog. Audience groups segment creation and management above the existing signup forms and welcome sequences.

Subscriber details use an embedded summary table. Reply details and Outreach use labeled examples when real records are absent. The sender dialog inherits the active theme and shares the translucent form surface. Records, Subscribers, Campaigns and Messages each showed one visible search input, and Records returned a matching workspace address. The authenticated read-only workbench page suite passed on the rebuilt local installation.

## Leads, templates and automated follow-ups, December 14

Leads is the display name for the existing subscriber records. Leads and Campaigns support workspace-specific custom statuses, separate from subscription and delivery. Lists and tags and Audience tools can create a list. A list or segment can start a targeted draft. Templates now owns signup forms and welcome steps, superseding their earlier placement in Audience.

Outreach includes a searchable sequence page, message composition, delays, recipients, automatic enrollment, pause/resume, conditional steps, deterministic A/B variants and attributed replies and conversions. Both campaign and follow-up scheduler entries run every minute. A local rollback test directly invoked the scheduler and dispatch service with simulated delays and signed events. Mailpit captured ten expected messages. External sending is deferred.

The desktop and mobile workbench suite passed, including search focus during a live refresh. Additional checks covered account table widths, Outreach filters, dialog spacing and report colors in both themes. Analytics, campaigns, editor, workspace notifications, outreach, bulk enrollment and the journey checks passed. See [[marketing-system-handoff]] for the request register and verification boundaries.

## Follow-up schedule and status labels, December 15

Outreach displays the next subject and UTC due time using the same rules as dispatch. Timing and delivery rules can change on paused steps before first use. Status labels can be renamed in the Leads and Campaigns status dialog without losing assignments.

Nine local acceptance checks and the desktop and phone browser checks passed. In a separate test stack, automatic list enrollment produced the expected initial message and follow-up on consecutive scheduler ticks in Mailpit, with no failed jobs. The four-step test used synthetic engagement events and accelerated delays. External delivery and launch remain deferred. See [[marketing-system-handoff]].

## Toolbar alignment, December 15

Spacing belongs to action groups. The popup trigger no longer has a bottom margin. Leads, Lists and tags, lead details and Profile use aligned button groups with two columns on phones. Workspace and API token creation now sit with their table headings. On narrow screens the workspace switcher uses its icon to leave room for the title.

Alignment and overflow checks passed on ten pages from 320 to 1440 pixels and on lead details at 390 and 1440 pixels. Browser checks exercised the import and export menu and the status, list, workspace and token dialogs in light and dark themes. The standard workbench test now checks alignment and section insets.

## Tags and notifications, December 15

Lead lists share a compact tag with a consistent color per list ID. Notifications is a main tab with a five-item header menu. Replies, pending and sent email, delivery outcomes, leads and unsubscribes come from workspace records. Read markers are scoped to workspace, user and event. Existing records start unread. A live workspace event and a reconnect refresh the bell.

The migration ran locally and the updated files and built browser bundle were copied into the running email container. A future container recreation must use an image built from current source. Docker stayed running during cache cleanup. No production launch or external alert delivery was configured.

Focused desktop and phone checks passed for the bell, filters and tags. A simulated socket event refreshed the real notification endpoint. The notification feed, workspace events, list targeting and status acceptance checks passed. See [[marketing-system-handoff]].

## Campaign editor dialog, December 15

The campaign picker pairs a draft list and a workspace owner review pane inside the shared glass dialog. At phone widths the sections stack and draft actions sit below the name. The editor acceptance test checked draft navigation and owner and reviewer access in a rolled-back transaction. Headless checks covered empty and populated layouts from 320 to 1440 pixels, including a long title, team controls and the transition to New campaign. The running backend received the updated view and stylesheet without a restart.

## Browser and volume testing, December 15

A loopback-only QA installation on port 19443 holds synthetic Business history and the Agency browser examples. The main app remains on 8443. Confirmed signup, local personalized welcome delivery, cross-workspace unsubscribe isolation, signed replies and live reconnection passed. The volume fixture contains 50,000 generated leads, 24 test users and 82,500 historical messages. The final load pass completed 290 authenticated page requests across 1, 4, 8 and 16 concurrent clients. At 16 clients the 95th percentile was 6.55 seconds. Earlier timeout attempts and remaining limitations are recorded in [[marketing-qa-report]].

Lead listing and filter queries skip unused tag counts. Recent notifications limit sorted results per source. Template block insertion waits for the canvas and thumbnails use a scaled viewport. The country selector uses the available header space. Verified changes were copied into running containers. Rebuild from source before recreating them. No external delivery or public launch. The only configured remote remains the third-party upstream.

## Record coverage and shared people pickers, December 15

Both local installations received the searchable picker, per-draft reviewer assignments and statement-level list membership notifications. Existing owner and workspace reviewer rights are separate. A 50,513-lead rolled-back list check took 1.67 to 4.39 seconds after batching. Edge verified saved and removed reviewers and a five-lead QA list. The local QA stack alone retains example paused sequences and campaign history. Both workspaces passed a 32-destination navigation check. Eight main local destinations passed a focused smoke test. Draft messages and pending invitations remain empty until they exist. See [[marketing-qa-report]]. Rebuild before recreating containers. No external delivery or launch.

## Scrollable table pages and Audience performance, December 15

The shared 100-row page replaces viewport-sized batches. Edge verified sticky headings, consistent 51px lead rows, separate first and second pages, tag expansion and in-place history. Audience, Outreach, sequence details, Templates, users and workspaces have separate table views and sidebar branches. The QA workspace contains a paused two-step Product follow-up example with no enrollments. Grouped membership counts, two PostgreSQL indexes and a revision-scoped notification badge replace repeated work. Six QA Audience visits loaded in 144 to 316 ms in one local run. Status, targeting, editor, notifications and both Outreach acceptance scripts passed. The main local app passed 17 read-only browser destinations. Both local stacks have the code and migration. Rebuild images before recreating containers. The owner selected private devrayyan-01/email-marketing as origin. Upstream remains SendPortal. No public launch.

## Follow-up enrollment, December 16

The shared people picker accepts an already selected exact email and handles outside clicks after the target receives the click. Edge verified name and exact matches, bulk selection, exclusions and reviewer selection. The Business QA sequence 25 captured two local messages for one synthetic lead through the running scheduler. A separate resume check confirmed completion with no duplicate sends. The example is paused. The four-step PHP journey passed ten previews. The main localhost app received the picker script and passed 17 read-only browser destinations. No external delivery or launch.

## Cedar Studio browser simulation, December 17

In QA Business, campaign 150 targeted two of three new synthetic leads. Lina confirmed newsletter form 7 and workshop form 8. Sequences 26 and 27 enrolled her from lists 60 and 61 and completed with three total step sends. They remain active in QA. Amir opted out and Jo was excluded. Edge verified eight Mailpit captures, including two confirmation requests. No provider conversion events were submitted. See docs/cedar-funnel.md. Repeating an unsubscribe had changed the opt-out time. Both local apps received the timestamp fix. A repeat browser check and seven backend checks passed. No public launch.

## Shared form navigation, December 17

Shared workbench dialogs now offer Back. It returns to the previous form or the parent page, with a discard prompt for unsaved changes. Campaign preview returns to the saved draft editor after Save and continue. Both local stacks passed Edge checks for the prompt, restored focus, nested campaign creation and mobile list forms. The QA draft check intercepted the save and simulated its redirect without editing the record. The illustrated run is in docs/cedar-walkthrough.pdf. Its 18 distinct local destinations responded successfully.

## December 17, 2026 | Local builders, scheduling and training

The main and QA installations have the expanded preview, saved signup page designs, email block effects with static fallback, UTC scheduling and campaign Recipients table. The QA Business example includes Cedar's animated signup page and invitation. Edge verified the local guide links, the report's two recipients, signup and email editing, and calendar controls. Tests used local preview mail only. External rendering, delivery, inbound replies and provider conversion reporting remain unverified.

Live lists skip redundant first-connection redraws at the same workspace revision. QA and main passed the initial connection and explicit refresh checks on Leads, Audience, Templates and Outreach. QA passed the volume table and tag popover checks. Three-visit QA medians for Leads went from 2.48 s to 1.90 s. Results varied across routes and runs.

See docs/beginners-guide.md and the 32-page docs/beginners-guide.pdf for the 30 chapters, button reference and proposed 30-day plan. The recorded local demonstration is in docs/cedar-walkthrough.pdf. Public launch remains deferred.

## December 17, 2026 | Signup attribution and Outreach speed

Both local stacks have the indexed, nullable audience consent source message and refreshed workers. Edge verified Campaign report recipients and Outreach Step performance on both. The isolated Cedar sequence 26 now includes a synthetic June signup. Edge followed a delivered form link and confirmed the same address. Step 1 changed from zero to one confirmed signup with zero conversions. No historical credit was inferred.

The transaction-based Mailpit journey covered duplicate and pending consent, invalid attribution, a signup without purchase taking A, a synthetic provider conversion taking B, and a later purchase preserving both metrics. Store integration and external delivery remain unverified. Keep purchase routing dependent on provider feedback for the previous message.

The seven-tab QA check passed after limiting queries and forms to the visible tab. The sequence list dropped from 16 queries to 8 and performance from 17 to 9. The updated guide has 32 pages. See chapters 11 and 30.
