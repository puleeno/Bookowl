<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service\NhanhImport;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Contracts\CategoryRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\NhanhImport\BookPressProductImportExtension;

/**
 * BookPress' contribution to NhanhDataConnector's options extension point:
 * import only products whose category is enabled (is_active) — or selected —
 * in this sub-site's settings.
 */
final class BookPressProductImportExtensionTest extends TestCase
{
    private BookPressProductImportExtension $extension;

    protected function setUp(): void
    {
        parent::setUp();

        $categories = [
            ['external_id' => 'nhanh:1', 'name' => 'Sách', 'parent_id' => '', 'is_active' => 1, 'sort_order' => 1],
            ['external_id' => 'nhanh:2', 'name' => 'Tiểu thuyết', 'parent_id' => 'nhanh:1', 'is_active' => 0, 'sort_order' => 2],
            ['external_id' => 'nhanh:3', 'name' => 'Tạp chí', 'parent_id' => '', 'is_active' => 0, 'sort_order' => 3],
            ['external_id' => 'nhanh_int:7', 'name' => 'Nội bộ', 'parent_id' => '', 'is_active' => 1, 'sort_order' => 4],
        ];

        $repo = new class ($categories) implements CategoryRepositoryInterface {
            public function __construct(private array $rows)
            {
            }

            public function search(string $businessId, array $filters, int $offset, int $size, array $sort = []): array
            {
                $rows = $this->rows;
                if (isset($filters['is_active'])) {
                    $rows = array_values(array_filter($rows, static fn (array $r): bool => (bool) $r['is_active'] === (bool) $filters['is_active']));
                }

                return ['items' => array_slice($rows, $offset, $size), 'total' => count($rows)];
            }

            public function tree(string $businessId, string $subsiteId): array
            {
                return $this->rows;
            }

            public function findBySlug(string $businessId, string $subsiteId, string $slug): ?array
            {
                return null;
            }

            public function findById(string $businessId, string $externalId): ?array
            {
                foreach ($this->rows as $row) {
                    if ($row['external_id'] === $externalId) {
                        return $row;
                    }
                }

                return null;
            }

            public function save(string $businessId, array $data): array
            {
                return $data;
            }

            public function delete(string $businessId, string $externalId): bool
            {
                return true;
            }
        };

        $this->extension = new BookPressProductImportExtension($repo);
    }

    public function test_only_products_are_supported(): void
    {
        $this->assertSame('bookpress_product_import', $this->extension->key());
        $this->assertTrue($this->extension->supports('products', []));
        $this->assertTrue($this->extension->supports('product', []), 'puller class-derived key');
        $this->assertFalse($this->extension->supports('orders', []));
    }

    public function test_enabled_refs_include_descendants_of_enabled_parents(): void
    {
        $refs = $this->extension->enabledCategoryRefs($this->context('enabled_categories'));

        $this->assertEqualsCanonicalizing(['nhanh:1', 'nhanh:2', 'nhanh_int:7'], $refs);
    }

    public function test_filter_pull_options_resolves_enabled_categories(): void
    {
        $options = $this->extension->filterPullOptions('products', ['page_size' => 10], $this->context('enabled_categories'));

        $slice = $options['extensions']['bookpress_product_import'] ?? null;
        $this->assertIsArray($slice);
        $this->assertTrue($slice['resolved']);
        $this->assertEqualsCanonicalizing(['nhanh:1', 'nhanh:2', 'nhanh_int:7'], $slice['category_refs']);

        // Server-side API filter: product-category ids only (internal excluded).
        $this->assertSame([1, 2], $options['filters']['categoryIds'] ?? null);

        // Idempotent: a second pass over the resolved options is stable.
        $again = $this->extension->filterPullOptions('products', $options, $this->context('all'));
        $this->assertEqualsCanonicalizing($slice['category_refs'], $again['extensions']['bookpress_product_import']['category_refs']);
        $this->assertSame([1, 2], $again['filters']['categoryIds'] ?? null);
    }

    public function test_filter_pull_options_internal_only_selection_sends_no_api_filter(): void
    {
        $options = $this->extension->filterPullOptions('products', [], $this->context('selected', ['nhanh_int:7']));

        $this->assertArrayNotHasKey('categoryIds', $options['filters'] ?? []);
        $this->assertSame(['nhanh_int:7'], $options['extensions']['bookpress_product_import']['category_refs']);
    }

    public function test_filter_pull_options_leaves_all_mode_untouched(): void
    {
        $options = $this->extension->filterPullOptions('products', ['page_size' => 10], $this->context('all'));

        $this->assertSame(['page_size' => 10], $options);
    }

    public function test_filter_item_soft_deletes_outside_enabled_categories(): void
    {
        $context = $this->context('enabled_categories');

        // No hard veto anymore: excluded products still import, flagged.
        $this->assertNull($this->extension->shouldImport('products', ['categoryId' => 3], $context));

        $this->assertFalse($this->extension->filterItem('products', ['categoryId' => 2], $context)['is_deleted'], 'child of enabled parent');
        $this->assertFalse($this->extension->filterItem('products', ['internalCategoryId' => 7], $context)['is_deleted']);
        $this->assertTrue($this->extension->filterItem('products', ['categoryId' => 3], $context)['is_deleted'], 'disabled category');
        $this->assertTrue($this->extension->filterItem('products', ['name' => 'No category'], $context)['is_deleted'], 'no category: strict');

        // Sweep predicate agrees for stored products.
        $this->assertTrue($this->extension->softDeleteForCategoryRefs(['nhanh:3'], $context));
        $this->assertFalse($this->extension->softDeleteForCategoryRefs(['nhanh:2'], $context));
        $this->assertFalse($this->extension->softDeleteForCategoryRefs([], $this->context('all')));
    }

    public function test_filter_item_selected_mode(): void
    {
        $context = $this->context('selected', ['nhanh:3']);

        $this->assertFalse($this->extension->filterItem('products', ['categoryId' => 3], $context)['is_deleted']);
        $this->assertTrue($this->extension->filterItem('products', ['categoryId' => 1], $context)['is_deleted']);
    }

    public function test_filter_item_all_mode_clears_soft_delete(): void
    {
        $item = $this->extension->filterItem('products', ['categoryId' => 3, 'is_deleted' => true], $this->context('all'));

        $this->assertFalse($item['is_deleted']);
        $this->assertNull($this->extension->shouldImport('products', ['categoryId' => 3], $this->context('all')));
    }

    public function test_validate_settings_normalizes(): void
    {
        $this->assertSame(
            ['mode' => 'all', 'category_refs' => ['nhanh:1']],
            $this->extension->validateSettings(['mode' => 'bogus', 'category_refs' => ['nhanh:1', 'nhanh:1', '']], []),
        );
        $this->assertSame(
            ['mode' => 'selected', 'category_refs' => ['nhanh:3']],
            $this->extension->validateSettings(['mode' => 'selected', 'category_refs' => 'nhanh:3'], []),
        );
    }

    public function test_schema_contributes_path_fields_with_category_options(): void
    {
        $groups = $this->extension->schemaGroups($this->context('all'));

        $this->assertCount(1, $groups);
        $fields = $groups[0]['fields'];
        $this->assertSame(['extensions', 'bookpress_product_import', 'mode'], $fields[0]['path']);
        $this->assertSame('select', $fields[0]['type']);
        $this->assertSame(['extensions', 'bookpress_product_import', 'category_refs'], $fields[1]['path']);
        $this->assertSame('multiselect', $fields[1]['type']);
        $this->assertCount(4, $fields[1]['options']);
    }

    /**
     * @param list<string> $refs
     *
     * @return array<string, mixed>
     */
    private function context(string $mode, array $refs = []): array
    {
        return [
            'business_id' => 'biz-1',
            'subsite_id' => 'sub-1',
            'settings' => ['extensions' => [
                BookPressProductImportExtension::KEY => ['mode' => $mode, 'category_refs' => $refs],
            ]],
        ];
    }
}
