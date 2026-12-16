# Cedar Studio email funnel

17 December 2026 | QA Business | Edge and Mailpit

[Illustrated walkthrough with the exact targeting, screen-by-screen setup and recipient journey](cedar-walkthrough.pdf)

## Setup and controls

Three synthetic leads were created with the Leads form. The marketer selected Lina Park and Amir Shah for **Cedar studio prospects**. Jo Reed stayed outside that list. A preview check verified exactly two eligible addresses, a single selected list and the local SMTP service before dispatch. The invitation used the saved **Cedar Notes | Studio invitation** template.

[Selection in the browser](qa/cedar-selection.png) | [Campaign preview](qa/cedar-draft.png) | [Campaign recipients](https://localhost:19443/campaigns/150/report/recipients)

## Workflow

1. **Invitation.** A list-targeted campaign sent "A clearer homepage in three edits" with each lead's first name and a link to [Cedar Notes](https://localhost:19443/join/5fdc1255-3dbe-4b74-9e2d-cf1c03879a81).
2. **Newsletter.** Submitting the form requested confirmation. Confirming joined the newsletter list and triggered the welcome newsletter "Cedar Notes | Design a clearer homepage".
3. **Follow-up.** [Sequence 26](https://localhost:19443/outreach/sequences/26) monitored the newsletter list. Its first email invited the reader to try a five-second test. The next included a worksheet and a [workshop registration link](https://localhost:19443/join/52753358-017d-4a4b-a6a5-ce8d77a0d71c).
4. **Conversion.** Confirming the workshop form was the success criterion. [Sequence 27](https://localhost:19443/outreach/sequences/27) monitored workshop registrations and sent the attendee a seat confirmation.

## Outcomes

| Test lead | Invitation | Newsletter | Automated follow-ups | Workshop registration | Seat confirmation |
| --- | --- | --- | --- | --- | --- |
| Lina Park | Received | Confirmed and received | 2 | Confirmed | Received |
| Amir Shah | Received | Opted out from the invitation | 0 | None | None |
| Jo Reed | Excluded | None | 0 | None | None |

The recipient agents used separate Edge sessions. Lina followed the invitation, confirmed her subscription, read the [newsletter](qa/cedar-newsletter.png) and both [follow-ups](qa/cedar-steps-60.png), and used the first follow-up link to register. Amir followed the unsubscribe link. The [campaign opt-out report](https://localhost:19443/campaigns/150/report/unsubscribes) included Amir. The test inbox contained no message for Jo.

Mailpit captured eight messages, including two confirmation requests. Lina received seven and Amir received one. Every marketing message had a personalized greeting and an unsubscribe link. Both sequences completed with one send per step. The final queue snapshot had zero pending or failed jobs.

The scheduler enrolled Lina automatically from each list. Times below are 17 December in Pakistan. For this simulation, all step delays were zero. The scheduler ran on minute boundaries.

| Time | Recorded event |
| --- | --- |
| 00:06:01 | Two invitations sent |
| 01:47:06 | Newsletter consent confirmed and welcome issue sent |
| 01:48:01 | Five-second test sent |
| 01:49:01 | Worksheet sent |
| 01:51:30 | Workshop registration confirmed |
| 01:52:01 | Seat confirmation sent |

One of two invited leads registered. This scripted result measures completion of the workflow. It cannot predict a real campaign's conversion rate. The app records the two confirmed forms and list memberships. The agent observed the click in the browser. The local SMTP transport provides no external tracking events, so the sequence's provider conversion count is separate.

## Issue found

Repeating an unsubscribe changed the original opt-out time. The fix preserves the stored timestamp when the lead is already opted out. Edge verified that repeating the action left the lead and message timestamps unchanged. A rollback test also verified resubscription followed by a fresh opt-out. The earlier overwritten timestamp was left as recorded. Seven backend checks passed, covering subscription retries, outreach, bulk enrollment, list targeting, statuses, campaigns and analytics.

## Test boundaries

All data stayed in the [QA Business workspace](https://localhost:19443). Mailpit captured the messages locally. Both list-based automations remain active there for demonstration. The main localhost app received the timestamp fix only. External inbox delivery, purchases and public launch were outside this simulation.
