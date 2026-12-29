# Remaining implementation and release checks

**Checkpoint of 29 December 2026** · [Project handoff](marketing-system-handoff.md) · [Local QA results](qa-external-readiness.md) · [Operations guide](marketing-operations.md)

Work can continue locally. Keep external accounts disconnected and sending disabled until the owner authorizes the next stage. A Git push does not publish the app.

## Completed on 29 December

- [x] Add [campaign and sender controls](marketing-operations.md#choosing-what-to-pause). Owners and designated managers can pause individual campaigns. Workspace and mailbox changes remain owner-only. Verify the pause and return to draft in Edge.
- [x] Exercise six screens in both themes at five widths, including long campaign text, keyboard actions and a simulated touch scroll. Add regression coverage for campaign statuses that showed template code.
- [x] Rehearse list creation, template editing, signup confirmation and draft targeting in Business. In a separate test sequence, capture both messages locally.

- [x] Add owner mailbox controls and delivery policy explanations to the sending control centre. Count completed active UTC days for warm-up and preserve pauses and current usage on restart. See [operator instructions](marketing-operations.md#mailbox-warm-up).
- [x] Let wide pages use the available width, move navigation into a drawer through 1024 px and wrap phone headings. Verify the owner controls in Edge and run the expanded PHP suite (57 tests, 244 assertions).

- [x] Update the PHP dependency lock. Composer reported 46 advisories across 16 packages before the update and zero immediately afterward. This includes OpenSpout 4.33.1 and Laravel 13.49.0. Recheck before release.
- [x] Run the same lock on PHP 8.3, 8.4 and 8.5 in CI. All three jobs passed on [the dependency commit](https://github.com/devrayyan-01/email-marketing/actions/runs/52364923447). The PHP 8.4 job also checks for advisories. Use a current patch release of PHP.
- [x] Restore automatic discovery of three mailbox checks. Add two regressions for resuming leads. PHPUnit passed 51 tests and 175 assertions on PHP 8.4.29 and PostgreSQL 16.
- [x] Build the Docker image from the Git staging area. Verify fresh setup, container health, workers, route and config caches, and the activity script. Replace the backend with a second clean build and verify all 103 synthetic drafts and both journey runs survived. This tested a local image upgrade with the same schema.
- [x] Fix individual resume so an existing wait keeps its deadline and other leads' queued messages stay untouched. Record the decision and state change together. Removing a paused lead now clears its manual pause flag.
- [x] Verify a populated journey in Edge, including a customer goal exit, pause, resume, removal and the execution history.
- [x] Remove duplicate fallback controls when scripts refresh a list. Edge verified that a second tab changed the status and the original tab showed one updated selector.
- [x] Verify a folder and planning status on row 99 of 100, persisted reviewer selection, keyboard actions and a final page of three drafts.
- [x] Repeat the nine-page navigation benchmark. See [local readiness](qa-external-readiness.md) for the results.

## Completed on 24 December

- [x] Give Dashboard its own navigation and move campaign performance charts into **Reports → Campaign history → Campaign performance**. The owner can also open the report from the Reports directory.
- [x] Fit whole rows below the Campaigns toolbar, use native scroll snapping and keep horizontal scrolling for wide tables. Load folder and status controls as rows approach the screen.
- [x] Skip chart queries and full email bodies on the campaign list. Use grouped message counts to decide which rows show Cancel.
- [x] Apply shared button, badge and disclosure styling to the campaign report. Keep the selected metric and page when changing the activity interval.
- [x] Run the local PHP suite on PostgreSQL 16 and five browser checks in Edge. The PHP suite passed 46 tests with 146 assertions. The browser checks covered 18 report destinations, sent message details, operations, horizontal scrolling and row boundaries at four viewport sizes.

## Next development work, without external accounts

1. **Campaigns and shared UI**
   - [ ] Check high browser zoom and physical touch devices. Keep the automated layout and keyboard checks passing.
   - [ ] Finish the app-wide light and dark theme review of buttons, tags, form labels, spacing, menus and empty states. Include owner, manager, member and reviewer views. Confirm each section has only its own navigation and report links activate Reports.
   - [ ] Reduce repeated layout work on Campaigns and Leads. Retest both pages with the seeded QA volume and identical browser conditions.

2. **Automation and reliability**
   - [ ] Join the separate local tests into one complete funnel. Check replies, follow-up stops, opt-outs, duplicate protection and separate signup and purchase counts.
   - [ ] Exercise real elapsed delays and restart workers during a pending send. Verify uncertain submissions stay blocked until reconciled and no recipient receives a duplicate.

## Deployment and live verification, when authorized

- [ ] Provision a separate VPS. Follow the [Hostinger setup guide](hostinger-setup.md) for DNS, HTTPS, private configuration, PostgreSQL, storage, scheduled tasks and workers. Keep QA data off the new host.
- [ ] Restore an encrypted off-host backup into an isolated environment, verify the recovered workspace and assets, and record the recovery time. Confirm alerts and the emergency stop.
- [ ] Follow the [delivery runbook](external-delivery.md) for the chosen provider. Verify authenticated SMTP, reply collection, signed feedback, sender authentication and sending limits. Record any provider restrictions.
- [ ] Verify delivery and inbox placement with approved test addresses, including replies, bounces, complaints and opt-outs. Review pending jobs and suppression rules before authorizing live delivery.

## Deferred by scope

Guided Gmail and Microsoft authorization, native outbound provider APIs, other external integrations, and agency or client management beyond reporting remain deferred. They are separate from verifying a compatible SMTP mailbox.

## Repeat the local checks

Use an isolated test database for PHPUnit. Run the read-only browser checks from the repository root against the seeded local QA instance with its existing ignored credential file. Never run database reset tests against a real workspace.

```text
vendor/bin/phpunit
py -3 infra/tests/campaign_table_fill.py
py -3 infra/tests/report_navigation_scope.py
py -3 infra/tests/table_scroll.py
py -3 infra/tests/campaign_sent_emails.py
py -3 infra/tests/marketing_operations.py
py -3 infra/tests/marketing_navigation_speed.py
```

The last command measures timings. It has no pass or fail threshold. The [disposable controls test](qa-external-readiness.md#disposable-browser-run) uses a separate, empty preview because it writes test data.
