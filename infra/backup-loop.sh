#!/bin/sh
set -eu
while true; do
    if sh infra/backup.sh; then sleep 86400; else sleep 60; fi
done
