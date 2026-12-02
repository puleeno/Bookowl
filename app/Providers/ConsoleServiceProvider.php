<?php

declare(strict_types=1);

namespace App\Providers;

use Witals\Framework\Support\ServiceProvider;
use Witals\Framework\Console\Kernel;
use App\Console\Commands\SeedCommand;
use App\Console\Commands\DbVerifyCommand;
use App\Console\Commands\DbCopyCommand;
use App\Console\Commands\DbInitCommand;
use App\Console\Commands\MigrateCommand;
use App\Console\Commands\CompileCommand;
use App\Console\Commands\RewriteCacheClearCommand;
use App\Console\Commands\CachePurgeCommand;
use App\Console\Commands\ConfigShowCommand;
use App\Console\Commands\BookTokensWorkCommand;
use App\Console\Commands\NhanhOrdersWorkCommand;
use PrestoWorld\Modules\BookPress\Console\CrossSalesAutoLinkCommand;

class ConsoleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend(Kernel::class, function (Kernel $kernel) {
            $kernel->register(SeedCommand::class);
            $kernel->register(DbVerifyCommand::class);
            $kernel->register(DbCopyCommand::class);
            $kernel->register(DbInitCommand::class);
            $kernel->register(MigrateCommand::class);
            $kernel->register(CompileCommand::class);
            $kernel->register(RewriteCacheClearCommand::class);
            $kernel->register(CachePurgeCommand::class);
            $kernel->register(ConfigShowCommand::class);
            $kernel->register(BookTokensWorkCommand::class);
$kernel->register(NhanhOrdersWorkCommand::class);
$kernel->register(CrossSalesAutoLinkCommand::class);
            return $kernel;
        });
    }
}
