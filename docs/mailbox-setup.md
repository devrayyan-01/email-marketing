# Mailbox setup and your first campaign

If your website includes a Hostinger or Titan mailbox, use the [Hostinger setup and first live campaign guide](hostinger-setup.md).

Connect a business inbox, test delivery and launch an opt-in newsletter with the Email Marketing app.

**Start in preview mode.** The current installation captures email in Mailpit. A message there proves the app generated it. Only a test received in a separate, real inbox proves external delivery.

| Section | What you will do |
| --- | --- |
| [Mailbox](#business-mailbox) | Create a working inbox and verify incoming mail. |
| [Authentication](#domain-authentication) | Set up SPF, DKIM and DMARC. |
| [Sending service](#amazon-ses) | Verify a sending domain and create SMTP credentials. |
| [Application](#application-connection) | Prepare hosting and test the connection. |
| [Replies](#sender-and-replies) | Set the sender and connect reply tracking. |
| [Feedback](#delivery-feedback) | Connect events and prove that stop rules work. |
| [Audience](#leads-and-signup-forms) | Create a test list and confirm a signup. |
| [Campaign](#first-campaign) | Build, review and send a controlled test. |
| [Automation](#follow-ups-and-reports) | Schedule emails and measure results. |
| [Launch checklist](#launch-checklist) | Decide whether to send, pause or investigate. |

## Business mailbox

**Goal** — Receive a reply from an independent address before connecting a campaign. This example uses Google Workspace for conversations and Amazon SES for sending. Keep an existing business mailbox if it already works.

### 1. Choose your addresses
Replace example.com with a domain you own. Find the company that hosts its DNS records and sign in there. Export the current records before changing them.

| Purpose | Example | What to set up |
| --- | --- | --- |
| Reply inbox | rayyan@example.com | A mailbox that someone checks daily |
| General inquiries | hello@example.com | An alias or another monitored inbox |
| Campaign sender | newsletter@news.example.com | An address on the verified sending domain |
| Public links | marketing.example.com | A public HTTPS host for recipient pages |

### 2. Create the administrator account
For a new setup, open [Google Workspace](https://workspace.google.com/), choose **Get started**, enter the business details and choose your existing domain. Create the administrator account, complete billing and turn on two-step verification.

### 3. Prove you own the domain
In the Google setup wizard, copy the TXT record. At your DNS host, select **Add record**, enter the provided name and value, save, then return to Google and choose **Verify**. Use the value generated for your account.

### 4. Activate incoming mail
MX records decide which provider receives incoming messages. Follow the [Gmail activation instructions](https://support.google.com/a/answer/16004259). For a new domain the wizard may specify MX at @, priority 1, pointing to smtp.google.com. If mail already works elsewhere, plan a migration before changing MX.

### 5. Add people or aliases
In the [Admin console](https://admin.google.com/), open **Directory > Users**. Use **Add new user** for a separate login. For another address delivered to the same person, open that user and add an alternate email address.

### 6. Check both directions
Email a separate inbox you control. Reply from that inbox and confirm the message arrives in the business mailbox. Repeat for each alias. If a reply goes missing, resolve that before continuing.

## Domain authentication

**Goal** — Let receiving servers verify who sent a message. The mailbox, visible From address and bounce address can use different domains. Keep their DNS records separate.

### 7. Publish SPF for the right domain
SPF lists servers allowed to send for the envelope domain. Inventory all sending systems first. If Google is the only sender for the root domain, the example below can apply. If an SPF policy exists, have your DNS administrator merge the necessary senders into that single policy.

| DNS location | Type | Example value |
| --- | --- | --- |
| @ on example.com | TXT | v=spf1 include:_spf.google.com ~all |
| _dmarc on example.com | TXT | v=DMARC1; p=none; rua=mailto:dmarc@example.com |

These examples assume a new configuration. Preserve any stronger existing DMARC policy. For Amazon SES, use the separate MAIL FROM records in step 12.

### 8. Sign Google Workspace messages with DKIM
DKIM adds a signature to outgoing mail. In the Admin console, open **Apps > Google Workspace > Gmail > Authenticate email**. Select the domain and generate a new record. Choose a 2048-bit key if supported.

Publish the TXT name and public value Google generates. A typical name is google._domainkey. Return to Google and select **Start authentication**. Amazon SES will use its own signing records for campaign mail.

### 9. Set a DMARC policy and verify the result
DMARC checks whether the visible From domain aligns with an authenticated SPF or DKIM domain. Create the reporting mailbox or alias before using the example above. For a new policy, start by monitoring reports with p=none. Review all legitimate senders before moving to quarantine or reject.

Send another message to an independent Gmail account. Open the message menu and choose **Show original**. Inspect SPF, DKIM and DMARC. Repeat this check later on a real SES campaign. A successful mailbox test covers only the route you tested.

**Before continuing** — Record the sending domain, DNS owner and DKIM selector. Keep passwords and private keys in a secure credential store. Review [Google’s email sender guidelines](https://support.google.com/mail/answer/81126) before a public campaign.

## Amazon SES

**Goal** — Authorize the marketing subdomain and prepare an SMTP connection. SMTP is the protocol the app uses to hand mail to a delivery service.

### 10. Choose one AWS Region
Sign in to [AWS](https://console.aws.amazon.com/), complete account setup and enable multifactor authentication. Open **Amazon SES**. This guide uses US East (N. Virginia), region us-east-1. Keep the identity, SMTP credentials, sending endpoint and feedback topics in the same region.

### 11. Verify the marketing subdomain
Open **Configuration > Identities > Create identity**. Choose **Domain**, enter news.example.com and enable Easy DKIM. Create the identity. Copy each generated CNAME into DNS, then wait for SES to show the domain and DKIM are verified. See [SES identity setup](https://docs.aws.amazon.com/ses/latest/dg/creating-identities.html).

### 12. Decide where bounces go
For a [custom MAIL FROM domain](https://docs.aws.amazon.com/ses/latest/dg/mail-from.html), open the identity and edit its MAIL FROM settings. Choose a dedicated subdomain such as bounce.news.example.com. Publish the exact MX and TXT records SES displays at that subdomain. Leave the root mailbox MX records intact. Wait for successful verification.

### 13. Generate sending credentials
Open **SMTP settings**. Copy the SMTP endpoint and follow the [SES credentials wizard](https://docs.aws.amazon.com/ses/latest/dg/smtp-credentials.html). Store the SMTP username and password securely when generated. Your AWS console password, AWS access keys and Gmail password do not belong in the SMTP form.

### 14. Test in the sandbox and request production access
While the account is in the sandbox, verify the external test inbox under **Identities** and open its confirmation email. Limit testing to verified recipients or the [SES mailbox simulator](https://docs.aws.amazon.com/ses/latest/dg/send-an-email-from-console.html).

Once the consent, unsubscribe, bounce and complaint processes work, open **Account dashboard > Get set up > Request production access**. Choose **Marketing**, enter the website and describe how people subscribe and how you handle failed deliveries and complaints. Submit accurate information and confirm approval in this region before expanding the audience.

**Checkpoint** — Save the region and verified domain in your setup notes. Track [SES production access](https://docs.aws.amazon.com/ses/latest/dg/request-production-access.html) separately from app readiness. You can continue controlled sandbox tests while approval is pending.

## Application connection

**For a new deployment**, use [the external delivery runbook](external-delivery.md) for the current host settings, workspace Off, Test and Live choices, optional permission records, OAuth, IMAP and signed event format. It supersedes the earlier PDF instructions for external connections.

**Current installation** — The backend runs on a private Docker network. Its default SMTP destination is Mailpit on 127.0.0.1, port 1025. The main and QA applications use local URLs. Adding provider credentials alone cannot enable external delivery.

### 15. Prepare a separate live environment
The application administrator should complete these changes before enabling real mail. Keep QA and its sample data isolated. You can rehearse the campaign steps using **Local preview SMTP** now.

- **Review existing work.** Back up the database. Check queued mail, old retries, scheduled campaigns, active sequences and welcome steps. Pause anything that could contact test records or unintended people.
- **Set up hosting.** Use an always-on server with a trusted HTTPS certificate. Configure the public application URL and gateway. Keep the database, administrative tools and preview inbox private.
- **Enable delivery carefully.** Allow the backend to reach the approved SMTP endpoint and required provider APIs. Keep credentials outside Git. Refresh cached settings and restart long-running workers after deployment.
- **Check public links.** From a phone on mobile data, test signup, confirmation, images, landing pages and unsubscribe links. A recipient cannot use a link pointing to localhost on your computer.

### 16. Add a dedicated email service
Sign in as the owner and select the intended workspace. Open **Email services** and create a service. Select **SMTP** so the app can assign a sender profile. Keep preview services in the local installation. Use the [endpoint for your region](https://docs.aws.amazon.com/general/latest/gr/ses.html).

| Field | Example for us-east-1 |
| --- | --- |
| Name | Business – Amazon SES |
| Email Service | SMTP |
| SMTP Host | email-smtp.us-east-1.amazonaws.com |
| SMTP Port | 587 |
| Encryption | tls |
| Username and Password | The two SES SMTP values from step 13 |

### 17. Send one connection test
Choose **Save**, then **Test** beside the new service. Enter your own verified **To Email**, verified **From Email**, a unique subject and a short body. Click **Test**. Find the message in the external inbox, check spam and inspect authentication results. Verify [STARTTLS settings](https://docs.aws.amazon.com/ses/latest/dg/smtp-connect.html) if the connection fails.

## Sender and replies

**Goal** — A recipient sees your brand and can reply to a monitored inbox. The email service handles delivery. A sender profile controls the name, visible address and reply destination for the assigned SMTP campaign.

### 18. Create and assign the sender
Open **Outreach > Sender profiles > Add sender profile**. Complete the fields with your verified addresses. For DKIM, copy the selector that appears before ._domainkey in the SES DNS record.

| Field | Example |
| --- | --- |
| From name | Rayyan from Example |
| From email | newsletter@news.example.com |
| Reply-to mailbox | rayyan@example.com |
| DKIM selector | The selector generated for news.example.com |

Choose **Save sender profile**, then **Check DNS**. This checks for published records. Confirm alignment from the headers of an actual delivered email.

After saving your SMTP draft in step 25, return to **Sender profiles > Assign campaign sender**. Choose the campaign and sender, then click **Assign sender**. The button appears when both records exist in that workspace.

### 19. Connect incoming replies to the app
Reply-To routes responses to the business inbox. Use the [IMAP reply connector](external-delivery.md#3-connect-replies-and-feedback) or a trusted adapter that posts signed reply events.

1. Choose a dedicated folder and authorize the mailbox reader. Keep its credentials in private files.
2. Schedule the connector. Verify it reads the intended inbox and preserves unread flags.
3. Check that the reply matches the sent message and recipient. A provider that rewrites Message-ID needs a verified mapping.
4. Check the lead, original campaign and reply text in the app.

**Pass condition** — Reply from your test inbox. Verify the business mailbox receives it, the correct record appears in **Replies** and the next automated email is stopped. Keep reply-dependent follow-ups paused until all three checks pass.

## Delivery feedback

**Goal** — Distinguish a message submitted to SMTP from a message accepted by the recipient’s mail server. Verify that a failed address or complaint stops further marketing.

### 20. Connect Amazon SES events
The application accepts signed events. Use the [provider bridge](external-delivery.md#signed-route-for-providers-and-stores) with the verified SES notification and original headers. Do this before enabling unattended marketing.

1. In Amazon Simple Notification Service (SNS), create topics for deliveries, bounces and complaints in the SES region. In the verified identity, [configure SES notifications](https://docs.aws.amazon.com/ses/latest/dg/configure-sns-notifications.html) for the corresponding topics.
2. Subscribe a protected HTTPS adapter to those topics. Confirm only expected subscriptions and [verify SNS signatures](https://docs.aws.amazon.com/sns/latest/dg/sns-verify-signature-of-message.html) before accepting messages.
3. Map each provider message ID to the original workspace and message. Use a stable event ID so retries count once. Distinguish temporary failures from permanent bounces before reporting a suppression.
4. Translate verified events and submit them to **POST /api/outreach/events**. The adapter signs each request according to the [project’s integration instructions](external-delivery.md#signed-route-for-providers-and-stores). Sending raw SNS payloads directly to this route will fail.
5. For measured opens and clicks, configure tracking and [SES event publishing](https://docs.aws.amazon.com/ses/latest/dg/event-publishing-add-event-destination-sns.html) separately. Verify that the sending path uses the correct configuration set. Connect your store separately for purchases.

### Test the outcomes before increasing volume

| Controlled test | Expected result |
| --- | --- |
| Deliver to your test address | A delivery event matches the correct email. Check inbox placement separately. |
| Use the SES bounce simulator | A permanent bounce suppresses only the test address in its workspace. |
| Use the complaint simulator | The test address is excluded from further marketing. |
| Replay one test event | The count stays the same and no duplicate reply appears. |
| Reply from the test inbox | The correct lead appears in Replies and later follow-ups stop. |
| Confirm a signup without buying | Signups increases. Conversions stays unchanged. |

**If a check fails** — Pause affected automations. Check the selected region, topic subscription, signature verification and message mapping before retrying.

## Leads and signup forms

**Goal** — Build a small audience that you control, confirm the signup flow and prove that excluded people stay out. Use separate inboxes you own or teammates who agreed to the test.

### 21. Add your test leads
Open **Leads > Add lead**. Enter each person’s email address and name, record their actual subscription state and save. Use custom lead statuses to describe progress. A status such as Qualified does not grant permission to email someone.

| Test person | Setup | Expected outcome |
| --- | --- | --- |
| Reader A | Subscribed and on the test list | Receives the campaign |
| Reader B | Subscribed and outside the list | Receives no campaign email |
| Reader C | Unsubscribed and on the list | Remains excluded |

### 22. Create the target list
Open **Leads > Lists and tags > Create list**. Name it Newsletter test. Search for A and C, select only those records and save. Confirm that B is outside the list. If the list picker excludes unsubscribed people, leave C unsubscribed and verify the exclusion in the preview.

For a narrower group, open **Audience tools > Create segment**, choose the source list and add a rule. Save, choose **Refresh members** and inspect the resulting addresses. Use **Target list** or **Target segment** to start a draft.

### 23. Build and verify a signup form
1. First create a separate list called Newsletter signups. Open **Templates > Signup forms > Create signup form**. Enter a name, headline and clear consent statement.
2. Select Newsletter signups under **List tag**. Under **Delivery**, choose the intended service, From name and verified From email.
3. Add text, images and any optional animation. Check desktop and phone previews, save and open the public form link.
4. Submit a fourth test address. Before confirmation, check that it is pending. Open the confirmation email, click its link and verify membership in Newsletter signups.

**Optional welcome email** — Choose **Add welcome step** and set a subject, content, unsubscribe link and delay after confirmation. Use one welcome mechanism so the same person does not get a duplicate greeting.

## First campaign

**Goal** — Send exactly one email to Reader A and prove that B and C receive nothing. Use Local preview SMTP for a rehearsal. Repeat with your approved SMTP service and verified test addresses before using a subscriber list.

### 24. Build a reusable email
Open **Templates > Email templates > New template**. Add your logo, a short message, one main action, business contact details and a visible unsubscribe link. Set the destination of that link to **{{unsubscribe_url}}**. Save and preview the template at phone and desktop sizes.

**Example subject** — Welcome to Example. Here is your first guide.

> Thanks for joining our newsletter. Each week we’ll share a practical way to improve your website. Start with our short homepage checklist.
>
> **Read the checklist**
>
> Rayyan from Example
>
> Unsubscribe

Replace the example action with your real HTTPS landing page. Verify the email remains readable with images blocked and animations disabled.

### 25. Choose the audience and review
1. Open **Audience tools > Audience lists** and choose **Target list** beside Newsletter test. Name the campaign First newsletter test. Confirm the audience selection in the draft.
2. Select your test service, subject, sender and template. Save the draft. Assign the sender under **Outreach** as described in step 18.
3. Return to the draft, choose **Save and continue** and open the preview. If approval is required, request review from another eligible teammate. Recheck approval after any edit.
4. Verify the service and From address. Inspect links, images and personalization. Check that the only eligible recipient is Reader A. Stop if the preview includes anyone else.

### 26. Send the controlled test
For a local rehearsal, choose **Dispatch now** and **Send automatically**, then **Send campaign**. Open the [local preview inbox](https://localhost:8443/preview-inbox/) as an authorized owner. Confirm the correct recipient, subject and message.

For a real test, create a fresh draft limited to your verified test address. Repeat the checks using SES. Verify receipt, reply routing and unsubscribe behavior using separate test runs so each stop condition can be observed.

## Follow-ups and reports

### 27. Automate the next message
Open **Outreach > Follow-up sequences > Create sequence**. Name it Newsletter follow-up, open **Manage** and leave it paused. Under **Messages and timing**, choose **Add step** or **Use existing email**. The first delay starts at enrollment. Later delays start when the previous email is sent.

| Step | Delay | Message and purpose |
| --- | --- | --- |
| 1 | At enrollment | Welcome the reader if the signup form has no welcome step. |
| 2 | 2 days later | Share a useful tip with a link to the guide. |
| 3 | 3 days later | Show a customer example related to that tip. |
| 4 | 3 days later | Invite the reader to view the offer. |
| 5 | 4 days later | Answer a common question for people still considering the offer. |
| 6 | 5 days later | Send a final reminder to eligible readers. |

Use **Recipients** to enroll test leads or a list. Use **Automatic enrollment** for an ongoing audience only after a test. Recheck timing and eligibility before choosing **Active**. Use **Pause** if results differ from the plan.

Under **Timing & rule**, a 50/50 A/B test assigns two versions across leads. For **Previous email converted**, write A for readers without a reported purchase and B for buyers. A confirmed signup alone still follows A. Set up and test purchase reporting before choosing this rule. Use a thank-you message for buyers instead of another sales reminder.

### 28. Check what happened
Open **Campaign status** to check sending progress. Open **Campaign report**, select the campaign and inspect **Recipients**, **Opens**, **Clicks**, **Bounces** and **Unsubscribes**. Open **Replies** for conversations and **Outreach > Step performance** for individual follow-ups.

**Read the numbers carefully.** Submitted means the sending service accepted the request. Delivered refers to a provider event. Opens and clicks depend on tracking. A confirmed signup and a purchase are separate results. Investigate missing provider events before treating a zero as lack of interest.

## Launch checklist

**Before the first subscriber campaign** — Complete the checks below with your own test audience. Keep any automation that depends on an unverified integration paused.

- [ ] The verified sender is recognizable and a person monitors its reply mailbox.
- [ ] An external test message arrived with the expected From and Reply-To headers. Authentication results match the sending domain.
- [ ] Public signup, confirmation, image, landing and unsubscribe links work from another device. No recipient link points to localhost.
- [ ] A test signup requires confirmation. Opting out excludes the reader from future sends. Check one-click unsubscribe headers where required by [Gmail’s sender rules](https://support.google.com/mail/answer/81126).
- [ ] Bounce and complaint tests stop future sends. A real reply stops the relevant follow-ups. Required tracking reaches the correct workspace.
- [ ] The provider approved production sending in the selected region. The list includes only opted-in recipients. The preview excludes QA data and unintended groups.
- [ ] The current draft has any required approval. The scheduler and queue worker are running. Prior jobs and welcome steps have been reviewed.

### Schedule a small first batch
Create a fresh campaign for a small opted-in list. In **Schedule**, choose **Dispatch now** or **Dispatch at a specific time**. The app expects UTC. For example, 9:00 am in Pakistan is 04:00 UTC and 6:00 pm is 13:00 UTC. Check the calendar date as well.

**Queue draft** holds individual messages. **Send automatically** releases them when due. Choose **Send campaign** only after a final audience check. The local scheduler checks every minute. The reviewed installation shares limits of 10 messages per minute and 100 per day across workspaces. Confirm the live limits and provider quota before expanding the list.

### If something goes wrong

| Symptom | First check |
| --- | --- |
| Mail appears only in Mailpit | Check the selected email service and outbound network access. |
| SMTP test fails | Check region, port, TLS, credentials and sandbox verification. |
| Gmail has the reply but the app does not | Pause follow-ups. Check mailbox authorization, notifications and message matching. |
| Wrong audience or duplicate emails | Pause automation, inspect queued jobs and check for overlapping welcome steps before retrying. |
