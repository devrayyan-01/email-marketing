# Private local installation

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

```powershell
docker compose ps
docker compose exec -T backend supervisorctl status
docker compose exec -T backend php artisan schedule:list
```

With Python and `websocket-client` installed, `py -3 infra/check.py` checks the three containers, host ports, HTTPS owner login and a Laravel event pushed over a TLS WebSocket. If you change the owner password, update the local probe credential file before using this check.

## Local campaigns and message previews

To prepare the Business and Agency pilot workspaces, run `docker compose exec -T backend php infra/prepare-pilot.php`. Choose **Local preview** as the campaign's sending service for synthetic contacts. The local capture service has no external relay.

In **Messages**, select a subject to open the sender, recipient and personalized body for the active workspace. SendPortal renders this view using the campaign content. The [local operator inbox](https://localhost:8443/preview-inbox/) shows the actual SMTP copies captured for both workspaces, including formatting and headers. Anyone with access to this computer's loopback endpoint can read those previews.

To exercise the full local send path, run `docker compose exec -T backend php infra/check-campaigns.php`. The test leaves two uniquely tagged campaigns and verifies the three expected captured emails, including the case where a contact opts out in one workspace after queuing.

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
