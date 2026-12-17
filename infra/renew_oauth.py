"""Refresh an operator-provisioned OAuth grant. Run under a per-account lock."""
import argparse
import json
import os
from pathlib import Path
import sys
import tempfile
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


def refresh(grant, token, exchange=fetch):
    config = json.loads(grant.read_text(encoding='utf-8'))
    fields = {k:config[k] for k in ('client_id','client_secret','refresh_token','scope') if k in config}
    fields['grant_type'] = 'refresh_token'
    data = exchange(request.Request(require_https(config['endpoint']), data=parse.urlencode(fields).encode(),
                                    headers={'Accept':'application/json'}))
    access = data.get('access_token')
    if not access or data.get('token_type','').lower() != 'bearer' or any(c.isspace() for c in access):
        raise ValueError('No bearer token returned')
    if data.get('refresh_token'):
        config['refresh_token'] = data['refresh_token']
        replace(grant,json.dumps(config),0o600)
    # The parent directory must be private. Only the access token goes into the read-only app mount.
    replace(token,access,0o644 if token.parent.name == 'delivery' else 0o600)


if __name__ == '__main__':
    os.umask(0o077)
    parser = argparse.ArgumentParser()
    parser.add_argument('grant',type=Path)
    parser.add_argument('token',type=Path)
    args = parser.parse_args()
    if args.grant.resolve() == args.token.resolve() or args.grant.parent.name == 'delivery':
        sys.exit('Keep the refresh grant separate from the application mount.')
    try:
        refresh(args.grant,args.token)
    except Exception as exc:
        sys.exit(f'OAuth renewal failed ({type(exc).__name__}). Check the grant and provider settings.')
