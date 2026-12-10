#!/bin/bash
# BookOwl Health Check Script

set -euo pipefail

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

log_info() { echo -e "${GREEN}[OK]${NC} $1"; }
log_warn() { echo -e "${YELLOW}[WARN]${NC} $1"; }
log_error() { echo -e "${RED}[FAIL]${NC} $1"; }

check_service() {
    local service=$1
    if systemctl is-active --quiet "$service"; then
        log_info "$service is running"
        return 0
    else
        log_error "$service is NOT running"
        return 1
    fi
}

check_port() {
    local port=$1
    local service=$2
    if ss -tlnp | grep -q ":$port "; then
        log_info "Port $port ($service) is listening"
        return 0
    else
        log_error "Port $port ($service) is NOT listening"
        return 1
    fi
}

check_disk() {
    local path=$1
    local threshold=${2:-90}
    local usage=$(df "$path" | awk 'NR==2 {print $5}' | sed 's/%//')
    if [[ $usage -lt $threshold ]]; then
        log_info "Disk usage for $path: ${usage}%"
        return 0
    else
        log_warn "Disk usage for $path: ${usage}% (threshold: ${threshold}%)"
        return 1
    fi
}

check_memory() {
    local threshold=${1:-90}
    local usage=$(free | awk 'NR==2 {printf "%.0f", $3/$2 * 100}')
    if [[ $usage -lt $threshold ]]; then
        log_info "Memory usage: ${usage}%"
        return 0
    else
        log_warn "Memory usage: ${usage}% (threshold: ${threshold}%)"
        return 1
    fi
}

check_nginx_config() {
    if nginx -t &>/dev/null; then
        log_info "Nginx configuration is valid"
        return 0
    else
        log_error "Nginx configuration is INVALID"
        return 1
    fi
}

check_certificates() {
    # Only bookowl.org (and www) use a real Let's Encrypt certificate; every
    # other host terminates TLS at Cloudflare and uses the self-signed origin
    # fallback, so it is expected to be absent from certbot.
    if ! certbot certificates 2>/dev/null | grep -q "Certificate Name: bookowl.org"; then
        log_error "Let's Encrypt certificate for bookowl.org NOT found"
        return 1
    fi

    local expiry
    expiry=$(certbot certificates 2>/dev/null | grep "Expiry Date" | head -1 | sed 's/.*Expiry Date: //')
    local expiry_epoch now_epoch days_left
    expiry_epoch=$(date -d "$expiry" +%s 2>/dev/null || true)
    now_epoch=$(date +%s)
    if [[ -n ${expiry_epoch:-} ]]; then
        days_left=$(( (expiry_epoch - now_epoch) / 86400 ))
        if [[ $days_left -gt 30 ]]; then
            log_info "bookowl.org certificate valid (expires in ${days_left} days)"
        elif [[ $days_left -gt 0 ]]; then
            log_warn "bookowl.org certificate expires in ${days_left} days (renewal needed soon)"
        else
            log_error "bookowl.org certificate has EXPIRED"
            return 1
        fi
    else
        log_warn "Could not parse certificate expiry"
    fi

    if certbot renew --dry-run >/dev/null 2>&1; then
        log_info "certbot renewal dry-run succeeded"
    else
        log_warn "certbot renewal dry-run failed (check certbot logs)"
        return 1
    fi
    return 0
}

check_agents_auth() {
    local login_code api_code
    login_code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: admin.bookowl.org' http://127.0.0.1/ 2>/dev/null || true)
    api_code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: admin.bookowl.org' http://127.0.0.1/api/overview 2>/dev/null || true)
    if [ "$login_code" = "200" ] && [ "$api_code" = "401" ]; then
        log_info "agents panel login reachable (200) and API guarded (401)"
        return 0
    fi
    log_warn "agents auth check failed (login=$login_code api=$api_code)"
    return 1
}

main() {
    echo "=== BookOwl Health Check ==="
    echo "Timestamp: $(date)"
    echo ""

    local failed=0

    echo "--- Services ---"
    check_service bookowl-roadrunner || failed=1
    check_service bookowl-queue || failed=1
    check_service bookowl-book-tokens || failed=1
    check_service bookowl-agents-panel || failed=1
    check_service bookowl-agents-service || failed=1
    check_service nginx || failed=1
    check_service postgresql || failed=1

    echo ""
    echo "--- Ports ---"
    check_port 80 "HTTP" || failed=1
    check_port 443 "HTTPS" || failed=1
    check_port 8080 "RoadRunner" || failed=1
    check_port 8081 "Agents write API (loopback)" || failed=1
    check_port 8888 "Agents panel (loopback)" || failed=1

    echo ""
    echo "--- Agents auth ---"
    check_agents_auth || failed=1

    echo ""
    echo "--- Configuration ---"
    check_nginx_config || failed=1

    echo ""
    echo "--- SSL Certificates ---"
    check_certificates || failed=1

    echo ""
    echo "--- Resources ---"
    check_disk /home/bookowl/bookowl.org || failed=1
    check_disk /var/log/nginx || failed=1
    check_memory || failed=1

    echo ""
    echo "--- Summary ---"
    if [[ $failed -eq 0 ]]; then
        log_info "All checks passed!"
        exit 0
    else
        log_error "Some checks failed!"
        exit 1
    fi
}

main "$@"