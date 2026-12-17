# Connecting a provider when you are ready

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
6. When authorized for controlled tests, change mode to **pilot**. All recipients including account and signup emails must be in the pilot list. Use **Email services → Test** with your approved addresses. Service and campaign test buttons remain restricted to pilot addresses even in live mode.

### OAuth when required

Use a provider-authorized delegated grant for the mailbox. Obtain consent through the provider's registration and authorization flow. Follow [Google XOAUTH2](https://developers.google.com/workspace/gmail/imap/xoauth2-protocol) or [Microsoft's OAuth instructions](https://learn.microsoft.com/en-us/exchange/client-developer/legacy-protocols/how-to-authenticate-an-imap-pop-smtp-application-by-using-oauth). SMTP AUTH or IMAP might need explicit activation.

For providers supporting the standard refresh-token POST, store a private grant.json **outside** delivery with the HTTPS token endpoint in `endpoint`, plus `client_id`, `refresh_token` and optional `client_secret` and `scope`. Restrict access to the connector user. The helper replaces a rotated grant and access token atomically per file. Use one scheduled job per grant with a lock, refresh before provider expiry and alert on errors. For other grants, a trusted token broker can write the same access-token file. See [OAuth refresh](https://www.rfc-editor.org/rfc/rfc6749.html#section-6).

```sh
flock -n "$PRIVATE/refresh.lock" python3 infra/renew_oauth.py "$PRIVATE/grant.json" "$PRIVATE/delivery/smtp-1-news.token"
```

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

Accept recorded or duplicate as acknowledgment. Retry temporary failures and 429 with backoff and the same event ID. Investigate 401, 404 and 422. Never invent delivery, reply, conversion or permission data.

## 4. Record permission and test a campaign

**Who can grant permission?** The recipient gives permission to receive marketing. The operator records it. The owner separately authorizes delivery for the installation. Assigning a lead status, list or tag does not capture consent. Changing a policy file cannot override a suppression.

For new leads, open **Templates → Signup forms**, create a form that describes the emails you plan to send and share its public URL. The person must submit it and confirm via email. The app records the request, consent text and confirmation. A pending form is insufficient. A lead who opted out should confirm a fresh request themselves.

For existing leads, prepare a private CSV from actual consent records. Here is a fictional example.

```csv
email,consented_at,evidence
person@example.test,2026-01-01T10:00:00Z,newsletter-form-4821
```

The example domain is blocked from external delivery. Keep the actual evidence for that reference. If you have no record of consent, invite people to sign up on your website. There is no bulk permission override in the web interface.

1. Create a signup form, use an approved pilot address, then confirm the email. Verify the lead, tag and consent. Importing addresses alone does not grant marketing permission. For documented prior permission, use the operator command below after importing those leads. Keep proof in a protected system and use a reference in the evidence column. The CSV header is `email,consented_at,evidence` with a UTC timestamp such as `2026-12-01T10:00:00Z`. The first run validates all rows. The second writes them. Neither changes subscription or suppression status.

```sh
marketing exec -T backend php artisan delivery:permissions 1 < permission.csv
marketing exec -T backend php artisan delivery:permissions 1 --apply < permission.csv
```

2. Create a pilot list and target only that list. Build the first email and its follow-up in Outreach. Set a delay longer than the reply polling interval. Review the final audience, links, From, Reply-To, service and time zone. Get approval where required.
3. Check public assets, confirmation, unsubscribe and landing links from outside the host. Inspect delivered headers. Confirm a direct reply stops the sequence, a complaint and permanent bounce suppress future mail, and an unsubscribed lead receives no follow-up. Use provider simulators for adverse events. Check other pilot leads continue as intended.
4. Review Jobs, failed jobs, scheduled campaigns, welcome steps and active enrollments before changing modes. The daily and per-minute campaign limits default to 100 and 10 across workspaces. System and confirmation messages are separate. Monitor provider quotas too.
5. Only after actual authentication and feedback tests pass, record those two operator confirmations as true. Leave pilot mode active until the owner authorizes a live batch. On authorization switch to live and run preflight again before scheduling. Start small and review provider results. Only the receiving inbox can confirm placement.

**Emergency stop** — Atomically replace the policy with `{"mode":"disabled"}`. New handoffs stop. An in-flight or provider-accepted email cannot be recalled. Pause automation, investigate failures, reconcile uncertain SMTP outcomes against the provider and review pending jobs before re-enabling. Do not blindly retry a batch. Restore code and database from a matched backup in isolation for rollback.
