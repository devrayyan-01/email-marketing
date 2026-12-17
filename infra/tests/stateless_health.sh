#!/bin/sh
set -eu
[ "$QA_SIMULATION" = 1 ] || exit 2
out=$(curl -sS --max-time 4 -o /dev/null -D - http://127.0.0.1/health/ready)
printf '%s\n' "$out" | head -1
printf '%s\n' "$out" | grep -q '^HTTP/1.1 200 '
if printf '%s\n' "$out" | grep -qi '^Set-Cookie:'; then
    echo "Unexpected session on readiness route" >&2
    exit 1
fi
echo 'PASS stateless readiness'
