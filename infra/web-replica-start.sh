#!/bin/sh
set -eu

case "${WEB_REPLICA:-}" in
  web-a|web-b) ;;
  *) echo "WEB_REPLICA must be web-a or web-b" >&2; exit 1 ;;
esac

printf 'Header always set X-Web-Replica "%s"\n' "$WEB_REPLICA" > /etc/apache2/conf-enabled/web-replica.conf
exec apache2-foreground
