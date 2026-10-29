<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookAuction;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\BookAuction\Headless\BookAuctionProvider;
use PrestoWorld\Modules\BookAuction\Headless\Handler\AuctionResourceHandler;
use PrestoWorld\Modules\BookAuction\Headless\Handler\BidResourceHandler;
use PrestoWorld\Modules\SocialFeed\Contracts\CommentRepositoryInterface;
use PrestoWorld\Modules\SocialFeed\Contracts\SocialPostRepositoryInterface;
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
            $metadata = ['name' => 'book-auction'];
        }
        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $postRepo = $this->app->make(SocialPostRepositoryInterface::class);
        if (!$postRepo instanceof SocialPostRepositoryInterface) {
            throw new \RuntimeException('SocialPostRepositoryInterface is not bound (social-feed module required).');
        }

        $commentRepo = $this->app->make(CommentRepositoryInterface::class);
        if (!$commentRepo instanceof CommentRepositoryInterface) {
            throw new \RuntimeException('CommentRepositoryInterface is not bound (social-feed module required).');
        }

        $this->app->singleton(BookAuctionProvider::class, function (Application $app) use ($postRepo, $commentRepo): BookAuctionProvider {
            return new BookAuctionProvider(
                $postRepo,
                $commentRepo,
                $this->headlessBusinessId($app),
            );
        });
    }

    public function boot(): void
    {
        DashboardSubsystem::register(
            $this->app,
            'book-auction',
            'Đấu giá sách',
            'Sàn đấu giá sách vecchia & hiếm',
            'Hammer',
            25,
            'content',
        );
    }

    public function getName(): string { return 'BookAuction'; }

    private function headlessBusinessId(Application $app): string
    {
        return (string) ($app->config('book-auction.headless.business_id', ''));
    }
}
