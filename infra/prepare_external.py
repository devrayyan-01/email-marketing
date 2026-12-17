"""Generate a disconnected installation. Run once on the target host, outside Git."""
import argparse
import base64
import json
import os
from pathlib import Path
import re
import secrets

parser = argparse.ArgumentParser()
parser.add_argument("directory", type=Path)
parser.add_argument("hostname")
parser.add_argument("owner")
args = parser.parse_args()
target = args.directory.resolve()
if target.is_relative_to(Path(__file__).resolve().parents[1]) or re.search(r"[\n\r'$]", str(target)):
    parser.error("Choose a new private directory outside the repository")
if not re.fullmatch(r'(?:[a-z0-9][a-z0-9-]*\.)+[a-z]{2,}', args.hostname):
    parser.error("Expected a lowercase public hostname only")
if not re.fullmatch(r'[A-Za-z0-9_.+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}', args.owner):
    parser.error("Expected an owner email")
os.umask(0o077)
target.mkdir(mode=0o700, parents=True, exist_ok=False)
(target/'delivery').mkdir()
(target/'backups').mkdir()
values = {
    'DELIVERY_DIRECTORY':target.as_posix(), 'PUBLIC_HOST':args.hostname, 'INITIAL_OWNER_EMAIL':args.owner,
    'APP_KEY':'base64:'+base64.b64encode(secrets.token_bytes(32)).decode(),
    'REVERB_APP_KEY':secrets.token_hex(16),
    **{name:secrets.token_hex(32) for name in ('DB_PASSWORD','DB_ADMIN_PASSWORD','REVERB_APP_SECRET','OUTREACH_WEBHOOK_SECRET')},
    'MAIL_HOST':'', 'MAIL_USERNAME':'', 'MAIL_PASSWORD':'', 'MAIL_PORT':'587',
    'MAIL_FROM_ADDRESS':args.owner,
}
(target/'deployment.env').write_text(''.join(f"{key}='{val}'\n" for key,val in values.items()), encoding='utf-8')
(target/'owner-password').write_text(secrets.token_urlsafe(30), encoding='ascii')
policy = {'mode':'disabled','pilot':[], 'feedback_verified':False, 'authentication_verified':False,
          'workspaces':{'1':{'endpoints':[], 'from':[], 'reply_to':[]}}}
path = target/'delivery/policy.json'
path.write_text(json.dumps(policy, indent=2)+'\n', encoding='utf-8')
# This subdirectory alone is mounted read-only for the unprivileged application.
(target/'delivery').chmod(0o755)
path.chmod(0o644)
print("Created a disconnected deployment. Keep the directory private and backed up.")
