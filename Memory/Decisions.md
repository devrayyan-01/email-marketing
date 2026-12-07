---
type: decisions
project: "Email Marketing"
updated: 2026-12-08
---

# Email Marketing Decisions

## Decision log

Use SendPortal v4.0.0.1 with locked Composer dependencies. Only the Caddy gateway binds to localhost. Data and TLS state persist in project-specific volumes. Live delivery has no configured provider.

The three-container deployment supersedes the original process-per-container layout. Caddy is the frontend, Laravel and its supervised processes share the backend, and PostgreSQL retains its own database container. Loopback SMTP in the backend preserves the saved local preview service configuration.
