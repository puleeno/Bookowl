<?php

declare(strict_types=1);

namespace App\Services\Nginx;

/**
 * Production strategy: verifies Let's Encrypt certificates for configured
 * domains, then installs the production nginx snapshot (deploy/nginx/live)
 * into the system nginx directory (/etc/nginx by default) with backups.
 */
final class ProductionNginxConfigGenerator extends AbstractNginxConfigGenerator
{
    public function getEnvironment(): string
    {
        return 'production';
    }

    public function getOutputDir(): string
    {
        return rtrim((string) ($this->nginxConfig()['prod_output_dir'] ?? '/etc/nginx'), '/');
    }

    public function generate(): array
    {
        $source = rtrim((string) ($this->nginxConfig()['prod_live_source'] ?? $this->projectRoot . '/deploy/nginx/live'), '/');
        if (!is_dir($source)) {
            throw new \RuntimeException("Production nginx snapshot not found: {$source}");
        }

        if ($this->ensureSsl) {
            foreach (array_keys($this->configuredDomains()) as $domain) {
                $adapter = $this->ssl->adapter($domain);
                $adapter->ensureCertificate();
            }
        }

        $target = $this->getOutputDir();
        $written = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $relative = ltrim(str_replace($source, '', $file->getPathname()), '/');
            $destination = $target . '/' . $relative;
            $this->writeFile($destination, (string) file_get_contents($file->getPathname()));
            $written[] = $destination;
        }

        sort($written);

        return $written;
    }
}
