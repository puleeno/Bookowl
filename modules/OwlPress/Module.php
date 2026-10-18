<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress;

use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use Witals\Framework\Application;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    public function __construct(
        protected Application $app,
        protected string $path = '',
        protected array $metadata = [],
    ) {
        if ($path === '') {
            $path = __DIR__;
        }
        if ($metadata === []) {
            $metadata = ['name' => 'owlpress'];
        }
        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
    }

    public function boot(): void
    {
        DashboardSubsystem::register(
            $this->app,
            'owlpress',
            'OwlPress',
            'Phân phối đa kênh',
            'Share2',
            90,
        );
    }

    public function getName(): string
    {
        return 'OwlPress';
    }
}
