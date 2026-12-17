#!/bin/sh
set -eu
cd /var/www/html
runuser -u www-data -- sh /var/www/html/infra/warm-bootstrap.sh
runuser -u www-data -- php artisan migrate --force
runuser -u www-data -- php infra/owner.php
# Existing preview databases from the standalone container are owned by root.
chown www-data:www-data /data
find /data -maxdepth 1 -type f -name 'mailpit.db*' -exec chown www-data:www-data {} +
exec supervisord -c /etc/supervisor/supervisord.conf
