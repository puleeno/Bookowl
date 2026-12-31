#!/usr/bin/env bash
# Local development setup: self-signed TLS (openssl) + nginx proxy to RoadRunner.
# Usage: ./deploy/scripts/setup-local.sh [--skip-ssl]
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT"

green() { printf '\033[0;32m[OK]\033[0m %s\n' "$1"; }
red() { printf '\033[0;31m[FAIL]\033[0m %s\n' "$1"; }
info() { printf '\033[0;36m[INFO]\033[0m %s\n' "$1"; }

for bin in php nginx openssl; do
    if ! command -v "$bin" >/dev/null 2>&1; then
        red "$bin not found in PATH"
        exit 1
    fi
done

info "Generating nginx config + self-signed certificate..."
php witals web:setup --env=local "$@"

PREFIX="$ROOT/storage/nginx/local"
CONF="$PREFIX/nginx.conf"
PID_FILE="$PREFIX/nginx.pid"
HTTP_PORT="${NGINX_HTTP_PORT:-80}"
HTTPS_PORT="${NGINX_HTTPS_PORT:-443}"

# Ports below 1024 need root to bind. The generated config drops workers to
# the invoking user so logs and temp files stay writable.
SUDO=""
if [ "$HTTP_PORT" -lt 1024 ] || [ "$HTTPS_PORT" -lt 1024 ]; then
    SUDO="sudo"
fi

info "Testing nginx config..."
$SUDO nginx -t -c "$CONF" -p "$PREFIX"

if [ -f "$PID_FILE" ] && kill -0 "$(cat "$PID_FILE")" 2>/dev/null; then
    $SUDO nginx -s reload -c "$CONF" -p "$PREFIX"
    green "nginx reloaded"
else
    $SUDO nginx -c "$CONF" -p "$PREFIX"
    green "nginx started"
fi

if curl -s -o /dev/null -m 2 http://127.0.0.1:8080/; then
    green "RoadRunner is listening on 127.0.0.1:8080"
else
    info "RoadRunner is not running on 127.0.0.1:8080. Start it with: cd $ROOT && rr serve"
fi

PORT_SUFFIX=""
if [ "$HTTPS_PORT" -ne 443 ]; then PORT_SUFFIX=":${HTTPS_PORT}"; fi

echo ""
green "Local endpoints:"
echo "  HTTPS: https://localhost${PORT_SUFFIX}/           (self-signed; use curl -k)"
echo "  HTTPS: https://ocu.bookowl.org${PORT_SUFFIX}/     (curl -k --resolve ocu.bookowl.org:${HTTPS_PORT}:127.0.0.1)"
echo "  HTTP -> HTTPS redirect on :${HTTP_PORT}"
