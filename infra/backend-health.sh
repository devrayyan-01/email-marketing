#!/bin/sh
set -eu
supervisorctl status >/dev/null
curl -fsS --max-time 2 http://127.0.0.1/health/ready -o /dev/null
curl -fsS --max-time 2 http://127.0.0.1:8025/preview-inbox/ -o /dev/null
