#!/usr/bin/env bash
# Copy the live nginx configuration into the repo snapshot (deploy/nginx/live).
# Run as root: the files under /etc/nginx are only readable by root.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
SRC="/etc/nginx"
DST="$ROOT/deploy/nginx/live"

if [ "$(id -u)" -ne 0 ]; then
    echo "Run as root: sudo $0" >&2
    exit 1
fi

if [ ! -d "$SRC/conf.d" ]; then
    echo "nginx config not found at $SRC" >&2
    exit 1
fi

mkdir -p "$DST/conf.d" "$DST/snippets"

cp "$SRC/nginx.conf" "$DST/nginx.conf"
cp "$SRC"/conf.d/*.conf "$DST/conf.d/"
cp "$SRC"/snippets/bookowl-*.conf "$DST/snippets/"

echo "Synced nginx config to $DST"
git -C "$ROOT" status --short deploy/nginx/live || true
