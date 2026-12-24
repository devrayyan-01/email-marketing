# Hostinger setup and first live campaign

**Start here if you bought a website, domain and mailbox together.** Keep all three. The current app needs a separate Linux server for Docker Compose, PostgreSQL, the queue, scheduler and live updates. Hostinger [supports PostgreSQL on VPS hosting](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/). Uploading this project to public_html will not run this stack.

| Job | Where it runs |
| --- | --- |
| Existing website and root domain | Your current hosting, unchanged |
| App, signup forms, tracking and unsubscribe links | A dedicated server at `marketing.yourdomain.com` |
| Replies | Your existing mailbox or a dedicated reply inbox |
| Sending | A permitted SMTP service with verifiable delivery feedback |

**Three separate decisions** — preparing the server, opening the website and enabling mail. You can stop after any phase. This guide makes no purchases. It does not transfer local accounts, sample leads, databases or queued emails.

## 1. What you can do with Web hosting today

- [ ] In hPanel, open **Emails**. Find your domain, open **Manage** and record the exact email product and sending limits. Find the connection settings under **Connect Apps & Devices** for Hostinger Email or **Configure 3rd party apps** in Titan Webmail. Use the values shown in your account if they differ.
- [ ] Create or choose a monitored mailbox. Use a dedicated inbox for campaign replies so the reader does not process unrelated correspondence. Enable account protection and store credentials in a password manager.
- [ ] Check the domain's mail records with the actual mail provider. Follow [Hostinger's DNS instructions](https://www.hostinger.com/support/8671319-set-up-a-domain-for-hostinger-email-manually/) only if using Hostinger Email. Preserve working MX records, use a single SPF record per hostname, add the provider's DKIM records, and check DMARC alignment. Do not switch nameservers or replace working mail records just to host this app.
- [ ] Send an ordinary message from webmail to your own separate inbox and reply. Check delivery in both directions. This only tests the mailbox.

| Email product | Outgoing SMTP with implicit TLS | Reply IMAP with TLS |
| --- | --- | --- |
| [Hostinger Email](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/) | `smtp.hostinger.com` port 465 | `imap.hostinger.com` port 993 |
| [Titan Email](https://www.hostinger.com/support/5966022-how-to-get-email-account-configuration-details-for-titan-email-at-hostinger/) | `smtp.titan.email` port 465 | `imap.titan.email` port 993 |
| Other compatible provider | Their SMTP host and port, usually 465 with SMTPS or 587 with STARTTLS | Their IMAP host and TLS port |

Use the complete mailbox address as username for Hostinger or Titan. Use the password or approved sign-in method for that mailbox. Do not paste credentials into chat, Git or shell history.

**Campaign restriction.** [Hostinger Email permits solicited mail within plan limits and prohibits unsolicited mail](https://www.hostinger.com/support/1583510-is-mass-mailing-supported-at-hostinger/). Do not use it for unsolicited outreach. Check Titan's own terms separately. For large lists or if the mailbox cannot provide verified bounce and complaint events, keep it for replies and choose a permitted campaign SMTP provider with a feedback channel. An SMTP success or a reply arriving over IMAP does not verify complaints. Leave live sending off until you can verify feedback.

## 2. Prepare a private server when you have one

1. Use a fresh dedicated Linux VPS. Hostinger offers an [Ubuntu Docker template](https://www.hostinger.com/support/8306612-how-to-use-the-docker-vps-template-at-hostinger/). Do not reinstall an existing server that holds other sites. Start with SSH restricted to your admin IP and key-based access. Keep database and Docker ports private. Allow outbound DNS, package and container downloads, certificate requests and approved mail connections.
2. Choose a real subdomain and your owner email. Replace the sample values in the commands. Run them in a root shell on the VPS. Check that Git, Python 3.10 or newer, Docker and Compose v2 with `--wait` are available.
3. Use a read-only GitHub deploy key authorized for this private repository. Verify the GitHub host key before trusting it. Clone a clean checkout. Do not upload the Windows workspace, its preview data or local secrets.

```sh
git --version
python3 --version
docker version
docker compose version
git clone git@github.com:devrayyan-01/email-marketing.git /srv/email-marketing
cd /srv/email-marketing
git rev-parse HEAD
python3 infra/prepare_vps.py marketing.yourdomain.com owner@yourdomain.com
```

The last command checks the configuration with temporary settings and discards them. It does not contact a mailbox or start services. It cannot verify domain ownership. After checking both values, install once on the fresh server.

```sh
python3 infra/prepare_vps.py marketing.yourdomain.com owner@yourdomain.com --install
```

This generates new keys and a private owner password under `/srv/marketing-private`, builds the app and starts **only** PostgreSQL and the backend. It runs bootstrap checks. The HTTPS frontend remains down. No mailbox credential is configured. The delivery policy starts disabled.

Use this shortcut again each time you open a new server shell.

```sh
cd /srv/email-marketing
export PRIVATE=/srv/marketing-private
marketing() {
  docker compose --env-file "$PRIVATE/deployment.env" -p email-marketing-external -f compose.external.yaml "$@"
}
marketing ps
marketing exec -T backend php infra/preflight.php --bootstrap
```

**If setup stops**, keep the private directory and volumes. Inspect `marketing ps -a` and `marketing logs --tail 50 backend` privately. After fixing a build or startup problem with the same configuration, run `marketing up -d --build --wait backend` and repeat bootstrap. Do not regenerate keys or delete volumes. Keep an encrypted copy of the private directory outside the server.

## 3. Publish the app with mail still off

- [ ] At the authoritative DNS provider add an **A record** for the new host only, for example `marketing` pointing to the VPS public IPv4 address. Leave the main site, www and MX unchanged. Only add AAAA if the server is reachable over IPv6.
- [ ] Check public DNS from another network. Allow TCP 80 and 443 to Caddy. Confirm no other service uses those ports. Restrict admin access where possible while leaving public recipient links reachable.
- [ ] From the server shell run the following.

```sh
marketing up -d --wait frontend
marketing ps
curl -fsS -o /dev/null https://marketing.yourdomain.com/login
marketing exec -T backend php infra/preflight.php
```

The full preflight should report blocked live delivery at this stage. Check the real hostname and certificate in your browser. Sign in with the owner email and the generated `owner-password` file read privately on the server. Change the password in Profile. Verify that the workspace is empty, **Email services → Workspace delivery** is **Off**, and no preview inbox is public.

Check **Sending control centre → System health**. Confirm the scheduler and workers are healthy. Verify a backup exists under `$PRIVATE/backups`, copy backups off the VPS securely and test a restore on a separate isolated machine before relying on the system. Monitor free disk space and set retention.

## 4. Connect mail and run a private pilot

1. Follow [external delivery configuration](external-delivery.md#2-configure-sending). Edit `$PRIVATE/deployment.env` privately for account mail. Set MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD and MAIL_FROM_ADDRESS. Recreate the backend using `marketing up -d --force-recreate --wait backend`. Account mail and campaign mail have separate settings.
2. In `$PRIVATE/delivery/policy.json`, include the exact workspace ID, approved SMTP endpoint, sender and reply mailbox. For Hostinger Email on 465 the endpoint is `smtp.hostinger.com:465`. Use your actual outbound provider if different. Keep mode disabled while configuring. Validate JSON and replace the file atomically as described in the external guide.
3. In **Email services → All services → Create Email Service** choose **SMTP**. Enter the permitted host, port, username and password. Use `smtps` for 465 and `tls` for 587 when the provider specifies STARTTLS. Save.
4. In **Email services → Mailboxes → Add mailbox** select the actual provider. Hostinger and Titan suggest the IMAP hostname and display SMTP instructions. Select the service, set a sender address and limits below your provider's quotas. Verify the IMAP host and TLS port. Saving records these settings only.
5. Under **Outreach → Sender profiles**, configure From and Reply-To. Verify the domain and assign the sender and service to the test campaign.
6. Configure the [private IMAP reader and signed events](external-delivery.md#3-connect-replies-and-feedback). Use a dedicated inbox or folder. Save its secret outside Git. Run the reader every minute with a lock. It requires a separate configuration even after you save the mailbox in the app.
7. Review queues and scheduled sends. Set server policy to `pilot` with only addresses you control in the pilot list. Choose **Workspace delivery → Test → Save mode**. Send one message to your own test inbox. Verify From, Reply-To, links, mobile layout, SPF, DKIM and DMARC in the received message.
8. Test reply capture, stopping a follow-up, opt-out and suppression using separate owned test addresses. Verify delivery, bounce and complaint handling using approved provider fixtures or test events. Check the correct message and workspace received each event. If feedback is unavailable, remain in Test.

## 5. First live send

- [ ] Confirm the sender and provider permit the intended campaign. Use subscribers who explicitly opted in. A tag, a list or a Qualified label alone does not establish this.
- [ ] Open **Templates → Signup forms** and test a signup and confirmation. Create a small list of opted-in recipients and review exclusions in the campaign readiness report.
- [ ] Verify backups, sender authentication and actual feedback processing. Only then set `authentication_verified` and `feedback_verified` to true and the policy mode to `live`. Review all pending jobs and automations before switching the workspace.
- [ ] Select **Email services → Workspace delivery → Live → Save mode**. Run `marketing exec -T backend php infra/preflight.php`. Resolve all blocked checks before scheduling. Preflight checks configuration and cannot prove inbox delivery.
- [ ] Create a draft, select the service, sender, template and small list. Preview, test, review recipients and schedule. Monitor **Sending control centre**, **Campaign report → Sent emails** and **Inbox** before increasing volume.

**Stop sending** from Sending control centre if results look wrong. Set workspace delivery to Off and disable the server policy. Pause active journeys. Review uncertain handoffs before retrying. Messages already accepted by a provider cannot be recalled. See [delivery recovery](external-delivery.md) and the [operations guide](marketing-operations.md).
