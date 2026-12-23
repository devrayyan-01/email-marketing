# Offline readiness implementation plan

Use the existing project style, delivery restrictions and workspace permissions. Keep guided authorization, native provider APIs and live connections out of scope.

- [x] Run PostgreSQL checks for event entry, scoring and simultaneous workers. Add automation start rules in app/Automation, the editor and the scheduler. Preserve existing list runs and manual scores.
- [x] Add category preferences and enforce them in selection and dispatch. Check global opt-outs and selected inbox reply threads in a rollback transaction.
- [x] Carry bounce classification from local adapters to the webhook. Exercise temporary holds, permanent suppression, mailbox alerts and the domain monitor.
- [x] Verify reconnect and renewal with fake transports. Keep credentials out of the application history and tests.
- [x] Exercise the combined changes in Edge, the isolated SMTP relay and PostgreSQL. Record concurrency limits, defensive checks, operational gaps and local instructions. Refresh the application graph and project memory, inspect verified changes before pushing.

- [x] Separate journeys and managers. Use Trivio's People & access hierarchy for Permission control and remove the duplicate shortcut from Outreach. Exercise workspace boundaries, grant revocation and role transitions.
- [x] Verify main and QA previews at desktop and mobile widths. See [results and deferred checks](../../automation-and-inbox.md).
