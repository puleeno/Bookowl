#!/usr/bin/env php
<?php

/**
 * BookOwl Root Daemon
 * Manages nginx, virtual hosts, bookpress reload, domain management
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class BookOwlRootDaemon
{
    private const NGINX_SITES_AVAILABLE = '/etc/nginx/sites-available';
    private const NGINX_SITES_ENABLED = '/etc/nginx/sites-enabled';
    private const BOOKPRESS_BASE_PATH = '/var/www/bookowl.org';
    private const LOG_FILE = '/var/log/bookowl-root.log';
    private const PID_FILE = '/run/bookowl-root.pid';

    private bool $running = true;
    private array $domains = [];
    private int $reloadInterval = 300;

    public function __construct()
    {
        $this->setupSignalHandlers();
        $this->loadDomains();
    }

    private function setupSignalHandlers(): void
    {
        pcntl_signal(SIGTERM, [$this, 'shutdown']);
        pcntl_signal(SIGINT, [$this, 'shutdown']);
        pcntl_signal(SIGHUP, [$this, 'reloadConfig']);
        pcntl_signal(SIGUSR1, [$this, 'reloadBookpress']);
    }

    public function shutdown(int $signal): void
    {
        $this->log("Received signal $signal, shutting down...");
        $this->running = false;
    }

    public function reloadConfig(int $signal): void
    {
        $this->log("Reloading configuration...");
        $this->loadDomains();
        $this->reconfigureNginx();
    }

    public function reloadBookpress(int $signal): void
    {
        $this->log("Reloading BookPress...");
        $this->reloadBookpressSites();
    }

    private function loadDomains(): void
    {
        $configFile = self::BOOKPRESS_BASE_PATH . '/config/domains.json';
        if (file_exists($configFile)) {
            $this->domains = json_decode(file_get_contents($configFile), true) ?: [];
            $this->log("Loaded " . count($this->domains) . " domains");
        }
    }

    public function run(): void
    {
        $this->writePidFile();
        $this->log("BookOwl Root Daemon started (PID: " . getmypid() . ")");

        $this->ensureNginxInstalled();
        $this->reconfigureNginx();
        $this->obtainSslCertificates();
        $this->reloadBookpressSites();

        $lastReload = time();
        $lastCertRenewal = time();
        $certRenewalInterval = 86400; // 24 hours

        while ($this->running) {
            pcntl_signal_dispatch();

            if (time() - $lastReload >= $this->reloadInterval) {
                $this->checkDomainChanges();
                $lastReload = time();
            }

            // Check for certificate renewal daily
            if (time() - $lastCertRenewal >= $certRenewalInterval) {
                $this->renewSslCertificates();
                $lastCertRenewal = time();
            }

            sleep(10);
        }

        $this->cleanup();
        $this->log("BookOwl Root Daemon stopped");
    }

    private function ensureNginxInstalled(): void
    {
        $this->log("Checking nginx installation...");
        $process = new Process(['which', 'nginx']);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->log("Installing nginx...");
            $installProcess = new Process(['apt-get', 'update', '&&', 'apt-get', 'install', '-y', 'nginx']);
            $installProcess->setTimeout(300);
            $installProcess->run();

            if (!$installProcess->isSuccessful()) {
                throw new RuntimeException("Failed to install nginx: " . $installProcess->getErrorOutput());
            }
            $this->log("Nginx installed successfully");
        } else {
            $this->log("Nginx already installed");
        }

        $process = new Process(['systemctl', 'enable', 'nginx']);
        $process->run();

        $process = new Process(['systemctl', 'start', 'nginx']);
        $process->run();
    }

    private function ensureCertbotInstalled(): void
    {
        $this->log("Checking certbot installation...");
        $process = new Process(['which', 'certbot']);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->log("Installing certbot...");
            $installProcess = new Process(['apt-get', 'update', '&&', 'apt-get', 'install', '-y', 'certbot', 'python3-certbot-nginx']);
            $installProcess->setTimeout(300);
            $installProcess->run();

            if (!$installProcess->isSuccessful()) {
                throw new RuntimeException("Failed to install certbot: " . $installProcess->getErrorOutput());
            }
            $this->log("Certbot installed successfully");
        } else {
            $this->log("Certbot already installed");
        }
    }

    private function obtainSslCertificates(): void
    {
        $this->log("Checking SSL certificates...");

        foreach ($this->domains as $domain) {
            $domainName = $domain['domain'] ?? '';
            $sslEnabled = $domain['ssl_enabled'] ?? true;

            if (empty($domainName) || !$sslEnabled) {
                continue;
            }

            $this->ensureCertbotInstalled();

            // Check if certificate already exists
            $certPath = "/etc/letsencrypt/live/{$domainName}/fullchain.pem";
            if (file_exists($certPath)) {
                $this->log("Certificate for {$domainName} already exists");
                continue;
            }

            $this->log("Obtaining SSL certificate for {$domainName}...");

            $email = $domain['ssl_email'] ?? 'admin@' . $domainName;
            $domains = [$domainName];
            if (($domain['include_www'] ?? true)) {
                $domains[] = "www.{$domainName}";
            }

            $domainArgs = [];
            foreach ($domains as $d) {
                $domainArgs[] = '-d';
                $domainArgs[] = $d;
            }

            $process = new Process(array_merge([
                'certbot', 'certonly', '--nginx',
                '--non-interactive',
                '--agree-tos',
                '--email', $email,
                '--redirect',
                '--hsts',
                '--staple-ocsp',
                '--must-staple'
            ], $domainArgs));

            $process->setTimeout(300);
            $process->run();

            if (!$process->isSuccessful()) {
                $this->log("Failed to obtain certificate for {$domainName}: " . $process->getErrorOutput(), 'error');
            } else {
                $this->log("SSL certificate obtained for {$domainName}");
            }
        }

        $this->reloadNginx();
    }

    private function renewSslCertificates(): void
    {
        $this->log("Renewing SSL certificates...");

        $process = new Process(['certbot', 'renew', '--nginx', '--quiet', '--deploy-hook', 'systemctl reload nginx']);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->log("Certificate renewal failed: " . $process->getErrorOutput(), 'error');
        } else {
            $output = $process->getOutput();
            if (strpos($output, 'renewed') !== false || strpos($output, 'successfully') !== false) {
                $this->log("Certificates renewed: " . trim($output));
                $this->reloadNginx();
            } else {
                $this->log("No certificates needed renewal");
            }
        }
    }

    private function reconfigureNginx(): void
    {
        $this->log("Reconfiguring nginx virtual hosts...");

        foreach ($this->domains as $domain) {
            $this->createVhostConfig($domain);
        }

        $this->testNginxConfig();
        $this->reloadNginx();
    }

    private function createVhostConfig(array $domain): void
    {
        $domainName = $domain['domain'] ?? '';
        $siteId = $domain['site_id'] ?? '';
        $rootPath = $domain['root_path'] ?? self::BOOKPRESS_BASE_PATH . '/public';
        $phpVersion = $domain['php_version'] ?? '8.3';

        if (empty($domainName) || empty($siteId)) {
            $this->log("Skipping invalid domain config: " . json_encode($domain));
            return;
        }

        $config = $this->generateVhostConfig($domainName, $siteId, $rootPath, $phpVersion);
        $configPath = self::NGINX_SITES_AVAILABLE . "/bookowl-{$siteId}.conf";

        file_put_contents($configPath, $config);
        $this->log("Created vhost config: $configPath");

        $enabledPath = self::NGINX_SITES_ENABLED . "/bookowl-{$siteId}.conf";
        if (!file_exists($enabledPath)) {
            symlink($configPath, $enabledPath);
            $this->log("Enabled vhost: $enabledPath");
        }
    }

    private function generateVhostConfig(string $domain, string $siteId, string $rootPath, string $phpVersion): string
    {
        return <<<CONFIG
# BookOwl Auto-generated vhost for {$domain} (site: {$siteId})
# DO NOT EDIT MANUALLY - Managed by bookowl-root-daemon

server {
    listen 80;
    listen [::]:80;
    server_name {$domain} www.{$domain};

    root {$rootPath};
    index index.php index.html index.htm;

    access_log /var/log/nginx/bookowl-{$siteId}-access.log;
    error_log /var/log/nginx/bookowl-{$siteId}-error.log;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml text/javascript application/javascript application/xml+rss application/json;

    # ACME HTTP-01 challenge (Let's Encrypt verification)
    location ^~ /.well-known/acme-challenge/ {
        root {$rootPath};
        allow all;
        access_log off;
        try_files \$uri =404;
    }

    # BookPress specific
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    # PHP handling
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php{$phpVersion}-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_intercept_errors on;
        fastcgi_buffer_size 16k;
        fastcgi_buffers 4 16k;
        fastcgi_connect_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_read_timeout 300;
    }

    # Static assets caching
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Deny access to sensitive files
    location ~ /\.(htaccess|htpasswd|git|env) {
        deny all;
        access_log off;
        log_not_found off;
    }

    location ~ /storage/ {
        deny all;
        access_log off;
        log_not_found off;
    }

    # BookPress admin
    location /bookpress/ {
        try_files \$uri \$uri/ /bookpress/index.php?\$query_string;
    }

    # Health check
    location /health {
        access_log off;
        return 200 "healthy\n";
        add_header Content-Type text/plain;
    }
}

# HTTPS redirect (will be managed by certbot)
# server {
#     listen 443 ssl http2;
#     listen [::]:443 ssl http2;
#     server_name {$domain} www.{$domain};
#     # SSL certificates managed by certbot
# }
CONFIG;
    }

    private function testNginxConfig(): void
    {
        $process = new Process(['nginx', '-t']);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException("Nginx config test failed: " . $process->getErrorOutput());
        }
        $this->log("Nginx configuration test passed");
    }

    private function reloadNginx(): void
    {
        $process = new Process(['systemctl', 'reload', 'nginx']);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->log("Nginx reload failed: " . $process->getErrorOutput(), 'error');
        } else {
            $this->log("Nginx reloaded successfully");
        }
    }

    private function reloadBookpressSites(): void
    {
        $this->log("Reloading BookPress sites...");

        foreach ($this->domains as $domain) {
            $siteId = $domain['site_id'] ?? '';
            if (empty($siteId)) continue;

            $this->reloadBookpressSite($siteId);
        }
    }

    private function reloadBookpressSite(string $siteId): void
    {
        $bookpressPath = self::BOOKPRESS_BASE_PATH;
        $process = new Process([
            'php', 'artisan', 'bookpress:reload-site', $siteId
        ], $bookpressPath);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->log("BookPress reload failed for {$siteId}: " . $process->getErrorOutput(), 'error');
        } else {
            $this->log("BookPress reloaded for {$siteId}");
        }
    }

    private function checkDomainChanges(): void
    {
        $configFile = self::BOOKPRESS_BASE_PATH . '/config/domains.json';
        if (!file_exists($configFile)) return;

        $currentDomains = json_decode(file_get_contents($configFile), true) ?: [];
        $currentCount = count($currentDomains);
        $previousCount = count($this->domains);

        if ($currentCount !== $previousCount) {
            $this->log("Domain count changed: {$previousCount} -> {$currentCount}");
            $this->loadDomains();
            $this->reconfigureNginx();
        }
    }

    private function writePidFile(): void
    {
        file_put_contents(self::PID_FILE, (string)getmypid());
    }

    private function cleanup(): void
    {
        if (file_exists(self::PID_FILE)) {
            unlink(self::PID_FILE);
        }
    }

    private function log(string $message, string $level = 'info'): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $line = "[{$timestamp}] [{$level}] {$message}\n";

        file_put_contents(self::LOG_FILE, $line, FILE_APPEND | LOCK_EX);
        error_log($line);
    }
}

// Entry point
$daemon = new BookOwlRootDaemon();
$daemon->run();