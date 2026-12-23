"""Run once per minute for each dedicated reply folder. Uses only Python's standard library."""
import argparse
from datetime import datetime, timezone
from email import policy
from email.parser import BytesParser
from email.utils import parseaddr, parsedate_to_datetime
import hashlib
import hmac
import imaplib
import json
import os
from pathlib import Path
import re
import ssl
import sys
import time
import socket
from urllib import error, parse, request


class NoRedirect(request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def require_https(value):
    parts = parse.urlsplit(value)
    if parts.scheme != 'https' or not parts.hostname or parts.username or parts.fragment:
        raise ValueError('Expected an HTTPS URL')
    return value


def reply(raw, workspace):
    msg = BytesParser(policy=policy.default).parsebytes(raw)
    if (str(msg.get('Auto-Submitted','no')).lower() != 'no' or msg.get_content_type() == 'multipart/report'
            or msg.get('List-Id') or str(msg.get('Precedence','')).lower() in ('bulk','list','junk')):
        return None
    references = re.findall(r'<([^<>\s]{1,255})>', str(msg.get('In-Reply-To') or msg.get('References','')))
    address = parseaddr(str(msg.get('From','')))[1].lower()
    if not references or not address or len(msg.get_all('From', [])) != 1:
        return None
    part = msg.get_body(preferencelist=('plain','html'))
    text = part.get_content() if part else ''
    if part and part.get_content_type() == 'text/html':
        text = re.sub(r'<[^>]*>', ' ', text)
    now = datetime.now(timezone.utc)
    try:
        date = parsedate_to_datetime(str(msg['Date']))
        date = min(date.astimezone(timezone.utc), now) if date.tzinfo else now
    except (TypeError, ValueError, OverflowError):
        date = now
    identifier = str(msg['Message-ID']).encode() if msg['Message-ID'] else raw
    return dict(provider='imap', workspace_id=workspace, event_type='reply',
                message_reference=references[-1], event_id=hashlib.sha256(identifier).hexdigest(),
                occurred_at=date.isoformat(), recipient=address, reply_from=address,
                reply_subject=str(msg.get('Subject',''))[:998].replace('\x00',''),
                reply_text=text.strip()[:50000].replace('\x00',''))


def signed_request(origin, key, payload):
    raw = json.dumps(payload, separators=(',',':'), ensure_ascii=False).encode()
    stamp = str(int(time.time()))
    mac = hmac.new(key.encode(), stamp.encode()+b'.'+raw, 'sha256').hexdigest()
    return request.Request(require_https(origin).rstrip('/')+'/api/outreach/events', data=raw, headers={
        'Content-Type':'application/json', 'Accept':'application/json',
        'X-Outreach-Timestamp':stamp, 'X-Outreach-Signature':mac})


def poll(inbox, workspace, cursor, submit):
    validity = int(inbox.response('UIDVALIDITY')[1][0])
    state = json.loads(cursor.read_text()) if cursor.exists() else {}
    last = state.get('last',0) if state.get('validity') == validity else 0
    status, result = inbox.uid('SEARCH', None, 'UID', f'{last+1}:*')
    if status != 'OK':
        raise RuntimeError('IMAP search failed')
    for uid in sorted(int(x) for x in result[0].split() if int(x)>last)[:50]:
        status, parts = inbox.uid('FETCH', str(uid).encode(), '(RFC822.SIZE BODY.PEEK[]<0.1048576>)')
        if status != 'OK' or not parts or not isinstance(parts[0], tuple):
            raise RuntimeError('IMAP fetch failed')
        raw = parts[0][1]
        try:
            event = reply(raw,workspace)
        except (ValueError, LookupError, TypeError, UnicodeError):
            event = None
            print(f'UID {uid} needs manual MIME review', file=sys.stderr)
        if event:
            try:
                submit(event)
            except error.HTTPError as ex:
                if ex.code not in (404,422):
                    raise
                # Preserve the UID for manual reconciliation without persisting message text.
                with cursor.with_suffix('.review').open('a') as review:
                    print(validity, uid, ex.code, file=review)
                print(f'UID {uid} needs manual correlation', file=sys.stderr)
        temp = cursor.with_suffix('.next')
        temp.write_text(json.dumps({'validity':validity,'last':uid}))
        temp.replace(cursor)


def run(account):
    config = json.loads(account.read_text(encoding='utf-8'))
    workspace = int(config['workspace_id'])
    opener = request.build_opener(NoRedirect)
    key = (account.parent/config['key_file']).read_text().strip()
    if not re.fullmatch('[a-f0-9]{64}', key):
        raise ValueError('Invalid reply signing key')
    def send(data):
        with opener.open(signed_request(config['origin'],key,data),timeout=15) as result:
            if json.load(result).get('status') not in ('recorded','duplicate'):
                raise RuntimeError('Event was not acknowledged')
    with imaplib.IMAP4_SSL(config['host'], int(config.get('port',993)),
                           ssl_context=ssl.create_default_context(), timeout=25) as inbox:
        user = config['user']
        if 'access_token_file' in config:
            token = (account.parent/config['access_token_file']).read_text().strip()
            auth = f'user={user}\x01auth=Bearer {token}\x01\x01'.encode()
            inbox.authenticate('XOAUTH2', lambda challenge: b'' if challenge else auth)
        else:
            inbox.login(user, (account.parent/config['password_file']).read_text().strip())
        folder = config.get('folder','INBOX')
        if not re.fullmatch(r'[\w./ -]+',folder, re.ASCII) or inbox.select('"'+folder+'"',readonly=True)[0] != 'OK':
            raise ValueError('Invalid or unavailable IMAP folder')
        poll(inbox,workspace,account.with_suffix('.cursor'),send)


def reconnect(account, runner=run, sleep=time.sleep, attempts=3):
    """Retry only transport failures; the persisted UID cursor makes replay safe."""
    if attempts < 1 or attempts > 3:
        raise ValueError('Invalid retry count')
    for number in range(attempts):
        try:
            runner(account)
            return
        except (imaplib.IMAP4.abort, socket.timeout, TimeoutError, ConnectionError,
                error.URLError, OSError) as exc:
            if isinstance(exc, error.HTTPError) and exc.code not in (408, 429, 500, 502, 503, 504):
                raise
            if isinstance(exc, (ssl.SSLCertVerificationError, FileNotFoundError, PermissionError)):
                raise
            if number + 1 == attempts:
                raise
            sleep(min(2 ** number, 4))


if __name__ == '__main__':
    os.umask(0o077)
    parser = argparse.ArgumentParser()
    parser.add_argument('account',type=Path)
    try:
        reconnect(parser.parse_args().account)
    except Exception as exc:
        # Never log IMAP, OAuth or callback response bodies.
        sys.exit(f'Reply sync failed ({type(exc).__name__}). Check provider, credentials and endpoint.')
