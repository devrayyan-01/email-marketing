# Connecting a provider when you are ready

For Hostinger, begin with the [VPS and mailbox checklist](hostinger-setup.md). If you used the private installer, skip the initialization commands in section 1 and keep the generated keys.

**Current state** — The local app and QA capture mail internally. The external profile starts with sending disabled. The steps below are for a later deployment on a dedicated Linux host. Preparing these files does not authorize or start a campaign.

## Choose a connection

| Need | Supported path | Provider requirements |
| --- | --- | --- |
| Campaigns, signup confirmations, newsletters and follow-ups | Authenticated SMTP with required STARTTLS or implicit TLS | SMTP host, port, authorized sender and a password, app password, SMTP credential or XOAUTH2 grant |
| Replies and follow-up stops | Read-only IMAP over TLS or a signed reply event | A dedicated mailbox folder with password or OAuth, or a trusted inbound adapter |
| Deliveries, opens, clicks, hard bounces and complaints | Signed event route, generic bridge and SES notification mapper | Verified events with the original Message-ID and recipient |
| Purchases | Signed conversion event | Store-side integration with the original message reference |
| Account invitations | Separate system SMTP settings | An authenticated submission account, which may be on the same provider |

A provider must permit the intended use and volume. A normal personal inbox may have sending limits or prohibit campaigns. For API-only services use an SMTP gateway for submission and a trusted adapter for feedback. The existing native SendPortal vendor transports are disabled on the external profile so they cannot bypass these controls. The app does not perform interactive OAuth enrollment or accept raw unauthenticated vendor callbacks.

## 1. Prepare an isolated host

Use a clean database. Never mount a preview database, local backups, QA queues, test users, or the local environment file. Set up a real hostname, inbound TCP 80/443 for Caddy, DNS and restricted outbound access. Allow the chosen SMTP hosts and any required DNS, certificate and connector destinations in the host firewall. Docker's outbound network itself does not enforce a destination list. Keep the Docker socket, database, backup directory and connector configuration private. Prefer VPN or identity-proxy protection for administrative pages while preserving the public signup, assets, unsubscribe and callback URLs.

On the deployment host, from the repository root, replace the example hostname and email. Use a private directory outside the checkout. The generator refuses to overwrite an existing directory.

```sh
umask 077
python3 infra/prepare_external.py /srv/marketing-private campaigns.yourdomain.com owner@yourdomain.com
export PRIVATE=/srv/marketing-private
marketing() {
  docker compose --env-file "$PRIVATE/deployment.env" -f compose.external.yaml "$@"
}
marketing config --quiet
```

Protect and back up the generated keys, especially APP_KEY. A lost key prevents decryption of service credentials. Never paste the expanded Compose configuration or token files into a ticket. The owner password is in the private directory. Use it once and change the account password in Profile.

Only when ready to expose the host, run the following. The frontend publishes ports 80 and 443 and requests a public certificate. This is separate from permission to send.

```sh
marketing up -d --build --wait
marketing ps
marketing exec -T backend php infra/preflight.php
```

The preflight is read-only. Exit 1 and BLOCKED are expected before connection. Bootstrap checks prevent unsafe initialization. Full preflight checks configuration, queues and operator confirmations. It does not authenticate to a provider. The backend runs web, scheduler, queue, live activity and daily backups. Check for fresh backup files and regularly test a restore to an isolated host. Encrypt off-host copies and enforce a retention window.

## 2. Configure sending

1. Follow [mailbox setup](mailbox-setup.md) for mailbox creation, sender authentication and domain checks. Verify SPF and DKIM alignment with DMARC at the provider. Confirm the provider signs both one-click headers. See [RFC 8058](https://www.rfc-editor.org/rfc/rfc8058.html) and [Gmail's sender requirements](https://support.google.com/a/answer/81126).
2. In the private deployment.env set MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS for account messages. Use 587 with STARTTLS or 465 with implicit TLS. Recreate the backend after environment changes with `marketing up -d --force-recreate --wait backend`. The workspace services are configured separately.
3. Edit delivery/policy.json in the private directory. Use the actual numeric workspace ID and lowercase addresses. Start with mode disabled. Copy the file to a temporary sibling, validate it and replace the original atomically. The directory is mounted read-only. Make the policy readable by container UID 33 while keeping the parent private.

```json
{
  "mode": "disabled",
  "pilot": ["you@yourdomain.com"],
  "authentication_verified": false,
  "feedback_verified": false,
  "workspaces": {
    "1": {
      "endpoints": ["smtp.yourprovider.com:587"],
      "from": ["news@yourdomain.com"],
      "reply_to": ["replies@yourdomain.com"]
    }
  }
}
```

4. As the workspace owner open **Email services → Create Email Service → SMTP**. Use the exact approved host and port. Set Encryption to **tls** for STARTTLS, **smtps** for implicit TLS, or **oauth2** as described below. Save the username and SMTP credential. Re-enter the credential when editing. Repeat for each service. Choose the appropriate service in campaigns and signup forms.
5. Under **Outreach → Sender profiles** add the approved From and Reply-To. Assign it to the campaign. Without a separate Reply-To, replies return to the From address. Verify where they actually arrive.
6. Choose the server limit in the private policy. **disabled** stops external handoffs. **pilot** permits approved test addresses only. **live** requires verified sender authentication and feedback. A live-capable server supports both Test and Live. The owner can go straight to Live without testing in the app. A pilot list is optional for direct Live, but necessary for Test and for the individual service or campaign test buttons.

7. Sign in as the workspace owner. Open **Email services**, choose **Off**, **Test** or **Live** under **Workspace delivery**, and select **Save mode**. New workspaces start Off. This setting covers workspace SMTP, including campaigns, outreach and signup confirmations. Account mail follows the server policy separately. Local previews show external sending off and cannot enable it. Changes affect queued mail at handoff. Check the queue before changing modes, including when restoring a disabled server policy, because saved workspace choices persist.

### OAuth when required

Use a provider-authorized delegated grant for the mailbox. Obtain consent through the provider's registration and authorization flow. Follow [Google XOAUTH2](https://developers.google.com/workspace/gmail/imap/xoauth2-protocol) or [Microsoft's OAuth instructions](https://learn.microsoft.com/en-us/exchange/client-developer/legacy-protocols/how-to-authenticate-an-imap-pop-smtp-application-by-using-oauth). SMTP AUTH or IMAP might need explicit activation.

For providers supporting the standard refresh-token POST, store a private grant.json **outside** delivery with the HTTPS token endpoint in `endpoint`, plus `client_id`, `refresh_token` and optional `client_secret` and `scope`. Restrict access to the connector user. The helper replaces a rotated grant and access token atomically per file. Use one scheduled job per grant with a lock, refresh before provider expiry and alert on errors. For other grants, a trusted token broker can write the same access-token file. See [OAuth refresh](https://www.rfc-editor.org/rfc/rfc6749.html#section-6).

```sh
flock -n "$PRIVATE/refresh.lock" python3 infra/renew_oauth.py --if-due "$PRIVATE/grant.json" "$PRIVATE/delivery/smtp-1-news.token"
```

After authorization, schedule this command every minute with a separate lock for each grant. It refreshes five minutes before expiry, or every 15 minutes when expiry is absent. The status file alongside the token records expiry and retries. If renewal is rejected, correct the grant and run once without the --if-due flag. No renewal task is active in either local preview.

Add an `oauth2` entry in workspace 1's policy alongside endpoints. For instance, use `"oauth2":{"news":{"endpoint":"smtp.yourprovider.com:587","username":"news@yourdomain.com"}}`. Choose encryption **oauth2**, the same username, and type the profile name **news** in the Password field. The connector reads smtp-1-news.token on each handoff and requires XOAUTH2 over TLS. Keep access tokens readable only to the operator and application. Use a distinct grant for a different mailbox or scope. The system invitation mailer uses separate SMTP credentials.

## 3. Connect replies and feedback

Generate separate, private signing files for each workspace. The commands below assume the shell function from step 1. Do not print the files. Each key works only for its own workspace and purpose.

```sh
umask 077
marketing exec -T backend php infra/connector-key.php 1 replies > "$PRIVATE/replies.key"
marketing exec -T backend php infra/connector-key.php 1 events > "$PRIVATE/events.key"
```

For IMAP, store imap-account.json in the private directory. Use a dedicated folder because the first run reads existing messages. Set either password_file or access_token_file. The files are relative to the account JSON. Use a separate account filename for each folder.

```json
{
  "workspace_id": 1,
  "origin": "https://campaigns.yourdomain.com",
  "host": "imap.yourprovider.com",
  "port": 993,
  "user": "replies@yourdomain.com",
  "folder": "INBOX",
  "key_file": "replies.key",
  "password_file": "mailbox-password"
}
```

Schedule this command on the private connector host every minute with absolute paths and an overlap lock. Monitor failures. Allow time for polling before the next follow-up.

```sh
flock -n "$PRIVATE/inbox.lock" python3 infra/imap_replies.py "$PRIVATE/imap-account.json"
```

The reader fetches up to 50 messages per run and the first MiB per message. It skips common automatic replies and checks In-Reply-To or References. It leaves messages unread. The UID cursor advances after acknowledgment, a deliberate skip, or routing a rejected match to the .review file. Check that file and the source mailbox for missed, malformed, forwarded or truncated replies. A missing reference cannot be safely matched by address alone. If a relay rewrites Message-ID, include the exact replacement in `provider_reference` with the verified delivery event. Replay affected messages after repairing the mapping by moving the cursor aside while the job is stopped. Previously accepted IDs are deduplicated.

### Signed route for providers and stores

Use a trusted private processor that verifies the provider signature and account or reads a tightly scoped queue. Only that processor may call the signing helper. Never expose the helper as a public proxy. The events key can suppress leads or record conversions. The replies key can stop sequences.

Send JSON to `POST /api/outreach/events`. Include integer workspace_id, provider, a stable event_id, event_type, UTC occurred_at, recipient and message_reference. The last field is the original outbound Message-ID without angle brackets. Accepted types are delivered, opened, clicked, bounce, complaint, reply and conversion. For replies supply reply_from matching the recipient, reply_subject and reply_text. Use the replies key. For conversions use an actual store-side event. A confirmed signup stays separate.

Sign the exact bytes with HMAC-SHA256 using the text of the appropriate key file without a newline. Send Unix seconds in X-Outreach-Timestamp and the hexadecimal signature of `timestamp + "." + raw_body` in X-Outreach-Signature. Keep clocks synchronized. The signature window is five minutes. The bridge adds the workspace ID and signature for normalized input.

```sh
python3 infra/provider_bridge.py https://campaigns.yourdomain.com 1 "$PRIVATE/events.key" < verified-event.json
```

For SES, enable original headers and use `--ses` with the **verified inner notification**. Verify the SNS topic, subscription and signature before extracting it. The mapper expects one recipient per message. Only permanent bounces trigger suppression. Check the [SES notification fields](https://docs.aws.amazon.com/ses/latest/dg/notification-contents.html) and [SNS verification steps](https://docs.aws.amazon.com/sns/latest/dg/sns-verify-signature-of-message.html). Native SNS envelopes cannot be sent directly to the app. Preserve the final RFC Message-ID as an alias when necessary for replies.

The offline bridge also accepts `--provider sendgrid|mailgun|postmark|brevo --verified-input`. Feed it only from a private consumer that has already verified that provider's webhook signature or trusted authenticated channel. This flag is an operator assertion, not signature verification; do not expose the bridge or event route as an unverified public webhook. The SendGrid adapter expects `custom_args.message_reference` (or `message_reference`), Mailgun expects `event-data.user-variables.message_reference`, Postmark expects `Metadata.message_reference`, and Brevo expects `message_reference` or a mapping in `tags`. Each event also needs its provider event ID, one recipient, and a timestamp. The bridge rejects mapped events without those fields. Temporary Mailgun failures, transient SES bounces and soft Postmark bounces are recorded as temporary. Check the temporary hold before retrying. Permanent bounces remain separate. The current SMTP handoff does not add these provider-specific metadata fields; a verified private consumer must map the provider's original Message-ID to the app reference, or a provider-specific submission adapter must add it. Review each provider's actual payload and signature scheme in a private pilot before use.

These adapters **ingest delivery feedback only**. They do not send mail or create SMTP credentials. Sending still uses an approved SMTP service and the server delivery policy. Provider webhook signing secrets, app event signing key, SMTP credentials, and any OAuth grants remain pending operator configuration outside source control. No provider connection or public endpoint has been enabled by this code.

The local `mailboxes:check-credentials` command records a notification seven days before a stored credential expiry and pauses an expired mailbox. Campaign dispatch also pauses a mailbox when recent bounce or complaint feedback crosses its threshold. Review the reason and provider feedback on **Mailboxes & providers** before clearing a pause; clearing it does not turn on external delivery. Schedule the local command after the mailbox alerts migration is applied.

Accept recorded or duplicate as acknowledgment. Retry temporary failures and 429 with backoff and the same event ID. Investigate 401, 404 and 422. Never invent delivery, reply, conversion or permission data.

## 4. Choose recipients and authorize delivery

**Tags** holds Qualified or Unqualified, optional custom labels and the email type. New leads default to Qualified and Cold outreach. CSV qualification applies to all included rows. A matching address keeps its current subscription and opt-out state.

The workspace lead API at `/api/v1/subscribers` returns `subscription_state` on create, update, list and detail responses. The values are `prospect`, `subscribed` and `unsubscribed`. A blank `unsubscribed_at` can describe either of the first two states. Check the state before selecting a newsletter audience.

API-created contacts start as prospects. Posting the same email with different capitalization updates the existing workspace record. Passing a null opt-out timestamp or adding a newsletter list cannot restore a subscription. An opt-out invalidates older pending signup links. Confirm a fresh signup to resume. If multiple historical records match the same email, review them manually before retrying. The index migration preserves these records.

**Cold outreach** is for introductions through an Outreach sequence where appropriate. **Newsletter** is for people who subscribed. A newsletter can be their first email. An email tag on a list filters targeting without changing the subscription of a member on any list. Existing lists remain Mixed. A separate evidence file is optional. The application cannot determine whether a recipient or provider permits a particular message. Check the applicable rules before sending.

For new leads, open **Templates → Signup forms**, create a form that describes the emails you plan to send and share its public URL. The person must submit it and confirm via email. The app records the request, consent text and confirmation. A pending form is insufficient. A lead who opted out should confirm a fresh request themselves.

For optional recordkeeping, prepare a private CSV from actual consent records. Here is a fictional example.

```csv
email,consented_at,evidence
person@example.test,2026-01-01T10:00:00Z,newsletter-form-4821
```

The example domain is blocked from external delivery. Keep the actual evidence for that reference in a protected system.

The following optional commands validate records, then store them. Neither changes subscription, suppression or delivery eligibility. Use UTC for consented_at.

```sh
marketing exec -T backend php artisan delivery:permissions 1 < permission.csv
marketing exec -T backend php artisan delivery:permissions 1 --apply < permission.csv
```

1. For an optional test run, choose Test, confirm a signup using an approved test address and target a list containing only your approved test addresses. Review the audience, From, Reply-To, links, service, time zone and any required campaign approval. Test mode blocks other recipients without redirecting their messages. Use the individual Test buttons for previews.
2. Check public assets, confirmation, unsubscribe and landing links. Verify complaints, hard bounces and reply stops using controlled fixtures or provider test tools.
3. Review jobs, failed jobs, scheduled campaigns, welcome steps and active enrollments before changing modes. Default campaign limits are 100 per day and 10 per minute across workspaces. Check provider quotas too.
4. After verifying sender authentication and feedback, set both operator confirmations to true and the server limit to live. Choose Live and Save mode in Email services. Run preflight again before scheduling. Start small and review results. Switching to Live does not create a campaign.

**Emergency stop** — Atomically replace the policy with `{"mode":"disabled"}`. New handoffs stop. An in-flight or provider-accepted email cannot be recalled. Pause automation, investigate failures, reconcile uncertain SMTP outcomes against the provider and review pending jobs before re-enabling. Do not blindly retry a batch. Restore code and database from a matched backup in isolation for rollback.

## 5. Review uncertain SMTP submissions

Run migrations before restarting workers. The external deployment uses PostgreSQL's default READ COMMITTED isolation and a separate database connection for each sending worker's journal. Allow capacity for that extra connection. Drain old workers before upgrading. Review any outstanding jobs from before the upgrade separately.

For external campaigns, follow-ups and welcome messages, a short-lived record protects each message after the relay accepts the SMTP DATA command and before the body leaves the worker. A successful transaction saves the sent timestamp and removes the record together. If the connection drops or the transaction fails, the record survives. An automatic retry of that message stops. A rejection before DATA leaves the message eligible for a normal retry. Individual service tests and signup confirmation emails have no campaign message ID and are outside this protection.

Full preflight reports outstanding records. An active submission can appear briefly. For a persistent record, pause automation, disable workspace delivery under Email services, let active workers finish and list the outstanding attempts. Replace 1 with the workspace ID.

```sh
marketing exec -T backend php artisan delivery:handoffs 1
```

Match the original Message-ID and UTC time against the provider logs. Keep the attempt on hold if the outcome is unclear. Never treat a missing response or a missing log entry as a rejection. Do not duplicate the campaign to work around a hold.

- If the provider confirms acceptance, use `--accepted=ATTEMPT_UUID`. This records the submission at the attempt time, updates the shared sending counters and completes any queued welcome step. Delivery and engagement still require provider feedback. Replay any feedback that arrived before reconciliation.
- Only if the provider confirms it never accepted the email, use `--rejected=ATTEMPT_UUID`. This releases the hold. The command queues nothing. Check for existing retries and review recipient eligibility before resubmitting.

Run only the command matching the confirmed outcome, substituting the exact attempt UUID from the table.

```sh
marketing exec -T backend php artisan delivery:handoffs 1 --accepted=ATTEMPT_UUID
marketing exec -T backend php artisan delivery:handoffs 1 --rejected=ATTEMPT_UUID
```

Review the queue and run preflight again before resuming. Keep pending messages and their campaigns intact until review is complete. Rolling back the journal migration with outstanding attempts is blocked.
