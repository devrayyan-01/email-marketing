from pathlib import Path
import tempfile
import json
import sys
import secrets
from urllib.parse import parse_qs

sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from renew_oauth import refresh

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
    try:
        refresh(config,token,lambda req:{'error':'invalid_grant'})
    except ValueError:
        pass
    assert token.read_text() == issued
    print('PASS OAuth rotation and retention on failure')
