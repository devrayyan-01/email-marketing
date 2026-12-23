---
type: requirements
project: "Email Marketing"
updated: 2026-12-23
---

# Email Marketing Requirements

## Accepted requirements

Give each independent data table its own full-width page. Keep related pages nested in secondary navigation under the correct parent. Use shared search, filters, row actions and pagination. Do not duplicate Automations in Outreach. Put access grants, including Automation managers, under Permission control. Use the shared full-width page layout. Put child pages only in the secondary sidebar tree with visible parent relationships. This supersedes the in-page setup cards and duplicate navigation tabs. Keep relevant actions, selectors and filters with their table. Use the same page tree in the mobile drawer. Keep per-record actions with the record. Reviewer assignment is an optional multi-select on a saved draft. Workspace approval settings open from People & access.

Use Laravel, PostgreSQL, a persistent queue, the scheduler, and Reverb WebSockets. Expose HTTPS locally, automatically restart services, and verify recovery into a separate installation.

Use three long-running containers in one Compose project. The frontend is the only gateway and publishes HTTPS on loopback. Keep the backend and PostgreSQL private, and run application background processes inside the backend.
