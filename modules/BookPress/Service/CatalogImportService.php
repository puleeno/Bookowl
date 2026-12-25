<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;
use PrestoWorld\Core\SyncCore\Storage\SyncMappingRepository;
use PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\NhanhProductSourceInterface;
use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\NhanhSync\Extension\SyncOptionsExtensionRegistry;
use PrestoWorld\Modules\NhanhSync\Nhanh\NhanhSettings;
use PrestoWorld\Modules\SocialFeed\Services\SlugComposer;
use Cycle\Database\DatabaseInterface;
use Witals\Framework\Application;

/**
 * Nhanh.vn → BookPress catalog importer.
 *
 * Data always travels the normalization pipeline before it is written:
 *
 *   Pull → Normalize (CatalogNormalizer) → Validate (CatalogValidator)
 *        → Map → Write
 *
 * Validation policy: an invalid product is STILL inserted, but locked —
 * is_active=false, status='locked', validation_errors={field:[messages]},
 * ai_audit=false/manual_audit=false (pending audit). It cannot be
 * published or sold until ai_audit or manual_audit clears it; a re-import
 * that now validates unlocks it automatically.
 *
 * Every written record also lands in the sync reference layer:
 * bow_sync_mappings (external ↔ local id) plus one bow_sync_payload_versions
 * row per pull (raw payload, synced_at, 90-day TTL) — both optional and
 * skipped when SyncCore is not bound (unit tests).
 *
 * Categories import first, in two passes (upsert every node, then resolve
 * parentId links — a parent may be created after its child), so product
 * category links resolve against a complete local set.
 */
final class CatalogImportService
{
    private readonly CatalogNormalizer $normalizer;
    private readonly CatalogValidator $validator;

    public function __construct(
        private NhanhProductSourceInterface $source,
        private ProductRepositoryInterface $products,
        private Application $app,
        ?CatalogNormalizer $normalizer = null,
        ?CatalogValidator $validator = null,
        private ?DatabaseInterface $db = null,
    ) {
        $this->normalizer = $normalizer ?? new CatalogNormalizer();
        $this->validator = $validator ?? new CatalogValidator();
    }

    /**
     * Pull Nhanh.vn categories (product + internal) then products for the
     * owner and upsert them into the catalog.
     *
     * @param array{
     *     max_pages?: int,
     *     page_size?: int,
     *     updated_at_from?: int,
     *     categories?: bool,
     *     max_category_pages?: int,
     * } $options categories=false skips the category pull AND product
     *            category linking (links are then left untouched)
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     total: int,
     *     versions: int,
     *     locked: int,
     *     soft_deleted: int,
     *     categories: array{created: int, updated: int, versions: int, linked: int},
     * }
     */
    public function importProducts(
        SyncScope $scope,
        string $businessId,
        string $storeId,
        string $subsiteId,
        array $options = [],
    ): array {
        // Throws RuntimeException('Chưa kết nối Nhanh.vn cho tài khoản này.')
        // when this owner has no scoped connection — no site-wide fallback.
        $settings = $this->app->make(NhanhSettings::class)->forScope($scope);

        $credentials = $settings->credentials();
        $pageSize = max(1, min(100, (int) ($options['page_size'] ?? $settings->pageSize())));
        $maxPages = max(1, (int) ($options['max_pages'] ?? 20));

        $extensions = $this->extensions();
        $context = $this->importContext($scope, $businessId, $storeId, $subsiteId, $settings, $options);

        // Categories first — products link against the imported set, and
        // the import-category extension resolves its allowed refs from
        // the just-pulled categories (first import included).
        $categoryRefs = null;
        $categorySummary = ['created' => 0, 'updated' => 0, 'versions' => 0, 'linked' => 0];
        if (($options['categories'] ?? true) !== false) {
            $pulled = $this->pullCategories($scope, $credentials, $businessId, $storeId, $subsiteId, $options);
            $categorySummary = $pulled['summary'];
            $categoryRefs = array_flip($pulled['refs']);
        }

        // Consumer extensions (BookPress product-import categories) filter
        // the options now: they may inject API filters (e.g. categoryIds)
        // and resolve the slice that soft-deletes excluded products below.
        // No registry bound (bare installs/tests) = import everything.
        if ($extensions !== null) {
            $options = $extensions->filterPullOptions('products', $options, $context);
            $context['extensions'] = is_array($options['extensions'] ?? null) ? $options['extensions'] : [];
            $context['options'] = $options;
        }

        [$mappings, $payloads] = $this->syncRepos();

        $filters = [];
        if (isset($options['updated_at_from'])) {
            $filters['updatedAtFrom'] = (int) $options['updated_at_from'];
        }
        if (is_array($options['filters'] ?? null)) {
            $filters = array_merge($filters, $options['filters']);
        }

        $created = 0;
        $updated = 0;
        $locked = 0;
        $softDeleted = 0;
        $versions = 0;
        $nextCursor = null;
        $pages = 0;

        do {
            $query = [
                'credentials' => $credentials,
                'filters' => $filters,
                'pageSize' => $pageSize,
            ];

            if ($nextCursor !== null && $nextCursor !== '') {
                $query['next'] = $nextCursor;
            }

            $body = $this->source->fetchProducts($query);

            if (($body['code'] ?? 0) !== 1) {
                throw new \RuntimeException('Nhanh.vn: ' . $this->apiMessage($body));
            }

            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            $items = $this->itemsFrom($data);

            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $externalRef = (string) ($item['id'] ?? '');
                if ($externalRef === '') {
                    continue;
                }

                // Extension transform: products outside the allowed
                // categories are still imported, flagged is_deleted so
                // they leave frontend/search but keep order history
                // resolvable. Absent flag = preserve stored state.
                if ($extensions !== null) {
                    $item = $extensions->filterItem('products', $item, $context);
                }
                $isSoftDeleted = (bool) ($item['is_deleted'] ?? false);

                $normalized = $this->normalizer->normalize($item);
                $errors = $this->validator->validate($normalized);

                $existing = $this->products->findByExternalRef($businessId, $subsiteId, $externalRef);

                $saveData = $this->mapNormalized($normalized, $errors, $storeId, $subsiteId, $item);
                if ($existing !== null) {
                    $saveData['external_id'] = (string) ($existing['external_id'] ?? $externalRef);
                    $saveData['slug'] = (string) ($existing['slug'] ?? $saveData['slug'] ?? $externalRef);
                    // Preserve manual curation/audit decisions.
                    if (!empty($existing['manual_audit'])) {
                        $saveData['status'] = (string) ($existing['status'] ?? $saveData['status']);
                        $saveData['is_active'] = (bool) ($existing['is_active'] ?? $saveData['is_active']);
                        $saveData['manual_audit'] = true;
                        $saveData['ai_audit'] = (bool) ($existing['ai_audit'] ?? $saveData['ai_audit']);
                        $saveData['validation_errors'] = is_array($existing['validation_errors'] ?? null) ? $existing['validation_errors'] : null;
                    }
                    if (trim((string) ($existing['description'] ?? '')) !== '' && trim((string) ($saveData['description'] ?? '')) === '') {
                        $saveData['description'] = (string) $existing['description'];
                    }
                    if (trim((string) ($existing['name'] ?? '')) !== '' && trim((string) ($saveData['name'] ?? '')) === '') {
                        $saveData['name'] = (string) $existing['name'];
                    }
                }
                if (array_key_exists('is_deleted', $item)) {
                    $saveData['is_deleted'] = $isSoftDeleted;
                }
                $saved = $this->products->save($businessId, $saveData);

                $existing === null ? $created++ : $updated++;
                if ($errors !== []) {
                    $locked++;
                }
                if ($isSoftDeleted) {
                    $softDeleted++;
                }

                if ($categoryRefs !== null) {
                    $refs = array_values(array_intersect($normalized['category_refs'], array_keys($categoryRefs)));
                    $this->products->syncCategories($businessId, (string) ($saved['external_id'] ?? ''), $refs);
                }

                if ($this->trackSync($mappings, $payloads, $scope, 'product', $externalRef, (string) ($saved['id'] ?? ''), $item, $businessId)) {
                    $versions++;
                }
            }

            $paginator = is_array($body['paginator'] ?? null) ? $body['paginator'] : [];
            $nextCursor = $paginator['next'] ?? null;
            $hasMore = $nextCursor !== null && $nextCursor !== '' && $nextCursor !== [];
            $count = count($items);

            if ($count === 0 || !$hasMore || $count < $pageSize) {
                break;
            }

            if (++$pages >= $maxPages) {
                break;
            }
        } while (true);

        // Products the API no longer returns (category disabled after
        // they were imported active; the server-side categoryIds filter
        // hides them from the response) are soft-deleted in place.
        if ($extensions !== null) {
            $softDeleted += $this->sweepSoftDeletedProducts($extensions, $context, $businessId, $subsiteId);
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'total' => $created + $updated,
            'versions' => $versions,
            'locked' => $locked,
            'soft_deleted' => $softDeleted,
            'categories' => $categorySummary,
        ];
    }

    /**
     * Dry-run preview of what importProducts would write — pulls + normalizes
     * + validates every Nhanh.vn product but persists NOTHING to the catalog.
     *
     * Returns the same summary shape as importProducts plus an `items` list
     * with normalized fields + validation errors so the UI can show a
     * before-you-import review.
     *
     * @param array{
     *     max_pages?: int,
     *     page_size?: int,
     *     updated_at_from?: int,
     *     categories?: bool,
     *     max_category_pages?: int,
     * } $options
     *
     * @return array{
     *     created: int,
     *     updated: int,
     *     total: int,
     *     locked: int,
     *     soft_deleted: int,
     *     categories: array{created: int, updated: int, versions: int, linked: int},
     *     items: list<array{
     *         external_ref: string,
     *         name: string,
     *         sku: string,
     *         price: int|null,
     *         sale_price: int|null,
     *         stock: int,
     *         active: bool,
     *         image: string,
     *         images: list<string>,
     *         category_refs: list<string>,
     *         validation_errors: array<string, list<string>>,
     *         would_be_locked: bool,
     *         is_deleted: bool,
     *     }>,
     * }
     */
    public function previewProductsImport(
        SyncScope $scope,
        string $businessId,
        string $storeId,
        string $subsiteId,
        array $options = [],
    ): array {
        $settings = $this->app->make(NhanhSettings::class)->forScope($scope);

        $credentials = $settings->credentials();
        $pageSize = max(1, min(100, (int) ($options['page_size'] ?? $settings->pageSize())));
        $maxPages = max(1, (int) ($options['max_pages'] ?? 20));

        $extensions = $this->extensions();
        $context = $this->importContext($scope, $businessId, $storeId, $subsiteId, $settings, $options);

        // Categories first — same order as importProducts.
        $categoryRefs = null;
        $categorySummary = ['created' => 0, 'updated' => 0, 'versions' => 0, 'linked' => 0];
        if (($options['categories'] ?? true) !== false) {
            $pulled = $this->pullCategories($scope, $credentials, $businessId, $storeId, $subsiteId, $options);
            $categorySummary = $pulled['summary'];
            $categoryRefs = array_flip($pulled['refs']);
        }

        // Same extension filtering as importProducts: excluded products
        // stay in the preview, flagged is_deleted (would soft-delete).
        if ($extensions !== null) {
            $options = $extensions->filterPullOptions('products', $options, $context);
            $context['extensions'] = is_array($options['extensions'] ?? null) ? $options['extensions'] : [];
            $context['options'] = $options;
        }

        $filters = [];
        if (isset($options['updated_at_from'])) {
            $filters['updatedAtFrom'] = (int) $options['updated_at_from'];
        }
        if (is_array($options['filters'] ?? null)) {
            $filters = array_merge($filters, $options['filters']);
        }

        $created = 0;
        $updated = 0;
        $locked = 0;
        $softDeleted = 0;
        $nextCursor = null;
        $items = [];
        $pages = 0;

        do {
            $query = [
                'credentials' => $credentials,
                'filters' => $filters,
                'pageSize' => $pageSize,
            ];

            if ($nextCursor !== null && $nextCursor !== '') {
                $query['next'] = $nextCursor;
            }

            $body = $this->source->fetchProducts($query);

            if (($body['code'] ?? 0) !== 1) {
                throw new \RuntimeException('Nhanh.vn: ' . $this->apiMessage($body));
            }

            $data = is_array($body['data'] ?? null) ? $body['data'] : [];
            $rawItems = $this->itemsFrom($data);

            foreach ($rawItems as $raw) {
                if (!is_array($raw)) {
                    continue;
                }

                $externalRef = (string) ($raw['id'] ?? '');
                if ($externalRef === '') {
                    continue;
                }

                $isSoftDeleted = false;
                if ($extensions !== null) {
                    $raw = $extensions->filterItem('products', $raw, $context);
                    $isSoftDeleted = (bool) ($raw['is_deleted'] ?? false);
                    if ($isSoftDeleted) {
                        $softDeleted++;
                    }
                }

                $normalized = $this->normalizer->normalize($raw);
                $errors = $this->validator->validate($normalized);

                $wouldBeLocked = $errors !== [];
                if ($wouldBeLocked) {
                    $locked++;
                }

                $items[] = [
                    'external_ref' => $externalRef,
                    'name' => $normalized['name'],
                    'sku' => $normalized['sku'],
                    'price' => $normalized['price'],
                    'sale_price' => $normalized['sale_price'],
                    'stock' => $normalized['stock'],
                    'active' => $normalized['active'],
                    'image' => $normalized['image'],
                    'images' => $normalized['images'],
                    'category_refs' => $categoryRefs !== null
                        ? array_values(array_intersect($normalized['category_refs'], array_keys($categoryRefs)))
                        : $normalized['category_refs'],
                    'validation_errors' => $errors,
                    'would_be_locked' => $wouldBeLocked,
                    'is_deleted' => $isSoftDeleted,
                ];

                $created++; // preview counts every valid external ref as "would create"
            }

            $paginator = is_array($body['paginator'] ?? null) ? $body['paginator'] : [];
            $nextCursor = $paginator['next'] ?? null;
            $hasMore = $nextCursor !== null && $nextCursor !== '' && $nextCursor !== [];
            $count = count($rawItems);

            if ($count === 0 || !$hasMore || $count < $pageSize) {
                break;
            }

            if (++$pages >= $maxPages) {
                break;
            }
        } while (true);

        return [
            'created' => $created,
            'updated' => 0,
            'total' => $created,
            'locked' => $locked,
            'soft_deleted' => $softDeleted,
            'categories' => $categorySummary,
            'items' => $items,
        ];
    }

    /**
     * Standalone category import (same two-pass flow importProducts uses).
     *
     * @return array{created: int, updated: int, versions: int, linked: int}
     */
    public function importCategories(
        SyncScope $scope,
        string $businessId,
        string $storeId,
        string $subsiteId,
        array $options = [],
    ): array {
        $settings = $this->app->make(NhanhSettings::class)->forScope($scope);

        return $this->pullCategories($scope, $settings->credentials(), $businessId, $storeId, $subsiteId, $options)['summary'];
    }

    /**
     * Two-pass category import:
     *  pass 1 — upsert every node without parents (parents may not exist yet);
     *  pass 2 — resolve parentId → local parent (falling back to a DB lookup
     *           for parents missing from this feed) and link.
     *
     * @param array<string, mixed> $credentials
     *
     * @return array{summary: array{created: int, updated: int, versions: int, linked: int}, refs: list<string>}
     */
    private function pullCategories(
        SyncScope $scope,
        array $credentials,
        string $businessId,
        string $storeId,
        string $subsiteId,
        array $options,
    ): array {
        $summary = ['created' => 0, 'updated' => 0, 'versions' => 0, 'linked' => 0];
        $categories = $this->categoryRepo();

        if ($categories === null) {
            return ['summary' => $summary, 'refs' => []];
        }

        [$mappings, $payloads] = $this->syncRepos();
        $pageSize = max(1, min(100, (int) ($options['page_size'] ?? 50)));
        $maxPages = max(1, (int) ($options['max_category_pages'] ?? 20));

        $kinds = [
            ['method' => 'fetchProductCategories', 'prefix' => CatalogNormalizer::CATEGORY_PREFIX],
            ['method' => 'fetchInternalCategories', 'prefix' => CatalogNormalizer::INTERNAL_CATEGORY_PREFIX],
        ];

        /** @var list<array<string, mixed>> $pending rows awaiting parent resolution */
        $pending = [];
        /** @var list<string> $refs every local category external id seen */
        $refs = [];
        /** @var array<string, string> $seenSlugs slug -> external_id mapping to avoid duplicates */
        $seenSlugs = [];

        foreach ($kinds as $kind) {
            $nextCursor = null;
            $pages = 0;

            do {
                $query = [
                    'credentials' => $credentials,
                    'pageSize' => $pageSize,
                    'filters' => [],
                ];

                if ($nextCursor !== null && $nextCursor !== '') {
                    $query['next'] = $nextCursor;
                }

                $body = $this->source->{$kind['method']}($query);

                // Empty envelope = empty feed (offline mocks return []).
                if (!is_array($body) || $body === []) {
                    break;
                }

                if (($body['code'] ?? 1) !== 1) {
                    throw new \RuntimeException('Nhanh.vn: ' . $this->apiMessage($body));
                }

                $data = is_array($body['data'] ?? null) ? $body['data'] : [];
                $items = $this->itemsFrom($data);

                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $nhanhId = (int) ($item['id'] ?? 0);
                    if ($nhanhId <= 0) {
                        continue;
                    }

                    $externalId = $kind['prefix'] . $nhanhId;
                    $name = trim((string) ($item['name'] ?? ''));
                    if ($name === '') {
                        $name = 'Danh mục ' . $nhanhId;
                    }

                    $slug = $this->slugify($name);

                    // Same slug from another feed/external id should not drop data.
                    // Keep deterministic unique slug per external id within subsite.
                    if (isset($seenSlugs[$slug]) && $seenSlugs[$slug] !== $externalId) {
                        $slug = $slug . '-' . strtolower(str_replace(':', '-', $kind['prefix'])) . $nhanhId;
                    }

                    $parentId = (int) ($item['parentId'] ?? 0);
                    $row = [
                        'external_id' => $externalId,
                        'parent_ref' => $parentId > 0 ? $kind['prefix'] . $parentId : '',
                        'name' => $name,
                        'image' => (string) ($item['image'] ?? ''),
                        'description' => (string) ($item['content'] ?? ''),
                        'sort_order' => (int) ($item['order'] ?? 0),
                        // status: 1 = Active, 2 = Inactive (absent → active).
                        'is_active' => !isset($item['status'])
                            || !is_numeric($item['status'])
                            || (int) $item['status'] === 1,
                        'payload' => $item,
                    ];

                    $existing = method_exists($categories, 'findByIdForSubsite')
                        ? $categories->findByIdForSubsite($subsiteId, $externalId)
                        : $categories->findById($businessId, $externalId);
                    $saved = $categories->save($businessId, $this->categoryRow($row, $storeId, $subsiteId, null));

                    $existing === null ? $summary['created']++ : $summary['updated']++;
                    $row['local_id'] = (string) ($saved['id'] ?? '');
                    $row['slug'] = $slug;
                    $refs[] = $externalId;
                    $seenSlugs[$slug] = $externalId;
                    $pending[] = $row;

                    if ($this->trackSync($mappings, $payloads, $scope, 'category', $externalId, $row['local_id'], $item, $businessId)) {
                        $summary['versions']++;
                    }
                }

                $paginator = is_array($body['paginator'] ?? null) ? $body['paginator'] : [];
                $nextCursor = $paginator['next'] ?? null;
                $hasMore = $nextCursor !== null && $nextCursor !== '' && $nextCursor !== [];
                $count = count($items);

                if ($count === 0 || !$hasMore || $count < $pageSize) {
                    break;
                }

                if (++$pages >= $maxPages) {
                    break;
                }
            } while (true);
        }

        // Pass 2 — parents may appear after their children (or in an earlier
        // feed): link when the target exists locally.
        $known = array_flip($refs);
        foreach ($pending as $row) {
            $parentRef = (string) $row['parent_ref'];
            if ($parentRef === '' || $parentRef === $row['external_id']) {
                continue;
            }

            if (!isset($known[$parentRef]) && $categories->findById($businessId, $parentRef) === null) {
                continue; // orphan — stays a root node
            }

            $categories->save($businessId, $this->categoryRow($row, $storeId, $subsiteId, $parentRef));
            $summary['linked']++;
        }

        return ['summary' => $summary, 'refs' => array_values(array_unique($refs))];
    }

    private function slugify(string $value): string
    {
        if ($this->app->has(SlugComposer::class)) {
            $slug = $this->app->make(SlugComposer::class)->slugify($value);
            if ($slug !== '') {
                return $slug;
            }
        }

        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($value)), '-');

        return $slug !== '' ? $slug : 'category';
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function categoryRow(array $row, string $storeId, string $subsiteId, ?string $parentId): array
    {
        return [
            'external_id' => $row['external_id'],
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'parent_id' => $parentId,
            'slug' => (string) ($row['slug'] ?? ''),
            'name' => $row['name'],
            'image' => $row['image'],
            'description' => $row['description'],
            'sort_order' => $row['sort_order'],
            'is_active' => $row['is_active'],
            'payload' => $row['payload'],
        ];
    }

    /**
     * Map the canonical product onto a BookPress catalog row, applying the
     * lock policy for rows that failed validation.
     *
     * @param array<string, mixed> $normalized
     * @param array<string, list<string>> $errors
     * @param array<string, mixed> $item raw payload kept for replay/audit
     *
     * @return array<string, mixed>
     */
    private function mapNormalized(
        array $normalized,
        array $errors,
        string $storeId,
        string $subsiteId,
        array $item,
    ): array {
        $locked = $errors !== [];

        $slug = $this->app->has(SlugComposer::class)
            ? $this->app->make(SlugComposer::class)->slugify($normalized['name'])
            : '';

        $salePrice = $normalized['sale_price'];
        if ($salePrice !== null && (int) $salePrice <= 0) {
            $salePrice = null; // 0 means no promotion
        }
        $price = $normalized['price'];
        if ($price === null) {
            $price = 0;
        }

        return [
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'source' => 'nhanh',
            'external_ref' => $normalized['external_ref'],
            'name' => $normalized['name'],
            'slug' => $slug !== '' ? $slug : $normalized['external_ref'],
            'sku' => $normalized['sku'],
            'description' => $normalized['description'],
            'price' => $price,
            'sale_price' => $salePrice,
            'stock' => $normalized['stock'],
            'image' => $normalized['image'],
            'images' => $normalized['images'],
            // Locked rows are never publishable/sellable until ai_audit or
            // manual_audit clears validation_errors.
            'is_active' => $locked ? false : $normalized['active'],
            'status' => $locked ? 'locked' : ($normalized['active'] ? 'active' : 'inactive'),
            'ai_audit' => !$locked,      // valid = passed import validation
            'manual_audit' => false,     // manual takeover only via dashboard
            'validation_errors' => $locked ? $errors : null,
            'payload' => $item,
        ];
    }

    /**
     * Record the reference (external ↔ local) and append one versioned raw
     * payload row (synced_at + 90-day TTL) for statistics/retention.
     *
     * @param SyncMappingRepository|null        $mappings
     * @param SyncPayloadVersionRepository|null $payloads
     * @param array<string, mixed>              $item raw Nhanh.vn payload
     */
    private function trackSync(
        ?SyncMappingRepository $mappings,
        ?SyncPayloadVersionRepository $payloads,
        SyncScope $scope,
        string $resource,
        string $externalId,
        string $localId,
        array $item,
        string $businessId = '',
    ): bool {
        if ($mappings === null || $localId === '') {
            return false;
        }

        $mappings->upsert('nhanh', $resource, $externalId, $localId, $businessId, [], $scope);

        if ($payloads === null) {
            return false;
        }

        $mapping = $mappings->find('nhanh', $resource, $externalId, $scope);
        $payloads->record((int) ($mapping['id'] ?? 0), 'nhanh', $resource, $externalId, $item, $scope);

        return true;
    }

    /**
     * Soft-delete already-stored products whose linked categories are all
     * excluded by the current import settings. Runs only when an
     * extension resolved a filtering slice for this run; products are
     * flagged is_deleted in place (no full-row rewrite) so every other
     * field — including audit/lock state — is preserved.
     *
     * @param array<string, mixed> $context
     */
    private function sweepSoftDeletedProducts(
        SyncOptionsExtensionRegistry $extensions,
        array $context,
        string $businessId,
        string $subsiteId,
    ): int {
        $resolved = $context['extensions'][\PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension::KEY] ?? null;
        if (!is_array($resolved) || ($resolved['resolved'] ?? false) !== true) {
            return 0;
        }

        $extension = $extensions->get(\PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension::KEY);
        if (!$extension instanceof \PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension) {
            return 0;
        }

        try {
            $db = $this->db ?? $this->app->make(DatabaseInterface::class);
        } catch (\Throwable) {
            return 0;
        }
        if (!$db instanceof DatabaseInterface) {
            return 0;
        }
        $prefix = (string) ($this->app->config('bookpress.table_prefix', 'pw_') ?: 'pw_');
        $table = $prefix . 'products';
        try {
            if (!$db->hasTable($table)) {
                return 0;
            }
            $resolvedTable = $db->table($table);
            if (!$resolvedTable instanceof \Cycle\Database\Table || !$resolvedTable->getSchema()->hasColumn('is_deleted')) {
                return 0;
            }
        } catch (\Throwable) {
            return 0;
        }

        $swept = 0;
        $offset = 0;
        $size = 200;
        do {
            $result = $this->products->search($businessId, [
                'subsite_id' => $subsiteId,
                'is_deleted' => 'all',
            ], $offset, $size);
            $rows = is_array($result['items'] ?? null) ? $result['items'] : [];

            foreach ($rows as $row) {
                if (!is_array($row) || !empty($row['is_deleted'])) {
                    continue;
                }
                $externalId = (string) ($row['external_id'] ?? '');
                if ($externalId === '') {
                    continue;
                }
                $refs = $this->products->getCategories($businessId, $externalId);
                if ($refs === [] || !$extension->softDeleteForCategoryRefs($refs, $context)) {
                    continue;
                }
                $db->update($table, ['is_deleted' => 1], ['id' => (int) ($row['id'] ?? 0)])->run();
                $swept++;
            }

            $offset += count($rows);
        } while (count($rows) === $size);

        return $swept;
    }

    /**
     * Nhanh options extension registry when the host app bound one
     * (BookPress registers its product-import extension there); null in
     * bare installs/tests = import everything, no filtering.
     */
    private function extensions(): ?SyncOptionsExtensionRegistry
    {
        if (!$this->app->has(SyncOptionsExtensionRegistry::class)) {
            return null;
        }

        $resolved = $this->app->make(SyncOptionsExtensionRegistry::class);

        return $resolved instanceof SyncOptionsExtensionRegistry ? $resolved : null;
    }

    /**
     * Extension context for one import run. The settings slice is read
     * defensively: NhanhSettings always exposes settings(), test doubles
     * may not.
     *
     * @param mixed $settings NhanhSettings (or a duck-typed double)
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function importContext(
        SyncScope $scope,
        string $businessId,
        string $storeId,
        string $subsiteId,
        mixed $settings,
        array $options,
    ): array {
        $settingsData = [];
        try {
            if (is_object($settings) && method_exists($settings, 'settings')) {
                $resolved = $settings->settings();
                $settingsData = is_object($resolved) ? ($resolved->data ?? []) : [];
            }
        } catch (\Throwable) {
            $settingsData = [];
        }

        return [
            'scope' => $scope,
            'business_id' => $businessId,
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'settings' => is_array($settingsData) ? $settingsData : [],
            'options' => $options,
        ];
    }

    /**
     * Resolve the optional sync bookkeeping repositories. SyncCore binds both
     * as singletons; a bare container (unit tests) simply skips the tracking.
     *
     * @return array{0: SyncMappingRepository|null, 1: SyncPayloadVersionRepository|null}
     */
    private function syncRepos(): array
    {
        $mappings = $this->app->has(SyncMappingRepository::class)
            ? $this->app->make(SyncMappingRepository::class)
            : null;
        $payloads = $this->app->has(SyncPayloadVersionRepository::class)
            ? $this->app->make(SyncPayloadVersionRepository::class)
            : null;

        return [
            $mappings instanceof SyncMappingRepository ? $mappings : null,
            $payloads instanceof SyncPayloadVersionRepository ? $payloads : null,
        ];
    }

    private function categoryRepo(): ?CategoryRepositoryInterface
    {
        if (!$this->app->has(CategoryRepositoryInterface::class)) {
            return null;
        }

        $repo = $this->app->make(CategoryRepositoryInterface::class);

        return $repo instanceof CategoryRepositoryInterface ? $repo : null;
    }

    /**
     * Nhanh error envelope → printable message.
     *
     * @param array<string, mixed> $body
     */
    private function apiMessage(array $body): string
    {
        $message = $body['messages'] ?? $body['message'] ?? 'Nhanh API returned an error.';
        if (is_array($message)) {
            $message = json_encode($message, JSON_UNESCAPED_UNICODE);
        }

        return (string) $message;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    private function itemsFrom(array $data): array
    {
        if (isset($data['items']) && is_array($data['items'])) {
            return $data['items'];
        }

        foreach ($data as $value) {
            if (is_array($value) && $value !== [] && array_is_list($value)) {
                return $value;
            }
        }

        return array_is_list($data) ? $data : [];
    }
}
