<?php

declare(strict_types=1);

namespace App\Services\Nginx;

use App\Services\Ssl\SslManager;

/**
 * Shared template-method base for nginx config generators: simple {{VAR}}
 * substitution, atomic writes with .bak backups, and domain lookup.
 */
abstract class AbstractNginxConfigGenerator implements NginxConfigGeneratorInterface
{
    public function __construct(
        protected SslManager $ssl,
        protected array $config,
        protected string $projectRoot,
        protected bool $ensureSsl = true,
    ) {
        $this->projectRoot = rtrim($this->projectRoot, '/');
    }

    protected function nginxConfig(): array
    {
        return (array) ($this->config['nginx'] ?? []);
    }

    protected function sslConfig(): array
    {
        return (array) ($this->config ?? []);
    }

    protected function renderTemplateFile(string $templatePath, array $vars): string
    {
        if (!is_file($templatePath)) {
            throw new \RuntimeException("Nginx template not found: {$templatePath}");
        }

        $content = (string) file_get_contents($templatePath);

        foreach ($vars as $key => $value) {
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }

    protected function writeFile(string $path, string $content): void
    {
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("Cannot create directory: {$dir}");
        }

        if (is_file($path) && file_get_contents($path) === $content) {
            return;
        }

        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }

        $tmp = $path . '.tmp.' . getmypid();
        if (file_put_contents($tmp, $content) === false) {
            throw new \RuntimeException("Cannot write: {$tmp}");
        }
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("Cannot replace: {$path}");
        }
    }

    /**
     * Domains from config/domains.json: [domain => site_id].
     *
     * @return array<string,string>
     */
    protected function configuredDomains(): array
    {
        $path = $this->projectRoot . '/config/domains.json';
        if (!is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data) || !isset($data['domains']) || !is_array($data['domains'])) {
            return [];
        }

        $map = [];
        foreach ($data['domains'] as $entry) {
            if (!is_array($entry) || empty($entry['domain'])) {
                continue;
            }
            $domain = strtolower((string) $entry['domain']);
            $siteId = (string) ($entry['site_id'] ?? 'main');
            $map[$domain] = $siteId;
            if (!empty($entry['include_www']) && !str_starts_with($domain, 'www.')) {
                $map['www.' . $domain] = $siteId;
            }
        }

        return $map;
    }

    protected function tenantPrefixForSite(string $siteId): string
    {
        return ($siteId === '' || $siteId === 'main') ? '' : '/bookpress/' . $siteId;
    }

    protected function mimeTypesPath(): string
    {
        foreach ([
            '/opt/homebrew/etc/nginx/mime.types',
            '/usr/local/etc/nginx/mime.types',
            '/etc/nginx/mime.types',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '/etc/nginx/mime.types';
    }
}
