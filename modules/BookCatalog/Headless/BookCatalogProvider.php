<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Headless;

use PrestoWorld\Modules\BookCatalog\Contracts\ChannelProductRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantOptionRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Headless\Handler\ChannelProductResourceHandler;
use PrestoWorld\Modules\BookCatalog\Headless\Handler\ProductMasterResourceHandler;
use PrestoWorld\Modules\BookCatalog\Headless\Handler\ProductVariantOptionResourceHandler;
use PrestoWorld\Modules\BookCatalog\Headless\Handler\ProductVariantResourceHandler;
use PrestoWorld\Modules\HeadlessCMS\Contracts\ProviderInterface;
use PrestoWorld\Modules\HeadlessCMS\Resource\ResourceDefinition;

final class BookCatalogProvider implements ProviderInterface
{
    public function __construct(
        private ProductMasterRepositoryInterface $productMasters,
        private ProductVariantRepositoryInterface $productVariants,
        private ProductVariantOptionRepositoryInterface $productVariantOptions,
        private ChannelProductRepositoryInterface $channelProducts,
        private string $businessId,
    ) {
    }

    public function namespace(): string
    {
        return 'book-catalog';
    }

    public function resources(): array
    {
        return [
            'product_masters' => new ResourceDefinition(
                name: 'product_masters',
                handler: new ProductMasterResourceHandler($this->productMasters, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'product_variants' => new ResourceDefinition(
                name: 'product_variants',
                handler: new ProductVariantResourceHandler($this->productVariants, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'product_variant_options' => new ResourceDefinition(
                name: 'product_variant_options',
                handler: new ProductVariantOptionResourceHandler($this->productVariantOptions, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
            'channel_products' => new ResourceDefinition(
                name: 'channel_products',
                handler: new ChannelProductResourceHandler($this->channelProducts, $this->businessId),
                key: 'external_id',
                operations: ['list', 'read', 'create', 'update', 'delete'],
                publicRead: true,
            ),
        ];
    }
}