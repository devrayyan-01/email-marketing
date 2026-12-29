"""Rehearse a fresh private boot with the locally cached PHP dependencies, no egress or published ports."""
import argparse
import subprocess
import sys
import tarfile
import tempfile
import time
import uuid
from pathlib import Path

root = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser()
parser.add_argument('--image', default='email-marketing-local:backend')
args = parser.parse_args()
if not args.image.startswith('email-marketing-local:') or not args.image.split(':', 1)[1].replace('-', '').isalnum():
    parser.error('Use a local marketing image tag')
project = 'mailboot' + uuid.uuid4().hex[:12]
with tempfile.TemporaryDirectory() as work:
    config = Path(work) / 'config'
    subprocess.run([sys.executable, str(root/'infra/prepare_external.py'), str(config),
                    'campaigns.sender.org', 'owner@sender.org'], check=True)
    spec = Path(work)/'private.yaml'
    spec.write_text(f"""services:
  backend:
    image: {args.image}
    networks: !override [private]
    extra_hosts: ["smtp.fixture.org=127.0.0.1"]
    restart: "no"
  db:
    restart: "no"
""")
    compose = ['docker','compose','--env-file',str(config/'deployment.env'),'-p',project,
               '-f',str(root/'compose.external.yaml'),'-f',str(spec)]
    def run(*cmd, **kwargs):
        return subprocess.run(cmd, check=True, cwd=root, **kwargs)
    def app(*cmd, **kwargs):
        return run(*compose,'exec','-T','backend',*cmd,**kwargs)
    try:
        run(*compose,'up','-d','--wait','--pull','never','db')
        run(*compose,'create','--no-build','--pull','never','backend')
        container = run(*compose,'ps','-aq','backend',capture_output=True,text=True).stdout.strip()
        assert container and '\n' not in container
        archive = Path(work)/'source.tar'
        with tarfile.open(archive, 'w') as bundle:
            for directory in ['app','config','database','infra','routes']:
                for source in (root/directory).rglob('*'):
                    if source.suffix in ('.php','.sh') and source.is_file() and not source.is_symlink():
                        bundle.add(source,arcname=source.relative_to(root))
        with archive.open('rb') as stream:
            run('docker','cp','-',container+':/var/www/html/',stdin=stream)
        run(*compose,'start','backend')
        for _ in range(50):
            status = run('docker','inspect','--format','{{.State.Status}} {{.State.Health.Status}}',container,
                         capture_output=True,text=True).stdout.strip()
            if status == 'running healthy':
                break
            if 'exited' in status:
                break
            time.sleep(2)
        if status != 'running healthy':
            run(*compose,'logs','--tail','14','backend')
            raise RuntimeError(status)
        app('php','infra/preflight.php','--bootstrap')
        report = subprocess.run(compose+['exec','-T','backend','php','infra/preflight.php'],cwd=root,capture_output=True,text=True)
        assert report.returncode == 1 and 'BLOCKED live mode selected' in report.stdout, report.stdout
        assert 'preview' not in app('supervisorctl','status',capture_output=True,text=True).stdout
        app('php','artisan','route:list','--path=mail/unsubscribe')
        def sql(statement):
            return run(*compose,'exec','-T','db','psql','-U','postgres','-d','marketing','-At','-v','ON_ERROR_STOP=1',
                       '-c',statement,capture_output=True,text=True).stdout.strip()
        sql("INSERT INTO sendportal_subscribers(workspace_id,email,hash,created_at,updated_at) VALUES "
            "(1,'person@recipient.org',gen_random_uuid(),now(),now())")
        command = ('php','artisan','delivery:permissions','1')
        csv = b'email,consented_at,evidence\nperson@recipient.org,2026-01-01T10:00:00Z,fixture-consent\n'
        app(*command,input=csv)
        count = "SELECT count(*) FROM delivery_permissions"
        assert sql(count) == '0'
        invalid = csv+b'missing@recipient.org,2026-01-01T10:00:00Z,no-lead\n'
        failed = subprocess.run(compose+['exec','-T','backend',*command,'--apply'],cwd=root,input=invalid)
        assert failed.returncode == 1 and sql(count) == '0'
        app(*command,'--apply',input=csv)
        app(*command,'--apply',input=csv)
        assert sql(count) == '1'
        print('PASS permission dry run, atomic rollback, import and repeat')
        app('env','ISOLATED_MAIL_FIXTURE=1','php','-d','openssl.cafile=/tmp/test-mail-ca.pem','infra/tests/external_smtp.php')
        app('env','ISOLATED_MAIL_FIXTURE=1','php','-d','openssl.cafile=/tmp/test-mail-ca.pem','infra/tests/external_smtp.php','--oauth')
        for scenario in ['--smtps', '--no-auth', '--no-tls', '--lost', '--reject']:
            app('env','ISOLATED_MAIL_FIXTURE=1','php','-d','openssl.cafile=/tmp/test-mail-ca.pem','infra/tests/external_smtp.php',scenario)
        worker = ['env','ISOLATED_MAIL_FIXTURE=1','php','-d','openssl.cafile=/tmp/test-mail-ca.pem','infra/tests/external_smtp.php']
        stopped = subprocess.run(compose+['exec','-T','backend',*worker,'--interrupt'], cwd=root)
        if stopped.returncode != 86:
            raise RuntimeError('SMTP fixture did not reach the interrupted handoff')
        app(*worker, '--recover')
        app('php','infra/tests/delivery_policy.php')
        # This fixture builds its own minimal schema. Never use the application database.
        sql('CREATE DATABASE smtp_handoff_fixture OWNER marketing')
        app('env', 'ISOLATED_MAIL_FIXTURE=1', 'APP_ENV=testing',
            'APP_CONFIG_CACHE=/tmp/fixture-config.php', 'DB_DATABASE=smtp_handoff_fixture',
            'php', 'infra/tests/smtp_handoffs.php')
        print('PASS fresh isolated startup, health, blocked preflight, routes and zero preview services')
    finally:
        subprocess.run(compose+['down','--volumes','--timeout','15'],cwd=root,check=True)
