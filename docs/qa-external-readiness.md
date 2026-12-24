# Local readiness checks · 24 December 2026

[Local QA](https://localhost:19443/login) · [Hostinger and VPS setup](hostinger-setup.md) · [External delivery](external-delivery.md) · [Automation guide](automation-and-inbox.md)

## What was tested

| Area | Evidence | Result |
| --- | --- | --- |
| Browser navigation | Edge on the two local previews, including a 390 px mobile viewport | Folder and page icons, role navigation, campaign pages, operations and insights opened successfully. |
| Journey builder | `new_journey_views.py` and `automation_editor.py` | Full-screen canvas, panning, zoom controls, resetting, adding steps and canceling replacement worked. Saved and reopened a scratch-built QA draft with approval and email steps. Saved a reusable template and branching draft. |
| Templates and reports | `marketing_builders.py`, `campaign_sent_emails.py` and `automation_browser.py` | Email and animated signup previews, campaign sent-email details, pagination and Back worked. Reviewed eligibility for 50,515 selected leads without dispatching that audience. |
| Follow-up delivery | `marketing_followup.py` with Mailpit | One synthetic recipient received both messages in [QA onboarding 60525113](https://localhost:19443/outreach/sequences/97). Verified content, unsubscribe links and completion. The sequence was paused again. |
| Application logic | 19 standalone feature checks and six additional PHP checks | All 25 passed. Coverage included targeting, permissions, opt-outs, CRM, inbox, signup, campaign, reporting, journey and delivery rules. |
| Mail transport and recovery | `external_boot.py` with a disposable database, simulated SMTP and interrupted handoff checks | Passed password and OAuth SMTP fixtures, implicit TLS and STARTTLS. Rejected missing TLS or authentication. Tested temporary rejection and lost responses. |
| Provider and deployment checks | Provider bridge, feedback, simulated IMAP replies, token rotation, mailbox reconnect, external profile and VPS installer guard tests | Passed locally. Temporary bounces were recorded separately from permanent failures. |

## Consolidated navigation checks

Edge opened the 17 owner-visible directory entries on both local instances. The campaign report now has 12 metric filters in place of separate metric pages. Verified message previews, delivery history, campaign selection, isolation, export and paging through 1,501 sent messages. Delivery history and activity remain available from the report. The panel blocks remote assets in email previews.

Edge also checked the seven list filters, switching to Calendar and back, opening the new folder dialog, switching Lead List and Board with active criteria, and retaining a Messages search across the Drafts switch. Transactional QA tests exercised folder creation and assignment, schedule and archive rules, lead filters, workflow labels and emergency controls. They rolled back their changes.

## Before live use

The external profile was exercised locally with a cached application image and updated sources. The installer checks used simulated refusal cases. No public server was installed. The journey selected for one browser run had no enrollments, so that run skipped its individual execution-history check.

1. Provision a VPS and build the release image. Verify DNS, HTTPS, resource limits, worker health and restores on that server.
2. Choose a supported SMTP submission endpoint and configure reply collection separately. Presets suggest settings. They do not grant provider access. API-only providers need their own integration.
3. Test sender authentication, opt-outs, feedback, reply collection and inbox placement with approved pilot addresses. Measure load and adjust worker limits on the target VPS.
4. Authorize live sending only after reviewing the pilot. No real provider or public deployment was used in these checks.
