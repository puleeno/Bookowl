<?php

declare(strict_types=1);

namespace App\Services\Nginx;

/**
 * Strategy contract for environment-specific nginx configuration.
 */
interface NginxConfigGeneratorInterface
{
    /** Environment name this generator serves: "local" or "production". */
    public function getEnvironment(): string;

    /** Directory the generated config files are written into. */
    public function getOutputDir(): string;

    /**
     * Write (or refresh) the nginx configuration files.
     *
     * @return list<string> Absolute paths of the written files.
     */
    public function generate(): array;
}
