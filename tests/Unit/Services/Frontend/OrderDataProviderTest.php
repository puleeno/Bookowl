<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\OrderDataProvider;
use Cycle\Database\DatabaseInterface;
use Cycle\Database\Query\SelectQuery;
use Cycle\Database\StatementInterface;
use PHPUnit\Framework\TestCase;

class OrderDataProviderTest extends TestCase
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

    public function testListFallsBackToDemoOrdersWhenTableMissing(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(false);

        $provider = new OrderDataProvider($db);
        $list = $provider->list();

        $this->assertTrue($list['isDemo']);
        $this->assertNotEmpty($list['orders']);
        $this->assertSame(count($list['orders']), $list['summary']['total']);
    }

    public function testListFallsBackToDemoOrdersWhenDatabaseUnavailable(): void
    {
        $provider = new OrderDataProvider(null);
        $list = $provider->list();

        $this->assertTrue($list['isDemo']);
        $this->assertNotEmpty($list['orders']);
    }

    public function testSummaryGroupsDemoOrders(): void
    {
        $provider = new OrderDataProvider(null);
        $list = $provider->list();

        $summary = $list['summary'];
        $this->assertSame(count($list['orders']), $summary['total']);
        $this->assertSame(
            $summary['total'],
            $summary['active'] + $summary['delivered'] + $summary['cancelled'],
        );
        $this->assertGreaterThan(0, $summary['active']);
        $this->assertGreaterThan(0, $summary['delivered']);
        $this->assertGreaterThan(0, $summary['cancelled']);
    }

    public function testStatusFilterReturnsOnlyMatchingGroup(): void
    {
        $provider = new OrderDataProvider(null);

        $delivered = $provider->list('delivered');
        $this->assertNotEmpty($delivered['orders']);
        foreach ($delivered['orders'] as $order) {
            $this->assertSame('delivered', $order['status']);
        }

        $cancelled = $provider->list('cancelled');
        $this->assertNotEmpty($cancelled['orders']);
        foreach ($cancelled['orders'] as $order) {
            $this->assertContains($order['status'], ['cancelled', 'returned', 'refunded']);
        }

        $all = $provider->list('all');
        $this->assertSame(
            count($all['orders']),
            count($delivered['orders']) + count($cancelled['orders']) + count($provider->list('active')['orders']),
        );
    }

    public function testUnknownStatusFilterFallsBackToAll(): void
    {
        $provider = new OrderDataProvider(null);

        $bogus = $provider->list('not-a-status');
        $all = $provider->list('all');

        $this->assertSame('all', $bogus['status']);
        $this->assertSame(count($all['orders']), count($bogus['orders']));
    }

    public function testPageClampsToBounds(): void
    {
        $provider = new OrderDataProvider(null);

        $this->assertSame(1, $provider->list('all', 0)['page']);
        $this->assertSame(1, $provider->list('all', 999)['page']);
    }

    public function testMapOrderDecodesRowWithVietnameseLabels(): void
    {
        $provider = new OrderDataProvider(null);

        $order = $provider->mapOrder([
            'code' => 'ORD20261120-ABC123',
            'status' => 'shipped',
            'source' => 'website',
            'items' => json_encode([
                ['name' => 'Mắt biếc', 'qty' => 2, 'price' => 135000],
            ]),
            'subtotal' => 270000,
            'shipping_fee' => 25000,
            'discount_total' => 0,
            'total' => 0, // derived when missing
            'customer_name' => 'Minh Anh',
            'created_at' => 1795000000,
        ]);

        $this->assertSame('ORD20261120-ABC123', $order['code']);
        $this->assertSame('shipped', $order['status']);
        $this->assertSame('Đang giao', $order['statusLabel']);
        $this->assertSame('indigo', $order['statusTone']);
        $this->assertSame('Website', $order['sourceLabel']);
        $this->assertSame(295000, $order['total']);
        $this->assertSame(2, $order['itemCount']);
        $this->assertCount(1, $order['items']);
        $this->assertSame('Mắt biếc', $order['items'][0]['name']);
        $this->assertSame(2, $order['items'][0]['qty']);
        $this->assertNotSame('—', $order['createdLabel']);
    }

    public function testMapOrderToleratesBrokenItemsJson(): void
    {
        $provider = new OrderDataProvider(null);

        $order = $provider->mapOrder([
            'code' => 'ORD-BROKEN',
            'status' => 'unknown-status',
            'items' => '{not json',
            'created_at' => 0,
        ]);

        $this->assertSame([], $order['items']);
        $this->assertSame(0, $order['itemCount']);
        $this->assertSame('slate', $order['statusTone']);
        $this->assertSame('—', $order['createdLabel']);
    }

    public function testFetchOrdersReadsBowOrdersTableWhenPresent(): void
    {
        $row = [
            'code' => 'ORD-REAL-1',
            'status' => 'delivered',
            'source' => 'pos',
            'items' => '',
            'subtotal' => 100000,
            'shipping_fee' => 0,
            'discount_total' => 0,
            'total' => 100000,
            'customer_name' => 'Khách lẻ',
            'created_at' => 1795000000,
        ];

        // userPhone() runs its own select() on the same mock before the
        // orders query, so where()/run()/fetch() must chain too.
        $statement = $this->createMock(StatementInterface::class);
        $statement->method('fetch')->willReturn(null);

        $query = $this->createMock(SelectQuery::class);
        $query->method('from')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('limit')->willReturnSelf();
        $query->method('fetchAll')->willReturn([$row]);
        $query->method('run')->willReturn($statement);

        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(true);
        $db->method('select')->willReturn($query);

        $provider = new OrderDataProvider($db);
        // list() only reads real orders when a userId is passed (no user →
        // demo fallback), so pass one to exercise the table path.
        $list = $provider->list('all', 1, '2');

        $this->assertFalse($list['isDemo']);
        $this->assertCount(1, $list['orders']);
        $this->assertSame('ORD-REAL-1', $list['orders'][0]['code']);
        $this->assertSame('Cửa hàng', $list['orders'][0]['sourceLabel']);
        $this->assertSame(1, $list['summary']['delivered']);
    }
}
