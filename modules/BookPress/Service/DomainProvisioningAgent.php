<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use Symfony\Component\Process\Process;

/**
 * DomainProvisioningAgent — agent-driven server configuration for
 * BookPress custom domains.
 *
 * When a sub-site owner saves a custom domain through the dashboard,
 * this agent automatically:
 *
 *   1. Writes the domain → site_id mapping into config/domains.json
 *      (the source of truth read by StorefrontUrl and the nginx upstream map).
 *   2. Generates an nginx vhost for the domain with BookPress tenant
 *      routing (/bookpress/{site_id}) and ACME challenge support.
 *   3. Obtains a Let's Encrypt certificate via certbot (webroot).
 *   4. Reloads nginx.
 *
 * On domain removal, it reverses: removes from domains.json, deletes
 * the vhost, and reloads nginx.
 *
 * All shell operations are best-effort: a failure here never breaks the
 * settings save (the domain is still stored in the DB), but the site
 * won't be reachable on the custom domain until server config is fixed.
 */
final class DomainProvisioningAgent
{
    private const DOMAINS_FILE = '/config/domains.json';
    private const NGINX_CONF_D = '/etc/nginx/conf.d';
    private const NGINX_VHOST_PREFIX = '20-bookowl-tls-';
    private const CERTBOT_WEBROOT = '/var/www/certbot/webroot';
    private const CERT_LIVE_DIR = '/etc/letsencrypt/live';

    public function __construct(
        private string $appRoot,
        private string $nginxConfD = self::NGINX_CONF_D,
        private string $certbotWebroot = self::CERTBOT_WEBROOT,
    ) {}

    /**
     * Provision a custom domain for a sub-site: write domains.json,
     * generate nginx vhost, issue SSL, reload nginx.
     *
     * @param array<string, mixed> $subsite
     */
    public function provision(array $subsite, string $domain, bool $sslActive, string $email = ''): void
    {
        $siteId = StorefrontUrl::siteIdOf($subsite);

        // 1. Write domains.json (source of truth for StorefrontUrl + nginx map).
        $this->writeDomainsJson($domain, $siteId, $sslActive ? 'active' : 'pending', $email);

        // 2. Generate nginx vhost for the domain.
        $vhostContent = $this->generateVhost($domain, $siteId, $sslActive);
        $vhostPath = $this->nginxConfD . '/' . self::NGINX_VHOST_PREFIX . $domain . '.conf';
        @file_put_contents($vhostPath, $vhostContent);

        // 3. Obtain SSL certificate if SSL is active.
        if ($sslActive) {
            $this->issueSslCertificate($domain, $email);
        }

        // 4. Test + reload nginx.
        $this->testAndReloadNginx();
    }

    /**
     * Deprovision a custom domain: remove from domains.json, delete vhost,
     * reload nginx.
     *
     * @param array<string, mixed> $subsite
     */
    public function deprovision(array $subsite, string $domain): void
    {
        $this->removeFromDomainsJson($domain);

        $vhostPath = $this->nginxConfD . '/' . self::NGINX_VHOST_PREFIX . $domain . '.conf';
        if (is_file($vhostPath)) {
            @unlink($vhostPath);
        }

        $this->testAndReloadNginx();
    }

    private function readDomainsJson(): array
    {
        $path = $this->appRoot . self::DOMAINS_FILE;
        if (!is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded) || !isset($decoded['domains']) || !is_array($decoded['domains'])) {
            return [];
        }

        return $decoded['domains'];
    }

    private function writeDomainsJson(string $domain, string $siteId, string $sslStatus, string $email): void
    {
        $path = $this->appRoot . self::DOMAINS_FILE;
        $domains = $this->readDomainsJson();

        // Remove any existing entry for this domain (replace in place).
        $domains = array_values(array_filter($domains, function ($entry) use ($domain) {
            if (!is_array($entry)) {
                return false;
            }
            return strtolower((string) ($entry['domain'] ?? '')) !== strtolower($domain);
        }));

        $domains[] = [
            'domain' => $domain,
            'site_id' => $siteId,
            'root_path' => $this->appRoot . '/public',
            'php_version' => '8.3',
            'ssl_enabled' => $sslStatus === 'active',
            'include_www' => true,
            'ssl_email' => $email,
            'created_at' => date('c'),
            'provisioned_by' => 'domain_provisioning_agent',
        ];

        $json = json_encode(['domains' => $domains], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($path, $json);
        }
    }

    private function removeFromDomainsJson(string $domain): void
    {
        $path = $this->appRoot . self::DOMAINS_FILE;
        if (!is_file($path)) {
            return;
        }

        $domains = $this->readDomainsJson();
        $domains = array_values(array_filter($domains, function ($entry) use ($domain) {
            if (!is_array($entry)) {
                return false;
            }
            return strtolower((string) ($entry['domain'] ?? '')) !== strtolower($domain);
        }));

        $json = json_encode(['domains' => $domains], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            @file_put_contents($path, $json);
        }
    }

    /**
     * Generate nginx vhost content for a BookPress custom domain.
     *
     * The vhost routes all requests to the app with the BookPress tenant
     * prefix (/bookpress/{site_id}), and includes the ACME challenge
     * location for certbot HTTP-01 validation.
     */
    private function generateVhost(string $domain, string $siteId, bool $sslActive): string
    {
        $www = "www.{$domain}";
        $names = "{$domain} {$www}";
        $prefix = ($siteId !== '' && $siteId !== 'main') ? "/bookpress/{$siteId}" : '';
        $certPath = self::CERT_LIVE_DIR . '/' . $domain . '/fullchain.pem';
        $keyPath = self::CERT_LIVE_DIR . '/' . $domain . '/privkey.pem';

        $sslBlock = $sslActive && is_file($certPath) && is_file($keyPath)
            ? <<<SSL
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name {$names};

    ssl_certificate {$certPath};
    ssl_certificate_key {$keyPath};
    include /etc/nginx/snippets/bookowl-ssl.conf;

    client_max_body_size 64m;
    include /etc/nginx/snippets/bookowl-proxy-headers.conf;
    include /etc/nginx/snippets/bookowl-acme.conf;
    include /etc/nginx/snippets/bookowl-app-passthrough.conf;

    location = / {{
        proxy_pass http://bookowl_app{$prefix};
    }}

    location / {{
        proxy_pass http://bookowl_app{$prefix}\$request_uri;
    }}
SSL
            : '';

        return <<<CONF
# Managed by Bookowl Agents: automatic vhost for {domain}.
# DO NOT EDIT MANUALLY — regenerated by DomainProvisioningAgent.
server {{
    listen 80;
    listen [::]:80;
    server_name {$names};

    include /etc/nginx/snippets/bookowl-acme.conf;

    location / {{
        return 301 https://\$host\$request_uri;
    }}
}}

{$sslBlock}
CONF;
    }

    private function issueSslCertificate(string $domain, string $email): void
    {
        if (!is_dir($this->certbotWebroot)) {
            return;
        }

        $certPath = self::CERT_LIVE_DIR . '/' . $domain . '/fullchain.pem';
        if (is_file($certPath)) {
            return; // Certificate already exists.
        }

        $args = [
            'certbot', 'certonly', '--webroot',
            '-w', $this->certbotWebroot,
            '-d', $domain,
            '-d', "www.{$domain}",
            '--cert-name', $domain,
            '--key-type', 'ecdsa',
            '--non-interactive',
            '--agree-tos',
            '--email', $email ?: "admin@{$domain}",
        ];

        $process = new Process($args);
        $process->setTimeout(300);
        $process->run();

        // Non-fatal: certbot may fail if DNS isn't propagated yet. The
        // site still works on the default subdomain; SSL can be retried
        // via the panel TLS API or the next daemon run.
    }

    private function testAndReloadNginx(): void
    {
        $test = new Process(['nginx', '-t']);
        $test->run();

        if (!$test->isSuccessful()) {
            return; // Don't reload a broken config.
        }

        $reload = new Process(['systemctl', 'reload', 'nginx']);
        $reload->run();

        // Non-fatal: reload may fail if systemd isn't available in this
        // environment (e.g. local dev). The config file is already written.
    }
}
