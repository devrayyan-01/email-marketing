#!/bin/sh
set -eu
name=${1:?Supply a backup directory name}
case "$name" in ""|.*|*[!0-9A-Za-z-]*) echo 'Invalid backup name' >&2; exit 1;; esac
cd "/backup/$name"
sha256sum -c SHA256SUMS
test "$(psql -XAtc "select count(*) from pg_tables where schemaname = 'public'")" = 0 || { echo 'Recovery needs an empty database.' >&2; exit 1; }
test -z "$(ls -A /app-files)" || { echo 'Recovery needs an empty file volume.' >&2; exit 1; }
tar -tzf files.tar.gz >/dev/null
pg_restore --exit-on-error --single-transaction --no-owner --no-acl -d "$PGDATABASE" database.dump
tar -C /app-files -xzpf files.tar.gz
echo 'Database and application files restored.'
