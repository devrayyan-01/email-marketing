---
type: next-actions
project: "Email Marketing"
updated: 2026-12-29
---

# Email Marketing Next Actions

## Resume from 29 December

The [local QA app](https://localhost:19443) uses the backed-up build in `.local/qa-journey1229.yaml`. The Business workspace contains test journey 55 and paused follow-up sequence 108. QA contains 50,529 leads and 99 campaigns across workspaces. External sending remains off and the main installation was left unchanged.

1. Repeat controlled Campaigns and Leads performance comparisons. The last three-run timings regressed. See [QA results](../docs/qa-external-readiness.md).
2. Continue phone, high zoom and permissions review across roles. Keep owner-only sending and mailbox settings separate from campaign controls.
3. Rehearse the joined funnel, longer waits and queue worker restart in the [release checklist](../docs/remaining-implementation.md).

## Before external delivery

Keep sending disabled until the owner authorizes a connection. Use the [external delivery runbook](../docs/external-delivery.md) for a clean host. The owner can choose Test or go directly to Live when verified. Review older lead classifications and pending queues first. Before enabling live sends, verify identity and authentication, the callback adapter, actual inbox replies and follow-up stops, suppression, backup recovery and pending jobs. The local preview database must stay isolated.
