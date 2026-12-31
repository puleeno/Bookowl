<?php

declare(strict_types=1);

namespace App\Services\Ssl;

/**
 * Local/development TLS strategy: self-signed certificate created with the
 * openssl CLI. The certificate includes SAN entries for all local domains so
 * browsers/curl accept it after a one-time trust (-k for quick checks).
 */
final class LocalOpensslAdapter implements SslAdapterInterface
{
    private string $cert;
    private string $key;

    /**
     * @param list<string> $domains Extra DNS SAN entries.
     */
    public function __construct(
        private string $dir,
        private array $domains = ['localhost'],
        private ?string $commonName = null,
        private int $days = 365,
        private int $keyBits = 2048,
    ) {
        $this->dir = rtrim($this->dir, '/');
        $this->cert = $this->dir . '/self.crt';
        $this->key = $this->dir . '/self.key';
        $this->commonName = $this->commonName ?: ($this->domains[0] ?? 'localhost');
        $this->days = max(1, $this->days);
        $this->keyBits = max(2048, $this->keyBits);
    }

    public function getDriverName(): string
    {
        return 'openssl';
    }

    public function getCertificatePath(): string
    {
        return $this->cert;
    }

    public function getPrivateKeyPath(): string
    {
        return $this->key;
    }

    public function ensureCertificate(): void
    {
        if ($this->hasValidCertificate()) {
            return;
        }

        if (!is_dir($this->dir) && !mkdir($this->dir, 0755, true) && !is_dir($this->dir)) {
            throw new \RuntimeException("Cannot create SSL directory: {$this->dir}");
        }

        $config = $this->writeOpensslConfig();
        $command = sprintf(
            'openssl req -x509 -nodes -days %d -newkey rsa:%d -keyout %s -out %s -config %s 2>&1',
            $this->days,
            $this->keyBits,
            escapeshellarg($this->key),
            escapeshellarg($this->cert),
            escapeshellarg($config)
        );

        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);
        @unlink($config);

        if ($exitCode !== 0 || !is_file($this->cert) || !is_file($this->key)) {
            throw new \RuntimeException(
                "Failed to generate self-signed certificate.\n" . implode("\n", $output)
            );
        }

        @chmod($this->key, 0600);
        @chmod($this->cert, 0644);
    }

    private function hasValidCertificate(): bool
    {
        if (!is_file($this->cert) || !is_file($this->key)) {
            return false;
        }

        // Regenerate when the certificate expires within 7 days.
        $output = [];
        $exitCode = 0;
        exec(
            sprintf('openssl x509 -checkend 604800 -noout -in %s 2>&1', escapeshellarg($this->cert)),
            $output,
            $exitCode
        );

        return $exitCode === 0;
    }

    /**
     * Build a temporary openssl config with SAN entries (works on OpenSSL and
     * LibreSSL without relying on -addext).
     */
    private function writeOpensslConfig(): string
    {
        $altNames = [];
        $index = 1;
        foreach ($this->domains as $domain) {
            $domain = trim($domain);
            if ($domain === '') {
                continue;
            }
            $altNames[] = "DNS.{$index} = {$domain}";
            $index++;
        }
        $altNames[] = 'IP.1 = 127.0.0.1';
        $altNames[] = 'IP.2 = ::1';

        $config = <<<CONF
[req]
default_bits = {$this->keyBits}
prompt = no
distinguished_name = dn
x509_extensions = v3_req

[dn]
CN = {$this->commonName}

[v3_req]
basicConstraints = CA:FALSE
keyUsage = digitalSignature, keyEncipherment
extendedKeyUsage = serverAuth
subjectAltName = @alt_names

[alt_names]
CONF;
        $config .= "\n" . implode("\n", $altNames) . "\n";

        $path = tempnam(sys_get_temp_dir(), 'bookowl-ssl-');
        if ($path === false || file_put_contents($path, $config) === false) {
            throw new \RuntimeException('Cannot write temporary openssl config.');
        }

        return $path;
    }
}
