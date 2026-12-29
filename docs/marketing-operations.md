# Marketing operations

## Before a campaign

1. Select a workspace. Open **Leads > Manage leads** to filter by subscription, owner, stage or industry. Save recurring filters. Open a profile for company details, time zone, notes, reminders, assignment, custom fields and email history. The pipeline shows 30 leads per stage at a time. Each stage has its own count, scroll area and pages. Search by email, name or company. Move cards by dragging or using the arrow on the card.
2. Review exact email duplicates. Only the owner can link them. Keep the primary record with the desired lead details. Linked records retain their original history. The primary profile includes their emails and replies. Check list memberships separately. A tag or a pipeline stage never restores an opt-out.
3. Open **Email services > Sending control centre** as owner. Set the rolling 24-hour limit per email address across campaigns and journeys. An empty workspace limit leaves this cap unset. A lower lead limit takes priority and zero on a profile blocks sends. Separate provider quotas still apply.
4. In Campaigns, choose a folder and open the testing centre. Search for an eligible lead and inspect the personalized preview on desktop and at 390 px. Review the subject, body and link checks. Local checks cannot prove remote assets or destinations are reachable or that a mailbox will deliver the email.
5. Review prior sends and the final audience before scheduling. Use the Calendar view and the Scheduled and Active list filters to check timing. Resend creates a draft for eligible recipients. Review that draft before authorizing it. Restore campaign versions only into drafts. Use campaign notes for discussion and save reusable content as a template.

## Mailbox warm-up

Open **Email services > Sending control centre** as the workspace owner. Expand **Mailbox controls**, choose the sender and select **Open mailbox**. Set the daily and per-minute maximums and save. The displayed rates are what the mailbox can use now. Shared quotas and contact limits still apply.

| Completed active days | Share of both maximums | Example daily maximum of 100 |
| --- | --- | --- |
| 0?6 | 25% | 25 |
| 7?13 | 50% | 50 |
| 14 or more | 100% | 100 |

Each limit rounds down with a minimum of one. A UTC day earns one credit when a live campaign email is successfully submitted through the registered SMTP service and sender. The new rate starts at midnight UTC. Idle days, previews, test sends and failed or uncertain submissions earn no credit. The app sends no extra messages for warm-up.

**Restart warm-up** returns to 25% without clearing a pause or resetting today's usage. Applying the active-day migration starts existing mailboxes at 25% because earlier calendar-based progress cannot establish active days. Schedule the migration before deploying the updated workers.

**Workspace delivery** shows the current mode. Local preview keeps external sending off. On an external installation, Off blocks external delivery, Test restricts delivery to authorized test recipients, and Live allows eligible traffic. The server must approve the service and sender and permit the selected mode. Live also requires sender authentication and feedback verification. Check **System health** for operational status and **Activity log** for changes.

## Follow-ups

### Use a campaign in a journey

A list supplies the audience. Each Send email step supplies the campaign to use for that email. You can save a reusable automation template before choosing a list.

1. Under **Leads > Lists and tags**, choose an existing list or click **Create list**. For a rehearsal, use only test addresses.
2. Under **Campaigns**, prepare one email per send step. Give each campaign a subject, body, sender address and email service. Complete any required design review. Avoid sending or scheduling a second copy from Campaigns when the journey handles delivery.
3. Choose **Automations > Start from scratch** or open **New automation** for a starter flow. Name the journey and choose the starting list.
4. Choose **Joins the list**. Leave **Include current list members** enabled for the existing audience, or clear it to admit future additions only. Event triggers such as Link clicked wait for a new matching event from a member of the starting list.
5. Click **Add step > Send email**, choose the first campaign under **Email campaign**, then click **Done**. Add a Wait of three days, then a Decision for **Contact replied**. On Yes, notify the team and stop. On No, send a different follow-up campaign.
6. Save the automation. Open **Runs > Simulate a lead**, search for a lead by name or email, choose a suggestion and press **Simulate**. Review the predicted path. A simulation uses current data and sends no messages. It does not certify provider readiness.
7. When ready, the owner or a designated manager can choose **Activate** on the journey row. Check **Runs** and **Step results** for progress. The workspace delivery mode, mailbox and campaign pauses, and recipient protections still apply.

Open **Automations** and select a journey. Open **Schedule & goal** to set working hours, weekends and the exit goal. Enter a lead time zone on their profile. Missing zones fall back to UTC. Simulate the path for a lead before publishing. The simulation reads current conditions and cannot predict future engagement.

- **Automation runs** shows individual enrollments. Pause, resume or remove a lead. Open History for recorded outcomes. Earlier runs have no reconstructed history.
- **Step results** shows recorded steps. Progression measures the share of runs reaching another recorded step after that step. A queued email step does not establish final delivery.
- Publish changes with the option to keep existing paths running or hold those runs. Review alerts before releasing held runs.

## Choosing what to pause

| Scope | Where to open it | Who can use it | Effect |
|---|---|---|---|
| Workspace | Email services ? Sending control centre | Owner | Stop new submissions across the workspace. Use the same page to review the contact cap, delivery mode, health, queue and activity log. |
| Mailbox | Email services ? Mailboxes ? Controls | Owner | Inspect messages from that address. Expand Mailbox controls to pause the mailbox, change limits or restart warm-up. |
| Campaign | Campaigns ? Controls on the campaign row or details page | Owner and designated automation managers | Inspect this campaign?s delivery counts and messages, pause new submissions or resume eligible work. |

Use **All senders** to leave the address filter. Two connections with the same From address share this view. Scheduled campaigns appear in the workspace and campaign queues because their final sender may change before dispatch.

A campaign pause preserves its design and schedule. The list displays **Paused** until you resume. A draft stays a draft. Messages already being submitted may finish. Resuming makes held messages due for a fresh check. Workspace and mailbox pauses, recipient limits, opt-outs and server delivery restrictions still apply. Check the workspace activity log for the operator and time of each change.

## Sending incidents

Use **Stop workspace sending** for an emergency. It blocks new submissions. A submission already in flight may finish. Check held messages, failed messages, the delivery timeline and the audit history before releasing the stop. Release allows pending work to resume under existing policy. It never enables live mode.

Use Retry only for a confirmed failure marked retryable. Retry schedules an eligibility check. A pending SMTP handoff requires reconciliation against provider evidence before any retry. Never clear the journal to get around a hold.

The health page checks database and cache access, worker and scheduler heartbeats, overall job counts, free storage and recorded mailbox holds. A working web application is required to open it. Check the host independently during an outage.

## Reporting

- Open **Reports > Campaign report** or select a campaign and choose **View report**. Select any metric to filter the recipients, open an address for the email and delivery history, or export the full campaign CSV.
- In **Reports > Marketing funnel**, select a UTC date range. The marketing funnel uses messages sent in that range. Confirmed form signups and recorded conversions are counted separately. A signup alone never establishes a purchase.
- Enter conversion amounts under Revenue attribution and campaign costs in Campaign performance. Use one currency. ROI requires a positive cost and a value for every purchase. Select the full campaign period to compare total spend and revenue.
- Use engagement by send time, audience cohorts, mailbox and domain reports and journey results to compare outcomes. Time recommendations require at least ten messages in a time slot and one click.
- Owners can save a snapshot. The scheduler checks for the last complete week and month daily at 00:15 UTC. Snapshots remain in the app. Reopening current data may include later events. Run `php artisan marketing:reports` to check the most recent periods manually.

## Local update and recovery checks

Back up before applying migrations. Rebuild the route and view caches and restart queue workers after applying the updated application files and migrations. Verify the jobs are running and check the health page. Keep external sending disabled during local verification.

The backup loop creates a PostgreSQL dump, stored files archive and checksums. Run `.\infra\verify-backup.ps1` in PowerShell to rehearse the latest backup. It uses a disposable PostgreSQL container with networking disabled and the backup directory mounted read-only. The result is stored in `.local/backup-verification.json`. The scheduled task installed by `.\infra\install-backup-verification.ps1` runs at 03:00 local time while the Windows user is signed in and Docker is running. This checks local restore viability. Keep independent off-host backups and verify recovery on the eventual production host before launch.

Run tests that write fixtures only on the isolated QA instance. The browser checks in `infra/tests/campaign_tools.py`, `infra/tests/new_journey_views.py` and `infra/tests/marketing_operations.py` use local test credentials from ignored files. The populated history assertion runs inside the rollback test in `infra/tests/automation_run.php`.
