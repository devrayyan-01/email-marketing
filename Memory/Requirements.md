---
type: requirements
project: "Email Marketing"
updated: 2026-12-08
---

# Email Marketing Requirements

## Accepted requirements

Use Laravel, PostgreSQL, a persistent queue, the scheduler, and Reverb WebSockets. Expose HTTPS locally, automatically restart services, and verify recovery into a separate installation.

Use three long-running containers in one Compose project. The frontend is the only gateway and publishes HTTPS on loopback. Keep the backend and PostgreSQL private, and run application background processes inside the backend.
