"""Read a verified event from a trusted process or private queue consumer on stdin."""
import argparse
import json
from pathlib import Path
import sys
from datetime import datetime, timezone
from urllib import request

from imap_replies import NoRedirect, signed_request


def from_ses(event):
    kind = event.get('notificationType') or event['eventType']
    if kind not in ('Delivery','Bounce','Complaint','Open','Click'):
        raise ValueError('Unsupported event')
    body = event[kind.lower()]
    mail = event['mail']
    refs = [row['value'].strip('<> ') for row in mail['headers'] if row['name'].lower() == 'message-id']
    if len(refs) != 1 or mail.get('headersTruncated'):
        raise ValueError('Require original headers')
    if kind in ('Bounce','Complaint'):
        field = 'bouncedRecipients' if kind == 'Bounce' else 'complainedRecipients'
        recipients = [row['emailAddress'] for row in body[field]]
    elif kind == 'Delivery':
        recipients = body['recipients']
    else:
        recipients = mail['destination']
    if len(recipients) != 1:
        raise ValueError('Expected one recipient per campaign message')
    for address in recipients:
        payload = dict(provider='ses',event_id=mail['messageId']+'-'+body['timestamp'],
                   event_type={'Delivery':'delivered','Open':'opened','Click':'clicked'}.get(kind,kind.lower()),
                   occurred_at=body['timestamp'],message_reference=refs[0],recipient=address)
        if kind == 'Bounce':
            payload['bounce_class'] = 'permanent' if body.get('bounceType') == 'Permanent' else 'temporary' if body.get('bounceType') == 'Transient' else 'unclassified'
        yield payload


def _required(value, label):
    if not isinstance(value, str) or not value.strip():
        raise ValueError('Missing '+label)
    return value.strip()


def _timestamp(value):
    if isinstance(value, (int, float)):
        return datetime.fromtimestamp(value, timezone.utc).isoformat()
    value = _required(value, 'timestamp')
    datetime.fromisoformat(value.replace('Z', '+00:00'))
    return value


def _normalized(provider, event_id, kind, timestamp, reference, recipient):
    allowed = {'delivered', 'opened', 'clicked', 'bounce', 'complaint'}
    if kind not in allowed:
        return None
    reference = _required(reference, 'original message reference').strip('<>')
    recipient = _required(recipient, 'recipient').lower()
    if '@' not in recipient or ' ' in recipient or '\n' in recipient:
        raise ValueError('Invalid recipient')
    return dict(provider=provider, event_id=_required(str(event_id) if event_id is not None else None, 'event id'),
                event_type=kind, occurred_at=_timestamp(timestamp),
                message_reference=reference, recipient=recipient)


def _bounce(payload, classification):
    if payload and payload['event_type'] == 'bounce':
        payload['bounce_class'] = classification
    return payload


def from_sendgrid(event):
    if not isinstance(event, list):
        raise ValueError('Expected SendGrid event batch')
    kinds = {'delivered':'delivered', 'open':'opened', 'click':'clicked',
             'bounce':'bounce', 'spamreport':'complaint'}
    for row in event:
        payload = _normalized('sendgrid', row.get('sg_event_id'), kinds.get(row.get('event')),
                              row.get('timestamp'), (row.get('custom_args') or {}).get('message_reference') or row.get('message_reference'), row.get('email'))
        if payload:
            yield _bounce(payload, 'temporary' if row.get('type') == 'blocked' else 'permanent' if row.get('type') == 'bounce' else 'unclassified' if row.get('event') == 'bounce' else None)


def from_mailgun(event):
    row = event.get('event-data')
    if not isinstance(row, dict):
        raise ValueError('Expected Mailgun event-data')
    kinds = {'delivered':'delivered', 'opened':'opened', 'clicked':'clicked',
             'failed':'bounce', 'complained':'complaint'}
    payload = _normalized('mailgun', row.get('id'), kinds.get(row.get('event')),
                          row.get('timestamp'), (row.get('user-variables') or {}).get('message_reference'),
                          row.get('recipient'))
    if payload:
        yield _bounce(payload, row.get('severity') if row.get('severity') in ('temporary', 'permanent') else 'unclassified')


def from_postmark(event):
    kinds = {'Delivery':'delivered', 'Open':'opened', 'Click':'clicked',
             'Bounce':'bounce', 'SpamComplaint':'complaint'}
    kind = event.get('RecordType')
    payload = _normalized('postmark', event.get('ID') or (str(event.get('MessageID', ''))+'-'+str(kind)+'-'+str(event.get('ReceivedAt', ''))), kinds.get(kind),
                          event.get('ReceivedAt'), (event.get('Metadata') or {}).get('message_reference'),
                          event.get('Recipient') or event.get('Email'))
    if payload:
        yield _bounce(payload, 'permanent' if event.get('Type') in ('HardBounce', 'BadEmailAddress') else 'temporary' if event.get('Type') in ('SoftBounce', 'Transient') else 'unclassified')


def from_brevo(event):
    kinds = {'delivered':'delivered', 'opened':'opened', 'click':'clicked',
             'hard_bounce':'bounce', 'soft_bounce':'bounce', 'spam':'complaint'}
    payload = _normalized('brevo', event.get('id'), kinds.get(event.get('event')),
                          event.get('date'), (event.get('tags') or {}).get('message_reference') if isinstance(event.get('tags'), dict) else event.get('message_reference'),
                          event.get('email'))
    if payload:
        yield _bounce(payload, 'permanent' if event.get('event') == 'hard_bounce' else 'temporary')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('origin')
    parser.add_argument('workspace',type=int)
    parser.add_argument('key_file',type=Path)
    parser.add_argument('--ses',action='store_true',help='Input is a verified SES notification with original headers')
    parser.add_argument('--provider', choices=('sendgrid', 'mailgun', 'postmark', 'brevo'),
                        help='Normalize a provider event verified by a trusted private consumer')
    parser.add_argument('--verified-input', action='store_true',
                        help='Assert the private consumer has verified the provider signature or trusted channel')
    args = parser.parse_args()
    try:
        key = args.key_file.read_text().strip()
        event = json.load(sys.stdin)
        if args.ses and args.provider:
            raise ValueError('Choose one provider format')
        if args.provider and not args.verified_input:
            raise ValueError('Provider input must be verified before normalization')
        normalizers = {'sendgrid': from_sendgrid, 'mailgun': from_mailgun,
                       'postmark': from_postmark, 'brevo': from_brevo}
        payloads = from_ses(event) if args.ses else normalizers[args.provider](event) if args.provider else [event]
        for payload in payloads:
            payload['workspace_id'] = args.workspace
            req = signed_request(args.origin,key,payload)
            with request.build_opener(NoRedirect).open(req, timeout=15) as result:
                status = json.load(result)['status']
                if status not in ('recorded','duplicate'):
                    raise ValueError('Unexpected status')
                print(status)
    except Exception as exc:
        sys.exit(f'Event was not acknowledged ({type(exc).__name__}). Retain for retry or manual review.')
