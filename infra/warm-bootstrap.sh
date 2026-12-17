#!/bin/sh
# Generate these from this container's environment, never at image build time.
set -eu
cd /var/www/html
umask 077
php artisan config:cache
php artisan route:cache
