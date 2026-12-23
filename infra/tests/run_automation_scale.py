"""Run from repository root. Two disposable containers, loopback only, no mail."""
import io
import subprocess
import tarfile
import time
from pathlib import Path

bundle = io.BytesIO()
with tarfile.open(fileobj=bundle, mode="w") as archive:
    for directory in ("app", "bootstrap", "config", "routes", "database/migrations"):
        for path in Path(directory).rglob("*.php"):
            if "cache" not in path.parts and not path.is_symlink():
                archive.add(path)
    archive.add("infra/tests/automation_scale.php")
    archive.add("composer.json")
    # Use the local tree even when the image contains an optimized class map.
    loader = b"""<?php spl_autoload_register(function($class){
        if(str_starts_with($class,"App".chr(92))){
            $path="/scratch/app/".str_replace(chr(92),"/",substr($class,4)).".php";
            if(is_file($path))require $path;
        }
    },true,true);"""
    info = tarfile.TarInfo("load.php")
    info.size = len(loader)
    archive.addfile(info, io.BytesIO(loader))

script = """set -eu
cd /scratch
tar xf -
ln -s /var/www/html/vendor vendor
sed -i '/vendor.*autoload.php/a require "/scratch/load.php";' infra/tests/automation_scale.php
mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions storage/logs bootstrap/cache
export APP_KEY=base64:$(openssl rand -base64 32)
php infra/tests/automation_scale.php init
php infra/tests/automation_scale.php worker &
pid=$!
php infra/tests/automation_scale.php worker
wait $pid
php infra/tests/automation_scale.php check
"""
common = ["docker", "run", "--rm", "--pull=never", "--read-only", "--cpus", "1", "--memory", "192m",
          "--pids-limit", "32", "--cap-drop=ALL", "--security-opt=no-new-privileges", "--entrypoint", "/usr/bin/env"]
env = ["-i", "HOME=/scratch", "TMPDIR=/scratch", "XDG_CACHE_HOME=/scratch"]
db = subprocess.check_output(common + [
    "--network", "none", "--user", "999:999", "--tmpfs", "/scratch:rw,noexec,nosuid,size=384m,mode=1777",
    "--ulimit", "fsize=134217728:134217728", "-d", "postgres:16-bookworm", *env,
    "PATH=/usr/lib/postgresql/16/bin:/usr/bin:/bin", "PGDATA=/scratch/data", "timeout", "125", "sh", "-ec",
    'initdb -A trust --no-sync --encoding=UTF8 >/dev/null && '
    'pg_ctl -o "-h 127.0.0.1 -k /scratch -c shared_buffers=16MB -c max_connections=12" -w start && '
    'createdb -h 127.0.0.1 smtp_handoff_fixture && sleep 110 && pg_ctl -m fast stop'
], text=True).strip()
try:
    for _ in range(30):
        if not subprocess.run(["docker","exec",db,"psql","-h","127.0.0.1","-d","smtp_handoff_fixture",
                               "-U","postgres","-c","select 1"], capture_output=True).returncode:
            break
        time.sleep(1)
    else:
        raise RuntimeError("Test database did not start")
    subprocess.run(common + [
        "--network", "container:"+db, "--user", "33:33", "--tmpfs", "/scratch:rw,noexec,nosuid,size=48m,mode=1777",
        "--ulimit", "fsize=8388608:8388608", "-i", "email-marketing-local:backend", *env,
        "PATH=/usr/local/bin:/usr/bin:/bin", "APP_BASE_PATH=/scratch", "APP_ENV=testing",
        "APP_URL=https://campaigns.sender.org", "ISOLATED_MAIL_FIXTURE=1", "EXTERNAL_DEPLOYMENT=true",
        "DB_HOST=127.0.0.1", "DB_PORT=5432", "DB_USERNAME=postgres", "DB_CONNECTION=pgsql",
        "DB_DATABASE=smtp_handoff_fixture", "LOG_CHANNEL=stderr", "CACHE_DRIVER=array", "SESSION_DRIVER=array",
        "timeout", "85", "sh", "-c", script
    ], input=bundle.getvalue(), check=True, timeout=95)
finally:
    subprocess.run(["docker","stop","-t","2",db], stdout=subprocess.DEVNULL)
