<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Service\CatalogNormalizer;

class CatalogNormalizerTest extends TestCase
{
    private CatalogNormalizer $normalizer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->normalizer = new CatalogNormalizer();
    }

    public function test_name_is_trimmed_and_whitespace_collapsed(): void
    {
        $n = $this->normalizer->normalize([
            'id' => 1,
            'name' => "  Sách   Hay \n vãi \x01 ",
            'prices' => ['retail' => 1000],
        ]);

        $this->assertSame('Sách Hay vãi', $n['name']);
    }

    public function test_prices_coerce_to_int_and_missing_is_null(): void
    {
        $n = $this->normalizer->normalize([
            'id' => 1,
            'name' => 'Sách',
            'prices' => ['retail' => '100000.4', 'sale' => 90000],
        ]);

        $this->assertSame(100000, $n['price']);
        $this->assertSame(90000, $n['sale_price']);

        $missing = $this->normalizer->normalize(['id' => 2, 'name' => 'Sách', 'prices' => []]);
        $this->assertNull($missing['price'], 'missing retail is reported, not defaulted');
        $this->assertNull($missing['sale_price']);

        $negative = $this->normalizer->normalize(['id' => 3, 'name' => 'Sách', 'prices' => ['retail' => -5]]);
        $this->assertSame(-5, $negative['price'], 'negatives pass through for the validator to flag');
    }

    public function test_active_follows_nhanh_status_codes(): void
    {
        // status: 1 = Active, 2 = Inactive.
        $active = $this->normalizer->normalize(['id' => 1, 'name' => 'A', 'status' => 1, 'prices' => ['retail' => 1]]);
        $inactive = $this->normalizer->normalize(['id' => 2, 'name' => 'B', 'status' => 2, 'prices' => ['retail' => 1]]);
        $default = $this->normalizer->normalize(['id' => 3, 'name' => 'C', 'prices' => ['retail' => 1]]);
        $explicit = $this->normalizer->normalize(['id' => 4, 'name' => 'D', 'status' => 1, 'active' => false, 'prices' => ['retail' => 1]]);

        $this->assertTrue($active['active']);
        $this->assertFalse($inactive['active']);
        $this->assertTrue($default['active'], 'absent status defaults to active');
        $this->assertFalse($explicit['active'], 'explicit boolean wins over status');
    }

    public function test_images_merge_spec_and_flat_shapes(): void
    {
        // Spec shape: images = {avatar, others}.
        $spec = $this->normalizer->normalize([
            'id' => 1,
            'name' => 'A',
            'prices' => ['retail' => 1],
            'images' => ['avatar' => 'https://cdn/a.jpg', 'others' => ['https://cdn/b.jpg', 'not-a-url']],
        ]);

        $this->assertSame(['https://cdn/a.jpg', 'https://cdn/b.jpg'], $spec['images']);
        $this->assertSame('https://cdn/a.jpg', $spec['image']);

        // Flat shape: image + images[].
        $flat = $this->normalizer->normalize([
            'id' => 2,
            'name' => 'B',
            'prices' => ['retail' => 1],
            'image' => '/uploads/c.png',
            'images' => ['/uploads/d.png', '/uploads/c.png'],
        ]);

        $this->assertSame(['/uploads/c.png', '/uploads/d.png'], $flat['images']);
        $this->assertSame('/uploads/c.png', $flat['image']);
    }

    public function test_category_refs_are_namespaced(): void
    {
        $n = $this->normalizer->normalize([
            'id' => 7,
            'name' => 'A',
            'prices' => ['retail' => 1],
            'categoryId' => 12,
            'internalCategoryId' => 3,
        ]);

        $this->assertSame(['nhanh:12', 'nhanh_int:3'], $n['category_refs']);

        $none = $this->normalizer->normalize(['id' => 8, 'name' => 'B', 'prices' => ['retail' => 1]]);
        $this->assertSame([], $none['category_refs']);
    }

    public function test_stock_defaults_to_zero_and_keeps_negative(): void
    {
        $ok = $this->normalizer->normalize(['id' => 1, 'name' => 'A', 'prices' => ['retail' => 1], 'inventory' => ['remain' => 5]]);
        $missing = $this->normalizer->normalize(['id' => 2, 'name' => 'B', 'prices' => ['retail' => 1]]);
        $bad = $this->normalizer->normalize(['id' => 3, 'name' => 'C', 'prices' => ['retail' => 1], 'inventory' => ['remain' => -2]]);

        $this->assertSame(5, $ok['stock']);
        $this->assertSame(0, $missing['stock']);
        $this->assertSame(-2, $bad['stock'], 'negative stock reaches the validator');
    }
}
