"""Offline checks. Generate throwaway deployment files in an isolated directory."""
import json
import subprocess
import sys
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[2]
check = [sys.executable, str(root/'infra/prepare_vps.py')]
for host, address in [('localhost', 'owner@sender.org'), ('https://app.sender.org','owner@sender.org'),
                      ('campaigns.example.com','owner@sender.org'), ('campaigns.sender.org','owner@example.test')]:
    assert subprocess.run(check+[host, address], capture_output=True).returncode == 2
result = subprocess.run(check+['campaigns.sender.org', 'owner@sender.org'], check=True,
                        capture_output=True, text=True)
assert 'No services started' in result.stdout
assert 'DB_PASSWORD' not in result.stdout and 'APP_KEY' not in result.stdout
print('PASS VPS configuration dry run and example address rejection')
with tempfile.TemporaryDirectory() as work:
    config = Path(work) / 'config'
    command = [sys.executable, str(root/'infra/prepare_external.py'), str(config),
               'campaigns.sender.org', 'owner@sender.org']
    subprocess.run(command, check=True)
    assert subprocess.run(command, capture_output=True).returncode != 0
    assert json.loads((config/'delivery/policy.json').read_text())['mode'] == 'disabled'
    output = subprocess.check_output(['docker','compose','--env-file',str(config/'deployment.env'),
        '-f',str(root/'compose.external.yaml'),'config','--format','json'])
    project = json.loads(output)
    services = project['services']
    assert project['name'] == 'email-marketing-external'
    for name, service in services.items():
        assert 'no-new-privileges:true' in service['security_opt'], name
        assert 0 < int(service['pids_limit']) <= 256, name
    assert not services['backend'].get('ports') and not services['db'].get('ports')
    assert set(services['db']['networks']) == {'private'} and project['networks']['private']['internal']
    env = services['backend']['environment']
    assert env['APP_URL'] == 'https://campaigns.sender.org' and env['EXTERNAL_DEPLOYMENT'] == 'true'
    assert env['WEB_SETUP_ENABLED'] == env['APP_DEBUG'] == env['SENDPORTAL_REGISTER'] == 'false'
    assert env['DB_PASSWORD'] != services['db']['environment']['POSTGRES_PASSWORD']
    assert not env.get('MAIL_PASSWORD') and not env.get('MAIL_USERNAME')
    print('PASS isolated deployment, fresh secrets, no overwrite, private DB, blocked default')
