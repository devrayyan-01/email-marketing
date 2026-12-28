---
type: next-actions
project: "Email Marketing"
updated: 2026-12-29
---

# Email Marketing Next Actions

## Resume from 29 December

The [local QA app](https://localhost:19443) was upgraded to 1eb4765 after a backup. It retained 50,528 leads and 94 campaigns. The QA Compose override is `.local/qa-build-1eb4765.yaml`. The main installation was left unchanged.

1. Continue the responsive layout review in both themes, including long campaign names, zoom, touch scrolling and different workspace roles. Keep the existing design.
2. Profile Campaigns and Leads against the [navigation baseline](../docs/qa-external-readiness.md#navigation-baseline).
3. Rehearse the offline funnel and worker recovery using the [remaining implementation checklist](../docs/remaining-implementation.md).

## Before external delivery

Keep sending disabled until the owner authorizes a connection. Use the [external delivery runbook](../docs/external-delivery.md) for a clean host. The owner can choose Test or go directly to Live when verified. Review older lead classifications and pending queues first. Before enabling live sends, verify identity and authentication, the callback adapter, actual inbox replies and follow-up stops, suppression, backup recovery and pending jobs. The local preview database must stay isolated.
