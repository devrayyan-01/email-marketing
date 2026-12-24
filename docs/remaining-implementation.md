# Remaining implementation and release checks

**Checkpoint of 24 December 2026** · [Project handoff](marketing-system-handoff.md) · [Local QA results](qa-external-readiness.md) · [Operations guide](marketing-operations.md)

Work can continue locally. Keep external accounts disconnected and sending disabled until the owner authorizes the next stage. A Git push does not publish the app.

## Completed in this checkpoint

- [x] Give Dashboard its own navigation and move campaign performance charts into **Reports → Campaign history → Campaign performance**. The owner can also open the report from the Reports directory.
- [x] Fit whole rows below the Campaigns toolbar, use native scroll snapping and keep horizontal scrolling for wide tables. Load folder and status controls as rows approach the screen.
- [x] Skip chart queries and full email bodies on the campaign list. Use grouped message counts to decide which rows show Cancel.
- [x] Apply shared button, badge and disclosure styling to the campaign report. Keep the selected metric and page when changing the activity interval.
- [x] Run the local PHP suite on PostgreSQL 16 and five browser checks in Edge. The PHP suite passed 46 tests with 146 assertions. The browser checks covered 18 report destinations, sent message details, operations, horizontal scrolling and row boundaries at four viewport sizes.

## Next development work, without external accounts

1. **Dependencies and build**
   - [ ] Update affected dependencies from the Composer audit. Review Guzzle, Laravel, Symfony and OpenSpout, including the package that selects OpenSpout. Check for compatible patched releases and rerun `composer audit --locked`. Document any unresolved advisories before considering a release.
   - [ ] Decide whether PHP 8.3 needs its own reproducible lock file. Its CI job currently resolves compatible versions. PHP 8.4 and 8.5 use the committed lock. Rerun all three jobs after dependency changes.
   - [ ] Rebuild a clean Docker image from the pushed revision. Verify that fresh installation, upgrade, queue startup, route caching, and the workspace activity asset work without files copied into a running container.

2. **Campaigns and shared UI**
   - [ ] On a disposable workspace, change a folder and a planning status near the end of a 100-row page. Reload and verify only that campaign changed. Check reviewer selection and row actions again after a live update.
   - [ ] Test very long names and subjects, high browser zoom, touch scrolling, narrow screens and a short final page. Retain full text and keyboard access to actions.
   - [ ] Finish the app-wide light and dark theme review of buttons, tags, form labels, spacing, menus and empty states. Include owner, manager, member and reviewer views. Confirm each section has only its own navigation and report links activate Reports.
   - [ ] Repeat the navigation benchmark with the large QA dataset. Compare first byte, layout and load time separately. Profile remaining slow pages before changing caches or worker counts.

3. **Automation and reliability**
   - [ ] Open a populated journey in the browser and verify execution history, per-lead pause, resume, removal and the selected goal exit. The earlier browser check had no enrollments to inspect.
   - [ ] Rehearse the complete funnel on the rebuilt image using synthetic contacts and local mail capture. Check list targeting, signup confirmation, replies, follow-up stops, opt-outs, duplicate protection and separate signup and purchase counts.
   - [ ] Exercise real elapsed delays and restart workers during a pending send. Verify uncertain submissions stay blocked until reconciled and no recipient receives a duplicate.

## Deployment and live verification, when authorized

- [ ] Provision a separate VPS. Follow the [Hostinger setup guide](hostinger-setup.md) for DNS, HTTPS, private configuration, PostgreSQL, storage, scheduled tasks and workers. Keep QA data off the new host.
- [ ] Restore an encrypted off-host backup into an isolated environment, verify the recovered workspace and assets, and record the recovery time. Confirm alerts and the emergency stop.
- [ ] Follow the [delivery runbook](external-delivery.md) for the chosen provider. Verify authenticated SMTP, reply collection, signed feedback, sender authentication and sending limits. Record any provider restrictions.
- [ ] Verify delivery and inbox placement with approved test addresses, including replies, bounces, complaints and opt-outs. Review pending jobs and suppression rules before authorizing live delivery.

## Deferred by scope

Guided Gmail and Microsoft authorization, native outbound provider APIs, other external integrations, and agency or client management beyond reporting remain deferred. They are separate from verifying a compatible SMTP mailbox.

## Repeat the local checks

Use an isolated test database for PHPUnit. Run the browser checks from the repository root against the seeded local QA instance with its existing ignored credential file. Never run database reset tests against a real workspace.

```text
vendor/bin/phpunit
py -3 infra/tests/campaign_table_fill.py
py -3 infra/tests/report_navigation_scope.py
py -3 infra/tests/table_scroll.py
py -3 infra/tests/campaign_sent_emails.py
py -3 infra/tests/marketing_operations.py
py -3 infra/tests/marketing_navigation_speed.py
```

The last command measures timings. It has no pass or fail threshold.
