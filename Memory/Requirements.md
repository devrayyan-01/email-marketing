---
type: requirements
project: "Email Marketing"
updated: 2026-12-23
---

# Email Marketing Requirements

## Accepted requirements

Give each independent data table its own full-width page. Keep related pages nested in secondary navigation under the correct parent. Use shared search, filters, row actions and pagination. Do not duplicate Automations in Outreach. Put access grants, including Automation managers, under Permission control. Follow Trivio's People & access layout with this app's theme.

Use Laravel, PostgreSQL, a persistent queue, the scheduler, and Reverb WebSockets. Expose HTTPS locally, automatically restart services, and verify recovery into a separate installation.

Use three long-running containers in one Compose project. The frontend is the only gateway and publishes HTTPS on loopback. Keep the backend and PostgreSQL private, and run application background processes inside the backend.
