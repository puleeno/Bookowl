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

check_php_fpm() {
    local version=$1
    if systemctl is-active --quiet "php${version}-fpm"; then
        log_info "PHP${version}-FPM is running"
        return 0
    else
        log_error "PHP${version}-FPM is NOT running"
        return 1
    fi
}

check_certificates() {
    local config="/var/www/bookowl.org/config/domains.json"
    if [[ ! -f $config ]]; then
        log_warn "Domains config not found"
        return 1
    fi

    local domains=$(jq -r '.domains[].domain' "$config")
    local all_ok=0

    for domain in $domains; do
        if certbot certificates | grep -q "$domain"; then
            local expiry=$(certbot certificates | grep -A 5 "$domain" | grep "Expiry Date" | head -1 | sed 's/.*Expiry Date: //')
            local expiry_epoch=$(date -d "$expiry" +%s 2>/dev/null || date -j -f "%b %d %H:%M:%S %Y %Z" "$expiry" +%s 2>/dev/null)
            local now_epoch=$(date +%s)
            local days_left=$(( (expiry_epoch - now_epoch) / 86400 ))

            if [[ $days_left -gt 30 ]]; then
                log_info "Certificate for $domain exists (expires in ${days_left} days)"
            elif [[ $days_left -gt 0 ]]; then
                log_warn "Certificate for $domain expires in ${days_left} days (renewal needed soon)"
            else
                log_error "Certificate for $domain has EXPIRED"
                all_ok=1
            fi

            # Test ACME challenge accessibility
            if curl -sf "http://$domain/.well-known/acme-challenge/test" >/dev/null 2>&1 || curl -sf "http://$domain/.well-known/acme-challenge/" | grep -q "404"; then
                log_info "ACME challenge endpoint accessible for $domain"
            else
                log_warn "ACME challenge endpoint may not be accessible for $domain"
            fi
        else
            log_error "Certificate for $domain NOT found"
            all_ok=1
        fi
    done

    return $all_ok
}

main() {
    echo "=== BookOwl Health Check ==="
    echo "Timestamp: $(date)"
    echo ""

    local failed=0

    echo "--- Services ---"
    check_service bookowl-root || failed=1
    check_service bookowl-user || failed=1
    check_service nginx || failed=1
    check_php_fpm 8.3 || failed=1

    echo ""
    echo "--- Ports ---"
    check_port 80 "HTTP" || failed=1
    check_port 443 "HTTPS" || failed=1
    check_port 9000 "PHP-FPM" || failed=1

    echo ""
    echo "--- Configuration ---"
    check_nginx_config || failed=1

    echo ""
    echo "--- SSL Certificates ---"
    check_certificates || failed=1

    echo ""
    echo "--- Resources ---"
    check_disk /var/www/bookowl.org || failed=1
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