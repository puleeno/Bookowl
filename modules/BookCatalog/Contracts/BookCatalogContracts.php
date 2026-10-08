<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Contracts;

interface ProductMasterRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function findBySku(string $businessId, string $sku): ?array;
    public function findByIsbn(string $businessId, string $isbn): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function getVariants(string $businessId, string $masterExternalId): array;
    public function getChannelProducts(string $businessId, string $masterExternalId): array;
}

interface ProductVariantRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function findBySku(string $businessId, string $sku): ?array;
    public function findByMaster(string $businessId, string $masterExternalId): array;
    public function findDefaultByMaster(string $businessId, string $masterExternalId): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function updateStock(string $businessId, string $externalId, int $quantity, string $operation = 'add'): array;
    public function reserveStock(string $businessId, string $externalId, int $quantity): array;
    public function releaseStock(string $businessId, string $externalId, int $quantity): array;
    public function getChannelProducts(string $businessId, string $variantExternalId): array;
}

interface ProductVariantOptionRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function findBySku(string $businessId, string $sku): ?array;
    public function findByVariant(string $businessId, string $variantExternalId): array;
    public function findDefaultByVariant(string $businessId, string $variantExternalId): ?array;
    public function findByAttributes(string $businessId, string $variantExternalId, array $attributes): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function updateStock(string $businessId, string $externalId, int $quantity, string $operation = 'add'): array;
    public function reserveStock(string $businessId, string $externalId, int $quantity): array;
    public function releaseStock(string $businessId, string $externalId, int $quantity): array;
    public function getChannelProducts(string $businessId, string $optionExternalId): array;
}

interface ChannelProductRepositoryInterface
{
    public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array;
    public function find(string $businessId, string $externalId): ?array;
    public function findByVariant(string $businessId, string $variantExternalId): array;
    public function findByVariantOption(string $businessId, string $optionExternalId): array;
    public function findByMaster(string $businessId, string $masterExternalId): array;
    public function findByChannel(string $businessId, string $channel, array $filters = [], int $offset = 0, int $size = 50, array $sort = []): array;
    public function findByChannelAndExternalId(string $businessId, string $channel, string $channelProductId): ?array;
    public function save(string $businessId, array $data): array;
    public function delete(string $businessId, string $externalId): bool;
    public function updateStock(string $businessId, string $externalId, int $stock): array;
    public function updatePublishStatus(string $businessId, string $externalId, string $status): array;
    public function syncToChannel(string $businessId, string $externalId, array $channelData): array;
}