#!/bin/sh
set -eu
if [ "${1:-}" != '--inside' ]; then
    name=${1:?Supply backup name}
    case "$name" in ''|.*|*[!0-9A-Za-z-]*) echo 'Invalid backup name' >&2; exit 2;; esac
    mkdir /verify-tmp/input
    cp "/backup/$name/SHA256SUMS" "/backup/$name/database.dump" "/backup/$name/files.tar.gz" /verify-tmp/input/
    chown -R postgres:postgres /verify-tmp/input
    exec gosu postgres sh /opt/verify-backup.sh --inside
fi
cd /verify-tmp/input
sha256sum -c SHA256SUMS
tar -tzf files.tar.gz >/dev/null
mkdir /verify-tmp/data /verify-tmp/socket
initdb -D /verify-tmp/data -A trust --no-instructions >/dev/null
pg_ctl -D /verify-tmp/data -o "-c listen_addresses='' -k /verify-tmp/socket" -l /verify-tmp/postgres.log start >/dev/null
trap 'pg_ctl -D /verify-tmp/data -m immediate stop >/dev/null 2>&1 || true' EXIT
export PGHOST=/verify-tmp/socket PGUSER=postgres
createdb verify_restore
pg_restore --exit-on-error --single-transaction --no-owner --no-acl -d verify_restore database.dump
psql -XAt -d verify_restore -c "SELECT 'tables=' || count(*) FROM pg_tables WHERE schemaname='public'"
psql -XAt -d verify_restore -c "SELECT 'workspaces=' || count(*) FROM workspaces"
psql -XAt -d verify_restore -c "SELECT 'subscribers=' || count(*) FROM sendportal_subscribers"
echo 'Backup checksum, archive, and isolated database restore verified.'
