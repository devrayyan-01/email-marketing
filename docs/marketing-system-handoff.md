# Email marketing system handoff

Updated 24 December 2026. Scope covers the requests in this conversation. Later decisions supersede earlier design iterations. The app runs locally at [Open dashboard](https://localhost:8443). Production launch is deferred at the owner's request.

[Remaining implementation and release checks](remaining-implementation.md)

## Current navigation

- [Campaigns](https://localhost:19443/campaigns) has one list with stage filters, a folder selector and a calendar switch. Change planning labels and folders in a row. Select a campaign name to open details and review its progress. Old campaign tool links redirect to the matching filter or calendar.
- [Reports](https://localhost:19443/reports) is the main sidebar destination for detailed reports. Select **Campaign report**, then a campaign and metric. The table updates to the selected metric. Open a recipient address for a message preview and delivery history. Legacy metric links still open the corresponding report filter.
- **Leads > Manage leads** shares one set of search criteria between List and Board. **Messages** has an All messages and Drafts switch. Secondary navigation uses folders for parents and document icons for individual pages.
- [Start from scratch](https://localhost:19443/automations/new?blank=1) opens a full canvas with the trigger and no prefilled steps. **Templates** still offers reusable journeys.
- Build the live workspace script with `npm --prefix resources/live run build` and refresh Laravel route and view caches when deploying. See [local verification and remaining checks](qa-external-readiness.md).

## Latest targeting and delivery decisions

- External campaign, welcome and sequence sends now keep a durable record during SMTP submission. An uncertain result blocks another submission of that message. Run the migration before workers restart. Full preflight reports unresolved attempts. See [operator recovery steps](external-delivery.md#5-review-uncertain-smtp-submissions). This change leaves the provider disconnected and delivery settings unchanged.

- Add lead, CSV imports and API creation default to Qualified prospects. The lead API returns a subscription state. Address matching ignores capitalization inside a workspace. Older pending confirmation links expire on opt-out. Run the lead email index migration before updating workers.

- **Qualified** and **Unqualified** now appear as editable lead tags. Qualified remains the default. The former status IDs preserve existing assignments. Custom labels on leads and lists are stored separately. Campaign planning statuses are unchanged.
- On campaign preview and Outreach recipient forms, **Filters** supports multiple lists and **At least one tag** or **All selected tags**. Pick individuals or use **Select all** and remove exceptions. Campaign picks are frozen at scheduling and membership, opt-outs and suppressions are checked at dispatch. Recipient counts and draft generation use the same eligibility rules.
- **Cold outreach** and **Newsletter** are email type tags. New contacts default to Cold outreach in Add lead and CSV import. Existing subscriptions survive re-import. No second evidence upload is required. Unsubscribed and suppressed leads remain blocked.
- Use **Add tags** or **Edit tags** on a list in either Lists and tags or Audience lists. Cold lists enroll prospects into outreach sequences. Newsletter lists select subscribers. Mixed preserves both groups for sequences. Broadcasts exclude cold contacts. Changing a list leaves individual subscriptions and existing enrollments unchanged.
- The owner can save **Off**, **Test** or **Live** on Email services in an external installation. The installation policy sets the limit. Test is optional before Live. Check pending work first. No provider has been connected.
- Apply the migrations and rebuild the backend before running new workers. See the [operator runbook](external-delivery.md) and [beginner guide](beginners-guide.md). The Markdown guides supersede earlier PDF instructions.

## Browser and load tests

The [QA report](marketing-qa-report.md) covers the isolated test app, saved templates and signup forms, test results, open limits and screenshots. Production launch remains deferred.

## Notifications and list tags

Open [Notifications](https://localhost:8443/notifications) from the sidebar or the header bell. The bell shows the five latest events and caps the unread badge at 99+. Filter the full list by unread items, replies, messages, delivery or leads. Opening an event marks it read for that user and opens its source. Mark all as read covers the entire current workspace for the signed-in user.

The feed includes existing records. A sent message replaces its pending entry. The app uses its existing workspace event stream and stored message, lead and reply data. Delivery feedback and incoming replies depend on provider ingestion. No additional mailbox connection or outbound alert service is configured.

Lead tags use the Trivio chip shape. Each list has a stable dot color derived from its ID. The same tag appears in lead records, lists, audience tools and campaign recipient review. Status and consent stay separate.

## Original 13 requests

| Request | Where to find it and what was checked |
| --- | --- |
| 1. Filters | Outreach > Follow-up sequences. Filters aligns with Create sequence at desktop and phone widths. |
| 2-4. Follow-ups | Open sequence > Messages and timing > Add step. Add the first email and repeat for subsequent messages. Choose a sender and delay for each step. Timing & rule changes a paused step before its first use. Add recipients accepts an address, list or segment. |
| 5. Automation | Automatic enrollment watches the selected list or segment while active. Recipients shows the next subject and UTC due time, queued or paused state. The subject can change until queued if an engagement event arrives. Reply and opt-out stop later sends. |
| 6. Advanced marketing | Timing & rule supports a deterministic A/B split or a branch based on a previous open, click or conversion. Step performance counts conversions by version. Replies opens the attributed message. |
| 7. Tables | The account, workspace and membership layouts passed desktop and mobile checks. |
| 8. Status labels | Leads > Edit > Tags. Campaigns > Create status still manages campaign planning labels. |
| 9-11. Leads and targeting | Leads > Lists and tags > Create list. Audience tools > Create segment. Target list and Target segment both saved the selected audience on a draft and displayed it on the recipient review screen. |
| 12-13. Delivery | The full register is below. Local preview only. Launch and production mail remain deferred. |

## What works today

- **Target a group.** In Leads > Lists and tags or Audience tools > Audience lists, choose **Create list**. Name the list, then search existing leads by name or email. Select individual leads or choose all matches and exclude any exceptions. Choose **Target list** on its row to start a draft. For a narrower audience, choose **Create segment**, select the source list and optionally an email domain, then choose **Target segment**. Review the selected group before scheduling. A rolled-back application check verified saved membership, opt-out exclusion from the segment, and the selected group on the saved draft and recipient review. It stopped before sending.
- **Configure follow-ups.** In Outreach, create or open a sequence. Under **Messages and timing**, choose **Add step** or **Use existing email**. The first delay starts at enrollment. Each later delay starts when the previous email is sent. Open **Recipients** to add a lead, list or segment, or use **Automatic enrollment** for an ongoing audience. Set the status to **Active** when ready. Check **Step performance** for sends and **Replies** for responses. The implementation includes replies, stop conditions, A/B variants and rules based on opens, clicks or conversions. A four-step test captured ten expected messages in Mailpit. The test simulated elapsed time and signed provider events and invoked the scheduler and dispatch service directly.
- **Infrastructure.** The current local installation uses Caddy, Laravel/Apache, PostgreSQL, a queue worker, a scheduler, Laravel Reverb for private workspace updates, and Mailpit for preview mail. The cache and queue both use the database driver. Redis is absent from the active stack. A separate optional configuration rehearses load balancing with two web replicas.

## Full request register

“Previously checked” refers to a local test recorded in project memory or the implementation history. “Implemented” means the source contains the change. A separate note identifies outstanding checks.

| Area | Requested behavior | Implementation and verification |
| --- | --- | --- |
| 1. Shared page shell | Consistent rounded header with page title and Back, existing website fonts sized for purpose, appropriate header-to-content spacing, and readable dates in either theme. Remove redundant subheadings, instructions, visible text-link styling and stray underlines. Preserve working navigation and keyboard focus. | The shared shell and navigation passed desktop and mobile checks. Campaign report cards used dark surfaces with light text in dark mode and light surfaces with dark text in light mode. |
| 2. Layout and controls | Align rows, columns, icons and button labels. Use compact buttons for row actions. Separate adjacent buttons and fields, keep search and filters outside unnecessary cards, and use restrained dividers. | Shared form, toolbar, table action and pagination styles implemented. Dashboard Report, Duplicate and Edit controls previously checked. |
| 3. Secondary navigation | Open the ERP-style page tree on main-tab selection. Show real parent/child relationships, smaller text, the active branch after a chart click or Back, and report tabs in screen order. Exclude popup forms, periods and duplicate Analytics/Records entries. | Dashboard hierarchy, record navigation, and the Outreach sequence selector are implemented. The Outreach child page uses the same workspace owner access as the parent. |
| 4. Real-time operation and speed | Switch Draft/Sent and filters without a whole-page reload or sidebar flicker. Keep workspace data live, preserve current controls, and reduce lag. | Private WebSocket updates and recovery were previously checked. The Records grid now keeps focus, the current query, and cursor position through an update. |
| 5. Tables | Embed full-width tables directly in the page, with the title and controls above, compact rows, quiet horizontal separators, aligned dates and numbers, and no white date cells. Include account, workspace and member tables. | Account, workspace and API token table widths passed desktop and phone checks. Workspace members use the full content width. |
| 6. Search and filters | One contextual search with matching leads or relevant records, useful placeholders, no repeated email/search fields, a single Filters control, automatic application, and clear reset behavior. | Contextual search and automatic filters are implemented. Search matches the selected workflow status. Local suggestions use the available rows, with server results on lists backed by a search form. |
| 7. Records and pagination | One Records page, relevant record types as filters, concise counts, and a date range only when one applies. Fill the available height with rows and show numbered pages with compact adjacent controls. | Long tables scroll within each 100-row page, with sticky headings and numbered pages. Separate table pages appear in the sidebar or in the page tabs when the sidebar is collapsed. |
| 8. Dashboard and Analytics | Make cards, bars, chart points and email performance open the corresponding records, keeping metric, date range and recipient. Put 7/30/90 days on the chart. Correct misleading titles and remove redundant tables and text. | Metric-specific drilldowns, daily activity labels and date controls previously checked. |
| 9. Chart designs | Show delivery, open, click and bounce rates as diagrams. Replace the email performance table with a compact radar and email selector on Dashboard and Analytics. Simplify form conversion and campaign comparison, rank the necessary data, use solid colored chart lines, and reveal details on click. | Dashboard and Analytics use the same radar. The workbench browser tests cover recipient selection and metric drilldowns. Conversion and comparison summaries link to details. |
| 10. Workspace signals | Keep the original dash size, padding and spacing. Fill by percentage, even for thousands of records. Show exact count out of total. | Twelve fixed dashes, proportional fill and exact counts previously checked on mobile and desktop. |
| 11. Geography | Theme-colored dotted map with aligned title and country dropdown. Pan, zoom and select any country. Mark stored lead countries, group distant markers into numbered clusters, and reveal names when zoomed in. | Map controls, clustering, zero-lead countries and alignment previously checked. Country-level data limits location precision. |
| 12. Campaigns | Keep Draft and Sent responsive. Separate status and report. Put the campaign selector below the relevant title, switch without an intermediate chooser, and match sidebar order to Overview, Recipients, Opens, Clicks, Bounces and Unsubscribes. Fix white report cards. | Report and status selectors and navigation passed browser checks. Report card backgrounds and text colors were checked under both system themes. |
| 13. Dialogs | Launch create/edit forms from parent actions. Match Trivio sizing, padding, glass transparency, close-button placement and responsive field alignment. Give the campaign editor a review pane. Fix blank sender forms and touching buttons. | The latest dialog checks covered sender details, replies, sequence creation, list creation and custom statuses. The gap below the sequence name field measured 16 px. |
| 14. Templates and signup forms | Mailbox/Proline-style builder with block library, canvas, styling and preview. Keep uploaded images visible during design, after saving and when reopened. Put signup forms and welcome steps under Templates. Provide labeled demo templates and signup forms. | Builder and saved image flow previously checked across canvas, preview, thumbnail, details and reopen. Signup forms and welcome steps now live in Templates. |
| 15. Leads | Rename Subscribers to Leads. Add leads, describe them with tags and editable custom status, and display lead details as a table above message history. Keep subscription and opt-out state meaningful. | The UI uses Leads and Lead details. The existing /subscribers route and records are retained. Tags describe the contact, including qualification. Subscription controls email eligibility. |
| 16. Lists, tags and segments | Create named lists, add chosen leads, show segment data in a table, and select the group for a campaign. Keep signup creation in Templates. Make the workflow discoverable from Leads. | List creation, filtering an eligible segment, and draft targeting verified locally. See the workflow above. |
| 17. Replies | Give Reply details a table, a labeled example for an empty workspace, a working read action, the related original message when available, and navigation to all replies. | Read reply, View reply and All replies passed browser checks. The local automation test verified reply attribution and stopped follow-ups. |
| 18. Outreach layout | Structure sender profiles, follow-up sequences and delivery/reply activity in clearly headed tables. Supply labeled examples and functional row actions. Align Filters beside Create sequence. | Desktop and phone checks confirmed the filter menu stays on screen and the trigger aligns with Create sequence. The sequence editor opens from Open sequence. |
| 19. Follow-up automation | Compose first and subsequent messages, select recipients and sender, set delays, activate/pause, automate enrollment and sending, stop after replies or opt-outs, and read attributed replies. | The scheduler and worker are running. The local workflow test verified timed steps, late enrollment, pause/resume, opt-outs, replies and final recipient states. Paused jobs can resume without duplicating a sent message. |
| 20. Advanced marketing | Provide both campaign and advanced marketing workflows, including branching journeys, A/B tests and conversion tracking. Keep the system automated and defer product launch. | Mailpit received the ten expected subjects and recipients across four steps. Signed synthetic events exercised opens, clicks, conversions and duplicate prevention. Production provider integration is deferred. |
| 21. Custom statuses | Create and select reusable statuses for campaigns and leads. Give follow-up sequences an Active/Paused control. Preserve the independent delivery, subscription and opt-out states. | Choose Create status on Campaigns for Planning status. Lead qualification now uses Tags in Add lead, Edit lead and CSV import. Rolled-back checks verified create, assign, clear and rejection of the wrong status type. The notification check confirmed workspace isolation. |
| 22. Consistency and delivery | Apply common behavior across every module, use the supplied references, explain what was learned, give the local link, and distinguish implemented work, verified behavior and pending work. | The local app is available at https://localhost:8443. Verified milestones go to the [private repository](https://github.com/devrayyan-01/email-marketing). |

## Design references and decisions

The Trivio examples use a consistent modal frame, a predictable close position and enough separation between fields and actions. Its split pane fits editing and review. The customer-management reference puts search, filters and view controls on one baseline above an embedded table. Those patterns guided the workbench, together with the existing Space Grotesk and Orbitron fonts. Mailix and the form-performance reference informed analytics, Upmail informed the geography view, and Mailbox and Proline informed the template editor.

## Verification boundaries

- On December 15 the full read-only browser suite, desktop and phone layout checks and nine backend acceptance checks passed. In a separate isolated database the running scheduler automatically enrolled one eligible lead and delivered the initial email and the follow-up on consecutive one-minute ticks. Both used zero-hour delays. The local inbox confirmed the expected subjects and address, with zero failed jobs.

- The local journey test uses a transaction for the database fixtures. It captures real local SMTP previews, advances timestamps and submits signed synthetic events. Mailpit retains test previews. The test checks the scheduler and message handler directly. External delivery, real provider callbacks and waiting through real 24-hour delays belong to the later launch validation.
- The scheduler runs follow-ups and campaign dispatch every minute. A/B assignment is deterministic per step and lead. For engagement rules, B goes to leads whose last message meets the condition, and A goes to the others.
- The private repository is configured as `origin` on `main`. SendPortal remains the separate `upstream` remote.

## Separate signup and conversion tracking

Outgoing emails with links to the configured app's public signup forms carry an encrypted reference to the workspace, form and message. A matching confirmed consent credits the original message once. Existing untracked links remain usable. Attribution starts with newly sent messages. The additive migration is 2026_12_20_000000_add_signup_source_message.php. Apply it before updating the app and reloading delivery workers.

Step performance separates confirmed signups from provider conversions by version. Campaign report recipients show the first timestamp for each result. A previous-email conversion rule continues to use the provider event only. Configure the integration to report purchases if this rule should distinguish buyers. Local testing uses Mailpit and simulated provider events. A production store connection still requires validation.
