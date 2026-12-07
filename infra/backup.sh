#!/bin/sh
set -eu
umask 077
stage=$(mktemp -d /backup/.partial.XXXXXXXX)
trap 'rm -rf "$stage"' EXIT
pg_dump --format=custom --file="$stage/database.dump"
tar -C /app-files -czf "$stage/files.tar.gz" .
(cd "$stage" && sha256sum database.dump files.tar.gz > SHA256SUMS)
name="$(date -u +%Y%m%dT%H%M%SZ)-${stage##*.}"
mv "$stage" "/backup/$name"
echo "Created backup $name"
