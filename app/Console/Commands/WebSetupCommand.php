<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Nginx\NginxConfigGeneratorFactory;
use App\Services\Ssl\SslManager;
use Witals\Framework\Console\Command;

/**
 * Generate nginx config + TLS material for the current environment.
 *
 *   local      -> self-signed certificate via openssl + local nginx config
 *                 (storage/nginx/local), proxying to RoadRunner.
 *   production -> Let's Encrypt certificates + deploy/nginx/live snapshot
 *                 installed to /etc/nginx.
 */
class WebSetupCommand extends Command
{
    protected string $name = 'web:setup';
    protected string $description = 'Generate nginx proxy config and TLS certs (local: openssl, production: Let\'s Encrypt)';
    protected array $options = [
        '--env' => 'Target environment: local|production (default: from config/ssl.php)',
        '--skip-ssl' => 'Skip certificate provisioning / verification',
    ];

    public function handle(array $args): int
    {
        $config = (array) $this->app->config('ssl', []);
        $ssl = new SslManager($config);

        $env = (string) ($this->getOption($args, 'env') ?: ($ssl->getDriver() === 'openssl' ? 'local' : 'production'));
        $skipSsl = (bool) $this->getOption($args, 'skip-ssl', false);

        $generator = NginxConfigGeneratorFactory::create(
            $env,
            $config,
            $ssl,
            $this->app->basePath(),
            !$skipSsl,
        );

        $this->info("Web setup [{$generator->getEnvironment()}] (SSL driver: " . $ssl->getDriver() . ')');
        $this->line('Output: ' . $generator->getOutputDir());

        try {
            $files = $generator->generate();
        } catch (\Throwable $e) {
            $this->error('Setup failed: ' . $e->getMessage());
            return 1;
        }

        foreach ($files as $file) {
            $this->line('  written: ' . $file);
        }

        if ($generator->getEnvironment() === 'local') {
            $this->line('');
            $this->comment('Start nginx (use sudo when a port is below 1024):');
            $this->line(sprintf(
                '  nginx -t -c %s/nginx.conf -p %s && nginx -c %s/nginx.conf -p %s',
                $generator->getOutputDir(),
                $generator->getOutputDir(),
                $generator->getOutputDir(),
                $generator->getOutputDir()
            ));
            $this->comment('Or run: ./deploy/scripts/setup-local.sh');
        } else {
            $this->comment('Reload nginx: nginx -t && systemctl reload nginx');
        }

        return 0;
    }
}
