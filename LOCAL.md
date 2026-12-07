# Private local installation

Run commands in this project folder with Docker Desktop running in Linux container mode. Start the stack in PowerShell.

```powershell
.\infra\start.ps1
```

Open https://localhost:8443/login and sign in as `owner@example.test`. The initial password is in `.local/owner-password`. Change it in your profile. The original password file is used only when creating the first owner. Caddy issues a local TLS certificate. The public CA is exported to `.local/root.crt`. Verification uses this CA directly. You may explicitly trust it on this computer if you want your browser to recognize the certificate.

Compose binds only the HTTPS gateway to the loopback interface. The application, database, scheduler, queue, and Reverb use an internal Docker network. Outbound campaign delivery requires a separate configuration. Keep Docker Desktop running and the computer awake for scheduled work. Services resume when the Docker engine starts, except services you stopped explicitly.

## Check the installation

### Local campaign previews

From the project directory, enable the optional SMTP capture service and prepare the two owner workspaces:

```powershell
docker compose --profile pilot up --build -d --wait
docker compose exec -T web php infra/prepare-pilot.php
```

In SendPortal, switch to **Business** or **Agency**, then choose **Local preview** as the campaign's email service. Mailpit captures outgoing messages for both workspaces in the [local operator inbox](https://localhost:8443/preview-inbox/). Anyone with access to this computer's loopback endpoint can read those previews. Use synthetic contacts for this pilot. Mailpit has no external relay, and its capture history is disposable.

Run `docker compose exec -T web php infra/check-campaigns.php` to create two uniquely tagged example campaigns, process them with the worker, and verify three captured messages. The test checks opt-outs before queuing and immediately before the worker processes a queued message. It leaves the campaigns in their workspaces for inspection. A later opt-out cannot recall a message already handed to SMTP.

### Installation health

```powershell
docker compose ps
docker compose exec -T web php artisan schedule:list
docker compose logs --tail 10 scheduler
```

With Python and the `websocket-client` package installed, run `py -3 infra/check.py` from the project directory. It signs in, verifies the Business workspace, and checks delivery of a uniquely identified Laravel event over a TLS WebSocket. The login probe uses the bootstrap owner's local password file. If you change the password, update the local probe credential before using this check.

## Backups and recovery

The backup service runs at startup and every 24 hours. Each completed directory under `backups/` contains a PostgreSQL dump, the application file volume archive, and a checksum manifest. To take a snapshot after a change:

```powershell
docker compose exec -T backup sh /opt/backup.sh
```

Keep a separate protected copy of the backups and the original `.env`, including the Laravel encryption key. Backups on this disk alone cannot recover from disk loss. File and database snapshots are sequential. For a coordinated snapshot during active writes, briefly stop the web, worker, and scheduler services, run the backup, then start them again.

To restore, supply the directory name printed by the backup command:

```powershell
.\infra\restore.ps1 -Backup <backup-directory> -Port 18443
```

The script verifies the checksums, creates a uniquely named Compose project with fresh database and file volumes, restores it, and starts the recovered app. On a replacement machine, restore the saved `.env` and backup directory first, run `.\infra\start.ps1 -PrepareOnly`, then build with `docker compose build init`. The restored database retains its existing accounts and passwords.

Use the project name printed by the restore script to verify and stop that copy:

```powershell
py -3 infra/check.py --project <recovery-project> --port 18443 --ca .local/<recovery-project>.crt
docker compose -p <recovery-project> stop
```

The primary installation continues at port 8443. Database data, uploaded files and TLS state persist in Docker volumes. Use `docker compose stop` and `docker compose start` for routine shutdown and startup.
