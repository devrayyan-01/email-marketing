#!/bin/sh
set -eu
cd /var/www/html
runuser -u www-data -- sh infra/warm-bootstrap.sh
runuser -u www-data -- php infra/preflight.php --bootstrap
runuser -u www-data -- php artisan migrate --force
# Only the bootstrap process can read the original host secret.
install -o www-data -g www-data -m 0400 /run/secrets/owner-password /run/initial-password
runuser -u www-data -- php infra/owner.php
unlink /run/initial-password
sed '/^\[program:preview\]/,/^$/d' infra/supervisord.conf > /run/external.conf
exec supervisord -c /run/external.conf
