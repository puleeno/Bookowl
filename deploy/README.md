# BookOwl Deployment

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    bookowl-root (root)                      │
│  • nginx installation & management                          │
│  • Virtual host configuration                               │
│  • BookPress site reload                                    │
│  • Domain management                                        │
│  • SSL certificate management (via certbot)                 │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                   bookowl-user (bookowl)                    │
│  • Blogger image uploads                                    │
│  • Watermark removal (visualgpt.io)                         │
│  • Image queue processing                                   │
└─────────────────────────────────────────────────────────────┘
```

## Quick Start

### 1. Initial Deployment (run as root)

```bash
sudo ./deploy/scripts/deploy.sh
```

### 2. Update Application

```bash
sudo ./deploy/scripts/update.sh
```

### 3. Health Check

```bash
./deploy/scripts/health-check.sh
```

## Service Management

```bash
# Check status
systemctl status bookowl-root bookowl-user

# View logs
journalctl -u bookowl-root -u bookowl-user -f

# Restart services
systemctl restart bookowl-root bookowl-user

# Enable auto-start
systemctl enable bookowl-root bookowl-user bookowl-cert-renewal.timer
```

## Configuration

### Domains (`/var/www/bookowl.org/config/domains.json`)

```json
{
  "domains": [
    {
      "domain": "bookowl.org",
      "site_id": "main",
      "root_path": "/var/www/bookowl.org/public",
      "php_version": "8.3",
      "ssl_enabled": true,
      "include_www": true,
      "ssl_email": "admin@bookowl.org"
    }
  ]
}
```

**SSL Options:**
- `ssl_enabled` (bool): Enable automatic SSL certificate management
- `include_www` (bool): Include www subdomain in certificate (default: true)
- `ssl_email` (string): Email for Let's Encrypt registration (default: admin@domain)

### Environment (`/var/www/bookowl.org/.env`)

Copy from `deploy/config/.env.production.example` and fill in:

- Database credentials
- Blogger API credentials
- VisualGPT API key
- Mail settings

## Image Processing Queue

### Add image to queue

```bash
php deploy/scripts/queue-image.php \
  -i /path/to/image.jpg \
  -p BLOGGER_POST_ID \
  -w  # optional: remove watermark
```

### Queue directory structure

```
/var/www/bookowl.org/storage/
├── queues/images/     # Pending jobs (JSON)
└── processed/images/  # Completed jobs (JSON)
```

## Nginx Configuration

Templates in `deploy/nginx/`:
- `nginx.conf.template` - Main nginx config
- `vhost.conf.template` - Per-site virtual host
- `ssl-params.conf` - SSL parameters

Generated configs in `/etc/nginx/sites-available/bookowl-{site_id}.conf`

## SSL Certificates

**Automatically managed by bookowl-root daemon:**

- **HTTP-01 Challenge**: nginx serves `/.well-known/acme-challenge/` from webroot
- **Auto-obtain**: On startup, daemon obtains certs for domains with `ssl_enabled: true`
- **Auto-renewal**: Daily check (configurable via `$certRenewalInterval`, default 24h)
- **Certbot integration**: Uses `certbot --nginx` with redirect, HSTS, OCSP stapling

**Domain config options** (`domains.json`):
```json
{
  "domain": "bookowl.org",
  "ssl_enabled": true,
  "include_www": true,
  "ssl_email": "admin@bookowl.org"
}
```

**Manual operations:**
```bash
# Force renewal check
systemctl reload bookowl-root  # Triggers SIGHUP -> reloadConfig -> renewSslCertificates()

# Or run certbot directly
certbot renew --nginx --deploy-hook "systemctl reload nginx"

# Check certificate status
certbot certificates
```

**Legacy timer** (still available but daemon handles renewal):
- `bookowl-cert-renewal.service` - Renewal oneshot
- `bookowl-cert-renewal.timer` - Daily timer

## Logs

- Application: `/var/log/bookowl-root.log`, `/var/log/bookowl-user.log`
- Nginx: `/var/log/nginx/bookowl-*-access.log`, `/var/log/nginx/bookowl-*-error.log`
- Systemd: `journalctl -u bookowl-root -u bookowl-user`

Log rotation configured in `deploy/config/logrotate.bookowl`

## Directory Structure

```
/var/www/bookowl.org/
├── public/              # Web root
├── storage/
│   ├── logs/
│   ├── framework/
│   ├── queues/images/
│   └── processed/images/
├── config/
│   └── domains.json
├── deploy/
│   ├── systemd/
│   ├── scripts/
│   ├── nginx/
│   └── daemons/
└── .env
```

## Troubleshooting

### Services won't start

```bash
# Check service status
systemctl status bookowl-root
systemctl status bookowl-user

# Check logs
journalctl -u bookowl-root -n 50
journalctl -u bookowl-user -n 50
```

### Nginx config errors

```bash
nginx -t
# Fix errors, then reload
systemctl reload nginx
```

### Certificate issues

```bash
certbot certificates
certbot renew --dry-run
```

### Queue not processing

```bash
# Check daemon logs
tail -f /var/log/bookowl-user.log

# Check queue directory
ls -la /var/www/bookowl.org/storage/queues/images/
```

## Security Notes

- Root daemon runs with minimal capabilities (CAP_NET_BIND_SERVICE, CAP_DAC_OVERRIDE)
- User daemon runs as unprivileged `bookowl` user
- Nginx runs as `www-data`
- PHP-FPM runs as `www-data` with separate pool per site
- All sensitive configs in `.env` with 640 permissions