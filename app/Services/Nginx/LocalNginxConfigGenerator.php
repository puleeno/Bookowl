<?php

declare(strict_types=1);

namespace App\Services\Nginx;

/**
 * Local/development strategy: writes a self-contained nginx config into
 * storage/nginx/local (run with `nginx -c <file> -p <dir>`). TLS uses the
 * self-signed openssl strategy; traffic is proxied to RoadRunner.
 */
final class LocalNginxConfigGenerator extends AbstractNginxConfigGenerator
{
    public function getEnvironment(): string
    {
        return 'local';
    }

    public function getOutputDir(): string
    {
        return rtrim((string) ($this->nginxConfig()['local_output_dir'] ?? $this->projectRoot . '/storage/nginx/local'), '/');
    }

    public function generate(): array
    {
        $out = $this->getOutputDir();
        $sslDir = rtrim((string) ($this->sslConfig()['local']['cert_dir'] ?? $this->projectRoot . '/storage/ssl/local'), '/');
        $cert = $sslDir . '/self.crt';
        $key = $sslDir . '/self.key';

        if ($this->ensureSsl) {
            $adapter = $this->ssl->adapter('localhost');
            $adapter->ensureCertificate();
            $cert = $adapter->getCertificatePath();
            $key = $adapter->getPrivateKeyPath();
        }

        foreach (['logs', 'tmp', 'snippets'] as $sub) {
            $dir = $out . '/' . $sub;
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new \RuntimeException("Cannot create directory: {$dir}");
            }
        }

        $domains = $this->configuredDomains();

        // Local dev uses *.localhost aliases (last label replaced with
        // "localhost"): sachcugiare.vn -> sachcugiare.localhost.
        $localHosts = [];
        foreach (array_keys($domains) as $domain) {
            $alias = $this->localAlias($domain);
            if ($alias !== null) {
                $localHosts[$alias] = $domains[$domain];
            }
        }

        $serverNames = array_unique(array_merge(
            ['localhost', '127.0.0.1'],
            array_keys($localHosts),
            $this->localSslDomains(),
        ));

        $tenantLines = ['    localhost "";'];
        foreach ($localHosts as $domain => $siteId) {
            $prefix = $this->tenantPrefixForSite($siteId);
            $tenantLines[] = sprintf('    %s %s;', $domain, $prefix === '' ? '""' : $prefix);
        }
        $tenantLines[] = '    "~^(?<bp_site>[a-z0-9-]+)\\.bookowl\\.localhost$" "/bookpress/$bp_site";';

        $snippet = $this->renderTemplateFile(
            $this->projectRoot . '/deploy/nginx/local/proxy-snippet.conf.template',
            ['UPSTREAM' => (string) ($this->nginxConfig()['upstream'] ?? '127.0.0.1:8080')]
        );
        $snippetPath = $out . '/snippets/bookowl-proxy.conf';
        $this->writeFile($snippetPath, $snippet);

        $httpPort = (int) ($this->nginxConfig()['local_http_port'] ?? 80);
        $httpsPort = (int) ($this->nginxConfig()['local_https_port'] ?? 443);
        $httpsPortSuffix = $httpsPort === 443 ? '' : ':' . $httpsPort;

        // Privileged ports (<1024) need a root master process. Workers drop to
        // the invoking (non-root) user so logs/tmp files stay writable.
        $userDirective = '';
        if ($httpPort < 1024 || $httpsPort < 1024) {
            $userName = getenv('SUDO_USER') ?: (function_exists('posix_getpwuid') ? (string) (posix_getpwuid(posix_geteuid())['name'] ?? '') : '');
            $groupId = function_exists('posix_getegid') ? posix_getegid() : null;
            $groupName = ($groupId !== null && function_exists('posix_getgrgid')) ? (string) (posix_getgrgid($groupId)['name'] ?? '') : '';
            if ($userName !== '' && $userName !== 'root') {
                $userDirective = 'user ' . $userName . ($groupName !== '' ? ' ' . $groupName : '') . ';';
            }
        }

        $vars = [
            'PID' => $out . '/nginx.pid',
            'USER_DIRECTIVE' => $userDirective,
            'ERROR_LOG' => $out . '/logs/error.log',
            'ACCESS_LOG' => $out . '/logs/access.log',
            'TMP_DIR' => $out . '/tmp',
            'MIME_TYPES' => $this->mimeTypesPath(),
            'HTTP_PORT' => (string) $httpPort,
            'HTTPS_PORT' => (string) $httpsPort,
            'HTTPS_PORT_SUFFIX' => $httpsPortSuffix,
            'SSL_CERT' => $cert,
            'SSL_KEY' => $key,
            'SERVER_NAMES' => implode(' ', $serverNames),
            'TENANT_MAP' => implode("\n", $tenantLines),
            'SNIPPET' => $snippetPath,
            'UPSTREAM' => (string) ($this->nginxConfig()['upstream'] ?? '127.0.0.1:8080'),
        ];

        $main = $this->renderTemplateFile(
            $this->projectRoot . '/deploy/nginx/local/nginx.conf.template',
            $vars
        );
        $mainPath = $out . '/nginx.conf';
        $this->writeFile($mainPath, $main);

        return [$mainPath, $snippetPath];
    }

    /**
     * @return list<string>
     */
    private function localSslDomains(): array
    {
        $list = $this->sslConfig()['local']['domains'] ?? [];

        return array_values(array_filter(array_map('strval', (array) $list)));
    }

    private function localAlias(string $domain): ?string
    {
        $labels = explode('.', strtolower(trim($domain)));
        if (count($labels) < 2) {
            return null;
        }
        $labels[count($labels) - 1] = 'localhost';

        return implode('.', $labels);
    }
}
