<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Frontend;

use App\Services\Frontend\CollectionDataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Support\MockDatabaseTrait;

/**
 * Collections are per-reader: many collections, but always exactly one
 * protected default ("Yêu thích") that can neither be renamed nor deleted.
 *
 * The select mock returns queued rows without evaluating WHERE, so scoping is
 * asserted on the recorded where() calls — the same approach
 * BookshelfDataProviderTest uses for the shelf.
 */
class CollectionDataProviderTest extends TestCase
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

    public function testListIsEmptyWithoutDatabaseOrWhenSignedOut(): void
    {
        $this->assertSame([], (new CollectionDataProvider(null))->list('1'));

        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $provider = new CollectionDataProvider($db);

        foreach (['', '0'] as $signedOut) {
            $this->assertSame([], $provider->list($signedOut));
            $this->assertSame([], $provider->items($signedOut, 1));
        }

        // Nothing is written for a signed-out visitor.
        $this->assertSame([], $this->mockInserts('bow_collections'));
    }

    public function testListCreatesTheDefaultCollectionOnce(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        // ensureDefault: no default row yet; after the insert the same (sticky)
        // row is returned, so rows() finds exactly the default collection.
        $this->queueRow('bow_collections', null, ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);
        $this->queueRows('bow_collections', [
            ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1],
        ]);

        $collections = (new CollectionDataProvider($db))->list('1');

        $this->assertCount(1, $collections);
        $this->assertSame(CollectionDataProvider::DEFAULT_NAME, $collections[0]['name']);
        $this->assertTrue($collections[0]['isDefault']);
        $this->assertSame(7, $collections[0]['id']);
        $this->assertSame(0, $collections[0]['itemCount']);

        $inserts = $this->mockInserts('bow_collections');
        $this->assertCount(1, $inserts, 'the default collection is inserted once');
        $this->assertSame(1, $inserts[0]['values']['is_default']);
        $this->assertSame(CollectionDataProvider::DEFAULT_NAME, $inserts[0]['values']['name']);
        $this->assertSame('1', (string) $inserts[0]['values']['user_id']);
    }

    public function testListOrdersTheDefaultFirstAndCountsItems(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        // Default already exists — no insert, straight to rows().
        $this->queueRow('bow_collections', ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);
        $this->queueRows('bow_collections', [
            ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1],
            ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0],
        ]);
        // Items of both collections: two in 8, none in 7.
        $this->queueRows('bow_collection_items', [
            ['collection_id' => 8],
            ['collection_id' => 8],
        ]);

        $collections = (new CollectionDataProvider($db))->list('1');

        $this->assertSame([], $this->mockInserts('bow_collections'), 'nothing inserted when the default exists');
        $this->assertSame([7, 8], array_column($collections, 'id'));
        $this->assertSame([0, 2], array_column($collections, 'itemCount'));
    }

    public function testCreateStoresATrimmedNameForTheReader(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', null, ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);
        $this->queueRows('bow_collections', [
            ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1],
        ]);

        $result = (new CollectionDataProvider($db))->create('42', "  Sách   cho con \n");

        $this->assertTrue($result['ok']);
        $this->assertSame('', $result['error']);

        $created = array_values(array_filter(
            $this->mockInserts('bow_collections'),
            static fn (array $row): bool => ($row['values']['name'] ?? '') === 'Sách cho con',
        ));

        $this->assertCount(1, $created, 'names are trimmed and whitespace-collapsed');
        $this->assertSame('42', (string) $created[0]['values']['user_id']);
        $this->assertSame(0, $created[0]['values']['is_default']);
    }

    public function testCreateRejectsBlankAndOversizedNames(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $provider = new CollectionDataProvider($db);

        foreach (['', '   ', str_repeat('a', CollectionDataProvider::MAX_NAME_LENGTH + 1)] as $name) {
            $result = $provider->create('1', $name);

            $this->assertFalse($result['ok'], 'name rejected');
            $this->assertNotSame('', $result['error']);
        }

        $this->assertSame([], $this->mockInserts('bow_collections'));
    }

    public function testCreateRejectsDuplicateNamesCaseInsensitively(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);
        $this->queueRows('bow_collections', [
            ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1],
            ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0],
        ]);

        $result = (new CollectionDataProvider($db))->create('1', 'sách cho con');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Sách cho con', $result['error']);

        // Nothing written: the default already exists and the duplicate is refused.
        $this->assertSame([], $this->mockInserts('bow_collections'));
    }

    public function testDefaultCollectionCannotBeRenamedOrDeleted(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);

        $provider = new CollectionDataProvider($db);

        $rename = $provider->rename('1', 7, 'Tủ riêng');
        $this->assertFalse($rename['ok']);
        $this->assertStringContainsString('mặc định', $rename['error']);

        $delete = $provider->delete('1', 7);
        $this->assertFalse($delete['ok']);
        $this->assertStringContainsString('mặc định', $delete['error']);

        $this->assertSame([], $this->mockUpdates('bow_collections'));
        $this->assertSame([], $this->mockDeletes('bow_collections'));
    }

    public function testRenameUpdatesTheGivenCollection(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        // find(8): not the default. rows(): the default plus collection 8.
        $this->queueRow('bow_collections', ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0]);
        $this->queueRows('bow_collections', [
            ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1],
            ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0],
        ]);

        $result = (new CollectionDataProvider($db))->rename('1', 8, 'Sách cho bé');

        $this->assertTrue($result['ok']);
        $updates = $this->mockUpdates('bow_collections');
        $this->assertCount(1, $updates);
        $this->assertSame('Sách cho bé', $updates[0]['set']['name']);

        // Scoped to collection 8.
        $this->assertContains(['id', 8], $updates[0]['where']);
    }

    public function testMutationsAreScopedToTheSignedInReader(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0]);
        $this->queueRows('bow_collections', [
            [['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0]],
        ]);

        $provider = new CollectionDataProvider($db);
        $provider->rename('77', 8, 'Tủ của tôi');

        // Collection reads are scoped by user_id, so one reader never sees
        // (or renames) another reader's collection.
        $wheres = array_values(array_filter(
            $this->mockSelectWheres(),
            static fn (array $w): bool => $w['table'] === 'bow_collections',
        ));

        $scoped = [];
        foreach ($wheres as $where) {
            if (($where['args'][0] ?? null) === 'user_id') {
                $scoped[] = $where['args'];
            }
        }

        $this->assertNotSame([], $wheres, 'the collection was looked up');
        $this->assertContains(['user_id', '77'], $scoped);

        $updates = $this->mockUpdates('bow_collections');
        $this->assertCount(1, $updates);
        $this->assertSame('Tủ của tôi', $updates[0]['set']['name']);
    }

    public function testItemsRoundTrip(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);
        $this->queueRows('bow_collection_items', [
            ['book_key' => 'nha-gia-kim', 'created_at' => '2026-11-23 10:00:00'],
        ]);

        $provider = new CollectionDataProvider($db);

        $this->assertTrue($provider->addItem('1', 7, 'nha-gia-kim')['ok']);

        $inserts = $this->mockInserts('bow_collection_items');
        $this->assertCount(1, $inserts);
        $this->assertSame(7, $inserts[0]['values']['collection_id']);
        $this->assertSame('nha-gia-kim', $inserts[0]['values']['book_key']);

        $items = $provider->items('1', 7);
        $this->assertCount(1, $items);
        $this->assertSame('nha-gia-kim', $items[0]['key']);
    }

    public function testRemoveItemDeletesTheRow(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 7, 'name' => 'Yêu thích', 'is_default' => 1]);

        $result = (new CollectionDataProvider($db))->removeItem('1', 7, 'nha-gia-kim');

        $this->assertTrue($result['ok']);
        $deletes = $this->mockDeletes('bow_collection_items');
        $this->assertCount(1, $deletes);
        $this->assertSame(['collection_id' => 7, 'book_key' => 'nha-gia-kim'], $deletes[0]['where']);
    }

    public function testDeleteRemovesItemsThenTheCollection(): void
    {
        $db = $this->mockDatabase(['bow_collections' => true, 'bow_collection_items' => true]);
        $this->queueRow('bow_collections', ['id' => 8, 'name' => 'Sách cho con', 'is_default' => 0]);

        $result = (new CollectionDataProvider($db))->delete('1', 8);

        $this->assertTrue($result['ok']);
        $this->assertSame(
            ['bow_collection_items', 'bow_collections'],
            array_column($this->mockDeletes(), 'table'),
            'items go first so no orphan rows are left behind',
        );
    }
}