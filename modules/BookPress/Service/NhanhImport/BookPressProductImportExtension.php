<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\NhanhImport;

use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\CatalogNormalizer;
use PrestoWorld\Modules\NhanhSync\Contracts\SyncOptionsExtensionInterface;
use Witals\Framework\Application;

/**
 * BookPress contribution to NhanhDataConnector's generic options extension
 * point: restrict the Nhanh product import to categories the sub-site
 * enabled in its own settings.
 *
 * NhanhDataConnector knows nothing about BookPress — this class is the only
 * place that maps BookPress categories onto Nhanh pull options:
 *
 *  - mode 'all' (default): every product imports, options untouched.
 *  - mode 'enabled_categories': only products whose category is_active in
 *    this sub-site (descendants of an enabled category included).
 *  - mode 'selected': only products in the explicitly chosen categories.
 *
 * Stored slice (settings.extensions.bookpress_product_import, mirrored to
 * subsite.config.nhanh_import):
 *   ['mode' => string, 'category_refs' => list<string>]
 * where a ref is a BookPress category external_id ('nhanh:<id>' /
 * 'nhanh_int:<id>' for Nhanh-sourced categories).
 *
 * Filtering is two-layer: filterPullOptions injects the Nhanh product
 * list API filter `filters.categoryIds` (product categories only —
 * filtering a parent returns child-category products server-side too),
 * and filterItem() marks anything outside the allowed refs
 * 'is_deleted' => true. Excluded products are still imported (soft
 * delete) rather than dropped: listings/search hide them via the
 * products.is_deleted flag, while order history keeps resolving the
 * row accurately. Re-enabling a category clears the flag on the next
 * import. Categories themselves always import so their enabled state
 * stays editable.
 */
final class BookPressProductImportExtension implements SyncOptionsExtensionInterface
{
    public const KEY = 'bookpress_product_import';

    public const MODE_ALL = 'all';

    public const MODE_ENABLED_CATEGORIES = 'enabled_categories';

    public const MODE_SELECTED = 'selected';

    /** @var list<string> */
    private const MODES = [self::MODE_ALL, self::MODE_ENABLED_CATEGORIES, self::MODE_SELECTED];

    /** @var array<string, list<array<string, mixed>>> categories memo by context key */
    private array $categoriesMemo = [];

    public function __construct(
        private ?CategoryRepositoryInterface $categories = null,
        private ?Application $app = null,
    ) {
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function supports(string $resource, array $context): bool
    {
        // 'products' is the canonical Nhanh resource key; 'product' is the
        // puller class-derived key some call paths pass through.
        return $resource === 'products' || $resource === 'product';
    }

    public function schemaGroups(array $context): array
    {
        return [[
            'group' => self::KEY,
            'resource' => 'products',
            'title' => 'Import sản phẩm theo danh mục (BookPress)',
            'fields' => [
                [
                    'key' => 'mode',
                    'label' => 'Phạm vi import sản phẩm',
                    'type' => 'select',
                    'path' => ['extensions', self::KEY, 'mode'],
                    'options' => [
                        ['value' => self::MODE_ALL, 'label' => 'Tất cả sản phẩm'],
                        ['value' => self::MODE_ENABLED_CATEGORIES, 'label' => 'Chỉ danh mục đang bật trong BookPress'],
                        ['value' => self::MODE_SELECTED, 'label' => 'Chỉ các danh mục đã chọn'],
                    ],
                    'description' => 'Danh mục được bật/tắt (is_active) ở màn hình Danh mục của sub-site BookPress.',
                ],
                [
                    'key' => 'category_refs',
                    'label' => 'Danh mục được phép import',
                    'type' => 'multiselect',
                    'path' => ['extensions', self::KEY, 'category_refs'],
                    'options' => $this->categoryOptions($context),
                    'description' => 'Áp dụng khi chế độ là “chỉ các danh mục đã chọn”. Sản phẩm ngoài các danh mục này vẫn được import nhưng bị soft-delete (is_deleted) để ẩn khỏi frontend/search.',
                ],
            ],
        ]];
    }

    public function defaults(array $context): array
    {
        return ['mode' => self::MODE_ALL, 'category_refs' => []];
    }

    public function validateSettings(array $slice, array $context): array
    {
        $mode = (string) ($slice['mode'] ?? self::MODE_ALL);

        return [
            'mode' => in_array($mode, self::MODES, true) ? $mode : self::MODE_ALL,
            'category_refs' => $this->normalizeRefs($slice['category_refs'] ?? []),
        ];
    }

    public function filterPullOptions(string $resource, array $options, array $context): array
    {
        if (!$this->supports($resource, $context)) {
            return $options;
        }

        [$mode, $allowed] = $this->resolveAllowed($context, $options);
        if ($allowed === null) {
            return $options;
        }

        // Server-side filter: the Nhanh product list accepts
        // filters.categoryIds, and filtering by a parent category
        // automatically includes products of its child categories. Only
        // product-category refs (nhanh:<id>) map to API ids — internal
        // categories (nhanh_int:<id>) stay client-side via shouldImport.
        // An empty id list is never sent (the client-side veto below
        // still applies the strict empty-allowed semantics).
        $apiCategoryIds = $this->apiCategoryIds($allowed);
        if ($apiCategoryIds !== []) {
            $options['filters'] = is_array($options['filters'] ?? null) ? $options['filters'] : [];
            $options['filters']['categoryIds'] = $apiCategoryIds;
        }

        $options['extensions'] = is_array($options['extensions'] ?? null) ? $options['extensions'] : [];
        $options['extensions'][self::KEY] = [
            'mode' => $mode,
            'category_refs' => array_values($allowed),
            'only_enabled_categories' => true,
            'resolved' => true,
        ];

        return $options;
    }

    public function shouldImport(string $resource, array $item, array $context): ?bool
    {
        // No hard veto: excluded-category products are still imported
        // (soft-deleted via filterItem) so order history stays accurate.
        return null;
    }

    public function filterItem(string $resource, array $item, array $context): array
    {
        if (!$this->supports($resource, $context)) {
            return $item;
        }

        [$mode, $allowed] = $this->allowedRefs($context);
        if ($allowed === null) {
            // Mode 'all' clears a previous soft-delete; an undeterminable
            // state (no category repository) fails open untouched.
            if ($mode === self::MODE_ALL) {
                $item['is_deleted'] = false;
            }

            return $item;
        }

        $item['is_deleted'] = $this->refsExcluded($this->itemCategoryRefs($item), $allowed);

        return $item;
    }

    /**
     * Whether a stored product carrying these category refs must be
     * soft-deleted under the current settings. Used by the catalog
     * import sweep for products the API no longer returns (their
     * category was disabled after they had been imported as active).
     *
     * @param list<string> $categoryRefs
     * @param array<string, mixed> $context
     */
    public function softDeleteForCategoryRefs(array $categoryRefs, array $context): bool
    {
        [, $allowed] = $this->allowedRefs($context);
        if ($allowed === null) {
            return false;
        }

        return $this->refsExcluded($this->normalizeRefs($categoryRefs), $allowed);
    }

    /**
     * Allowed category refs for the context, or null when unrestricted.
     * Resolved slices (from an earlier filterPullOptions pass) win.
     *
     * @param array<string, mixed> $context
     *
     * @return array{0: string, 1: list<string>|null}
     */
    private function allowedRefs(array $context): array
    {
        $resolved = $this->resolvedSlice($context);
        if ($resolved !== null) {
            return [$resolved['mode'], $resolved['category_refs']];
        }

        return $this->resolveAllowed($context, is_array($context['options'] ?? null) ? $context['options'] : []);
    }

    /**
     * @param list<string> $refs
     * @param list<string> $allowed
     */
    private function refsExcluded(array $refs, array $allowed): bool
    {
        if ($allowed === []) {
            return true;
        }
        if ($refs === []) {
            return true;
        }

        return array_intersect($refs, $allowed) === [];
    }

    /**
     * All categories of the context's sub-site (business-wide when no
     * subsite is given), normalized for settings screens/APIs.
     *
     * @param array<string, mixed> $context
     *
     * @return list<array{external_id: string, name: string, parent_id: string, is_active: bool, sort_order: int}>
     */
    public function categories(array $context): array
    {
        $repo = $this->categoryRepository();
        if ($repo === null) {
            return [];
        }

        $memoKey = $this->contextKey($context);
        if (isset($this->categoriesMemo[$memoKey])) {
            return $this->categoriesMemo[$memoKey];
        }

        $businessId = $this->businessId($context);
        $filters = [];
        $subsiteId = trim((string) ($context['subsite_id'] ?? ''));
        if ($subsiteId !== '') {
            $filters['subsite_id'] = $subsiteId;
        }

        $items = [];
        $offset = 0;
        $size = 200;
        do {
            $result = $repo->search($businessId, $filters, $offset, $size, ['sort_order' => 'asc']);
            $rows = is_array($result['items'] ?? null) ? $result['items'] : [];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $items[] = [
                    'external_id' => trim((string) ($row['external_id'] ?? '')),
                    'name' => (string) ($row['name'] ?? ''),
                    'parent_id' => trim((string) ($row['parent_id'] ?? '')),
                    'is_active' => (bool) ($row['is_active'] ?? false),
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                ];
            }
            $offset += count($rows);
        } while (count($rows) === $size);

        $items = array_values(array_filter($items, static fn (array $c): bool => $c['external_id'] !== ''));

        return $this->categoriesMemo[$memoKey] = $items;
    }

    /**
     * Refs of categories enabled (is_active) in the context's sub-site,
     * expanded to descendants: enabling a parent enables its subtree.
     *
     * @param array<string, mixed> $context
     *
     * @return list<string>
     */
    public function enabledCategoryRefs(array $context): array
    {
        $categories = $this->categories($context);
        $enabled = [];
        foreach ($categories as $category) {
            if ($category['is_active']) {
                $enabled[] = $category['external_id'];
            }
        }

        return $this->expandRefs($enabled, $categories);
    }

    /**
     * The stored definition (mode + selected refs) for a context, applying
     * the precedence: context settings > subsite config mirror > defaults.
     * Used by the import-settings API/screen.
     *
     * @param array<string, mixed> $context
     *
     * @return array{mode: string, category_refs: list<string>}
     */
    public function state(array $context): array
    {
        $slice = $this->definitionSlice($context, []);

        return $slice !== null
            ? $this->validateSettings($slice, $context)
            : $this->defaults($context);
    }

    /**
     * @param array<string, mixed> $context
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>|null
     */
    private function definitionSlice(array $context, array $options): ?array
    {
        // Explicit caller options win (import API body, job options).
        foreach ([$options[self::KEY] ?? null, $options['bookpress_import'] ?? null] as $candidate) {
            if (is_array($candidate)) {
                return $candidate;
            }
        }
        // Raw (unresolved) slice carried in job options.
        $fromOptions = $options['extensions'][self::KEY] ?? null;
        if (is_array($fromOptions) && ($fromOptions['resolved'] ?? false) !== true) {
            return $fromOptions;
        }
        $fromSettings = $context['settings']['extensions'][self::KEY] ?? null;
        if (is_array($fromSettings)) {
            return $fromSettings;
        }

        return $this->subsiteConfigSlice($context);
    }

    /**
     * Already-resolved slice injected by an earlier filterPullOptions pass
     * (options.extensions / context.extensions).
     *
     * @param array<string, mixed> $context
     *
     * @return array{mode: string, category_refs: list<string>}|null
     */
    private function resolvedSlice(array $context): ?array
    {
        foreach ([$context['extensions'][self::KEY] ?? null, $context['options']['extensions'][self::KEY] ?? null] as $candidate) {
            if (is_array($candidate) && ($candidate['resolved'] ?? false) === true) {
                return [
                    'mode' => (string) ($candidate['mode'] ?? self::MODE_ENABLED_CATEGORIES),
                    'category_refs' => $this->normalizeRefs($candidate['category_refs'] ?? []),
                ];
            }
        }

        return null;
    }

    /**
     * [mode, allowed refs] — allowed null means "no restriction / cannot
     * determine, fail open". An empty list means "filtering on, nothing
     * allowed" (strict).
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $options
     *
     * @return array{0: string, 1: list<string>|null}
     */
    private function resolveAllowed(array $context, array $options): array
    {
        $resolved = $this->resolvedSlice(array_merge($context, ['options' => $options]));
        if ($resolved !== null) {
            return [$resolved['mode'], $resolved['category_refs']];
        }

        $slice = $this->definitionSlice($context, $options);
        $state = $slice !== null ? $this->validateSettings($slice, $context) : $this->defaults($context);
        $mode = $state['mode'];

        if ($mode === self::MODE_ALL) {
            return [$mode, null];
        }

        if ($mode === self::MODE_SELECTED) {
            $refs = $state['category_refs'];
            $expanded = $this->expandRefs($refs, $this->categories($context));

            return [$mode, $expanded !== [] ? $expanded : $refs];
        }

        // enabled_categories: needs the category repository; without it we
        // cannot know the enabled set, so fail open instead of dropping
        // every product.
        if ($this->categoryRepository() === null) {
            return [$mode, null];
        }

        return [$mode, $this->enabledCategoryRefs($context)];
    }

    /**
     * Subsite config mirror written by the BookPress import-settings API
     * (config.nhanh_import) — fallback when the context carries no Nhanh
     * settings slice (e.g. the BookPress catalog import path).
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>|null
     */
    private function subsiteConfigSlice(array $context): ?array
    {
        $subsiteId = trim((string) ($context['subsite_id'] ?? ''));
        if ($subsiteId === '' || $this->app === null || !$this->app->has(SubsiteRepositoryInterface::class)) {
            return null;
        }

        try {
            $repo = $this->app->make(SubsiteRepositoryInterface::class);
            if (!$repo instanceof SubsiteRepositoryInterface) {
                return null;
            }
            $result = $repo->search($this->businessId($context), ['subsite_id' => $subsiteId], 0, 1);
            $row = $result['items'][0] ?? null;
            $slice = is_array($row) ? ($row['config']['nhanh_import'] ?? null) : null;

            return is_array($slice) ? $slice : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Category refs carried by one Nhanh product payload: pre-normalized
     * refs, or the raw categoryId/internalCategoryId pair mapped to the
     * external ids BookPress categories are imported under.
     *
     * @param array<string, mixed> $item
     *
     * @return list<string>
     */
    private function itemCategoryRefs(array $item): array
    {
        $refs = [];
        foreach (['category_refs', 'categoryRefs', 'category_ids', 'categoryIds'] as $key) {
            $refs = array_merge($refs, $this->normalizeRefs($item[$key] ?? []));
        }

        $categoryId = $item['categoryId'] ?? null;
        if (is_scalar($categoryId) && (int) $categoryId > 0) {
            $refs[] = CatalogNormalizer::CATEGORY_PREFIX . (int) $categoryId;
        }
        $internalId = $item['internalCategoryId'] ?? null;
        if (is_scalar($internalId) && (int) $internalId > 0) {
            $refs[] = CatalogNormalizer::INTERNAL_CATEGORY_PREFIX . (int) $internalId;
        }

        return array_values(array_unique($refs));
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return list<array{value: string, label: string}>
     */
    private function categoryOptions(array $context): array
    {
        $options = [];
        foreach ($this->categories($context) as $category) {
            $options[] = [
                'value' => $category['external_id'],
                'label' => $category['name'] !== '' ? $category['name'] : $category['external_id'],
            ];
        }

        return $options;
    }

    /**
     * @param list<string> $refs
     * @param list<array{external_id: string, parent_id: string}> $categories
     *
     * @return list<string>
     */
    private function expandRefs(array $refs, array $categories): array
    {
        if ($refs === [] || $categories === []) {
            return array_values(array_unique($refs));
        }

        $children = [];
        foreach ($categories as $category) {
            if ($category['parent_id'] !== '') {
                $children[$category['parent_id']][] = $category['external_id'];
            }
        }

        $expanded = array_values(array_unique($refs));
        $seen = array_fill_keys($expanded, true);
        $queue = $expanded;
        while ($queue !== []) {
            $current = array_shift($queue);
            foreach ($children[$current] ?? [] as $child) {
                if (!isset($seen[$child])) {
                    $seen[$child] = true;
                    $expanded[] = $child;
                    $queue[] = $child;
                }
            }
        }

        return $expanded;
    }

    /**
     * Nhanh product-list API category ids for the given refs. Only
     * 'nhanh:<id>' product-category refs map; internal-category refs and
     * manual (bp_cat_*) refs have no API equivalent.
     *
     * @param list<string> $refs
     *
     * @return list<int>
     */
    private function apiCategoryIds(array $refs): array
    {
        $ids = [];
        foreach ($refs as $ref) {
            if (preg_match('/^' . preg_quote(CatalogNormalizer::CATEGORY_PREFIX, '/') . '(\d+)$/', $ref, $match) === 1) {
                $ids[] = (int) $match[1];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<string>
     */
    private function normalizeRefs(mixed $value): array
    {
        if (is_string($value)) {
            $value = $value !== '' ? array_map('trim', explode(',', $value)) : [];
        }
        if (!is_array($value)) {
            return [];
        }

        $refs = [];
        foreach ($value as $ref) {
            if (is_scalar($ref)) {
                $ref = trim((string) $ref);
                if ($ref !== '') {
                    $refs[] = $ref;
                }
            }
        }

        return array_values(array_unique($refs));
    }

    private function businessId(array $context): string
    {
        $direct = trim((string) ($context['business_id'] ?? ''));
        if ($direct !== '') {
            return $direct;
        }
        $fromSettings = $context['settings']['credentials']['business_id'] ?? '';

        return is_scalar($fromSettings) ? trim((string) $fromSettings) : '';
    }

    private function contextKey(array $context): string
    {
        return $this->businessId($context) . '|' . trim((string) ($context['subsite_id'] ?? ''));
    }

    private function categoryRepository(): ?CategoryRepositoryInterface
    {
        if ($this->categories !== null) {
            return $this->categories;
        }
        if ($this->app !== null && $this->app->has(CategoryRepositoryInterface::class)) {
            $resolved = $this->app->make(CategoryRepositoryInterface::class);
            if ($resolved instanceof CategoryRepositoryInterface) {
                return $this->categories = $resolved;
            }
        }

        return null;
    }
}
