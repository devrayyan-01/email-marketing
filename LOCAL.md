# Private local installation

**External deployments** use [Connecting a provider](docs/external-delivery.md). This page describes the isolated local stack. The public profile has separate volumes, restricted SMTP, per-workspace keys, permission records and different event identifiers.

**Using Hostinger?** Start with the [Hostinger setup and go-live checklist](docs/hostinger-setup.md). It covers the existing website, domain, mailbox and dedicated VPS.

For business email, see [Mailbox setup and your first campaign](docs/mailbox-setup.md) or [download the PDF](docs/mailbox-setup.pdf). The guide separates local practice from the setup required for external delivery.

With Docker Desktop running in Linux container mode, open PowerShell in this project and run:

```powershell
.\infra\start.ps1
```

Open [SendPortal](https://localhost:8443/login). The initial owner is `owner@example.test` and the initial password is in `.local/owner-password`. Existing accounts keep their passwords on restart or restore. Caddy issues the local TLS certificate. The startup script exports its public CA to `.local/root.crt` for verification or explicit trust on this computer.

## Container layout

| Container | Responsibility | Access |
| --- | --- | --- |
| frontend | Caddy terminates HTTPS and routes requests to Laravel, Reverb and the local inbox | Only published port, `127.0.0.1:8443` by default |
| backend | Laravel/Apache, queue worker, scheduler, Reverb, preview inbox and automatic backups | Project-private network. SMTP preview accepts connections on backend loopback |
| db | PostgreSQL 16 and its persistent database volume | Project-private network |

The backend migrates the database before serving requests. Supervisor restarts individual background processes. The frontend and backend reuse the existing certificate, application-file and preview volumes. The app runs scheduled work while the computer is awake and Docker is running.

An optional [load-balancing rehearsal](docs/local-load-balancing.md) runs two private web replicas behind the same gateway in an isolated installation.

```powershell
docker compose ps
docker compose exec -T backend supervisorctl status
docker compose exec -T backend php artisan schedule:list
```

With Python and `websocket-client` installed, `py -3 infra/check.py` checks the three containers, host ports, HTTPS owner login and a Laravel event pushed over a TLS WebSocket. If you change the owner password, update the local probe credential file before using this check.

## Local campaigns and message previews

To prepare the Business and Agency pilot workspaces, run `docker compose exec -T backend php infra/prepare-pilot.php`. Choose **Local preview** as the campaign's sending service for synthetic contacts. The local capture service has no external relay.

In **Messages**, open a subject to see the sender, recipient and saved personalized body. Older records show a labeled reconstruction when they predate body storage. The [local operator inbox](https://localhost:8443/preview-inbox/) shows the captured SMTP copies and headers across workspaces. Access requires a signed-in operator who owns every workspace.

## Running a campaign

1. Select the sending workspace. Import contacts into **Subscribers** and apply a tag. **Audience tools** can build a saved segment from a tag and an optional email domain. The campaign dispatcher refreshes selected segments before creating recipient messages.
2. Create a draft in **Campaigns**, choose its sender, service, subject and recipients, and open the draft in **Campaign editor**. Each save records a design version and its rendered HTML. A workspace owner can require another teammate to approve the current design.
3. Use **Outreach** to create a branded sender and bind it to an SMTP campaign. Add a DKIM selector to check the published DNS records. For a sequence, select campaign drafts for its steps, choose the delay and enroll the audience. A recorded reply stops follow-ups. A recorded bounce or complaint suppresses future marketing to that address in its workspace.
4. Open **Live activity** to see queued campaigns, transport submissions, provider-reported deliveries and replies. The browser uses a private WebSocket and reconciles once on reconnection. SMTP capture alone only establishes submission. **Campaign history and subscriber growth** opens the historical reports.
5. To collect opt-ins, create a public form in **Audience tools**. Visitors request a confirmation email and explicitly confirm on the linked page. Only then does the app enroll them in the welcome sequence. The local form URL works on the host computer.

## Sending limits and provider events

The local defaults are 100 campaign submissions per UTC day and 10 per UTC minute across all workspaces. Change `OUTREACH_DAILY_LIMIT` and `OUTREACH_MINUTE_LIMIT` in the private environment and recreate the backend to apply them. These are pilot settings. Budget-deferred messages are considered again by the scheduler. Public forms, API requests, file uploads, sign-in attempts, authenticated writes and WebSocket traffic also have separate request limits.

The backend accepts signed delivery, reply, bounce and complaint events at `POST /api/outreach/events`. A provider adapter must map its verified native event to the local workspace and message IDs. The JSON fields are `provider`, `event_id`, `workspace_id`, `message_id`, `event_type` and `occurred_at`. Supply `X-Outreach-Timestamp` as Unix seconds and `X-Outreach-Signature` as hex HMAC-SHA256 of the timestamp, a dot and the exact request body. Use the private `OUTREACH_WEBHOOK_SECRET` generated by the start script. A five-minute freshness check and a unique provider/event ID handle stale or repeated deliveries. Keep the provider's original event identifier stable across retries. For replies the adapter can include optional `reply_from`, `reply_subject` and plain-text `reply_text`. Replies appear separately in the workspace Replies tab. Older events may contain only the original contact and message reference.

The local gateway accepts loopback HTTPS only. PostgreSQL holds shared encrypted sessions, rate counters and scheduler locks. Upgrading from file sessions requires signing in again. Real delivery needs a reachable sending service and a publicly reachable endpoint for provider callbacks, opt-outs and images. DNS record presence and provider delivery receipts do not establish inbox placement.

Use the Authorization bearer header for API access. New tokens are displayed once and their digests are stored in the database. The local installation disables web setup and unused native provider webhook handlers. Owner and teammate invitations are captured by the local preview inbox.

The backend runs only on Docker's internal network. Connecting an external provider requires an explicit outbound network path as well as credentials. The frontend remains the sole inbound gateway.

To exercise the full local send path, run `docker compose exec -T backend php infra/check-campaigns.php`. The test leaves two uniquely tagged campaigns and verifies the three expected captured emails, including the case where a contact opts out in one workspace after queuing.

## Repeating the acceptance checks

Use the isolated recovery installation for fixture-based tests. The editor and outreach checks in `tests/Feature/*_acceptance.php` exercise the Laravel services. `infra/check-editor.py` opens Edge, inserts a design block, saves and reopens it. `infra/check-activity.py` opens separate browser sessions, checks workspace isolation and briefly restarts the recovery Reverb process. Both browser scripts accept `--project <recovery-project> --port 18443`.

The three PHP checks under `infra/tests/` exercise consent, welcome delivery and private staff signup. They require the recovery URL on port 18443 and the explicit environment flag `AUDIENCE_ACCEPTANCE_RECOVERY=1`. Run the repository's PHPUnit suite with development dependencies installed and a dedicated test database. It refreshes its database during the run.

## Backups and recovery

The backend takes a backup on startup and every 24 hours. Each completed directory in `backups/` contains a PostgreSQL dump, the application file archive and their checksums. The local preview history lives in a separate volume and is disposable. Take an additional snapshot with:

```powershell
docker compose exec -T backend sh infra/backup.sh
```

Keep a separate protected copy of `backups/` and the original `.env`, including the Laravel encryption key. The database and file snapshots are sequential. For a coordinated snapshot, briefly stop the writer processes with `docker compose exec -T backend supervisorctl stop web worker scheduler`, run the backup, then start the same processes with `supervisorctl start web worker scheduler` inside the backend.

To restore into a separate local installation:

```powershell
.\infra\restore.ps1 -Backup <backup-directory> -Port 18443
```

The script restores into an empty PostgreSQL database and application-file volume before starting the backend. It prints the recovery project's name and exports its public CA. On a replacement machine, supply the saved `.env` and backup directory first, run `.\infra\start.ps1 -PrepareOnly`, then build with `docker compose build backend`. The recovered installation uses the accounts and passwords in the database dump.

```powershell
py -3 infra/check.py --project <recovery-project> --port 18443 --ca .local/<recovery-project>.crt
docker compose -p <recovery-project> down
```

This removes the recovery containers and keeps their volumes. The main installation continues at port 8443. For routine shutdown and startup of the main project, use `docker compose stop` and `docker compose start`.
