# Beginner's guide to Email Marketing

This guide walks through the local Email Marketing system from your first sign in to a complete campaign and follow-up journey. The main installation opens at [https://localhost:8443](https://localhost:8443). You need access to the computer running the local stack and an account in a workspace. The illustrated [Cedar walkthrough](cedar-walkthrough.pdf) shows the same ideas on real screens.

**How to use this guide**  Start with chapters 1 to 5 for setup. Follow chapters 6 to 16 for your first campaign. Look up buttons in chapters 17 to 24. Follow the 30-day plan and example emails in chapters 25 to 30. The sample campaign uses test data in [QA Business](https://localhost:19443).

## 1. Start with the big picture

**Your first journey**  An invited reader opens a newsletter signup page, confirms by email, gets a welcome lesson and two follow-ups, then registers for a workshop. Use the registration as your goal.

A **workspace** keeps one business or client's leads, campaigns, forms, reports and team members together. Check the workspace name before editing or sending. A **lead** is a person in that workspace. A **list** is a named group you select. A **segment** is a group selected by rules from a list. A **campaign** is one email sent to an audience. A **welcome step** follows a confirmed signup. An **Outreach sequence** sends timed follow-ups to enrolled leads.

**Tags** describe your leads and lists. **Qualified** and **Unqualified** help you filter people by sales fit. **Planning status** organizes campaign work. Qualification and planning labels have no effect on subscriptions or delivery.

Begin with a small internal list. Build the email, preview its recipients and content, then use a local test service before any wider send. This installation is for local operation and preview. Public launch and external delivery have been deferred.

## 2. Sign in and choose a workspace

1. Open [the local dashboard](https://localhost:8443) and sign in with your account.
2. Read the current workspace name in the header. If you belong to more than one, open the workspace switcher and choose the correct one.
3. Use the main sidebar to open Dashboard, Analytics, Reports, Campaigns, Leads, Audience, Templates, Outreach, Notifications and account settings. The second sidebar shows pages within the selected area. On a phone, open the navigation drawer first.
4. If you own the workspace and need another one, open Workspaces and choose **Add workspace**. Give it a name that clearly identifies the business or client.

The Dashboard is the home page. Its charts and cards open the underlying records. **Records** collects message and lead records in one place. Use page search, **Filters** and the numbered pages when a list is long. A collapsed sidebar shows the name of an icon when you hover over it or focus it with a keyboard.

## 3. Prepare the email service and sender

An **email service** is the route used to deliver mail. A **sender profile** supplies the name, address and reply mailbox people see. They are separate settings. The local workspaces have a **Local preview SMTP** service. In QA, open the [Mailpit preview inbox](https://localhost:19443/preview-inbox/) after signing in with an authorized account. Search by recipient or subject and open the captured message to test its links.

1. Open **Email services** in the sidebar and check which service belongs to the current workspace. Use its test action to check the connection when available.
2. Open **Outreach**, then **Sender profiles**. Choose **Add sender profile**.
3. Fill in **From name**, **From email** and **Reply-to mailbox**. Save the profile.
4. Use **Check DNS** to inspect SPF, DKIM and DMARC when working with a real sending domain. Ask the person managing the domain to resolve failures before an external launch.
5. If a campaign needs this profile, choose **Assign campaign sender** and select the campaign and sender.

The example sender marked **Demo** is a sample. Configure your own identity before use. Check the actual sender, service and reply mailbox again when you preview a campaign. The local service captures mail for testing and does not prove that an external provider or public mailbox will receive it.

## 4. Add leads and honor consent

Open **Leads** and choose **Add lead**. Enter their name and email. In **Tags**, new leads start with **Qualified** and **Cold outreach**. Type **Unqualified** and press Enter to replace Qualified. Type **Retail** and press Enter to add a custom label. Choose the cross on a tag to remove it. Select any lists, then save. Use **Edit** on a lead to change their tags.

The Subscription column shows **Prospect** for a new cold lead, **Subscribed** for a newsletter reader and **Unsubscribed** after an opt-out. A lead can be Qualified in any of these states. Changing the email address starts the replacement address as a prospect. An existing opt-out stays in place.

**Cold outreach** and **Newsletter** describe how you can contact someone. Use Newsletter for someone who already subscribed. A new prospect may never have received an email and still be eligible for an introduction in Outreach. **Unsubscribed** means the person opted out. Changing their tags cannot undo that.

For a CSV, use **Import / export** and open **Import leads**. Choose tags for the batch. The qualification tag applies to matching leads too. Existing contacts keep their email type and opt-outs. Split batches when different people need different tags.

Only add people to marketing audiences when you have permission to email them. A public signup form requests that permission and asks the person to confirm by email. A confirmed signup can add the lead to its list and start welcome messages. A signup link requested before an opt-out expires when the person opts out. They can request a fresh link through the signup form. An unsubscribe changes the lead's email eligibility. Later campaign and sequence sends skip opted-out or suppressed addresses, including a person who opts out after a send has been queued.

In **Leads > Filters**, select a list and tags. For example, select the Retailers list, then select Qualified and Lahore. **All selected tags** finds people with both labels. **At least one tag** finds people with either label or both. Custom labels on a selected list also match its members.

## 5. Organize lists and segments

A list is useful for a known group such as newsletter readers. A segment narrows a source list using saved rules, such as an email domain. The audience shown in a campaign should always be checked before sending because membership and eligibility can change.

1. Open **Leads**, then **Lists and tags**, and choose **Create list**. You can also open **Audience tools**, then **Audience lists**.
2. Name the list. Add tags. Leave both Cold outreach and Newsletter off the list for a mixed audience. Search existing leads by name or email. Select the people you want, or select matching people and remove exceptions. Save.
3. To narrow that list, open **Audience tools**, choose **Create segment**, select the source list and add the available rule. Save it.
4. Choose **Refresh members** when you need the saved segment to reflect current lead data.
5. For a newsletter, choose **Target list** to start a campaign draft. Only newsletter leads are included. For a cold list, choose a sequence and **Enroll list**. An active sequence can queue its first message as soon as it is due. A paused sequence lets you review the steps first.

Changing the email tag on a list filters future targeting and preserves each member's individual subscription. A Cold outreach list selects cold leads for a sequence. A Newsletter list selects subscribers. Mixed lists allow either in sequences, while broadcast campaigns still exclude cold leads. Existing enrollments are separate. Pause the sequence before changing an active audience.

**Example**. For 100 new prospects, upload the CSV as Qualified and Cold outreach. Tag them with a cold list. In Outreach, create a paused sequence with a short introduction and a follow-up. Enroll the list and review recipients before activation. Link to a signup form for people who want regular updates. A confirmed signup changes the lead to Newsletter. Add that lead to a newsletter list through the form's tag. An unsubscribe or suppression blocks future sends.

On a connected installation the workspace owner opens **Email services**, selects **Off**, **Test** or **Live**, then chooses **Save mode**. Test accepts only approved test addresses. Live can be selected directly once the server permits it. Check scheduled work first. Local preview mail stays inside the test system.

A lead may belong to more than one list. A segment only includes eligible members matching its rule. **Target list** and **Target segment** create a draft, so you still have time to check the recipient preview. Use an internal test list first if you are learning the workflow.

## 6. Build a signup form and welcome email

Open **Templates**, then **Signup forms**, and choose **Create signup form**. **Use signup form** beside the Demo newsletter is a quick starting point. The saved form has a public link you can open from its row. People who visit it must check the consent statement, submit their address and confirm through the email request before the subscription is complete.

The **Signup page builder** has **Elements** on the left, the page canvas in the middle and settings on the right. Enter an **Internal name**, **Public headline**, description and a clear **Consent statement**. Select the **List tag**, **Email service**, **From name** and **From email** under **Delivery**. Add heading, text, image and divider elements. Select a block to edit its text, image URL, alignment or position. The **Page** controls set the background, button color and button text.

For movement, select a block and use **Animation**. Choices are None, Fade in, Rise, Slide in and Zoom in. Set **Duration** and **Delay**, then choose **Replay animation** to see the effect. Use the Desktop, Tablet and Phone buttons to inspect the layout, then **Preview**. Choose **Create form** or **Save changes**. Keep the consent text easy to read on every device.

To send a welcome message, return to **Templates**, then **Signup forms**. Choose **Add welcome step** on the saved form. Set its step number (1 to 20), subject and HTML email. Choose **Save step** after setting the timing. **Send timing** can be **After confirmation** with a delay in minutes or **Specific date and time** in UTC. Include the required unsubscribe link in every marketing email. Inspect it under **Welcome sequence steps**. A fixed-time welcome step is skipped if the person confirms after that time. If review is required, use **Edit and review** before it sends.

## 7. Make a reusable email template

Open **Templates**, then **Email templates**, and choose **New template**. The Demo **Welcome email** can be copied with **Use template**. A template is reusable email content. A campaign adds its own subject, audience and sending plan.

Give the template a recognizable name. Use the block library to place content on the canvas. Select a block to change its text, image, layout and styling in the inspector. Use the device buttons and **Preview** to check desktop and phone layouts. Image content should still appear after saving and reopening. Save, return to the template list and open **Preview** again to check the stored version.

Use short paragraphs, a clear main action and a working destination link. Read the email as a recipient would. Check that the sender is identifiable and the unsubscribe link is present in any marketing message. A template marked **Demo** is an example to customize before use.

## 8. Create, review and preview a campaign

Open **Campaigns** and choose **New campaign**. Give the campaign a name for your team and a subject readers will see. Select the email service, sender and template. Enter your message. Add a link labeled Unsubscribe with {{unsubscribe_url}} as its destination. **Save and continue** opens the sending preview. Check any personalization in a test message. The campaign editor opens in a dialog from the campaign area, and a full page editor is also available. The **Draft** tab holds work that has not been dispatched. **Sent** holds campaigns that have gone out.

Open the draft's **Edit** action to adjust it. Use the design editor when needed and choose **Save design**. The review pane shows whether that saved version has an approval. If the workspace requires approval, request review and wait for another eligible teammate to approve the current version. Editing the design after approval can make that approval outdated. A reviewer cannot approve their own version or request.

Choose the campaign preview before sending. Check the subject, From identity, email service, content, links and recipient selection. If you started from **Target list** or **Target segment**, verify that the intended audience appears. Confirm the eligible recipient count and remove any accidental group. Preview the actual message, including images and its unsubscribe link. Return to the draft to correct anything unexpected.

The **Planning status** on Campaigns is your own workflow label. Use **Create status** to make one or rename an existing label. A planning status does not queue or send the campaign. The delivery state on the campaign and its report tells you what actually happened.

## 9. Schedule and send carefully

The final campaign preview includes **SCHEDULE** and **SENDING BEHAVIOUR**. Under **SCHEDULE**, choose **Dispatch now** or **Dispatch at a specific time**. The date field is labeled **Date and time (UTC)**. Convert your intended local time to UTC before entering it and check the date as well as the hour. Under **SENDING BEHAVIOUR**, choose **Queue draft** to hold individual messages or **Send automatically** to release them when due, then use **Send campaign** to submit the plan.

For a first run, choose a small internal audience and the local preview service. Read the captured message in Mailpit if the local inbox is available. The app's scheduler checks campaigns every minute, so a scheduled send may begin on the next minute boundary. A scheduled time or queue state is not proof of delivery. Click the campaign name to see the submitted message count. Choose **View report** and select a metric to filter the recipient table.

External delivery and provider feedback have not been launched on this installation. A local captured email proves the application produced the message. It does not prove an outside inbox accepted it or that a real open or click was reported.

## 10. Build automated follow-ups in Outreach

Open **Outreach**, then **Follow-up sequences** and choose **Create sequence**. Give it a clear name. Open the sequence and work through **Messages and timing**, **Recipients** and **Replies**. For results, open **Reports > Step performance**.

1. Under **Messages and timing**, choose **Add step** to write the first email. Choose a sender, subject, content and delay. You can also choose **Use existing email**.
2. Add further steps in order. The first delay starts when a lead enrolls. Later delays start after the previous email is sent.
3. Open **Recipients > Add recipients**. Use **Filters**, then pick people or **Select all**. Alternatively, choose one saved segment. Click **Enroll recipients**. For ongoing entry, choose **Automatic enrollment**, select a list or segment and **Save enrollment rule**.
4. Set the sequence to **Active** when its steps, audience and timing are ready. **Pause** it to stop further processing while you revise it.
5. Check the Recipients page for the next subject, UTC due time and each person's state. Check **Step performance** for sends, confirmed signups and recorded conversions.

On an unused step of a paused sequence, **Timing & rule** can change its delay and delivery rule. **Same email for everyone** sends one version. **50/50 A/B test** assigns a consistent A or B version per lead. **Previous email opened**, **Previous email clicked** and **Previous email converted** send B when that event is recorded for the previous message, and A otherwise. This only works as intended when provider events are arriving. A reply, opt-out or suppression stops later follow-ups. The local scheduler checks follow-ups every minute.

## 11. Read replies and track conversions

Open **Replies** to read inbound events attributed to messages in the current workspace. Open a reply for its details and related original message when available. The list shows the newest replies first and updates with the workspace event stream. A Demo or empty example is only guidance. Real mailbox replies require an inbound provider connection, which is not yet configured for this local installation.

In **Reports > Step performance**, read these columns separately. Open the recipient in **Campaign report** for the first recorded time of each result.

- **Confirmed signups** counts an email once when its recipient follows a link to this app's signup form and confirms with the same address. Copy the full public form URL into your email button. Direct visits, pending requests and older links without tracking stay outside this count.
- **Converted** counts an email once when a connected service reports a conversion for that message. For purchase tracking, configure your store integration to report completed orders. A signup alone leaves the purchase follow-up unchanged. Without provider feedback, a zero means no event was recorded.

One person can appear in both columns. Keep the counts separate.

## 12. Understand Dashboard, Analytics and reports

Open **Reports** in the main sidebar. Search by report name or section and choose **Open**. The folder icon expands into related reports using the chevron. Under **Campaign report**, select a campaign. Click a metric to filter a single table, then select an email address to see the saved message and its delivery history. **All recipients** clears the metric. Open **Delivery timeline**, **Activity history** or **Export CSV** above the table. The preview blocks remote images to avoid triggering tracking pixels. Use **Step results** for an automation journey and **Step performance** for an outreach sequence. The reports you can open depend on your workspace role.

The **Dashboard** shows recent performance and leads for the current workspace. Click a metric, chart mark or message outcome to open the corresponding **Records** view. The country map uses the country stored on lead records. It does not track a person's live location. **Campaign reports** provides historical campaign views.

Open **Analytics** for a broader view. Choose 7, 30 or 90 days on the trend chart. Its sends, deliveries, opens and clicks can open the matching records for that day. Form conversion opens the matching signup form. Campaign comparison opens the selected campaign report. Rates based on sent messages and the period shown are more useful than comparing raw counts from different audience sizes.

Open a campaign report to see **Recipients**, **Opens**, **Clicks**, **Bounces** and **Unsubscribes** separately. If a report is empty, check the selected period, campaign and workspace first. Local SMTP preview does not produce real external delivery, open or click feedback. Use **Records** to inspect an individual message and its latest known outcome.

## 13. Notifications, teammates and approvals

Choose **Notifications** in the sidebar for the full workspace feed. The header bell shows the five latest events. Filter the full list by unread items, replies, messages, delivery or leads. Opening an event marks it read for you and opens its source. **Mark all as read** affects your read markers in the current workspace. Notifications use stored workspace records and live updates. Incoming replies and delivery outcomes appear only when their events exist.

Workspace owners can open **Manage users** and choose **Invite member**. A pending invitation must be accepted before that person can work in the workspace. The owner can manage membership and configure review settings. Under **Review settings**, **Require design approval** means another teammate must approve sends, including scheduled campaigns and welcome emails. Reviewer assignments on a draft can be narrower than general workspace access. Keep the right workspace selected when inviting, reviewing or approving.

## 14. Troubleshooting common surprises

- **A lead did not receive a campaign.** Check the selected workspace, target list or segment, recipient preview, subscription and opt-out state, suppression and the campaign's service. Then inspect Campaign details and the recipient report.
- **A signup did not start a welcome email.** Check whether the person confirmed, whether the form uses the intended list and service, and whether the step's delay or fixed UTC time applies. A confirmation after a fixed time skips that step.
- **A sequence has no next email.** Check that it is Active, the person enrolled, the next UTC due time and whether a reply, opt-out or suppression stopped it. A branch based on engagement needs an event from the provider.
- **An image or link is wrong.** Reopen the saved template or campaign and use Preview on desktop and phone. Save edits and request a new approval when the approved version becomes outdated.
- **A report has no opens, clicks or replies.** Local preview mail does not supply real provider feedback or inbound mailbox replies. Check the message in the local inbox for content and use the report for the events that actually exist.
- **A page looks empty.** Check workspace, search text, Filters, selected date range and page number. Clear filters before assuming a record is missing.

## 15. Walk through Cedar Studio locally

This example was performed in the **QA Business** workspace with synthetic people and the local preview SMTP service. Mailpit captured messages. The simulation stayed inside the test environment. The full illustrated run is in the [Cedar walkthrough](cedar-walkthrough.pdf).

1. Add Lina Park, Amir Shah and Jo Reed as leads. Create the **Cedar studio prospects** list with Lina and Amir. Leave Jo out.
2. Make a Cedar Notes newsletter signup form tied to a newsletter list. Give it a clear consent statement and confirmation email. Add a welcome step after confirmation.
3. Make a workshop registration form tied to a workshop list. Use the seat confirmation in step 5 only once.
4. Create an invitation template and campaign with the subject **A clearer homepage in three edits**. Target the prospects list. Preview the two eligible recipients, the local service and the content before dispatch.
5. In Outreach, create a sequence that automatically enrolls confirmed newsletter members. Add a first email with a five-second homepage test and a second with a worksheet and workshop link. Create a second sequence for confirmed workshop registrations and its seat confirmation.
6. Dispatch locally and inspect Mailpit. Lina confirms the newsletter, receives its welcome email and follow-ups, then confirms workshop registration and receives the seat message. Amir uses Unsubscribe from the invitation, so later marketing messages stop. Jo receives no invitation because Jo was excluded.

Open the [QA recipient report](https://localhost:19443/campaigns/150/report/recipients) and [newsletter sequence](https://localhost:19443/outreach/sequences/26) to inspect the saved records. The QA run captured eight emails, including two confirmation requests. Lina received seven and Amir one. The list and form records showed Lina's confirmed memberships. No external provider conversion events were submitted, so the sequence conversion count is a different measure. The test used zero-minute sequence delays to demonstrate the journey quickly. Set realistic delays for a real audience.

## 16. Quick reference before a send

- Confirm the workspace, email service, sender profile and reply mailbox.
- Check permission, lead eligibility and the exact list or segment.
- Preview the saved content, images, links and unsubscribe option on desktop and phone.
- Check whether review is required and whether the current version is approved.
- Read the recipient count and UTC schedule before choosing **Send campaign**.
- For a local test, inspect the captured message and Campaign details. Use reports to understand the outcomes that are actually available.

For deeper implementation and test boundaries, see the [system handoff](marketing-system-handoff.md) and [Cedar funnel record](cedar-funnel.md).

## 17. Navigation and table controls

Use this directory while the app is open. Each entry starts with the label or icon to find. Some actions appear only when your role, the record state or the selected page allows them.

- **Workspace name** opens the workspace switcher. Choose the business first so that a similarly named list from another workspace cannot be mistaken for your audience.
- **Sidebar toggle and chevrons** show or hide related pages. Expand a folder like Marketing funnel to reveal related reports. Campaign metrics are filters in the report itself.
- **Back arrow or Back** returns to the previous screen or form. Save changes first if you need them. **X** closes the dialog. Reopen the record to check what was saved.
- **Search** finds a name, email or subject. Pick a matching suggestion when offered. If the box says **Search this page**, it only narrows the rows on that page.
- **Filters** opens more conditions. Choose a subscription, date or list to narrow the results. Column fields match the current page. Remove the condition or use **Clear** to restore results.
- **View** changes visible columns. Untick a column to make space. Tick it again to restore it. The underlying data stays intact.
- **Page numbers and arrow buttons** move through results. Scroll within the table to reach lower rows before moving to the next page. If a search looks empty, clear it and return to page 1.
- **Bell** shows recent activity. Choose an event to open the record behind it. Use **Notifications** for older events.
- **Account or profile menu** opens your personal settings. Sign out after work on a shared device to protect the lead records.

## 18. Leads and list controls

Start in **Leads**. Your first test should use addresses you control in a local test workspace.

- **Add lead** opens the individual entry form. Enter the email and names. Check **Subscribed** only with permission, then choose **Save**. Search that email to verify the record. Check consent separately.
- **Import / export** opens **Import leads** and **Export leads**. Import brings in a file of people. Start with a few records and check the mapping. Export makes a copy of personal data. Store it privately.
- **Tags** in Add lead, Edit lead and CSV import lets you choose a suggested label or type your own. Select **Add tags** or **Edit tags** on a list to label that group.
- **Email address or Messages** opens the lead's details and mail history. Use it when someone asks what they received. **Edit** corrects their details. **Delete** permanently removes the lead and associated data after confirmation. Preserve opt-outs.
- **Lists and tags** opens named groups. **Create list** starts a group. Enter a recognizable name and open the lead picker with its arrow.
- **Show more** loads more suggestions. **Select all** includes all matches for the current search where available. Check the count. Clear a mistaken selection with **Clear**. **Done** closes the picker. Save the list separately.
- **+number** beside a tag reveals additional memberships. Check for overlap before starting two campaigns intended for different groups.
- **Create segment** saves a rule against a source list. **Refresh members** recomputes membership. **Target list** and **Target segment** open a campaign with that audience in place. Check it again in preview.

## 19. Signup page controls

Open **Templates > Signup forms**. Use this builder when the reader must submit information, such as a newsletter signup or workshop registration.

- **Create signup form** begins a new page. **Use signup form** opens the sample as a starting point. **Edit form** changes an existing page, so check which link you are changing.
- **Internal name** identifies the form for your team. **Public headline** and **Description** tell visitors what they get and how often. **Consent statement** explains what they agree to receive.
- **Elements** adds a heading, text, image or divider. Drag a block onto the canvas. Select it to change its settings. Use an HTTPS image address that visitors can open.
- **Up and down arrows** move a selected block. **Trash** removes an optional block. Keep the offer above the fields, with the consent statement near the submit button.
- **Background, Button color and Button text** change the page appearance and action. Use “Send me the worksheet” when that is exactly what happens next.
- **Delivery** connects the **List tag**, service and sender. Verify these before saving. The selected list controls who enters a connected automation.
- **Preview** lets you inspect the design. **Create form** or **Save changes** stores it. **Open signup form** opens the actual visitor experience. [View the QA example](https://localhost:19443/join/503233ef-b9fc-4f68-b4bf-6cfda126773d). Submitting the real form can trigger confirmation mail.
- **Add welcome step** attaches an email to a confirmed signup. Set the step number, subject and message. Check the saved entry in **Welcome sequence steps**. Use **Edit and review** when approval is required.

## 20. Email builder controls

Open **Templates > Email templates**. Use **New template** to start with a blank design or **Use template** for a sample. Name the result so the campaign author can find it.

- **Search blocks** narrows the library. Choose **1 column** for an easy phone layout. Multiple columns put related items side by side. Check their order on a small screen.
- **Title** adds a heading. **Text** adds a paragraph. Double-click the text to write the message. **Content** places the {{content}} placeholder where the campaign's own copy should appear. Keep it once and test the combined result.
- **Image** inserts an image area. Choose **Upload image** or enter an **Image URL**. Add an **Image description** so the meaning is available if images are hidden.
- **Button** makes a clickable action. Enter its **Link URL**. **Signup link** connects a **Signup page** from your workspace. Select the destination explicitly and open the result in preview.
- **Spacer** adds breathing room. **Divider** separates sections. Use both sparingly so the reader reaches the main action quickly.
- **Undo and Redo** step through recent changes while editing. **Desktop, Tablet and Phone** change preview width. **Preview** shows the result without editing controls.
- **Animation** gives a selected block an effect. **Duration** controls speed, **Delay** controls when it starts and **Replay animation** demonstrates it. This delay only affects motion. Email clients may show a static version.
- **Save template** stores the design. Reopen **Preview** from the list and choose a linked campaign or the template alone. **Open signup form** follows the associated form when available.

## 21. Campaign and approval controls

Use **Campaigns** for a one-time announcement. Use **Outreach** for a series tied to an individual lead's progress.

- **New campaign** or **Create new campaign** starts an email. Use a private name such as “January workshop invite” and a reader-facing subject such as “Try this five-second homepage test”.
- **Draft** reopens unfinished work. **Sent** finds past sends. **Create status** and **Planning status** organize preparation, for example “Copy review”. Check dispatch separately.
- **Campaign editor** opens the design workspace. Choose **Open editor** beside the draft you want. **Save design** stores its current version. Preview after saving to catch missing text, images or links.
- **Review settings** lets an owner require a second person to approve designs. Only change this when you intend to change the workspace's review process. Choose **Save setting**.
- **Team review access** lets you find eligible members. Use the picker to select reviewers and choose **Save reviewers**. **Manage members** opens the team list. An owner can use **Update role** to change review permissions.
- **Request review of saved version** hands the current version to an eligible reviewer. **Approve current version** records approval. **Request changes** returns the design with a reason. A different teammate must review the current design. Check review state again after editing.
- **Edit** changes an existing draft. **Duplicate** starts a separate copy where available. Recheck the copied content, links, sender and audience before using it.
- **Preview** opens the final content and sending options. **Send Test Email** sends a real test through the chosen service to the test address you enter. Use the local preview service and an internal test address only for this exercise.

## 22. Sending and calendar controls

Open **Campaigns**. Use **Draft**, **Scheduled**, **Active**, **Sent**, **Cancelled** or **Archived** to narrow the list. **All** includes all stages except archived campaigns. Switch to **Calendar** for the schedule by month. The calendar shows dated campaigns for the selected folder and search term. Return to **List** to continue browsing.

Choose **New folder** to create a folder. The folder dropdown above the list filters campaigns. The dropdown in each row moves that campaign. Changing a **Planning status** updates a custom label only. Delivery status comes from the sending process. Click a campaign name for its details and use **Edit campaign** for a draft or **View report** for delivery results.

In **Leads > Manage leads**, switch between **List** and **Board** with the same search and filters. Update a stage in a list row or move a lead on the board. In **Messages**, switch between **All messages** and **Drafts** without losing the search.

On the campaign preview, inspect the audience before touching **Send campaign**. The two selectors for schedule and sending behaviour answer different questions.

- **Recipients > Filters** narrows the available people by lists and tags. Open the search box, tick individuals or use **Select all**, then untick exceptions. **Done** closes the picker. Changing a filter clears previous selections. A filter alone never selects people. The campaign saves the selected people when queued and rechecks eligibility before delivery.
- **Dispatch now** makes the job due immediately. **Dispatch at a specific time** opens the calendar. Choose a month, day, hour and minute, then recheck the complete value.
- **Date and time (UTC)** uses universal time. For a clock five hours ahead of UTC, 10:00 on 21 January is 05:00 UTC on 21 January. At 02:00 the UTC date is still the previous day, at 21:00.
- **Queue draft** creates draft messages for a further check. Under **Messages**, choose **Preview** to check a draft. **Send Now** releases one. **Select All** and **Send Selected** can release many. Review the selection first. If you only want to keep editing the campaign, return to its saved draft.
- **Send automatically** allows the system to process the selected audience when due. Choose it only after checking service, audience, content and approval.
- **Send campaign** submits the selected behaviour and schedule. Click once. If the page is slow, inspect **Campaign details** before retrying to avoid duplicate work.
- **Campaign details** follows processing for the selected campaign. **Campaign report** shows recorded outcomes. Select the same campaign beneath the header in each view.
- **After a delay** in follow-ups counts hours from enrollment or the previous send. Welcome steps use minutes after confirmation. **Specific date and time** uses a fixed UTC appointment. Check late signups before relying on an event reminder.

## 23. Outreach and automation controls

Start in **Outreach > Follow-up sequences**. Keep the sequence paused while building it. Confirm the sender under **Sender profiles** first.

- **Create sequence** names the workflow. **Manage** opens its steps where shown. The sequence selector switches between workflows. Verify the name before editing.
- **Messages and timing > Add step** creates the next email. Write **Subject** and **Message**, then add **Link address** and **Link text** if needed. Set sender, service and timing. **Save step** adds the step in order. The composer includes an unsubscribe link.
- **Use existing email** reuses a saved campaign. Pick it and choose **Add message**. Check whether it is also scheduled elsewhere. **Preview** shows what a reader would receive. **Edit email** opens the linked campaign for changes.
- **Timing & rule** is available for an unused step while paused. Choose **Same email for everyone** for a single version. For a split or condition, select the alternate under **Version B email** and choose **Save rule**.
- **Recipients > Add recipients** adds a person or group once. **Enroll recipients** confirms that choice. Start with one test person if timing is uncertain.
- **Automatic enrollment** watches one list or segment. Choose the source and **Save enrollment rule**. Select **Off** and save to disable new automatic entry. Check existing enrollments separately.
- **Active** allows processing. **Paused** holds further processing. Verify a recipient's next email and due time before resuming. Pausing cannot recall an email already sent.
- **Step performance** compares step results. **Replies > View reply** opens a response. Check whether an attributed reply stopped later emails. For a buying question, assign someone to answer personally.

## 24. Reporting, account and service controls

- **Dashboard > Records** shows the rows behind totals. On the dashboard map, select a country or zoom and pan to inspect lead clusters. A number groups nearby records. A blank location needs better lead data.
- **Analytics > Filter** changes the reporting period. Select a chart point to see its underlying day. **Export CSV** where available downloads the indicated data and date range.
- **Overview** summarizes a campaign. **Recipients** shows the message rows. **Opens** and **Clicks** show recorded engagement. **Bounces** flags delivery failures. **Unsubscribes** shows opt-outs. A dash means no recorded value for that field.
- **Replies** lists inbound messages. Open a subject for context. **Notifications > Unread** shows new activity. **Mark all as read** clears your unread markers. It does not answer replies.
- **Add email service** creates a delivery connection. For practice, select the existing **Local preview SMTP** service. Keep provider credentials out of templates and screenshots.
- **Add sender profile** sets the visible identity and reply mailbox. **Check DNS** checks domain settings. **Assign campaign sender** connects an identity to a campaign. Verify the result in preview.
- **Add workspace** creates a separate area for a business. **Invite member** grants access after acceptance. Confirm the workspace and person's address before inviting. Invitations may send email.
- **Account settings** manages your personal account. Use appearance settings for your preferred theme. A visual change leaves saved campaigns and their delivery settings unchanged.

## 25. Days 1 to 3 | Define your first campaign

Imagine you run Cedar Studio. You want newsletter readers to register for a free workshop. Your main result is a **confirmed workshop registration**. A click is a useful clue, but a person can click without registering. Count each confirmed person once.

1. **Day 1.** Write your promise. “Get one practical homepage lesson each week, plus an invitation to our free workshop.” Decide who requested these emails and who will answer questions.
2. **Day 2.** In your test workspace, use **Leads > Add lead** for Lina, Amir and Jo. Use three distinct test addresses under example.test with Local preview SMTP. Give Lina and Amir permission in the scenario. Leave Jo outside the target list.
3. **Day 3.** Create **Studio prospects** with only Lina and Amir. Create separate **Newsletter readers** and **Workshop registrations** lists for form confirmations. Check that the first list contains exactly two people. Do not prefill the other two with prospects.

**Why three lists?** Prospects receive the initial invitation. People who confirm the newsletter get the lessons. Workshop registrants get a seat confirmation. A lead can belong to more than one list. Joining the workshop does not automatically cancel an unrelated sequence.

**Your go-ahead check.** The workspace is correct, the test service captures locally, the reply address belongs to your team and you can explain why each person should receive each email. Keep this exercise local. Use fresh lists and addresses so the existing Cedar automations cannot enroll your practice contacts. The days below are a suggested operating plan, separate from the accelerated Cedar demonstration.

## 26. Days 4 to 7 | Build the signup journey

1. **Day 4.** In **Templates > Signup forms**, create “Cedar Notes”. Enter “Get one useful homepage tip each week” as the headline. Describe the frequency, include clear consent and set the button to “Join Cedar Notes”. Set **List tag** to Newsletter readers.
2. **Day 5.** Add a welcome step after confirmation with a zero-minute delay. Subject “Your first homepage exercise”. Body “Cover your logo. Can a new visitor still tell what you offer? Write one sentence that makes it clear.” The welcome form adds the unsubscribe link if missing. Check it in the captured email.
3. **Day 6.** Create “Homepage workshop” as a separate signup form. Set **List tag** to Workshop registrations. Include date, time zone and what attendees will learn. Open the saved page and copy its link.
4. **Day 7.** Choose **Templates > Email templates > New template**. Add a Title, Text, Content and Signup link. Point the link to Cedar Notes. Save and reopen the preview. Click through to the correct form.

**Rehearse the reader's journey.** Use a separate test address for this rehearsal. Submit the newsletter form, open the confirmation request and follow its confirmation link. Check that the address joins Newsletter readers and gets one welcome email. Remove this test address from any audience used for the measured run.

**Prevent duplicate confirmations.** For the workshop use one seat confirmation automation in chapter 27. If you already built the seat email as a welcome step, skip that second sequence.

## 27. Days 8 to 14 | Set up the automation

Build these workflows before sending the invitation. Each delay uses the reader's clock in the sequence. Someone joining on Friday gets the same spacing as someone joining on Monday.

1. **Day 8.** Under **Outreach > Follow-up sequences**, create “Newsletter lessons”. Keep it paused. Open **Messages and timing > Add step**. Set **After a delay** to 48 hours after enrollment. Subject “Try the five-second test”. Message “Show your homepage to someone for five seconds. Ask what you sell and who it helps. Write down their exact answer.”
2. **Day 9.** Add step 2 at 72 hours after the previous send. Subject “Bring your headline to the workshop”. Message “Compare their answer with your headline. If the two disagree, start with the words they used. We will rewrite one together in the workshop.” Add the workshop form URL and link text “Reserve a seat”.
3. **Day 10.** Open **Recipients > Automatic enrollment**. Select Newsletter readers and save. Check the source, both subjects and the delays. Set the sequence to **Active** after testing.
4. **Day 11.** Create “Workshop seat”. Add one step due at enrollment, with the event date, time zone and joining instructions. Set automatic enrollment to Workshop registrations. Verify one seat email per confirmed registration.
5. **Days 12 to 14.** Use a controlled test signup to inspect the first due time. For a faster rehearsal, use separate test sequences with zero delays. Keep those separate from the 48-hour and 72-hour versions.

**Timing check.** Enrollment on Monday at 09:00 UTC puts step 1 on Wednesday at 09:00. If it sends then, step 2 is due Saturday at 09:00. A recorded reply or opt-out stops later follow-ups. Check for existing registrations before adding more workshop reminders.

## 28. Days 15 to 21 | Send and follow two paths

**Day 15.** Open **Audience tools > Audience lists > Studio prospects > Target list**. Name the campaign “Cedar Notes invitation”. Select your saved template and Local preview SMTP. Use the following sample copy in the campaign's content area.

**Subject**  A clearer homepage in three edits

**Body**  “Can a visitor tell what you do in five seconds? In Cedar Notes I share one small homepage exercise each week. The first takes less than a minute. Join below if you would like to try it.”

**Action**  “Join Cedar Notes” opens the newsletter signup page. Keep one clear invitation, identify the sender and check the unsubscribe link. Test on a phone. Make sure the text appears once in the saved preview.

1. **Before dispatch.** Use **Send Test Email** with an internal test address. Verify the button, content, form and sender in the captured message. In **Recipients**, open **Filters**, choose Studio prospects, open the lead picker and choose **Select all**. Expect Lina and Amir, a total of two.
2. **Practice dispatch.** In the local workspace, choose **Dispatch now > Send automatically > Send campaign** only after checking the preview service. Open **Campaign details** and check the two recipient rows under **Campaign report**.
3. **Day 16.** From Lina's captured invitation, join Cedar Notes and confirm by email. From Amir's invitation, unsubscribe. Verify Jo received nothing. Check Lina's next scheduled email under the sequence's **Recipients** tab.
4. **Days 17 to 21.** Check Lina's first lesson after 48 hours and the second 72 hours later. Open the workshop link, register and confirm. Check the workshop list and seat email. Investigate any extra messages before adding more recipients.

## 29. Days 22 to 30 | Measure and improve

- **Days 22 to 23.** Compare the campaign's Recipients tab with Messages and the two signup lists. Count unique people, separating confirmation requests, test messages and automated lessons from the invitation itself.
- **Days 24 to 25.** Read replies and list repeated questions. If readers click but do not finish registration, open the signup page on a phone. Check that the promise, date and consent are clear and that confirmation mail arrives.
- **Days 26 to 27.** Pick one change. For example, compare the first lesson's subject “Try the five-second test” against “Can visitors explain what you sell?” Keep everything else identical. Use the split instructions in chapter 30.
- **Days 28 to 29.** Record results for the same length of time. Review opt-outs, bounces and replies as well as registrations. Investigate an unexpected complaint, broken link or wrong audience before continuing.
- **Day 30.** Keep the better-supported version or mark the result inconclusive. Plan the next four weekly lessons. Recheck the frequency promised at signup and existing automations so a reader does not get the same lesson twice.

**Worked example.** Two invitations went out. One person confirmed the newsletter and one opted out. One newsletter reader registered for the workshop. The invitation-to-registration rate is 1 divided by 2, or 50%. The newsletter-to-registration rate is 1 divided by 1, or 100%. These tiny test groups show the arithmetic only. They cannot establish a typical success rate.

**Weekly scorecard.** Record the week, audience, sent invitations, confirmed signups, unique registrations, unsubscribes, replies, delivery issues and your next change. Write “unknown” for events the provider does not supply. If the denominator is zero, leave the rate blank.

## 30. Choose a test or a conditional follow-up

**A/B test.** Use this when you want to compare two versions fairly. Save two email drafts with one clear difference. In a paused sequence add the A email as an unused step. Choose **Timing & rule > 50/50 A/B test**, choose **Version B email**, then **Save rule**. Check both versions before activating. Each eligible lead gets one version. A small audience may split unevenly.

**Conditional follow-up.** Use this when the next email depends on the previous email's recorded result. Add a second step and open **Timing & rule**. Select **Previous email clicked** and choose a different email for B. A reader with a recorded click gets B. Someone without that event gets A. Allow enough time for feedback to arrive.

- **Version A** could say “Here is the worksheet in case you missed it.” Link to the exercise.
- **Version B** could say “Ready to practice together? Here are the workshop details.” Link to the registration page.
- **Previous email opened** and **Previous email converted** use the corresponding recorded event. Choose a rule only when its data is reliable. A missing event can mean tracking is unavailable.
- **Same email for everyone** is the simplest choice for new users and for local practice without provider feedback. For **Previous email converted**, set A to a purchase reminder and B to a customer welcome. A confirmed signup still receives A unless a conversion arrives for that email before the next step. This rule chooses a version and keeps the sequence running.

**How to decide.** Compare confirmed registrations per unique recipient for each version if you can attribute registrations to versions. Otherwise report only the outcomes you can verify. Without provider events, check form confirmations and list membership separately. Avoid declaring a winner from a handful of test messages.
