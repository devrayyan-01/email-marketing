---
type: current-state
project: "Email Marketing"
updated: 2026-12-08
---

# Email Marketing Current State

## Verified state

The local stack is running. The owner logged into the Business workspace over verified HTTPS. A subscribed WebSocket client received a Laravel event. A queued job processed after a service restart and the campaign scheduler resumed. A fresh recovery project matched the original workspace timestamp and queued-job output file, and passed the same login and push checks. Recovery was tested at container level. Windows reboot and external sending were outside this installation drill.

Business and Agency each have a Local preview SMTP service. The optional Mailpit inbox captured exactly three expected messages in a two-campaign test. The worker skipped an address that opted out after queuing in Business and submitted the same address for Agency. The unsubscribe form from a captured message updated only the sending workspace.

Verified three healthy containers and only one published port (frontend HTTPS on 8443). Both workspaces retained their campaigns and contacts, the application file checksum matched, and all seven captured previews survived the cutover. A separate local restore passed login, real-time push and the campaign opt-out check. Supervisor replaced a stopped worker in the recovery test. The temporary recovery containers were removed with their volumes retained. SendPortal now links subjects in Messages to a workspace-scoped body preview. The local operator inbox provides the original captured SMTP copy.

The local dashboard, historical reports, campaign editor, outreach and audience pages passed authenticated checks in the upgraded main installation. The isolated suite passed 44 tests and 137 assertions. Browser checks verified editing and reopening a saved design, private WebSocket updates and catch-up after a Reverb restart. The SMTP pilot verified suppression after queueing, consent confirmation, welcome delivery and invitation-only signup. Saved-segment refresh was tested with 501 contacts. API token values are shown once and new tokens are stored as digests. Both production JavaScript dependency sets and locked production Composer packages returned zero advisory findings at the time of this check.

The optional web-replica rehearsal completed 506 authenticated outreach requests at four concurrent clients with zero errors, including 261 requests after stopping one replica. The upgraded main backup restored into a separate empty database with matching counts for workspaces, campaigns, messages and migrations. The recovery copy passed login, dashboard, WebSocket, bulk enrollment and local SMTP campaign checks. See [[local-load-balancing]] for the measured percentiles and test scope.

Dashboard and sign-in open the campaign overview at /. The Analytics sidebar link opens /analytics; the old /live-activity URL redirects there. The authenticated installation check covers both pages.

The local workbench uses the inventory-style rounded sidebar. It opens with labels and remembers the width selected with the sidebar button. In compact mode, each sidebar icon immediately shows its name beside the rail on hover or keyboard focus. Escape dismisses the label. This replaces the earlier hover and keyboard-focus expansion. The sidebar navigation scrolls with the pointer wheel and hides its scroll handle in both desktop and touch layouts. The top appearance handle saves light, dark or automatic mode, inventory color presets and custom colors in the browser. The dashboard and campaign reports now subscribe to the same private workspace WebSocket channel as Live Activity. A newer revision triggers a scoped snapshot for the overview metrics, charts and lists. The browser also catches up on resubscription. A two-workspace browser test verified isolated recent subscriber lists, no snapshot traffic while idle and recovery after a WebSocket restart. Desktop Edge and emulated phone checks verified chart rendering, color persistence, scroll-handle keyboard control, and opening Live Activity from the touch drawer.

The email app follows the Savtech Inventory Desk layout with local Inter typography, a 164px/60px sidebar and an in-sidebar collapse control. Cyan is #22d3ee in both themes. Shared forms and dialogs use frosted surfaces with solid fallbacks. Audience setup and review settings expand on demand. Dashboard record tables stay open. Active and paused sequence filters were checked with in-memory records. Desktop and 390px mobile navigation, chart and appearance controls, login and WebSocket delivery passed on the rebuilt three-container installation. Future UI work follows the cross-project handbook in docs/ui-ux-design-handbook.txt in the Main Projects workspace.

Record lists show up to five loaded rows in a keyboard-focusable scrolling panel with sticky column headers and an accessible em dash for an empty list. Short phone screens and template previews use a viewport height cap. Page navigation and pagination stay outside the panel. Completed campaigns and recent subscribers always show their table. Verified on desktop and at 390px, including reaching the last subscriber and rendering both empty dashboard lists using in-memory data.

The Replies tab lists individual signed inbound reply events for the current workspace, newest first. The list refreshes on its private WebSocket channel. A local recovery test verified 26 replies across two pages, a duplicate delivery, escaped plain text, a historical event without content and denial of cross-workspace access. An external inbound provider is still needed for actual mailbox replies.

Dashboard now uses the Upmail layout with monthly performance, filtered recipient metrics and CSV export. Historical charts and fixed-height campaign and subscriber lists remain on /campaign-reports. Analytics includes 7/30/90-day event trends, sent-message cohort rates, form submission and confirmation data, per-campaign results and live workspace totals. The local stack passed dashboard filter/export checks, analytics cohort checks and private WebSocket reconnection checks. Geographic information is not collected.

Analytics uses the workspace accent and its contrast-adjusted text color in light and dark modes. Daily counts, campaign delivery and engagement, and live totals are visible in dashboard-style sections with bounded record tables.
