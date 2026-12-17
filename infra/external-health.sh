#!/bin/sh
set -eu
for service in web scheduler worker reverb workspace-activity backups; do
    supervisorctl status "$service" | grep -q RUNNING
done
curl -fsS --max-time 2 http://127.0.0.1/health/ready -o /dev/null
