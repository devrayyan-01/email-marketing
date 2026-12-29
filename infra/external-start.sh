#!/bin/sh
set -eu
cd /var/www/html
# Bound Apache's process pool on a shared-CPU VPS and recycle old workers.
cat > /etc/apache2/mods-enabled/mpm_prefork.conf <<'EOF'
StartServers 2
MinSpareServers 2
MaxSpareServers 4
MaxRequestWorkers 12
MaxConnectionsPerChild 750
EOF
printf 'expose_php=Off\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/production.ini
runuser -u www-data -- sh infra/warm-bootstrap.sh
runuser -u www-data -- php infra/preflight.php --bootstrap
runuser -u www-data -- php artisan migrate --force
# Only the bootstrap process can read the original host secret.
install -o www-data -g www-data -m 0400 /run/secrets/owner-password /run/initial-password
runuser -u www-data -- php infra/owner.php
unlink /run/initial-password
# Normalize Windows archives before removing only the local mail preview block.
sed -e 's/\r$//' -e '/^\[program:preview\]/,/^$/d' -e '/^command=php artisan queue:work /s/$/ --max-jobs=500 --max-time=3600 --memory=192/' infra/supervisord.conf > /run/external.conf
exec supervisord -c /run/external.conf
