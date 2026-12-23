# Marketing operations implementation plan

Approved scope covers internal operations, campaigns, CRM, journeys and scheduled workspace reports. No new provider, cross-client management, live send or public launch.

1. Exercise pause, frequency, tenant isolation, retries and time windows in a rollback test. Intercept sends under the existing quota lock in DispatchSubscribedMessage, and protect direct service mail in WorkspaceMailFactory. Preserve SMTP handoff evidence and all prior suppression and approval rules.
2. Add owner controls and health pages in Email services. Record successful actions without storing credentials or email bodies. Verify daily backups by restoring in isolation.
3. Add campaign tools and report views under Campaigns. Exercise draft restoration, calendar, export and limited targeting. Keep the current sent mail history.
4. Add lead profiles and pipeline under Leads. Preserve opt-outs, check duplicate resolution, membership and bulk editing. Use daily_cap and timezone for scheduling.
5. Add journey controls and simulation to Automations. Check no-effect simulation and execution guards. Retain published path semantics.
6. Build workspace reports with UTC ranges, attributed conversion amounts and costs, saved filters, scheduled snapshots and CSV. Never count a confirmed signup as a purchase.
7. Run migration, PHP, browser, navigation and isolation checks on local QA, then update the local main preview. Review staged changes, refresh app graph and durable memory, and verify private remote milestones.
