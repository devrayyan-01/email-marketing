from pathlib import Path
import tempfile
import json
import sys
import secrets
from urllib.parse import parse_qs

sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from datetime import datetime, timezone, timedelta
from renew_oauth import due, refresh, renew_with_retry, status_path
from urllib.error import URLError

with tempfile.TemporaryDirectory() as work:
    config = Path(work)/'grant.json'
    token = Path(work)/'access'
    config.write_text(json.dumps({'client_id':'fixture','endpoint':'https://auth.sender.org/token',
                                 'refresh_token':secrets.token_hex(16)}))
    replacement = secrets.token_hex(16)
    issued = secrets.token_hex(20)
    def respond(req):
        assert parse_qs(req.data.decode())['grant_type'] == ['refresh_token']
        return {'token_type':'Bearer','access_token':issued,'refresh_token':replacement}
    refresh(config,token,respond)
    assert token.read_text() == issued and json.loads(config.read_text())['refresh_token'] == replacement
    assert json.loads(status_path(token).read_text())['state'] == 'ready'
    delays = []
    calls = []
    def temporary(req):
        calls.append(1)
        if len(calls) < 3:
            raise URLError('fixture')
        return {'token_type':'Bearer','access_token':'new-token','expires_in':3600}
    renew_with_retry(config,token,temporary,delays.append)
    assert delays == [1,2] and token.read_text() == 'new-token'
    assert json.loads(status_path(token).read_text())['expires_at']
    now = datetime.now(timezone.utc)
    assert not due(token, now) and due(token, now+timedelta(minutes=56))
    try:
        renew_with_retry(config,token,lambda req: (_ for _ in ()).throw(URLError('fixture')),lambda delay: None)
    except URLError:
        pass
    assert json.loads(status_path(token).read_text())['state'] == 'retrying'
    try:
        refresh(config,token,lambda req:{'error':'invalid_grant'})
    except ValueError:
        pass
    assert token.read_text() == 'new-token'
    from urllib.error import HTTPError
    def invalid(req):
        raise HTTPError(req.full_url,400,'invalid grant',{},None)
    try:
        renew_with_retry(config,token,invalid,delays.append)
    except HTTPError:
        pass
    assert delays == [1,2] and json.loads(status_path(token).read_text())['state']=='renewal_required'
    assert not due(token, now+timedelta(days=2))
    print('PASS OAuth rotation and retention on failure')
