#!/bin/bash
# BookOwl Update Script
# Run as root: sudo ./update.sh

set -euo pipefail

DEPLOY_USER="bookowl"
DEPLOY_PATH="/var/www/bookowl.org"
PHP_VERSION="8.3"

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

log_info() { echo -e "${GREEN}[INFO]${NC} $1"; }
log_warn() { echo -e "${YELLOW}[WARN]${NC} $1"; }
log_error() { echo -e "${RED}[ERROR]${NC} $1"; }

main() {
    log_info "Starting BookOwl update..."

    cd $DEPLOY_PATH

    log_info "Pulling latest code..."
    sudo -u $DEPLOY_USER git fetch origin
    sudo -u $DEPLOY_USER git reset --hard origin/main

    log_info "Updating PHP dependencies..."
    sudo -u $DEPLOY_USER composer install --no-dev --optimize-autoloader --no-interaction

    if [[ -f package.json ]]; then
        log_info "Updating Node.js dependencies..."
        sudo -u $DEPLOY_USER npm ci --production
        log_info "Rebuilding assets..."
        sudo -u $DEPLOY_USER npm run build
    fi

    log_info "Running migrations..."
    sudo -u $DEPLOY_USER php artisan migrate --force

    log_info "Clearing and rebuilding caches..."
    sudo -u $DEPLOY_USER php artisan config:clear
    sudo -u $DEPLOY_USER php artisan route:clear
    sudo -u $DEPLOY_USER php artisan view:clear
    sudo -u $DEPLOY_USER php artisan cache:clear
    sudo -u $DEPLOY_USER php artisan config:cache
    sudo -u $DEPLOY_USER php artisan route:cache
    sudo -u $DEPLOY_USER php artisan view:cache

    log_info "Regenerating nginx configs..."
    if [[ -f config/domains.json ]]; then
        /var/www/bookowl.org/deploy/daemons/root/bookowl-root-daemon.php --generate-configs-only
        nginx -t && systemctl reload nginx
    fi

    log_info "Restarting services..."
    systemctl restart bookowl-root
    systemctl restart bookowl-user
    systemctl restart php${PHP_VERSION}-fpm

    sleep 2

    if systemctl is-active --quiet bookowl-root && systemctl is-active --quiet bookowl-user; then
        log_info "Update completed successfully!"
    else
        log_error "Some services failed to start"
        systemctl status bookowl-root bookowl-user
        exit 1
    fi
}

main "$@"