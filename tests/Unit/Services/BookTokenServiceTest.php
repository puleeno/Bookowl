<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\BookKey;
use App\Services\BookTokenService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Support\MockDatabaseTrait;

/**
 * Ownership-token lifecycle: daemon mints tokens from successful orders,
 * tokens transfer between users on resell, and only the NEWEST order may
 * move a token (monotonic source_order_id guard).
 */
class BookTokenServiceTest extends TestCase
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

    public function testFetchAllKeysTokensByBookAndSkipsEmptyKeys(): void
    {
        $db = $this->mockDatabase(['bow_book_tokens' => true]);
        $this->queueRows('bow_book_tokens', [
            ['book_key' => 'nhà-giả-kim', 'token' => 'aaa111', 'owner_user_id' => 2],
            ['book_key' => '', 'token' => 'skipped', 'owner_user_id' => 1],
            ['book_key' => 'mắt-biếc', 'token' => 'bbb222', 'owner_user_id' => 0],
        ]);

        $tokens = (new BookTokenService($db))->fetchAll();

        $this->assertSame(
            [
                'nhà-giả-kim' => ['token' => 'aaa111', 'owner' => 2],
                'mắt-biếc' => ['token' => 'bbb222', 'owner' => 0],
            ],
            $tokens,
        );
    }

    public function testFetchAllEmptyWithoutTableOrDatabase(): void
    {
        $this->assertSame([], (new BookTokenService(null))->fetchAll());

        $db = $this->mockDatabase([]);
        $this->assertSame([], (new BookTokenService($db))->fetchAll());
    }

    public function testHasToken(): void
    {
        $db = $this->mockDatabase(['bow_book_tokens' => true]);
        $this->queueRow('bow_book_tokens', ['id' => 1], null);

        $service = new BookTokenService($db);
        $this->assertTrue($service->hasToken('nhà-giả-kim'));
        $this->assertFalse($service->hasToken('mắt-biếc'));
        $this->assertFalse($service->hasToken(''));

        $noTable = $this->mockDatabase([]);
        $this->assertFalse((new BookTokenService($noTable))->hasToken('nhà-giả-kim'));
    }

    public function testClaimPendingClaimsOnlySuccessfulUnclaimedOrders(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_book_token_orders' => true]);
        // 1st fetchAll on claims = stale sweep (none), 2nd = all claims (none).
        $this->queueRows('bow_book_token_orders', [], []);
        $this->queueRows('bow_orders', [
            ['id' => 1, 'status' => 'delivered'],
            ['id' => 2, 'status' => 'pending'],
            ['id' => 3, 'status' => 'cancelled'],
            ['id' => 4, 'status' => 'shipped'],
            ['id' => 5, 'status' => 'draft'],
        ]);

        $claimed = (new BookTokenService($db))->claimPending();

        $this->assertSame([1, 4], $claimed, 'confirmed→delivered only; pending/cancelled/draft skipped');

        $inserts = $this->mockInserts('bow_book_token_orders');
        $this->assertCount(2, $inserts);
        $this->assertSame(1, $inserts[0]['values']['order_id']);
        $this->assertNull($inserts[0]['values']['processed_at']);
        $this->assertSame(4, $inserts[1]['values']['order_id']);
        $this->assertSame([], $this->mockUpdates('bow_book_token_orders'));
    }

    public function testClaimPendingSkipsAlreadyClaimedOrders(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_book_token_orders' => true]);
        $this->queueRows('bow_book_token_orders', [], [['order_id' => 1]]);
        $this->queueRows('bow_orders', [
            ['id' => 1, 'status' => 'delivered'],
            ['id' => 2, 'status' => 'delivered'],
        ]);

        $claimed = (new BookTokenService($db))->claimPending();

        $this->assertSame([2], $claimed);
        $inserts = $this->mockInserts('bow_book_token_orders');
        $this->assertCount(1, $inserts);
        $this->assertSame(2, $inserts[0]['values']['order_id']);
    }

    public function testClaimPendingPrefiltersStatusAndClaimedIdsInSql(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_book_token_orders' => true]);
        $this->queueRows('bow_book_token_orders', [], [['order_id' => 1]]);
        $this->queueRows('bow_orders', [['id' => 2, 'status' => 'delivered']]);

        (new BookTokenService($db))->claimPending();

        // The scan must filter in SQL: bow_orders also holds synced POS rows
        // (numeric statuses) whose id-ASC window would hide newer website
        // orders, and already-claimed ids must leave the window entirely —
        // PHP-side skipping alone stalls once `limit` claimed rows pile up.
        $orderWheres = array_values(array_filter(
            $this->mockSelectWheres(),
            static fn (array $w): bool => $w['table'] === 'bow_orders',
        ));
        $this->assertContains(
            ['status', 'IN', ['confirmed', 'processing', 'shipped', 'delivered']],
            array_column($orderWheres, 'args'),
            'successful-status prefilter must run in SQL',
        );
        $this->assertContains(
            ['id', 'NOT IN', [1]],
            array_column($orderWheres, 'args'),
            'claimed ids must be excluded in SQL so the window stays unclaimed',
        );
    }

    public function testClaimPendingReclaimsStaleUnprocessedClaims(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_book_token_orders' => true]);
        // 1st fetchAll = stale sweep returns an old unprocessed claim.
        $this->queueRows('bow_book_token_orders', [['order_id' => 9]], []);
        $this->queueRows('bow_orders', []);

        $claimed = (new BookTokenService($db))->claimPending();

        $this->assertSame([9], $claimed, 'failed job self-heals via the stale sweep');
        $updates = $this->mockUpdates('bow_book_token_orders');
        $this->assertCount(1, $updates);
        $this->assertArrayHasKey('enqueued_at', $updates[0]['set']);
        $this->assertSame([['order_id', 9]], $updates[0]['where']);
        $this->assertSame([], $this->mockInserts('bow_book_token_orders'));
    }

    public function testClaimPendingReturnsEmptyWhenTablesMissing(): void
    {
        $db = $this->mockDatabase([]);
        $this->assertSame([], (new BookTokenService($db))->claimPending());
        $this->assertSame([], (new BookTokenService(null))->claimPending());
    }

    public function testUnclaimRemovesClaimRow(): void
    {
        $db = $this->mockDatabase(['bow_book_token_orders' => true]);
        $service = new BookTokenService($db);

        $service->unclaim(5);
        $deletes = $this->mockDeletes('bow_book_token_orders');
        $this->assertCount(1, $deletes);
        $this->assertSame(['order_id' => 5], $deletes[0]['where']);

        $service->unclaim(0);
        $this->assertCount(1, $this->mockDeletes('bow_book_token_orders'), 'invalid id ignored');
    }

    public function testProcessOrderMintsTokenPerPurchasedBook(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_book_tokens' => true,
            'bow_book_token_orders' => true,
        ]);
        $this->queueRow('bow_orders', [
            'id' => 10,
            'status' => 'delivered',
            'customer_id' => '2',
            'items' => json_encode([
                ['name' => 'Nhà giả kim', 'price' => 129000],
                ['name' => 'Mắt biếc', 'price' => 135000],
            ]),
        ]);

        (new BookTokenService($db))->processOrder(10);

        $inserts = $this->mockInserts('bow_book_tokens');
        $this->assertCount(2, $inserts);

        $first = $inserts[0]['values'];
        $this->assertSame('nhà-giả-kim', $first['book_key']);
        $this->assertSame(2, $first['owner_user_id'], 'token owner = order customer');
        $this->assertSame(10, $first['minted_order_id']);
        $this->assertSame(10, $first['source_order_id']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $first['token']);
        $this->assertSame('mắt-biếc', $inserts[1]['values']['book_key']);

        // Claim settled so the scan never re-enqueues this order.
        $updates = $this->mockUpdates('bow_book_token_orders');
        $this->assertCount(1, $updates);
        $this->assertArrayHasKey('processed_at', $updates[0]['set']);
        $this->assertSame([['order_id', 10]], $updates[0]['where']);
    }

    public function testProcessOrderTransfersExistingTokenToNewBuyer(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_book_tokens' => true,
            'bow_book_token_orders' => true,
        ]);
        $this->queueRow('bow_orders', [
            'id' => 10,
            'status' => 'delivered',
            'customer_id' => '5',
            'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]]),
        ]);
        $this->queueRow('bow_book_tokens', ['id' => 3, 'owner_user_id' => 1, 'source_order_id' => 9]);

        (new BookTokenService($db))->processOrder(10);

        $this->assertSame([], $this->mockInserts('bow_book_tokens'), 'token follows the book, never re-minted');
        $updates = $this->mockUpdates('bow_book_tokens');
        $this->assertCount(1, $updates);
        $this->assertSame(5, $updates[0]['set']['owner_user_id']);
        $this->assertSame(10, $updates[0]['set']['source_order_id']);
        $this->assertSame([['id', 3]], $updates[0]['where']);
    }

    public function testProcessOrderIgnoresOlderOrderForMonotonicGuard(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_book_tokens' => true,
            'bow_book_token_orders' => true,
        ]);
        // Job for order 15 arrives AFTER order 20 already moved the token.
        $this->queueRow('bow_orders', [
            'id' => 15,
            'status' => 'delivered',
            'customer_id' => '7',
            'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]]),
        ]);
        $this->queueRow('bow_book_tokens', ['id' => 3, 'owner_user_id' => 5, 'source_order_id' => 20]);

        (new BookTokenService($db))->processOrder(15);

        $this->assertSame([], $this->mockInserts('bow_book_tokens'));
        $this->assertSame([], $this->mockUpdates('bow_book_tokens'), 'older job must not undo the newer transfer');
        // Claim still settles — the scan should stop requeueing this order.
        $this->assertCount(1, $this->mockUpdates('bow_book_token_orders'));
    }

    public function testProcessOrderSkipsUnsuccessfulOrderButSettlesClaim(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_book_tokens' => true,
            'bow_book_token_orders' => true,
        ]);
        $this->queueRow('bow_orders', [
            'id' => 3,
            'status' => 'pending',
            'customer_id' => '2',
            'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]]),
        ]);

        (new BookTokenService($db))->processOrder(3);

        $this->assertSame([], $this->mockInserts('bow_book_tokens'));
        $this->assertSame([], $this->mockUpdates('bow_book_tokens'));
        $this->assertCount(1, $this->mockUpdates('bow_book_token_orders'));
    }

    public function testProcessOrderSettlesClaimWhenOrderVanished(): void
    {
        $db = $this->mockDatabase(['bow_orders' => true, 'bow_book_token_orders' => true]);
        $this->queueRow('bow_orders', null);

        (new BookTokenService($db))->processOrder(42);

        $updates = $this->mockUpdates('bow_book_token_orders');
        $this->assertCount(1, $updates);
        $this->assertSame([['order_id', 42]], $updates[0]['where']);
    }

    public function testProcessOrderFallsBackToLatestActiveUserForManualOrders(): void
    {
        $db = $this->mockDatabase([
            'bow_orders' => true,
            'bow_book_tokens' => true,
            'bow_book_token_orders' => true,
            'bow_users' => true,
        ]);
        $this->queueRow('bow_orders', [
            'id' => 8,
            'status' => 'confirmed',
            'customer_id' => '', // manual/POS order without a customer id
            'items' => json_encode([['name' => 'Nhà giả kim', 'price' => 129000]]),
        ]);
        $this->queueRow('bow_users', ['id' => 4]);

        (new BookTokenService($db))->processOrder(8);

        $inserts = $this->mockInserts('bow_book_tokens');
        $this->assertCount(1, $inserts);
        $this->assertSame(4, $inserts[0]['values']['owner_user_id']);
        $this->assertSame(4, $inserts[0]['values']['minted_user_id']);
    }

    public function testProcessOrderValidatesArgumentsAndTables(): void
    {
        $service = new BookTokenService(null);

        $this->expectException(InvalidArgumentException::class);
        $service->processOrder(0);
    }

    public function testProcessOrderThrowsWhenOrdersTableMissing(): void
    {
        $db = $this->mockDatabase([]);

        $this->expectException(RuntimeException::class);
        (new BookTokenService($db))->processOrder(1);
    }

    public function testReleaseAndClaimBackCirculateOwnership(): void
    {
        $db = $this->mockDatabase(['bow_book_tokens' => true]);
        $service = new BookTokenService($db);

        $service->release('nhà-giả-kim');
        $service->claimBack('nhà-giả-kim', 7);
        $service->claimBack('nhà-giả-kim', 0); // invalid owner → ignored
        $service->release('');

        $updates = $this->mockUpdates('bow_book_tokens');
        $this->assertCount(2, $updates);
        $this->assertSame(0, $updates[0]['set']['owner_user_id'], 'sold → waits for the next buyer');
        $this->assertSame([['book_key', 'nhà-giả-kim']], $updates[0]['where']);
        $this->assertSame(7, $updates[1]['set']['owner_user_id'], 'claim back to the reader');
    }

    public function testSuccessStatusesMatchShelfRule(): void
    {
        // The daemon and the shelf share BookKey — a drift here would mint
        // tokens for books the shelf never shows (or vice versa).
        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->assertTrue(BookKey::isSuccessful($status));
            $this->assertTrue(BookKey::isSuccessful(strtoupper($status)));
        }

        foreach (['draft', 'pending', 'cancelled', 'returned', 'refunded', ''] as $status) {
            $this->assertFalse(BookKey::isSuccessful($status));
        }
    }
}
