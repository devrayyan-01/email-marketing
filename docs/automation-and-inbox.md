# Automations, inbox and sending readiness

Checked on 22 December 2026. The two local previews use test data. No provider was connected and no live campaign was authorized.

## Try a journey safely

1. Open **Automations → Templates** in the [QA preview](https://localhost:19443/automations/templates). The saved examples start with “QA - Follow-up”. Use a template to create an independent workflow. Or choose **New automation** and edit the starter tree.
2. Name the journey and choose one starting list. Current members enter by default. Clear **Include people already on this list** before first activation to exclude existing members. The scheduler checks membership every minute. A lead or normalized address can enter a given journey once. List purpose, subscription and suppression rules still apply.
3. Click **Send email** and choose a campaign for each message. Use **Add step** before or after a card to add a delay, a UTC date, a condition, a tag change, a team notification, an approval or a stop. The editor accepts up to 100 steps and eight decision levels.
4. For example, send an introduction, wait three days and check for a reply. On **Yes**, notify the team and stop. On **No**, send a reminder, wait four days and check for a purchase. If purchased, add the Customer tag. Otherwise send one final message. Adding Customer moves the CRM stage to Customer unless the lead was already marked Lost.
5. A branch returns to the next shared step unless it stops. A wait after an email starts at submission. Conditions are evaluated when the lead reaches the decision. Opens, clicks, tracked signup page visits and conversion events are checked across that contact’s messages since enrollment. A confirmed signup and a provider conversion are separate events. The tag checks use current labels and the enrollment snapshot. They do not record every intermediate edit.
6. **Save as template** stores a reusable design. **Save automation** creates an inactive journey. **Activate** starts scheduled enrollment. Inspect **Runs** for each contact’s state, hold or next action. Manual approval releases one step. The separate campaign approval policy still applies.
7. Use **Revise** on a published journey and save the draft. **Keep current leads moving** preserves each existing path. **Pause current leads** holds those paths until **Runs → Release held runs**. Both publish the new tree for new members. The saved path references campaign IDs, so later edits to email content still matter. A new starting list requires a new journey.

## Roles and inbox

- The workspace owner grants or revokes manager access in **Automations**. Managers can publish and pause journeys, approve steps and emails, and queue written replies. A campaign reviewer without manager access can request changes. When independent review is enabled an author cannot approve their own work.
- Open **Inbox → Open** beside a contact. Assign a teammate, select interest and stage, add a score from 0 to 100, enter custom fields as a JSON object or schedule a UTC reminder. Stages are New, Contacted, Interested, Qualified, Customer and Lost.
- Assigned members can write notes and save reply drafts. **Use reply** copies a saved response into the editor. A manager or owner can queue a reply when the contact has a prior inbound campaign reply. The latest matching campaign with a reply supplies the sender and thread reference. The local button queues a preview only.
- A recognized out-of-office message pauses follow-ups and alerts the assigned teammate. An owner or manager can clear the pause and save details. Real replies still block automated follow-up. An unsubscribe or suppression still blocks delivery. The recipient preference link currently offers workspace-wide unsubscribe.

## Sending checks

- **Mailboxes** lets an owner select Google, Microsoft, custom SMTP/IMAP, SES, SendGrid, Mailgun, Brevo or Postmark and associate an existing workspace SMTP service. Each record is specific to a service and sender address. The offline check reports available settings, stored DNS status and credential expiry. Selecting a provider does not authorize an account.
- Mailbox limits begin at 25%, rise to 50% after seven days and reach 100% after fourteen days. Shared quotas also apply. At send time, at least three distinct messages affected by bounces or complaints among at least 20 sent in the last day, with a rate of at least 5%, pauses that mailbox and creates an owner alert. Expiring credentials generate warnings within seven days and expired credentials pause the mailbox. These defaults need review against the chosen provider before any pilot.
- In a draft campaign preview, choose recipients and click **Check readiness**. Review the audience counts, limits, estimated time, saved authentication results and local content warnings. “Selected” is the population before eligibility exclusions. Duplicate selections count repeated IDs. Estimates assume current limits and no competing campaigns. They are not guaranteed delivery times. The link check examines syntax without visiting sites.

## Verification and open work

- [x] Edge opened the main and QA automation, template, inbox, mailbox and notification pages. The editor fit the tested 390 px viewport. QA saved reusable templates and inactive journeys and opened the runs and contact details pages.
- [x] QA campaign preview used Select all and returned 50,515 selected, 1,524 opted out and 48,991 eligible. This exercised recipient counting, not delivery throughput.
- [x] PostgreSQL rollback tests covered enrollment, wait and approval, reply and opt-out guards, permissions, both publish choices, stale revisions, release, duplicate replies, out-of-office handling, mailbox expiry and limits. Synthetic provider-event parsing and offline SMTP tests use local fixtures.
- [ ] Complete the interactive OAuth setup, outbound native API delivery for each provider, mailbox connectivity and renewal checks. The existing SMTP path and event adapters do not establish provider account access.
- [ ] Finish provider reputation monitoring, separate temporary and permanent bounce handling, live link and deliverability verification and provider-specific thresholds.
- [ ] Expand the preference centre, automatic scoring, event-based enrollment beyond lists, and per-thread reply selection. Rehearse concurrent journeys, worker recovery and large-scale delivery before calling this production ready.
- [ ] After separate authorization, configure and test a real provider, validate public HTTPS and authenticated feedback, run a controlled pilot and review results before launch.

See [external delivery and SMTP recovery](external-delivery.md) for operator steps. Apply migrations before restarting workers. For rollback, pause journeys, disable external sending and preserve the run and handoff records while restoring the previous application version. Never remove outstanding delivery evidence.
