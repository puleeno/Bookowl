<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless;

use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\BookPress\Headless\Handler\DomainResourceHandler;
use PrestoWorld\Modules\BookPress\Headless\Handler\StoreResourceHandler;
use PrestoWorld\Modules\BookPress\Headless\Handler\SubsiteResourceHandler;
use PrestoWorld\Modules\BookPress\Headless\Handler\ThemeResourceHandler;
use PrestoWorld\Modules\BookPress\Headless\Handler\VoucherResourceHandler;
use PrestoWorld\Modules\HeadlessCMS\Contracts\ProviderInterface;
use PrestoWorld\Modules\HeadlessCMS\Resource\ResourceDefinition;

final class BookPressProvider implements ProviderInterface
{
    public function __construct(
        private StoreRepositoryInterface $stores,
        private SubsiteRepositoryInterface $subsites,
        private DomainRepositoryInterface $domains,
        private VoucherRepositoryInterface $vouchers,
        private ThemeRepositoryInterface $themes,
        private string $businessId,
    ) {}

    public function namespace(): string
    {
        return 'bookpress';
    }

    public function resources(): array
    {
        return [
            'stores' => new ResourceDefinition(
                name: 'stores',
                handler: new StoreResourceHandler($this->stores, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'subsites' => new ResourceDefinition(
                name: 'subsites',
                handler: new SubsiteResourceHandler($this->subsites, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'domains' => new ResourceDefinition(
                name: 'domains',
                handler: new DomainResourceHandler($this->domains, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'vouchers' => new ResourceDefinition(
                name: 'vouchers',
                handler: new VoucherResourceHandler($this->vouchers, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'themes' => new ResourceDefinition(
                name: 'themes',
                handler: new ThemeResourceHandler($this->themes, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
        ];
    }
}
