# Optional local web replicas

The normal installation uses three containers: frontend Caddy, the combined backend, and PostgreSQL. `compose.lb.yaml` adds two Apache-only replicas for a local capacity rehearsal. Only Caddy publishes a port. The combined backend remains the sole queue worker, scheduler, Reverb server, preview inbox, backup loop, and activity listener; the replicas do not run those processes.

## Start an isolated rehearsal

Use a separate Compose project and a free loopback HTTPS port. The local `.env` must use the same `APP_KEY` across containers, a shared PostgreSQL session/cache store, and the same database credentials. The backend migrations run before either replica is marked ready. Do not start a second copy of this stack against a production database.

```powershell
$env:HTTPS_PORT = '18443'
docker compose -p email-marketing-recovery-lb1 -f compose.yaml -f compose.lb.yaml up -d --build
docker compose -p email-marketing-recovery-lb1 -f compose.yaml -f compose.lb.yaml ps
```

The optional Caddy routes normal app traffic across `web_a` and `web_b` using round robin. It probes `/login` and retries a healthy upstream when one fails. `/app/*` WebSockets and `/preview-inbox/*` stay on the combined backend. Both Caddy files cap request bodies at 20 MB, bound HTTP timeouts, strip the Server header, set browser security headers, and let Caddy generate trusted forwarding headers from the actual connection. The `X-Real-IP` header is set from Caddy's observed peer; Laravel must trust only the Caddy proxy address or private network to use forwarded client IPs.

The web replicas add an `X-Web-Replica` response header to support the rehearsal. It is not a session identifier. Remove the optional profile when the test ends.

## Bounded authenticated regression

The script sends only authenticated GETs to `/outreach` on loopback HTTPS. It dials `127.0.0.1` directly while retaining `localhost` as the HTTP Host and TLS SNI name, and verifies the certificate against that isolated stack's exported public CA. This avoids Windows `localhost` IPv6 fallback delay. It reads the local owner password file and keeps the password and session cookie in memory. It limits each phase to 30 seconds, eight concurrent requests, and 500 requests. It reports actual duration, concurrency, throughput, p50/p95/p99 response time, error rate, and response counts by replica. Use an isolated stack whose user data is disposable or copied for testing.

```powershell
py -3 infra/tests/load_balance.py --base-url https://localhost:18443 --ca .local/email-marketing-recovery-lb1.crt --password-file .local/owner-password --duration 10 --concurrency 4 --max-requests 300 --failover-project email-marketing-recovery-lb1
```

With `--failover-project`, the script first confirms the same authenticated session reaches both replicas. It stops `web_a`, measures a second phase using that same session, and restarts `web_a` in a `finally` block. The test exits unsuccessfully if any request fails, if the baseline misses either replica, or if stopped-replica responses still appear. It intentionally does not generate campaign sends, import contacts, or request external services.

Stop the isolated project with `docker compose -p email-marketing-recovery-lb1 -f compose.yaml -f compose.lb.yaml down` when done. Avoid `-v` if you want to retain its database for inspection.

This profile tests local balancing and failover. It does not establish production throughput, sender capacity, deliverability, or high availability of the single PostgreSQL/backend services.

## Local acceptance result (2026-12-08)

Tested the disposable `email-marketing-recovery-fecb138b2211` project on loopback HTTPS port 18443. The script verified the exported project CA and reused one authenticated session for both phases. Each phase requested `/outreach` at concurrency 4 for about 10 seconds.

| Phase | Completed | Errors | Throughput | p50 | p95 | p99 | Replica responses |
|---|---:|---:|---:|---:|---:|---:|---|
| Both replicas | 245 | 0% | 24.39 req/s | 120.62 ms | 429.73 ms | 929.04 ms | web-a 122, web-b 123 |
| web-a stopped | 261 | 0% | 25.72 req/s | 137.87 ms | 293.12 ms | 380.90 ms | web-b 261 |

All 506 requests returned the authenticated page successfully. `web_a` was restarted and all five containers were healthy afterward; only the frontend published port 18443. A response-header check found `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin`; `Server` and `X-Powered-By` were absent.

An earlier run using the operating system's `localhost` address selection measured about 2.1 seconds per request because the client attempted IPv6 before the IPv4-only published port. Those measurements describe the client connection path, not application processing, and are excluded from the result above. The browser URL remains `https://localhost:18443`; the regression script pins only its TCP dial address to IPv4 and verifies TLS for `localhost`.
