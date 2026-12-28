# Automations, inbox and sending readiness

Checked on 24 December 2026. The two local previews use test data. No provider was connected and no live campaign was authorized.

## Find a related page

Choose a section in the main sidebar. Its secondary sidebar shows the page tree. A folder marks a parent and a document marks an individual page. Expand a folder with the chevron, then select a child. On a narrow screen, open the navigation menu. On desktop, use **Show section navigation** beside the title if the tree is hidden.

Open a specific journey or conversation first to see its related pages. For example, **Edit journey** and **Automation runs** apply to the journey you opened. Page actions such as **New reply** stay beside the table they affect.

## Start from scratch

Choose **Automations > Start from scratch** to open a blank canvas. Name the automation in the upper left. Choose the list and entry event on the Trigger card. Select **Add step** below it. For a simple review flow, add **Approval** followed by **Send email**, select a campaign and save. This creates a draft. Check the list, simulate a lead and review the steps before activation.

Drag the dotted background to pan or scroll on a phone. The bottom controls let you zoom, center, expand the canvas and change **Schedule & goal**. Escape closes the open settings or exits full screen. The **Templates** menu lets you load a saved flow or start again with an empty sequence of steps. Clearing steps keeps the current name, trigger and schedule.

## Try a journey safely

1. Open **Automations → Templates** in the [QA preview](https://localhost:19443/automations/templates). The saved examples start with “QA - Follow-up”. Use a template to create an independent workflow. Or choose **New automation** and edit the starter tree.
2. Name the journey and choose one starting list. With **Joins the list**, current members enter by default. Clear **Include current list members** before first activation to exclude existing members. The scheduler checks membership every minute. A lead or normalized address can enter a given journey once. List purpose, subscription and suppression rules still apply.
   You can instead start on a tag addition or removal, an open, click, personal reply, confirmed signup, purchase, tracked signup page visit, unsubscribe or complaint. Choose a tag for a tag trigger. Event entry requires the lead to be in the selected list when checked and the event to be recorded since activation. A reply, opt-out or complaint can trigger a team notification while sending remains blocked. Use a new journey for a different starting rule after publishing.
3. Click a **Send email** card, choose a campaign and press **Done**. Each step opens its own editor. Press Escape or the close button to discard that step edit. **Save automation** saves the whole journey. Use **Add step** before or after a card to add a delay, a UTC date, a condition, a tag change, a team notification, an approval or a stop. The editor accepts up to 100 steps and eight decision levels.
4. For example, send an introduction, wait three days and check for a reply. On **Yes**, notify the team and stop. On **No**, send a reminder, wait four days and check for a purchase. If purchased, add the Customer tag. Otherwise send one final message. Adding Customer moves the CRM stage to Customer unless the lead was already marked Lost.
5. A branch returns to the next shared step unless it stops. A wait after an email starts at submission. Conditions are evaluated when the lead reaches the decision. Opens, clicks, tracked signup page visits and conversion events are checked across that contact’s messages since enrollment. A confirmed signup and a provider conversion are separate events. The tag checks use current labels and the enrollment snapshot. They do not record every intermediate edit.
6. **Save as template** stores a reusable design. **Save automation** creates an inactive journey. **Activate** starts scheduled enrollment. Inspect **Runs** for each contact’s state, hold or next action. Manual approval releases one step. The separate campaign approval policy still applies.
7. Use **Revise** on a published journey and save the draft. **Keep current leads moving** preserves each existing path. **Pause current leads** holds those paths until **Runs → Release held runs**. Both publish the new tree for new members. The saved path references campaign IDs, so later edits to email content still matter. A new starting list requires a new journey.

## Permission control

Open **Permissions** in the main sidebar, or [People & access](https://localhost:8443/users). Check the workspace name first. Every grant applies to this workspace alone.

1. The workspace owner is **Super Admin**. Select **Invite member** to add someone or open **Pending invitations** to retract an outstanding invite.
2. In the teammate row choose a role and click **Save role**. **Admin** can switch ordinary teammates between Member and Reviewer. An Admin cannot change the owner, another Admin, themselves or an automation manager. **Member** can work on campaigns and save replies. **Reviewer** has read-only access and can request changes. Switching to Reviewer clears manager rights and draft review assignments. Reviewers also disable unassigned legacy API tokens.
3. Only the owner can open [Automation managers](https://localhost:8443/permissions/managers). Click **Grant access** or **Revoke access** for an Admin or Member. The grant is independent of the workspace role.
4. Under **People & access**, the workspace owner can open **Approval settings** to require independent approval before sending. This rule applies across the workspace.
5. To ask for feedback on a specific campaign, go to **Campaigns > Draft**. Click **Reviewers** beside that draft, search for a teammate by name or email and select one or more members. Click **Done** in the dropdown and **Save reviewers**. Leave it empty to skip assignment, or use **Clear all** and save to remove existing assignments. An assignment lets a teammate request changes. It does not grant approval rights or override the workspace rule.

## Journeys and inbox

- Open **Automations → Runs** to manage one lead. **Pause** holds the lead. **Resume** keeps the original deadline, so a reminder due Friday stays due Friday if you resume on Thursday. If the deadline has passed, the next worker cycle can process the lead subject to the usual checks. **Remove** ends that run. Use **History** to check the decisions.
- The workspace owner grants or revokes manager access in **Permission control**. Managers can publish and pause journeys, approve steps and emails, and queue written replies. A campaign reviewer without manager access can request changes. When independent review is enabled an author cannot approve their own work.
- In **Inbox**, choose **Open** beside a contact to see the conversation history. Choose **Lead details** in its sidebar branch to assign a teammate, select interest and stage, choose automatic scoring or a manual value from 0 to 100, enter custom fields as a JSON object or schedule a UTC reminder. Stages are New, Contacted, Interested, Qualified, Customer and Lost.
- In **Notes and replies**, assigned members can write notes and save reply drafts. Create reusable replies under **Conversations > Saved replies**. The **Saved reply** menu inserts one at the cursor. A manager or owner can queue a reply when the contact has a prior inbound campaign reply. Select the specific inbound thread before saving a draft. The latest matching thread is the default. The local button queues a preview only.
- A recognized out-of-office message pauses follow-ups and alerts the assigned teammate. An owner or manager can clear the pause and save details. Real replies still block automated follow-up. An unsubscribe or suppression still blocks delivery. The preference link lets recipients turn newsletters and automated follow-ups on or off separately. A global unsubscribe still blocks both categories.
- Automatic scores refresh every 15 minutes. Each event type counts once in 90 days. An open adds 5 points, a page visit 10, a click 15, a signup 20, a personal reply 30 and a purchase 50. The maximum is 100. Manual scores stay fixed.

## Sending checks

- **Email services > Mailboxes > Sending domains** compares the last two seven-day periods by send date. Rates use distinct affected messages. These are workspace feedback signals, not an external reputation score. A temporary bounce holds delivery to the address for at least 24 hours. Permanent and unclassified bounces suppress it.

- **Email services > All services > Mailboxes > Add mailbox** lets an owner select Google, Microsoft, custom SMTP/IMAP, SES, SendGrid, Mailgun, Brevo or Postmark and associate an existing workspace SMTP service. Each record is specific to a service and sender address. The offline check reports available settings, stored DNS status and credential expiry. Selecting a provider does not authorize an account.
- Mailbox limits begin at 25%, rise to 50% after seven completed active UTC days and reach 100% after fourteen. See [Mailbox warm-up](marketing-operations.md#mailbox-warm-up) for counting and restart rules. Shared quotas also apply. Hourly and at send time, at least three distinct messages affected by permanent or unclassified bounces or complaints among at least 20 sent in the last day, with a rate of at least 5%, pauses that mailbox and creates an owner alert. Expiring credentials generate warnings within seven days and expired credentials pause the mailbox. These defaults need review against the chosen provider before any pilot.
- In a draft campaign preview, choose recipients and click **Check readiness**. Review the audience counts, limits, estimated time, saved authentication results and local content warnings. “Selected” is the population before eligibility exclusions. Duplicate selections count repeated IDs. Estimates assume current limits and no competing campaigns. They are not guaranteed delivery times. The link check examines syntax without visiting sites.

## Verification and open work

- [x] Edge opened the main and QA automation, template, inbox, mailbox and notification pages. The editor fit the tested 390 px viewport. QA saved reusable templates and inactive journeys and opened the runs and contact details pages.
- [x] QA campaign preview used Select all and returned 50,515 selected, 1,524 opted out and 48,991 eligible. This exercised recipient counting, not delivery throughput.
- [x] PostgreSQL rollback tests covered enrollment, wait and approval, reply and opt-out guards, permissions, both publish choices, stale revisions, release, duplicate replies, out-of-office handling, mailbox expiry and limits. Synthetic provider-event parsing and offline SMTP tests use local fixtures.
- [x] Edge exercised the permission directory, separate manager and journey pages, sending domains, role guide, invitation and review pages. The local regression checks covered delegated role limits, manager revocation, stale review settings, category preferences, reply threads and bounce thresholds.
- [x] Run `py -3 -B infra/tests/run_automation_scale.py` from the repository root with the local backend and PostgreSQL 16 images available. Two isolated workers enrolled 50,000 synthetic leads in two journeys. Both attempted the same 600 runs, producing 600 alerts. The test does not send any emails.
- [ ] Deferred by request. Guided Google and Microsoft authorization and provider-native outbound APIs.
- [ ] External verification still requires an authorized provider for real credentials, actual bounce and complaint data, live link checks, reputation, delivery rates and sending limits.
- [ ] After separate authorization, configure and test a real provider, validate public HTTPS and authenticated feedback, run a controlled pilot and review results before launch.

See [external delivery and SMTP recovery](external-delivery.md) for operator steps. Apply migrations before restarting workers. For rollback, pause journeys, disable external sending and preserve the run and handoff records while restoring the previous application version. Never remove outstanding delivery evidence.
