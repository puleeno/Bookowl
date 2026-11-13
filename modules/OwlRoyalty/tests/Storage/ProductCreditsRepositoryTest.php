<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Storage;

use PrestoWorld\Modules\OwlRoyalty\Storage\OwlRoyalty\ProductCreditsRepository;

class ProductCreditsRepositoryTest extends RepositoryTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createTable(self::PREFIX . 'owlroyalty_product_credits', static function ($table): void {
            $table->string('business_id', 64);
            $table->string('royalty_external_id', 128);
            $table->string('product_external_id', 128);
            $table->string('bookpress_subsite_id', 128);
            $table->bigInteger('ceiling_price')->defaultValue(0);
            $table->string('points_rate', 32)->defaultValue('0.0100');
            $table->bigInteger('fixed_points')->defaultValue(0);
            $table->string('calculation_mode', 32)->defaultValue('rate');
            $table->boolean('is_active')->defaultValue(true);
            $table->text('payload');
            $table->bigInteger('created_at');
            $table->bigInteger('updated_at');
            $table->index(['business_id', 'royalty_external_id', 'product_external_id']);
            $table->index(['business_id', 'royalty_external_id', 'bookpress_subsite_id']);
            $table->index(['business_id', 'royalty_external_id', 'is_active']);
        });
    }

    private function repo(): ProductCreditsRepository
    {
        return new ProductCreditsRepository($this->db, self::PREFIX);
    }

    public function test_save_and_find(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'product_external_id' => 'prod_001',
            'bookpress_subsite_id' => 'subsite_001',
            'ceiling_price' => 100000,
            'points_rate' => '0.0200',
            'fixed_points' => 0,
            'calculation_mode' => 'rate',
            'is_active' => true,
        ]);

        $found = $repo->findById('biz1', 'royalty_001', 'prod_001');

        $this->assertSame('prod_001', $found['product_external_id']);
        $this->assertSame('subsite_001', $found['bookpress_subsite_id']);
        $this->assertSame(100000, $found['ceiling_price']);
        $this->assertSame('0.0200', $found['points_rate']);
        $this->assertSame('rate', $found['calculation_mode']);
        $this->assertSame(1, $found['is_active']);
    }

    public function test_save_requires_product_external_id(): void
    {
        $repo = $this->repo();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('product_external_id is required');
        $repo->save('biz1', 'royalty_001', [
            'bookpress_subsite_id' => 'subsite_001',
            'ceiling_price' => 100000,
        ]);
    }

    public function test_find_by_royalty(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod1', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000]);
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod2', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 200000]);
        $repo->save('biz2', 'royalty_001', ['product_external_id' => 'prod3', 'bookpress_subsite_id' => 'sub2', 'ceiling_price' => 300000]);

        $all = $repo->findByRoyalty('biz1', 'royalty_001');
        $this->assertCount(2, $all);
    }

    public function test_find_by_subsite(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod1', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000]);
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod2', 'bookpress_subsite_id' => 'sub2', 'ceiling_price' => 200000]);
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod3', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 300000]);

        $sub1 = $repo->findBySubsite('biz1', 'royalty_001', 'sub1');
        $this->assertCount(2, $sub1);
        $this->assertSame('prod1', $sub1[0]['product_external_id']);
        $this->assertSame('prod3', $sub1[1]['product_external_id']);
    }

    public function test_get_credits_for_product(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', [
            'product_external_id' => 'prod_001',
            'bookpress_subsite_id' => 'subsite_001',
            'ceiling_price' => 100000,
            'points_rate' => '0.0150',
            'calculation_mode' => 'rate',
        ]);

        $credits = $repo->getCreditsForProduct('biz1', 'royalty_001', 'prod_001');

        $this->assertNotNull($credits);
        $this->assertSame('prod_001', $credits['product_external_id']);
        $this->assertSame('0.0150', $credits['points_rate']);

        // Non-existent
        $notFound = $repo->getCreditsForProduct('biz1', 'royalty_001', 'nonexistent');
        $this->assertNull($notFound);
    }

    public function test_update_status(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod_001', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000, 'is_active' => true]);

        $result = $repo->updateStatus('biz1', 'royalty_001', 'prod_001', false);
        $this->assertTrue($result);

        $found = $repo->findById('biz1', 'royalty_001', 'prod_001');
        $this->assertSame(0, $found['is_active']);
    }

    public function test_bulk_save(): void
    {
        $repo = $this->repo();
        $results = $repo->bulkSave('biz1', 'royalty_001', [
            ['product_external_id' => 'prod1', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000],
            ['product_external_id' => 'prod2', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 200000],
            ['product_external_id' => 'prod3', 'bookpress_subsite_id' => 'sub2', 'ceiling_price' => 300000],
        ]);

        $this->assertCount(3, $results);
        $this->assertSame('prod1', $results[0]['product_external_id']);
        $this->assertSame('prod2', $results[1]['product_external_id']);
        $this->assertSame('prod3', $results[2]['product_external_id']);

        // Verify all saved
        $all = $repo->findByRoyalty('biz1', 'royalty_001');
        $this->assertCount(3, $all);
    }

    public function test_search_with_filters(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod1', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000, 'calculation_mode' => 'rate', 'is_active' => true]);
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod2', 'bookpress_subsite_id' => 'sub2', 'ceiling_price' => 200000, 'calculation_mode' => 'fixed', 'is_active' => true]);
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod3', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 300000, 'calculation_mode' => 'hybrid', 'is_active' => false]);

        // Filter by subsite
        $found = $repo->search('biz1', 'royalty_001', ['bookpress_subsite_id' => 'sub1'], 0, 100);
        $this->assertSame(2, $found['total']);

        // Filter by product_external_id
        $found = $repo->search('biz1', 'royalty_001', ['product_external_id' => 'prod2'], 0, 100);
        $this->assertSame(1, $found['total']);

        // Filter by is_active
        $found = $repo->search('biz1', 'royalty_001', ['is_active' => false], 0, 100);
        $this->assertSame(1, $found['total']);

        // Filter by calculation_mode
        $found = $repo->search('biz1', 'royalty_001', ['calculation_mode' => 'fixed'], 0, 100);
        $this->assertSame(1, $found['total']);
    }

    public function test_delete(): void
    {
        $repo = $this->repo();
        $repo->save('biz1', 'royalty_001', ['product_external_id' => 'prod_001', 'bookpress_subsite_id' => 'sub1', 'ceiling_price' => 100000]);

        $result = $repo->delete('biz1', 'royalty_001', 'prod_001');
        $this->assertTrue($result);
        $this->assertNull($repo->findById('biz1', 'royalty_001', 'prod_001'));
    }
}