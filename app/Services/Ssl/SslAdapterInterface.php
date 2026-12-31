<?php

declare(strict_types=1);

namespace App\Services\Ssl;

/**
 * Strategy contract for TLS certificate provisioning.
 *
 * Implementations:
 *   - LocalOpensslAdapter          (local/dev: self-signed via openssl)
 *   - ProductionLetsEncryptAdapter (production: Let's Encrypt / certbot)
 */
interface SslAdapterInterface
{
    /** Short driver name: "openssl" or "letsencrypt". */
    public function getDriverName(): string;

    /** Absolute path to the PEM certificate (chain if available). */
    public function getCertificatePath(): string;

    /** Absolute path to the PEM private key. */
    public function getPrivateKeyPath(): string;

    /**
     * Make sure the certificate and key exist on disk.
     * May create/issue them; throws on failure.
     */
    public function ensureCertificate(): void;
}
