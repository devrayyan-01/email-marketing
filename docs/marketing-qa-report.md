# Email marketing QA report

17 December 2026 | Local build | Production launch deferred

The [Cedar Studio funnel report](cedar-funnel.md) covers the list-targeted invitation, confirmed newsletter signup, automated follow-ups, workshop registration, opt-out and excluded recipient.

**The tested marketing journey passed in Edge.** A visitor signed up, confirmed ownership through the local inbox, received a personalized welcome email and opted out. The same address stayed subscribed in the other workspace. Load tests identified latency under concurrent use. These results do not establish production capacity.

## December 16 follow-up check

Edge reproduced an enrollment failure when the lead search was already an exact email match. The radio option was already checked, so selecting it did not close the suggestions. Dismissing them on pointer down moved the submit button before the click finished. The shared picker now accepts a repeated selection and lets an outside click reach its target. The tests cover exact matches, name searches, selecting all matches, exclusions and reviewer changes.

In Business, open [QA onboarding](https://localhost:19443/outreach/sequences/25) to see the saved two-step sequence. Edge used **Add step** twice, selected the local SMTP service and enrolled one synthetic lead through **Recipients**. Both delays were zero hours. Mailpit captured both emails. The app recorded the welcome at 18:11:04 UTC and the follow-up at 18:12:01 UTC. Each body included the expected text and unsubscribe link. [Step performance](https://localhost:19443/outreach/sequences/25?view=performance) showed one send per step. A separate resume check let the scheduler mark the recipient Complete on its next tick. The sequence was paused again with no additional sends and zero pending or failed jobs. The four-step PHP journey separately passed ten local previews with accelerated time and synthetic events. All 17 main-app destinations passed the read-only Edge smoke check.

Reproduce with the seeded isolated Business workspace, local preview SMTP, queue worker and scheduler running. From the project root, run `py -3 infra/tests/marketing_pickers.py` for read-only checks and `py -3 infra/tests/marketing_followup.py` to create another sequence and two captured emails. The latter uses only the QA origin and the synthetic address in the Business fixture.

## Follow-up records and people pickers

The QA owner starts in Business. [Follow-up sequence](https://localhost:19443/outreach/browse/details), [Audience](https://localhost:19443/audience) and [Campaigns](https://localhost:19443/campaigns) reflect the current workspace.

- Edge checked 32 navigation destinations in each workspace. The earlier outreach tests used rolled-back records. Both workspaces now retain one paused three-step sequence, two recipients with historical activity, a reply, a source list and a segment. Each example report has six recipients, three opens, two clicks, one bounce and one unsubscribe. Both clicked URLs appear in the report.
- Before the December 16 follow-up run, Business totals were 50,511 leads and 82,512 messages. Agency had 13 leads and 12 messages. These totals supersede the counts in the original load run below. The historical examples are synthetic. No external delivery occurred.
- Create list supports name and email search, multiple picks, pasting addresses and choosing every match across pages. Edge saved five distinct leads in **QA example - Product update leads** after excluding one of six matching records. The sequence recipient picker accepts one lead or an existing audience. Creating a list does not change subscription consent.
- A full-workspace insert originally ran for more than 60 seconds before cancellation. PostgreSQL now updates the workspace once per bulk membership statement. Two rolled-back acceptance runs stored 50,513 memberships in 1.673 s and 4.390 s, including two temporary leads. These timings measure list creation and count verification.
- In the campaign editor, the workspace owner can assign additional members to a specific draft. Edge confirmed that two assignments persisted after reload and could be removed. No temporary assignments remain. Agency has only the owner, so its editor links to member management. The existing workspace-wide role controls are separate.
- A shared script replaced empty messages with a dash. Draft messages and pending invitations now retain visible empty states. No unsent messages or invitations were generated to fill these views.
- Application code and the two migrations were applied to both local installations. A separate read-only Edge pass checked eight main-app destinations, including opening the list picker from Audience and Lists and tags. Example records exist only on port 19443.

After the volume and workspace fixtures, run `php infra/tests/marketing_examples.php` inside the isolated QA backend. The script checks the local QA URL and simulation flag. The owner must be in Business for `py -3 infra/tests/marketing_pickers.py` from the project root.

## Inspect the saved data

[Open QA](https://localhost:19443) on the host computer. QA is a separate installation from the [main local app](https://localhost:8443). Use the QA owner account and switch workspaces from the header. Each installation keeps its own database. The test certificate may require local trust.

- **Agency** has [three saved email templates and two signup forms](https://localhost:19443/templates), two [list-targeted campaign drafts](https://localhost:19443/campaigns) and two captured welcome deliveries. The [signup form with a welcome step](https://localhost:19443/join/88821678-b8f7-4b4d-b247-60ffdf3b6da5) uses a zero-minute delay. The [second signup form](https://localhost:19443/join/3accb3e0-1aec-47e7-a8a5-ab414644db18) has no automation. The monthly performance template uses an uploaded screenshot of synthetic metrics. One early layout test retains its default heading.
- **Business** has 24 synthetic users including four reviewers, 50,000 generated leads in 12 countries, five generated lists, 60 historical campaigns, three drafts, 82,500 historical messages and 926 replies. The total including other acceptance examples was 50,505 leads and 82,504 messages when checked. The bulk records model history. No bulk delivery ran.
- [Browser capture of Templates and signup forms](qa/templates.png) and [browser capture of the dashboard](qa/dashboard.png) show the two workspaces. The screenshots use synthetic data.

## Browser and application checks

| Area | Observed result |
| --- | --- |
| Navigation and layout | Edge checked sidebar destinations, tables, filters, pagers, analytics and reports on desktop and phone layouts. One trend table resize assertion failed on the first sweep. The focused 900 to 700 pixel resize test and full rerun passed. The original timing issue remains unconfirmed. |
| Campaigns and editor | Draft picker and separate review pane checked from 320 to 1440 pixels. Drag, save and reopen, light and dark mode, mobile draft preview, profile edits and invitation validation passed. Both retained Northstar campaigns have the matching template and list in the database. Neither was queued. |
| Template builder | Inserted and edited blocks, previewed, saved and reopened a template. Uploaded a PNG and measured a nonzero rendered image width in the preview and saved template. The library now waits for the canvas and the miniature preview shows the layout at reduced scale. Three consecutive Title insertions passed at desktop and phone widths. |
| Signup and consent | Independent guest and owner sessions, local confirmation mail, confirmation click, lead creation, queued welcome, personalization and opt-out passed. Additional controller checks rejected missing consent, unknown, expired and reused confirmations. No second welcome was created on replay. |
| Lists and automation | A 501-member domain segment refreshed before dispatch. List membership, opt-out exclusions, bulk eligibility, status assignment and removal passed. The outreach journey captured ten local previews with accelerated timing, variants, enrollment, pause and resume, stop rules, conversions and duplicate prevention. |
| Replies and live activity | Two browser contexts checked a signed synthetic reply, repeated delivery, plain-text rendering, history pagination and workspace isolation. A committed contact appeared in 2.96 seconds in the successful reconnect run. Unsaved input and the editor survived refresh. Only the test socket process was interrupted for this exercise. Each subscribed page caught up once. |
| Notifications | Category, unread, pagination, read isolation and deep links passed. A comparison against the full feed verified second-page results and the five newest records across all six filters. |
| Invitations and sending | Private signup, invitation capture, one-use invitation and expiry passed. Local campaign deliveries respected workspace-specific opt-outs. The final job queue snapshot showed zero pending and zero failed jobs. |
| Map | Country selection and reset passed from 320 to 1440 pixels. The wider selector fits the default country label at the tested desktop width. |

## Performance

The backend was limited to two CPUs and 1,152 MiB, PostgreSQL to 1.5 CPUs and 768 MiB. The test used separate authenticated member sessions. Each requested the dashboard, analytics, records, sent campaigns, leads, messages, templates, replies, notifications and bell fragment once per phase. It checked nonempty HTTP 200 responses and final paths. Timing includes local HTTPS and response transfer. It excludes login, browser rendering and user think time.

| Data and phase | Clients | Successful requests | Median | 95th percentile | Slowest | Requests/s |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 10k baseline | 8 | 80 | 683 ms | 5250 ms | 7043 ms | 6.40 |
| 10k lead rows fixed | 8 | 80 | 484 ms | 902 ms | 973 ms | 15.29 |
| 50k notifications fixed | 8 | 80 | 815 ms | 2013 ms | 2750 ms | 8.05 |
| 50k extended | 8 | 80 | 1116 ms | 2802 ms | 3096 ms | 6.13 |
| 50k extended | 16 | 160 | 2800 ms | 7814 ms | 10660 ms | 4.32 |
| 50k final lead filter | 1 | 10 | 199 ms | 460 ms | 460 ms | 5.03 |
| 50k final lead filter | 4 | 40 | 731 ms | 1887 ms | 1952 ms | 4.35 |
| 50k final lead filter | 8 | 80 | 1009 ms | 2488 ms | 2884 ms | 6.90 |
| 50k final lead filter | 16 | 160 | 1992 ms | 6546 ms | 8237 ms | 5.42 |

The final 16-user phase completed all 160 requests. Its slowest response took 8.24 seconds. The 95th percentile was 6.55 seconds, down from 7.81 seconds on the prior extended run. All 290 page requests across the final four phases completed. The slowest Leads request at 16 users dropped from 10.66 seconds to 3.70 seconds. These are individual runs on shared hardware.

The lead table was recalculating list membership counts for every row and for the filter. Both paths now fetch only the list fields they display. At 10,000 leads and eight active users the slowest Leads response fell from 7.04 s to 0.92 s after the row change. Notifications now sort a limited set from each event source before merging for recent items. Unread filtering still checks user-specific read state before limiting. The bell took 39 ms in a single controller measurement after the change, down from 180 ms.

**Limits and variability.** The first 50,000-lead attempt timed out while reading a page with eight users. Another attempt timed out loading the login page. Those incomplete phases are excluded from the table. The precise causes were not established. Later completed runs varied on the shared Windows host. The short phases do not measure sustained throughput or a maximum safe user count. Dashboard aggregation and campaign reporting merit more profiling before launch. See [measurements by route](qa/measurements.json).

## Defensive review and boundaries

The security-audit review covered source controls for workspace ownership, reviewer restrictions, stored consent and consent expiry, send-time subscription and suppression checks, approval versioning, HTML rendering, upload restrictions and signed event handling. The review was source-only. The functional checks above exercised several of those controls in the isolated app. No live security probing or production security certification was performed.

The tests used local Mailpit, a private database and synthetic addresses. External DNS, reputation, actual provider delivery, inbox placement, real provider callbacks, production failover, prolonged load, other browsers and every possible role and action combination remain unverified. No public launch, external messages or user data migration occurred.

## Reproducibility

The guarded fixture in `infra/tests/marketing_volume.php` targets the dedicated QA installation only. Seed 10,000 first, then 50,000. Repeating the large seed preserved counts. Date checks verified no historical send preceded signup or followed an opt-out. QA-only credentials, local certificates and Compose configuration remain outside Git. Test users require the local QA password files.

Run the browser checks from the project root using `infra/tests/marketing_journey.py` and `infra/tests/marketing_welcome.py` with the QA owner in Agency. Use `infra/tests/marketing_load.py --extended` for the HTTP phases. The recovery-only invitation, editing, activity and audience checks ran from QA-specific copies targeting port 19443. The normal recovery guards remain in place. The ten PHP feature acceptance scripts and the local campaign check also passed. The desktop and phone sweep used `infra/check-workbench-pages.py`.

The app changes were copied into the existing local containers without restarting the main services. A future container recreation needs a build from the updated source. The project now tracks the private [email-marketing repository](https://github.com/devrayyan-01/email-marketing). The public launch remains deferred.
