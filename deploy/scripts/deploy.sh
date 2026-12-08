#!/bin/bash
# BookOwl Deployment Script
# Run as root: sudo ./deploy.sh

set -euo pipefail

# Configuration
DEPLOY_USER="bookowl"
DEPLOY_GROUP="bookowl"
DEPLOY_PATH="/var/www/bookowl.org"
REPO_URL="https://github.com/your-org/bookowl.org.git"
BRANCH="main"
PHP_VERSION="8.3"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

check_root() {
    if [[ $EUID -ne 0 ]]; then
        log_error "This script must be run as root"
        exit 1
    fi
}

create_user() {
    log_info "Creating deploy user: $DEPLOY_USER"
    if ! id "$DEPLOY_USER" &>/dev/null; then
        useradd -r -m -s /bin/bash -d /home/$DEPLOY_USER $DEPLOY_USER
        usermod -aG www-data $DEPLOY_USER
        log_info "User $DEPLOY_USER created"
    else
        log_info "User $DEPLOY_USER already exists"
    fi
}

install_dependencies() {
    log_info "Installing system dependencies..."

    apt-get update
    apt-get install -y \
        nginx \
        php${PHP_VERSION}-fpm \
        php${PHP_VERSION}-cli \
        php${PHP_VERSION}-common \
        php${PHP_VERSION}-mysql \
        php${PHP_VERSION}-pgsql \
        php${PHP_VERSION}-redis \
        php${PHP_VERSION}-mbstring \
        php${PHP_VERSION}-xml \
        php${PHP_VERSION}-curl \
        php${PHP_VERSION}-gd \
        php${PHP_VERSION}-zip \
        php${PHP_VERSION}-bcmath \
        php${PHP_VERSION}-intl \
        php${PHP_VERSION}-opcache \
        php${PHP_VERSION}-imagick \
        composer \
        nodejs \
        npm \
        certbot \
        python3-certbot-nginx \
        git \
        supervisor \
        jq

    log_info "System dependencies installed"
}

setup_directories() {
    log_info "Setting up directories..."

    mkdir -p $DEPLOY_PATH
    mkdir -p $DEPLOY_PATH/storage/{logs,framework/{cache,sessions,views},queues/images,processed/images,app/public}
    mkdir -p $DEPLOY_PATH/public/uploads
    mkdir -p /var/log/nginx
    mkdir -p /etc/nginx/sites-available
    mkdir -p /etc/nginx/sites-enabled
    mkdir -p /var/www/bookowl.org/config

    chown -R $DEPLOY_USER:$DEPLOY_GROUP $DEPLOY_PATH
    chmod -R 755 $DEPLOY_PATH
    chmod -R 775 $DEPLOY_PATH/storage
    chmod -R 775 $DEPLOY_PATH/public/uploads

    log_info "Directories created and permissions set"
}

deploy_code() {
    log_info "Deploying application code..."

    cd $DEPLOY_PATH

    if [[ -d .git ]]; then
        log_info "Repository exists, pulling latest changes..."
        sudo -u $DEPLOY_USER git fetch origin
        sudo -u $DEPLOY_USER git reset --hard origin/$BRANCH
    else
        log_info "Cloning repository..."
        sudo -u $DEPLOY_USER git clone -b $BRANCH $REPO_URL .
    fi

    log_info "Installing PHP dependencies..."
    sudo -u $DEPLOY_USER composer install --no-dev --optimize-autoloader --no-interaction

    if [[ -f package.json ]]; then
        log_info "Installing Node.js dependencies..."
        sudo -u $DEPLOY_USER npm ci --production
        log_info "Building assets..."
        sudo -u $DEPLOY_USER npm run build
    fi

    log_info "Code deployed successfully"
}

setup_environment() {
    log_info "Setting up environment..."

    if [[ ! -f $DEPLOY_PATH/.env ]]; then
        if [[ -f $DEPLOY_PATH/.env.example ]]; then
            cp $DEPLOY_PATH/.env.example $DEPLOY_PATH/.env
            log_warn "Created .env from .env.example - please configure it!"
        else
            log_error ".env.example not found"
            exit 1
        fi
    fi

    chown $DEPLOY_USER:$DEPLOY_GROUP $DEPLOY_PATH/.env
    chmod 640 $DEPLOY_PATH/.env

    log_info "Environment configured"
}

setup_nginx() {
    log_info "Setting up nginx..."

    cp /var/www/bookowl.org/deploy/nginx/nginx.conf.template /etc/nginx/nginx.conf
    cp /var/www/bookowl.org/deploy/nginx/ssl-params.conf /etc/nginx/ssl-params.conf

    if [[ -f /var/www/bookowl.org/config/domains.json ]]; then
        log_info "Generating virtual host configs..."
        /var/www/bookowl.org/deploy/daemons/root/bookowl-root-daemon.php --generate-configs-only
    fi

    nginx -t
    systemctl reload nginx

    log_info "Nginx configured"
}

setup_ssl() {
    log_info "Setting up SSL certificates..."

    if [[ -f /var/www/bookowl.org/config/domains.json ]]; then
        domains=$(jq -r '.domains[].domain' /var/www/bookowl.org/config/domains.json)
        for domain in $domains; do
            if ! certbot certificates | grep -q "$domain"; then
                log_info "Requesting certificate for $domain..."
                certbot --nginx -d "$domain" -d "www.$domain" --non-interactive --agree-tos --email admin@bookowl.org || log_warn "Failed to obtain certificate for $domain"
            else
                log_info "Certificate for $domain already exists"
            fi
        done
    fi

    log_info "SSL setup completed"
}

setup_systemd() {
    log_info "Setting up systemd services..."

    cp /var/www/bookowl.org/deploy/systemd/bookowl-root.service /etc/systemd/system/
    cp /var/www/bookowl.org/deploy/systemd/bookowl-user.service /etc/systemd/system/

    systemctl daemon-reload
    systemctl enable bookowl-root
    systemctl enable bookowl-user

    log_info "Systemd services configured"
}

run_migrations() {
    log_info "Running database migrations..."

    cd $DEPLOY_PATH
    sudo -u $DEPLOY_USER php artisan migrate --force

    log_info "Migrations completed"
}

clear_caches() {
    log_info "Clearing caches..."

    cd $DEPLOY_PATH
    sudo -u $DEPLOY_USER php artisan config:clear
    sudo -u $DEPLOY_USER php artisan route:clear
    sudo -u $DEPLOY_USER php artisan view:clear
    sudo -u $DEPLOY_USER php artisan cache:clear

    sudo -u $DEPLOY_USER php artisan config:cache
    sudo -u $DEPLOY_USER php artisan route:cache
    sudo -u $DEPLOY_USER php artisan view:cache

    log_info "Caches cleared and optimized"
}

start_services() {
    log_info "Starting services..."

    systemctl restart bookowl-root
    systemctl restart bookowl-user
    systemctl restart php${PHP_VERSION}-fpm
    systemctl restart nginx

    sleep 3

    if systemctl is-active --quiet bookowl-root; then
        log_info "bookowl-root service: RUNNING"
    else
        log_error "bookowl-root service: FAILED"
        systemctl status bookowl-root
    fi

    if systemctl is-active --quiet bookowl-user; then
        log_info "bookowl-user service: RUNNING"
    else
        log_error "bookowl-user service: FAILED"
        systemctl status bookowl-user
    fi

    log_info "Services started"
}

main() {
    log_info "Starting BookOwl deployment..."

    check_root
    create_user
    install_dependencies
    setup_directories
    deploy_code
    setup_environment
    setup_nginx
    # setup_ssl  # Now handled automatically by bookowl-root daemon
    setup_systemd
    run_migrations
    clear_caches
    start_services

    log_info "Deployment completed successfully!"
    log_info "Services:"
    log_info "  - bookowl-root (nginx, vhosts, bookpress reload, SSL certs)"
    log_info "  - bookowl-user (blogger uploads, watermark removal)"
    log_info ""
    log_info "SSL certificates are managed automatically by bookowl-root daemon"
    log_info "Check status: systemctl status bookowl-root bookowl-user"
    log_info "View logs: journalctl -u bookowl-root -u bookowl-user -f"
}

main "$@"