#!/bin/sh
# Two disposable HTTP responders and the configured round-robin policy on loopback.
set -eu
cd /scratch
{
    printf '{\n admin off\n auto_https off\n}\nhttp://:8080 {\n'
    sed -n '/reverse_proxy web_a:80 web_b:80 {/,/^        }/p' /input1 |
        sed 's/web_a:80 web_b:80/127.0.0.1:8011 127.0.0.1:8012/'
    printf '}\n'
    cat <<'END'
http://:8011 {
    handle /health/ready {
        root * /scratch
        file_server
    }
    respond "A"
}
http://:8012 {
    respond "B"
}
END
} > Caddyfile
mkdir health
echo ready > health/ready
caddy run --config Caddyfile --adapter caddyfile > log 2>&1 &
pid=$!
trap 'kill "$pid" 2>/dev/null || true' EXIT
sleep 1
wget -qO- http://127.0.0.1:8011/health/ready
request() { wget -T 6 -qO- http://127.0.0.1:8080/ || { cat Caddyfile; tail -10 log >&2; exit 1; }; }
sample() { request; request; request; request; }
initial=$(sample)
case $initial in ABAB|BABA) ;; *) echo "Unexpected routing $initial"; exit 1;; esac
echo "Round robin $initial"
mv health/ready health/paused
sleep 6
[ "$(sample)" = BBBB ]
echo "Unhealthy replica skipped"
mv health/paused health/ready
sleep 6
case $(sample) in ABAB|BABA) echo "Recovered replica rejoined";; *) exit 1;; esac
