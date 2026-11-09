<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Tests\Service;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\BookPress\Service\CatalogValidator;

class CatalogValidatorTest extends TestCase
{
    private CatalogValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CatalogValidator();
    }

    public function test_valid_product_has_no_errors(): void
    {
        $errors = $this->validator->validate([
            'name' => 'Sách Hay',
            'sku' => 'SKU-1',
            'price' => 100000,
            'sale_price' => 90000,
            'stock' => 5,
        ]);

        $this->assertSame([], $errors);
    }

    public function test_empty_name_is_an_error(): void
    {
        $errors = $this->validator->validate($this->base(['name' => '']));

        $this->assertArrayHasKey('name', $errors);
    }

    public function test_missing_or_negative_price_is_an_error(): void
    {
        $missing = $this->validator->validate($this->base(['price' => null]));
        $this->assertArrayHasKey('price', $missing);

        $negative = $this->validator->validate($this->base(['price' => -1]));
        $this->assertArrayHasKey('price', $negative);

        $zero = $this->validator->validate($this->base(['price' => 0]));
        $this->assertArrayHasKey('price', $zero, 'a product without a sellable price cannot be published');
    }

    public function test_sale_price_must_not_exceed_price(): void
    {
        $errors = $this->validator->validate($this->base(['price' => 100000, 'sale_price' => 200000]));
        $this->assertArrayHasKey('sale_price', $errors);

        $equal = $this->validator->validate($this->base(['price' => 100000, 'sale_price' => 100000]));
        $this->assertArrayNotHasKey('sale_price', $equal, 'sale equal to retail is fine — only above retail errors');

        $negative = $this->validator->validate($this->base(['price' => 100000, 'sale_price' => -1]));
        $this->assertArrayHasKey('sale_price', $negative);
    }

    public function test_negative_stock_is_an_error(): void
    {
        $errors = $this->validator->validate($this->base(['stock' => -3]));
        $this->assertArrayHasKey('stock', $errors);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function base(array $overrides): array
    {
        return array_merge([
            'name' => 'Sách Hay',
            'sku' => 'SKU-1',
            'price' => 100000,
            'sale_price' => null,
            'stock' => 5,
        ], $overrides);
    }
}
