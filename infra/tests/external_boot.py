"""Rehearse a fresh private boot with the locally cached PHP dependencies, no egress or published ports."""
import subprocess
import sys
import tempfile
import time
import uuid
from pathlib import Path

root = Path(__file__).resolve().parents[2]
project = 'mailboot' + uuid.uuid4().hex[:12]
with tempfile.TemporaryDirectory() as work:
    config = Path(work) / 'config'
    subprocess.run([sys.executable, str(root/'infra/prepare_external.py'), str(config),
                    'campaigns.sender.org', 'owner@sender.org'], check=True)
    spec = Path(work)/'private.yaml'
    spec.write_text("""services:
  backend:
    image: email-marketing-local:backend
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
        for directory in ['app','config','database','infra','routes']:
            # Overlay source files only. Do not copy host configuration or caches.
            run('docker','cp',str(root/directory)+'/.',container+':/var/www/html/'+directory)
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
        app('php','artisan','delivery:permissions','1',input=b'email,consented_at,evidence\n')
        app('env','ISOLATED_MAIL_FIXTURE=1','php','-d','openssl.cafile=/tmp/test-mail-ca.pem','infra/tests/external_smtp.php')
        print('PASS fresh isolated startup, health, blocked preflight, routes and zero preview services')
    finally:
        subprocess.run(compose+['down','--volumes','--timeout','15'],cwd=root,check=True)
