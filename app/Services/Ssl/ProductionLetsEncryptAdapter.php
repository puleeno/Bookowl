<?php

declare(strict_types=1);

namespace App\Services\Ssl;

/**
 * Production TLS strategy: Let's Encrypt certificates managed by certbot
 * (webroot HTTP-01 authenticator).
 *
 * Certbot's systemd timer/renewal hook handles renewal. This adapter only
 * verifies that the certificate exists, and (when explicitly allowed) issues
 * it once via `certbot certonly --webroot`.
 */
final class ProductionLetsEncryptAdapter implements SslAdapterInterface
{
    private string $certDir;

    public function __construct(
        private string $domain,
        private string $liveDir = '/etc/letsencrypt/live',
        private string $webroot = '/var/www/certbot/webroot',
        private string $email = 'admin@bookowl.org',
        private bool $issueIfMissing = false,
    ) {
        $this->certDir = rtrim($this->liveDir, '/') . '/' . $this->domain;
    }

    public function getDriverName(): string
    {
        return 'letsencrypt';
    }

    public function getCertificatePath(): string
    {
        return $this->certDir . '/fullchain.pem';
    }

    public function getPrivateKeyPath(): string
    {
        return $this->certDir . '/privkey.pem';
    }

    public function ensureCertificate(): void
    {
        if (is_file($this->getCertificatePath()) && is_file($this->getPrivateKeyPath())) {
            return;
        }

        if (!$this->issueIfMissing) {
            throw new \RuntimeException(sprintf(
                "Let's Encrypt certificate for %s not found at %s. Run: certbot certonly --webroot -w %s -d %s --cert-name %s --expand",
                $this->domain,
                $this->certDir,
                $this->webroot,
                $this->domain,
                $this->domain
            ));
        }

        if (!is_dir($this->webroot) && !mkdir($this->webroot, 0755, true) && !is_dir($this->webroot)) {
            throw new \RuntimeException("Cannot create ACME webroot: {$this->webroot}");
        }

        $domains = ['-d ' . escapeshellarg($this->domain)];
        if (!str_starts_with($this->domain, 'www.')) {
            $domains[] = '-d ' . escapeshellarg('www.' . $this->domain);
        }

        $command = sprintf(
            'certbot certonly --webroot -w %s %s --cert-name %s --email %s --non-interactive --agree-tos --expand 2>&1',
            escapeshellarg($this->webroot),
            implode(' ', $domains),
            escapeshellarg($this->domain),
            escapeshellarg($this->email)
        );

        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);

        if ($exitCode !== 0 || !is_file($this->getCertificatePath())) {
            throw new \RuntimeException(
                "Failed to issue Let's Encrypt certificate for {$this->domain}.\n"
                . implode("\n", $output)
            );
        }
    }
}
