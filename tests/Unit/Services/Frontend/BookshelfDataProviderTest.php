<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\BookTokenService;
use App\Services\Frontend\BookshelfDataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\MockDatabaseTrait;

/**
 * The shelf is derived ONLY from successfully purchased orders
 * (confirmed → delivered — no demo fallback), merged with per-book state
 * (rating/pass/price) and the permanent ownership token that gates passing.
 */
class BookshelfDataProviderTest extends TestCase
{
    use MockDatabaseTrait;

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

    public function testListIsEmptyWithoutDatabaseAndHasNoDemoFallback(): void
    {
        $provider = new BookshelfDataProvider(null);
        $list = $provider->list('all', 1, '1');

        $this->assertSame([], $list['books']);
        $this->assertSame(0, $list['summary']['total']);
        $this->assertSame(0, $list['total']);
        $this->assertArrayNotHasKey('isDemo', $list);
    }

    public function testListIsEmptyWhenTablesMissing(): void
    {
        $db = $this->mockDatabase([]);
        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $list = $provider->list('all', 1, '1');

        $this->assertSame([], $list['books']);
        $this->assertArrayNotHasKey('isDemo', $list);
    }

    public function testListIsEmptyWhenSignedOut(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_user_books' => true]);
        $this->queueRows('bow_orders', [
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]])],
        ]);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        foreach ([null, ''] as $signedOut) {
            $list = $provider->list('all', 1, $signedOut);
            $this->assertSame([], $list['books'], 'signed out → empty shelf, no demo');
            $this->assertSame(0, $list['summary']['total']);
        }
        // The orders table is never touched without a reader.
        $this->assertSame(
            [],
            array_filter($this->mockSelectWheres(), static fn (array $w): bool => $w['table'] === 'bow_orders'),
        );
    }

    public function testListScopesShelfToSignedInReader(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_users' => true]);
        $this->queueRows('bow_orders', [
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]])],
        ]);
        $this->queueRow('bow_users', ['phone' => '0912345678']);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $list = $provider->list('all', 1, '2');

        $this->assertCount(1, $list['books']);
        $wheres = $this->mockSelectWheres();

        $orderWheres = array_values(array_filter($wheres, static fn (array $w): bool => $w['table'] === 'bow_orders'));
        $this->assertSame(1, count($orderWheres), 'one scoped orders query');
        $this->assertInstanceOf(
            \Closure::class,
            $orderWheres[0]['args'][0] ?? null,
            'shelf orders are scoped to the reader (customer_id / customer_mobile)',
        );

        $userWheres = array_values(array_filter($wheres, static fn (array $w): bool => $w['table'] === 'bow_users'));
        $this->assertContains(['id', '2'], array_column($userWheres, 'args'), 'phone lookup for the reader');
    }

    public function testMutationsRequireSignedInReader(): void
    {
        $db = $this->mockDatabase(['bow_user_books' => true, 'bow_book_tokens' => true]);
        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        $this->assertFalse($provider->rate('nhà-giả-kim', 5, null));
        $this->assertFalse($provider->rate('nhà-giả-kim', 5, ''));
        $this->assertFalse($provider->setPass('nhà-giả-kim', 'owned', 0, null));
        $this->assertFalse($provider->setPass('nhà-giả-kim', 'owned', 0, ''));
        $this->assertSame([], $this->mockInserts());
        $this->assertSame([], $this->mockUpdates());
    }

    public function testListIncludesOnlySuccessfulOrdersAndDedupesTitles(): void
    {
        $json = static fn (string $name, int $price): string => json_encode([
            ['name' => $name, 'price' => $price],
        ]);

        $db = $this->mockDatabase(['bow_orders' => true]);
        $this->queueRows('bow_orders', [
            ['status' => 'delivered', 'items' => $json('Nhà giả kim', 129000)],
            ['status' => 'pending', 'items' => $json('Sách đang chờ', 99000)],
            ['status' => 'cancelled', 'items' => $json('Sách đã huỷ', 50000)],
            ['status' => 'shipped', 'items' => $json('Mắt biếc', 135000)],
            ['status' => 'processing', 'items' => $json('Bố già', 179000)],
            ['status' => 'draft', 'items' => $json('Bản nháp', 10000)],
            ['status' => 'refunded', 'items' => $json('Đã hoàn tiền', 20000)],
            ['status' => 'returned', 'items' => $json('Đã trả lại', 30000)],
            // Same title again in another successful order → deduped.
            ['status' => 'delivered', 'items' => $json('Nhà giả kim', 129000)],
        ]);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $list = $provider->list('all', 1, '1');

        $keys = array_column($list['books'], 'key');
        $this->assertSame(
            ['nhà-giả-kim', 'mắt-biếc', 'bố-già'],
            $keys,
            'only confirmed→delivered orders count, titles deduped by key',
        );
        $this->assertSame(3, $list['summary']['total']);
        $this->assertSame(3, $list['summary']['unrated']);
        $this->assertSame('Nhà giả kim', $list['books'][0]['title']);
        $this->assertSame(129000, $list['books'][0]['price']);
        // No token service rows → books default to untokenized (cannot pass).
        $this->assertSame('', $list['books'][0]['token']);
    }

    public function testListMergesStatePriceAndToken(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_users' => true,
            'bow_user_books' => true,
            'bow_book_tokens' => true,
        ]);
        $this->queueRows('bow_orders', [
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]])],
        ]);
        $this->queueRow('bow_users', ['id' => 1]);
        $this->queueRows('bow_user_books', [
            ['book_key' => 'nhà-giả-kim', 'rating' => 4, 'status' => 'listed', 'pass_price' => 129000],
        ]);
        $this->queueRows('bow_book_tokens', [
            ['book_key' => 'nhà-giả-kim', 'token' => 'abc123def456', 'owner_user_id' => 1],
        ]);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $list = $provider->list('all', 1, '1');

        $this->assertCount(1, $list['books']);
        $book = $list['books'][0];
        $this->assertSame(4, $book['rating']);
        $this->assertSame('listed', $book['status']);
        $this->assertSame(129000, $book['passPrice']);
        $this->assertSame('abc123def456', $book['token']);
        $this->assertSame(0, $list['summary']['unrated']);
        $this->assertSame(1, $list['summary']['listed']);
    }

    public function testFiltersAndSummary(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_users' => true,
            'bow_user_books' => true,
        ]);
        $this->queueRows('bow_orders', [
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Sách A', 'price' => 1]])],
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Sách B', 'price' => 2]])],
            ['status' => 'delivered', 'items' => json_encode([['name' => 'Sách C', 'price' => 3]])],
        ]);
        $this->queueRow('bow_users', ['id' => 1]);
        $this->queueRows('bow_user_books', [
            ['book_key' => 'sách-a', 'rating' => 5, 'status' => 'listed', 'pass_price' => 100],
            ['book_key' => 'sách-b', 'rating' => 0, 'status' => 'sold', 'pass_price' => 200],
            ['book_key' => 'sách-c', 'rating' => 0, 'status' => 'owned', 'pass_price' => 0],
        ]);

        $provider = new BookshelfDataProvider($db);

        $all = $provider->list('all', 1, '1');
        $this->assertSame(3, $all['summary']['total']);
        $this->assertSame(2, $all['summary']['unrated']);
        $this->assertSame(1, $all['summary']['listed']);
        $this->assertSame(1, $all['summary']['sold']);

        $listed = $provider->list('listed', 1, '1');
        $this->assertSame(['sách-a'], array_column($listed['books'], 'key'));
        $this->assertSame(1, $listed['total']);

        $sold = $provider->list('sold', 1, '1');
        $this->assertSame(['sách-b'], array_column($sold['books'], 'key'));

        $unrated = $provider->list('unrated', 1, '1');
        $this->assertSame(['sách-b', 'sách-c'], array_column($unrated['books'], 'key'));

        $bogus = $provider->list('not-a-filter', 1, '1');
        $this->assertSame('all', $bogus['filter']);
        $this->assertSame(3, $bogus['total']);
    }

    public function testRatePersistsClampedRatingAsInsertWhenStateMissing(): void
    {
        $db = $this->mockDatabase(['bow_user_books' => true]);

        $provider = new BookshelfDataProvider($db);

        $this->assertTrue($provider->rate('nhà-giả-kim', 9, '1'));
        $this->assertTrue($provider->rate('nhà-giả-kim', 0, '1'));

        $inserts = $this->mockInserts('bow_user_books');
        $this->assertCount(2, $inserts);
        $this->assertSame(5, $inserts[0]['values']['rating']);
        $this->assertSame('nhà-giả-kim', $inserts[0]['values']['book_key']);
        $this->assertSame('1', $inserts[0]['values']['user_id'], 'state belongs to the signed-in reader');
        $this->assertSame(1, $inserts[1]['values']['rating'], 'rating clamped up to 1');
    }

    public function testRateRejectsEmptyKey(): void
    {
        $db = $this->mockDatabase(['bow_user_books' => true]);
        $provider = new BookshelfDataProvider($db);

        $this->assertFalse($provider->rate('', 5, '1'));
        $this->assertSame([], $this->mockInserts());
    }

    public function testSetPassRejectsInvalidKeyOrStatus(): void
    {
        $provider = new BookshelfDataProvider(null);

        $this->assertFalse($provider->setPass('', 'listed', 1000, '1'));
        $this->assertFalse($provider->setPass('nhà-giả-kim', 'bogus', 1000, '1'));
    }

    public function testSetPassListingRequiresOwnershipToken(): void
    {
        $db = $this->mockDatabase([
            'bow_user_books' => true,
            'bow_book_tokens' => true,
        ]);
        // bow_book_tokens has no row → hasToken() false → listing blocked.

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        $this->assertFalse($provider->setPass('nhà-giả-kim', 'listed', 100000, '1'));
        $this->assertSame([], $this->mockInserts(), 'no state written when the token gate fails');
        $this->assertSame([], $this->mockUpdates());
    }

    public function testSetPassRejectsOutOfRangePrice(): void
    {
        $db = $this->mockDatabase([
            'bow_user_books' => true,
            'bow_book_tokens' => true,
        ]);
        $this->queueRow('bow_book_tokens', ['id' => 1, 'book_key' => 'nhà-giả-kim', 'owner_user_id' => 1]);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        $this->assertFalse($provider->setPass('nhà-giả-kim', 'listed', -1, '1'));
        $this->assertFalse($provider->setPass('nhà-giả-kim', 'listed', BookshelfDataProvider::MAX_PASS_PRICE + 1, '1'));
        $this->assertSame([], $this->mockUpdates());
    }

    public function testSetPassListedStoresDesiredPrice(): void
    {
        $db = $this->mockDatabase([
            'bow_user_books' => true,
            'bow_book_tokens' => true,
        ]);
        $this->queueRow('bow_book_tokens', ['id' => 1, 'book_key' => 'nhà-giả-kim', 'owner_user_id' => 1]);
        $this->queueRow('bow_user_books', ['id' => 7, 'user_id' => 1, 'book_key' => 'nhà-giả-kim']);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        $this->assertTrue($provider->setPass('nhà-giả-kim', 'listed', 150000, '1'));

        $updates = $this->mockUpdates('bow_user_books');
        $this->assertCount(1, $updates);
        $this->assertSame('listed', $updates[0]['set']['status']);
        $this->assertSame(150000, $updates[0]['set']['pass_price']);
        $this->assertNotNull($updates[0]['set']['listed_at']);
        $this->assertNull($updates[0]['set']['sold_at']);
        $this->assertSame([['id', 7]], $updates[0]['where']);
        // Listing has no token side-effect (still owned until sold).
        $this->assertSame([], $this->mockUpdates('bow_book_tokens'));
    }

    public function testSetPassSoldReleasesTokenAndOwnedClaimsItBack(): void
    {
        $db = $this->mockDatabase([
            'bow_user_books' => true,
            'bow_book_tokens' => true,
        ]);
        $this->queueRow('bow_user_books', ['id' => 7, 'user_id' => 1, 'book_key' => 'nhà-giả-kim']);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));

        $this->assertTrue($provider->setPass('nhà-giả-kim', 'sold', 0, '1'));
        $sold = $this->mockUpdates('bow_book_tokens');
        $this->assertCount(1, $sold);
        $this->assertSame(0, $sold[0]['set']['owner_user_id'], 'sold → token waits for the next buyer');
        $this->assertSame([['book_key', 'nhà-giả-kim']], $sold[0]['where']);

        $this->assertTrue($provider->setPass('nhà-giả-kim', 'owned', 0, '1'));
        $owned = $this->mockUpdates('bow_book_tokens');
        $this->assertCount(2, $owned);
        $this->assertSame(1, $owned[1]['set']['owner_user_id'], 'restore → token back to the reader');
    }

    public function testPassingFeedIsPublicAcrossReaders(): void
    {
        $db = $this->mockDatabase(['bow_user_books' => true]);
        $this->queueRows('bow_user_books', [
            ['book_key' => 'sách-a', 'pass_price' => 100000],
            ['book_key' => 'sách-b', 'pass_price' => 200000],
        ]);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $feed = $provider->passingFeed(5);

        $this->assertCount(2, $feed, 'listed books of ALL readers, no user context');
        $prices = array_column($feed, 'passPrice');
        sort($prices);
        $this->assertSame([100000, 200000], $prices, 'feed order is shuffled — compare as a set');
        // No owner filter: only the status predicate may be present.
        $userBookWheres = array_values(array_filter(
            $this->mockSelectWheres(),
            static fn (array $w): bool => $w['table'] === 'bow_user_books',
        ));
        $this->assertSame(
            [['status', 'listed']],
            array_column($userBookWheres, 'args'),
            'the public feed never filters by user_id',
        );
    }

    public function testUnlinkedListedBooksChecksAllReadersUnlessFiltered(): void
    {
        $db = $this->mockDatabase(['bow_user_books' => true]);
        $this->queueRows('bow_user_books', [
            ['book_key' => 'sách-a', 'pass_price' => 1],
            ['book_key' => 'sách-b', 'pass_price' => 2],
        ]);

        $provider = new BookshelfDataProvider($db);

        // null → every reader (admin data-link overview).
        $issues = $provider->unlinkedListedBooks();
        $this->assertCount(2, $issues);
        $wheres = array_values(array_filter(
            $this->mockSelectWheres(),
            static fn (array $w): bool => $w['table'] === 'bow_user_books',
        ));
        $this->assertSame([['status', 'listed']], array_column($wheres, 'args'));

        // Explicit id → scoped to that reader.
        $provider->unlinkedListedBooks(2);
        $wheres = array_values(array_filter(
            $this->mockSelectWheres(),
            static fn (array $w): bool => $w['table'] === 'bow_user_books',
        ));
        $this->assertContains(['user_id', 2], array_column($wheres, 'args'));
    }

    public function testHasTokenDelegatesToTokenService(): void
    {
        $db = $this->mockDatabase(['bow_book_tokens' => true]);
        // First fetch → row exists; second fetch → null (queue pops).
        $this->queueRow('bow_book_tokens', ['id' => 1, 'book_key' => 'nhà-giả-kim'], null);

        $provider = new BookshelfDataProvider($db, new BookTokenService($db));
        $this->assertTrue($provider->hasToken('nhà-giả-kim'));
        $this->assertFalse($provider->hasToken('sách-khác'));
        $this->assertFalse($provider->hasToken(''));

        $withoutTokens = new BookshelfDataProvider($db);
        $this->assertFalse($withoutTokens->hasToken('nhà-giả-kim'));
    }
}
