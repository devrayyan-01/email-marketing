"""Refresh an operator-provisioned OAuth grant. Run under a per-account lock."""
import argparse
import json
import os
from pathlib import Path
import sys
import tempfile
import time
from datetime import datetime, timezone, timedelta
from urllib import error
from urllib import parse, request

from imap_replies import NoRedirect, require_https


def fetch(req):
    with request.build_opener(NoRedirect).open(req, timeout=20) as result:
        return json.load(result)


def replace(path, text, mode):
    with tempfile.NamedTemporaryFile(mode='w', encoding='utf-8', dir=path.parent, delete=False) as out:
        out.write(text)
        out.flush()
        os.fsync(out.fileno())
    temp = Path(out.name)
    temp.chmod(mode)
    temp.replace(path)


def status_path(token):
    return token.with_suffix(token.suffix + '.status.json')


def record_status(token, state, expires_at=None, retry_at=None):
    # This file is safe to mount in the app: no grant, token or provider response.
    if state == 'retrying' and status_path(token).exists():
        try:
            expires_at = json.loads(status_path(token).read_text()).get('expires_at')
        except (ValueError, OSError):
            pass
    payload = {'state': state, 'checked_at': datetime.now(timezone.utc).isoformat(),
               'expires_at': expires_at, 'retry_at': retry_at}
    replace(status_path(token), json.dumps(payload), 0o644 if token.parent.name == 'delivery' else 0o600)


def refresh(grant, token, exchange=fetch):
    config = json.loads(grant.read_text(encoding='utf-8'))
    fields = {k:config[k] for k in ('client_id','client_secret','refresh_token','scope') if k in config}
    fields['grant_type'] = 'refresh_token'
    data = exchange(request.Request(require_https(config['endpoint']), data=parse.urlencode(fields).encode(),
                                    headers={'Accept':'application/json'}))
    access = data.get('access_token')
    if not access or data.get('token_type','').lower() != 'bearer' or any(c.isspace() for c in access):
        raise ValueError('No bearer token returned')
    lifetime = data.get('expires_in')
    expiry = None
    if lifetime is not None:
        seconds = int(lifetime)
        if seconds <= 0 or seconds > 86400:
            raise ValueError('Invalid token lifetime')
        expiry = (datetime.now(timezone.utc) + timedelta(seconds=seconds)).isoformat()
    if data.get('refresh_token'):
        config['refresh_token'] = data['refresh_token']
        replace(grant,json.dumps(config),0o600)
    # The parent directory must be private. Only the access token goes into the read-only app mount.
    replace(token,access,0o644 if token.parent.name == 'delivery' else 0o600)
    record_status(token, 'ready', expires_at=expiry)


def due(token, now):
    if not token.is_file() or not status_path(token).is_file():
        return True
    status = json.loads(status_path(token).read_text())
    if status.get('state') == 'renewal_required':
        return False
    if status.get('state') == 'retrying':
        return now >= datetime.fromisoformat(status['retry_at'])
    # For issuers without an expiry, refresh at a conservative fixed interval.
    if not status.get('expires_at'):
        return now >= datetime.fromisoformat(status['checked_at']) + timedelta(minutes=15)
    return now + timedelta(minutes=5) >= datetime.fromisoformat(status['expires_at'])


def renew_with_retry(grant, token, exchange=fetch, sleep=time.sleep, attempts=3):
    if attempts < 1 or attempts > 3:
        raise ValueError('Invalid retry count')
    for number in range(attempts):
        try:
            refresh(grant, token, exchange)
            return
        except (error.URLError, TimeoutError, ConnectionError, OSError) as exc:
            if isinstance(exc, error.HTTPError) and exc.code not in (408, 429, 500, 502, 503, 504):
                record_status(token, 'renewal_required')
                raise
            if number + 1 == attempts:
                retry = (datetime.now(timezone.utc) + timedelta(minutes=5)).isoformat()
                record_status(token, 'retrying', retry_at=retry)
                raise
            sleep(min(2 ** number, 4))
        except Exception:
            record_status(token, 'renewal_required')
            raise


if __name__ == '__main__':
    os.umask(0o077)
    parser = argparse.ArgumentParser()
    parser.add_argument('grant',type=Path)
    parser.add_argument('token',type=Path)
    parser.add_argument('--if-due', action='store_true', help='Refresh only near expiry or after transient failure')
    args = parser.parse_args()
    if args.grant.resolve() == args.token.resolve() or args.grant.parent.name == 'delivery':
        sys.exit('Keep the refresh grant separate from the application mount.')
    try:
        if not args.if_due or due(args.token, datetime.now(timezone.utc)):
            renew_with_retry(args.grant,args.token)
    except Exception as exc:
        sys.exit(f'OAuth renewal failed ({type(exc).__name__}). Check the grant and provider settings.')
