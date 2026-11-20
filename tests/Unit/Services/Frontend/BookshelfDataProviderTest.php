<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\BookshelfDataProvider;
use Cycle\Database\DatabaseInterface;
use PHPUnit\Framework\TestCase;

class BookshelfDataProviderTest extends TestCase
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

    public function testListFallsBackToDemoShelfWhenDbMissing(): void
    {
        $provider = new BookshelfDataProvider(null);
        $list = $provider->list();

        $this->assertTrue($list['isDemo']);
        $this->assertNotEmpty($list['books']);
        $this->assertSame($list['total'], $list['summary']['total']);
        $this->assertLessThanOrEqual(12, count($list['books']));

        // The demo shelf populates every filter bucket so no tab is empty.
        $this->assertGreaterThan(0, $list['summary']['unrated']);
        $this->assertGreaterThan(0, $list['summary']['listed']);
        $this->assertGreaterThan(0, $list['summary']['sold']);
    }

    public function testListFallsBackToDemoShelfWhenTableMissing(): void
    {
        $db = $this->createMock(DatabaseInterface::class);
        $db->method('hasTable')->willReturn(false);

        $provider = new BookshelfDataProvider($db);
        $list = $provider->list();

        $this->assertTrue($list['isDemo']);
        $this->assertNotEmpty($list['books']);
        $this->assertSame('all', $list['filter']);
    }

    public function testFilterReturnsOnlyMatchingBooks(): void
    {
        $provider = new BookshelfDataProvider(null);

        $listed = $provider->list('listed');
        $this->assertNotEmpty($listed['books']);
        foreach ($listed['books'] as $book) {
            $this->assertSame('listed', $book['status']);
        }

        $sold = $provider->list('sold');
        $this->assertNotEmpty($sold['books']);
        foreach ($sold['books'] as $book) {
            $this->assertSame('sold', $book['status']);
        }

        $unrated = $provider->list('unrated');
        $this->assertNotEmpty($unrated['books']);
        foreach ($unrated['books'] as $book) {
            $this->assertSame(0, (int) $book['rating']);
        }
    }

    public function testUnknownFilterFallsBackToAll(): void
    {
        $provider = new BookshelfDataProvider(null);

        $bogus = $provider->list('not-a-filter');
        $all = $provider->list('all');

        $this->assertSame('all', $bogus['filter']);
        $this->assertSame(count($all['books']), count($bogus['books']));
    }

    public function testSummaryCountsMatchShelfContents(): void
    {
        $provider = new BookshelfDataProvider(null);
        $list = $provider->list('all');

        // Filter totals are computed over the whole shelf (not the page),
        // so they must line up with the summary cards.
        $this->assertSame($list['summary']['total'], $list['total']);
        $this->assertSame($list['summary']['unrated'], $provider->list('unrated')['total']);
        $this->assertSame($list['summary']['listed'], $provider->list('listed')['total']);
        $this->assertSame($list['summary']['sold'], $provider->list('sold')['total']);
    }

    public function testPageClampsToAvailablePages(): void
    {
        $provider = new BookshelfDataProvider(null);

        $tooHigh = $provider->list('all', 99);
        $this->assertSame($tooHigh['pages'], $tooHigh['page']);

        $tooLow = $provider->list('all', -3);
        $this->assertSame(1, $tooLow['page']);

        $this->assertLessThanOrEqual(12, count($tooHigh['books']));
    }

    public function testMutationsFailWithoutDatabase(): void
    {
        $provider = new BookshelfDataProvider(null);

        $this->assertFalse($provider->rate('nhà-gia-kim', 5));
        $this->assertFalse($provider->setPass('nhà-gia-kim', 'listed'));
    }

    public function testSetPassRejectsUnknownStatus(): void
    {
        $provider = new BookshelfDataProvider(null);

        $this->assertFalse($provider->setPass('nhà-gia-kim', 'bogus'));
        $this->assertFalse($provider->setPass('', 'listed'));
    }

    public function testRateRejectsEmptyKey(): void
    {
        $provider = new BookshelfDataProvider(null);

        $this->assertFalse($provider->rate('', 5));
    }
}
