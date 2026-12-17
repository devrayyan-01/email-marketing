"""Read a verified event from a trusted process or private queue consumer on stdin."""
import argparse
import json
from pathlib import Path
import sys
from urllib import request

from imap_replies import NoRedirect, signed_request


def from_ses(event):
    kind = event.get('notificationType') or event['eventType']
    if kind not in ('Delivery','Bounce','Complaint','Open','Click'):
        raise ValueError('Unsupported event')
    body = event[kind.lower()]
    if kind == 'Bounce' and body['bounceType'] != 'Permanent':
        return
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
        yield dict(provider='ses',event_id=mail['messageId']+'-'+body['timestamp'],
                   event_type={'Delivery':'delivered','Open':'opened','Click':'clicked'}.get(kind,kind.lower()),
                   occurred_at=body['timestamp'],message_reference=refs[0],recipient=address)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('origin')
    parser.add_argument('workspace',type=int)
    parser.add_argument('key_file',type=Path)
    parser.add_argument('--ses',action='store_true',help='Input is a verified SES notification with original headers')
    args = parser.parse_args()
    try:
        key = args.key_file.read_text().strip()
        event = json.load(sys.stdin)
        for payload in from_ses(event) if args.ses else [event]:
            payload['workspace_id'] = args.workspace
            req = signed_request(args.origin,key,payload)
            with request.build_opener(NoRedirect).open(req, timeout=15) as result:
                status = json.load(result)['status']
                if status not in ('recorded','duplicate'):
                    raise ValueError('Unexpected status')
                print(status)
    except Exception as exc:
        sys.exit(f'Event was not acknowledged ({type(exc).__name__}). Retain for retry or manual review.')
