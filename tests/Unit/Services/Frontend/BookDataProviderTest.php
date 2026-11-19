<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\BookDataProvider;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\SelectQuery;
use PHPUnit\Framework\TestCase;

class BookDataProviderTest extends TestCase
{
    private string $previousPrefix;

    protected function setUp(): void
    {
        $this->previousPrefix = (string) (getenv('PW_TABLE_PREFIX') ?: '');
        putenv('PW_TABLE_PREFIX=bow_');
    }

    protected function tearDown(): void
    {
        putenv($this->previousPrefix === '' ? 'PW_TABLE_PREFIX' : 'PW_TABLE_PREFIX=' . $this->previousPrefix);
    }

    public function testFindBySlugReturnsMappedMasterWithVariants(): void
    {
        $masterQuery = $this->createMock(SelectQuery::class);
        $masterQuery->method('from')->willReturnSelf();
        $masterQuery->method('where')->willReturnSelf();
        $masterQuery->method('limit')->willReturnSelf();
        $masterQuery->method('fetchAll')->willReturn([$this->masterRow()]);

        $variantQuery = $this->createMock(SelectQuery::class);
        $variantQuery->method('from')->willReturnSelf();
        $variantQuery->method('where')->willReturnSelf();
        $variantQuery->method('orderBy')->willReturnSelf();
        $variantQuery->method('leftJoin')->willReturnSelf();
        $variantQuery->method('on')->willReturnSelf();
        $variantQuery->method('fetchAll')->willReturn([$this->variantRow()]);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturnMap([
            ['bow_product_masters', true],
            ['bow_product_variants', true],
            ['bow_suppliers', true],
            ['bow_channel_products', false],
        ]);
        $db->method('select')->willReturnOnConsecutiveCalls($masterQuery, $variantQuery);

        $provider = new BookDataProvider($db);
        $book = $provider->findBySlug('tu-sach-kien-thuc-the-he-moi-bo-sat');

        $this->assertNotNull($book);
        $this->assertSame('tu-sach-kien-thuc-the-he-moi-bo-sat', $book['slug']);
        $this->assertSame('Tủ sách kiến thức thế hệ mới', $book['title']);
        $this->assertSame(['Nguyễn Nhật Ánh'], $book['authors']);
        $this->assertSame('Kim Đồng', $book['publisher']);
        $this->assertSame(169000, $book['price']);

        $variants = $book['variants'];
        $this->assertCount(1, $variants);
        // Variant publisher falls back to the master publisher.
        $this->assertSame('Kim Đồng', $variants[0]['publisher']);
        $this->assertSame('Mới', $variants[0]['condition']);
        $this->assertSame('NXB Test', $variants[0]['supplier']);
        $this->assertSame(2020, $variants[0]['publicationYear']);
        // cover_price = 0 → no channel price → provider fallback price.
        $this->assertSame(0, $variants[0]['price']);
    }

    public function testFindBySlugRetriesWithNormalizedSlug(): void
    {
        $masterQuery = $this->createMock(SelectQuery::class);
        $masterQuery->method('from')->willReturnSelf();
        $masterQuery->method('where')->willReturnSelf();
        $masterQuery->method('limit')->willReturnSelf();
        // 1st: raw diacritic slug misses, 2nd: normalized ASCII slug hits.
        $masterQuery->method('fetchAll')->willReturnOnConsecutiveCalls([], [$this->masterRow()]);

        $variantQuery = $this->createMock(SelectQuery::class);
        $variantQuery->method('from')->willReturnSelf();
        $variantQuery->method('where')->willReturnSelf();
        $variantQuery->method('orderBy')->willReturnSelf();
        $variantQuery->method('fetchAll')->willReturn([]);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturnCallback(
            static fn (string $table): bool => in_array($table, ['bow_product_masters', 'bow_product_variants'], true),
        );
        $db->method('select')->willReturnOnConsecutiveCalls($masterQuery, $masterQuery, $variantQuery);

        $provider = new BookDataProvider($db);
        $book = $provider->findBySlug('Tu-sach');

        $this->assertNotNull($book);
        $this->assertSame('tu-sach-kien-thuc-the-he-moi-bo-sat', $book['slug']);
    }

    public function testFindBySlugReturnsNullWhenMissing(): void
    {
        $masterQuery = $this->createMock(SelectQuery::class);
        $masterQuery->method('from')->willReturnSelf();
        $masterQuery->method('where')->willReturnSelf();
        $masterQuery->method('limit')->willReturnSelf();
        $masterQuery->method('fetchAll')->willReturn([]);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        // Exact match + normalized retry both miss → two selects.
        $db->method('select')->willReturn($masterQuery);

        $provider = new BookDataProvider($db);

        $this->assertNull($provider->findBySlug('sach-khong-ton-tai'));
        $this->assertNull($provider->findBySlug(''));
    }

    public function testFindBySlugReturnsNullWithoutDatabase(): void
    {
        $provider = new BookDataProvider(null);

        $this->assertNull($provider->findBySlug('any-slug'));
    }

    /**
     * @return array<string, mixed>
     */
    private function masterRow(): array
    {
        return [
            'id' => 42,
            'slug' => 'tu-sach-kien-thuc-the-he-moi-bo-sat',
            'title' => 'Tủ sách kiến thức thế hệ mới',
            'subtitle' => '',
            'authors' => '["Nguyễn Nhật Ánh"]',
            'publisher' => 'Kim Đồng',
            'publication_year' => 2020,
            'isbn_13' => '9786042000000',
            'isbn_10' => '',
            'page_count' => 200,
            'language' => 'vi',
            'cover_image' => '',
            'description' => '',
            'meta_title' => '',
            'meta_description' => '',
            'content_templates' => '',
            'binding_type' => null,
            'status' => 'active',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function variantRow(): array
    {
        return [
            'id' => 700,
            'master_id' => 42,
            'sku' => 'SKU-001',
            'edition' => 1,
            'edition_name' => '',
            'publisher' => null,
            'publication_year' => 2020,
            'binding_type' => null,
            'item_condition' => 'new',
            'supplier_id' => '9',
            'cover_price' => 0,
            'supplier_name' => 'NXB Test',
        ];
    }
}
