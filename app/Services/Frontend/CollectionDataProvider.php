<?php

declare(strict_types=1);

namespace App\Services\Frontend;

use Cycle\Database\DatabaseInterface;

/**
 * Read/write model for the reader's collections (/collections).
 *
 * Rules that the UI relies on:
 *
 * - every reader has MANY collections, but exactly ONE default collection
 *   named "Yêu thích" (DEFAULT_NAME), created lazily on first visit;
 * - the default collection can never be renamed or deleted;
 * - collection names are unique per reader (case-insensitive);
 * - a collection holds book keys — the reader's own shelf books. Titles and
 *   covers are resolved from the shelf at render time, never duplicated here.
 *
 * All methods are per-reader: $userId is the signed-in account, and '' /
 * null means "signed out" (everything returns empty / not-ok).
 */
final class CollectionDataProvider
{
    /** Name of the one collection every reader always has. */
    public const DEFAULT_NAME = 'Yêu thích';

    /** Longest accepted collection name (mirrors the HTML maxlength). */
    public const MAX_NAME_LENGTH = 60;

    /** Cap per reader, so the collections page stays a curated list. */
    private const MAX_PER_USER = 30;

    /** Memoized hasTable() probe — Cycle re-queries information_schema per call. */
    private ?bool $tablesReady = null;

    public function __construct(
        private readonly ?DatabaseInterface $db,
    ) {}

    /**
     * Collections of one reader — the default "Yêu thích" first, then the
     * rest oldest-first. Creates the default collection when it is missing,
     * so a first-time reader always lands on a usable page.
     *
     * @return list<array{id: int, name: string, isDefault: bool, itemCount: int}>
     */
    public function list(string $userId): array
    {
        $this->ensureDefault($userId);

        $rows = $this->rows($userId);
        if ($rows === []) {
            return [];
        }

        $counts = $this->itemCounts(array_map(
            static fn (array $row): int => (int) $row['id'],
            $rows,
        ));

        $collections = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $collections[] = [
                'id' => $id,
                'name' => (string) ($row['name'] ?? ''),
                'isDefault' => (int) ($row['is_default'] ?? 0) === 1,
                'itemCount' => $counts[$id] ?? 0,
            ];
        }

        return $collections;
    }

    /**
     * Create a collection for $name.
     *
     * @return array{ok: bool, error: string, id: int|null}
     */
    public function create(string $userId, string $name): array
    {
        if (!$this->ready($userId)) {
            return $this->failCreate('Bạn cần đăng nhập để tạo bộ sưu tập.');
        }

        $name = $this->normalizeName($name);
        if ($name === null) {
            return $this->failCreate('Tên bộ sưu tập phải từ 1 đến ' . self::MAX_NAME_LENGTH . ' ký tự.');
        }

        $this->ensureDefault($userId);
        $existing = $this->rows($userId);

        if (count($existing) >= self::MAX_PER_USER) {
            return $this->failCreate('Bạn chỉ có thể tạo tối đa ' . self::MAX_PER_USER . ' bộ sưu tập.');
        }

        $taken = $this->nameTaken($existing, $name);
        if ($taken !== null) {
            return $this->failCreate('Đã có bộ sưu tập tên "' . $taken . '".');
        }

        $inserted = $this->insert($userId, $name, false);
        if (!$inserted['ok']) {
            return $this->failCreate('Không thể tạo bộ sưu tập lúc này.');
        }

        return ['ok' => true, 'error' => '', 'id' => $inserted['id']];
    }

    /**
     * Rename one of the reader's collections. The default collection is
     * protected: it always keeps the name "Yêu thích".
     *
     * @return array{ok: bool, error: string}
     */
    public function rename(string $userId, int $collectionId, string $name): array
    {
        if (!$this->ready($userId)) {
            return $this->fail('Bạn cần đăng nhập để đổi tên bộ sưu tập.');
        }

        $collection = $this->find($userId, $collectionId);
        if ($collection === null) {
            return $this->fail('Không tìm thấy bộ sưu tập.');
        }

        if ($collection['isDefault']) {
            return $this->fail('Bộ sưu tập "' . self::DEFAULT_NAME . '" là mặc định nên không thể đổi tên.');
        }

        $name = $this->normalizeName($name);
        if ($name === null) {
            return $this->fail('Tên bộ sưu tập phải từ 1 đến ' . self::MAX_NAME_LENGTH . ' ký tự.');
        }

        $others = array_values(array_filter(
            $this->rows($userId),
            static fn (array $row): bool => (int) $row['id'] !== $collectionId,
        ));

        $taken = $this->nameTaken($others, $name);
        if ($taken !== null) {
            return $this->fail('Đã có bộ sưu tập tên "' . $taken . '".');
        }

        if (!$this->renameTo($collectionId, $name)) {
            return $this->fail('Không thể đổi tên lúc này.');
        }

        return ['ok' => true, 'error' => ''];
    }

    /**
     * Delete a collection with its books. The default collection is
     * protected: it always keeps existing so the reader has a home for saves.
     *
     * @return array{ok: bool, error: string}
     */
    public function delete(string $userId, int $collectionId): array
    {
        if (!$this->ready($userId)) {
            return $this->fail('Bạn cần đăng nhập để xoá bộ sưu tập.');
        }

        $collection = $this->find($userId, $collectionId);
        if ($collection === null) {
            return $this->fail('Không tìm thấy bộ sưu tập.');
        }

        if ($collection['isDefault']) {
            return $this->fail('Bộ sưu tập "' . self::DEFAULT_NAME . '" là mặc định nên không thể xoá.');
        }

        try {
            $this->db?->delete($this->table('collection_items'), ['collection_id' => $collectionId])->run();
            $this->db?->delete($this->table('collections'), [
                'id' => $collectionId,
                'user_id' => $userId,
            ])->run();
        } catch (\Throwable) {
            return $this->fail('Không thể xoá lúc này.');
        }

        return ['ok' => true, 'error' => ''];
    }

    /**
     * Book keys of one collection, in the order they were added.
     *
     * @return list<array{key: string, createdAt: string}>
     */
    public function items(string $userId, int $collectionId): array
    {
        if (!$this->ready($userId) || !$this->owns($userId, $collectionId)) {
            return [];
        }

        try {
            $rows = $this->db?->select(['book_key', 'created_at'])
                ->from($this->table('collection_items'))
                ->where('collection_id', $collectionId)
                ->orderBy('created_at', 'ASC')
                ->orderBy('id', 'ASC')
                ->fetchAll() ?? [];
        } catch (\Throwable) {
            return [];
        }

        $items = [];
        foreach ($rows as $row) {
            $key = (string) ($row['book_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $items[] = ['key' => $key, 'createdAt' => (string) ($row['created_at'] ?? '')];
        }

        return $items;
    }

    /**
     * Add a shelf book to a collection (no-op when already there).
     *
     * The caller resolves title/cover from the reader's shelf; only the key
     * is stored so a renamed book never goes stale.
     *
     * @return array{ok: bool, error: string}
     */
    public function addItem(string $userId, int $collectionId, string $bookKey): array
    {
        if (!$this->ready($userId)) {
            return $this->fail('Bạn cần đăng nhập để thêm sách.');
        }

        $bookKey = trim($bookKey);
        if ($bookKey === '' || !$this->owns($userId, $collectionId)) {
            return $this->fail('Không tìm thấy bộ sưu tập.');
        }

        if ($this->hasItem($collectionId, $bookKey)) {
            return ['ok' => true, 'error' => ''];
        }

        try {
            $this->db?->insert($this->table('collection_items'))->values([
                'collection_id' => $collectionId,
                'book_key' => $bookKey,
                'created_at' => date('Y-m-d H:i:s'),
            ])->run();
        } catch (\Throwable) {
            return $this->fail('Không thể thêm sách lúc này.');
        }

        return ['ok' => true, 'error' => ''];
    }

    /**
     * Remove one book from a collection.
     *
     * @return array{ok: bool, error: string}
     */
    public function removeItem(string $userId, int $collectionId, string $bookKey): array
    {
        if (!$this->ready($userId) || !$this->owns($userId, $collectionId)) {
            return $this->fail('Không tìm thấy bộ sưu tập.');
        }

        $bookKey = trim($bookKey);
        if ($bookKey === '') {
            return ['ok' => true, 'error' => ''];
        }

        try {
            $this->db?->delete($this->table('collection_items'), [
                'collection_id' => $collectionId,
                'book_key' => $bookKey,
            ])->run();
        } catch (\Throwable) {
            return $this->fail('Không thể bỏ sách lúc này.');
        }

        return ['ok' => true, 'error' => ''];
    }

    /**
     * Create the reader's default "Yêu thích" collection when missing.
     * Safe to call on every request (one indexed lookup).
     */
    public function ensureDefault(string $userId): void
    {
        if (!$this->ready($userId)) {
            return;
        }

        try {
            $row = $this->db?->select(['id'])
                ->from($this->table('collections'))
                ->where('user_id', $userId)
                ->where('is_default', 1)
                ->run()
                ->fetch();

            if (is_array($row) && $row !== []) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $this->insert($userId, self::DEFAULT_NAME, true);
    }

    /**
     * One collection of this reader, or null when it is not theirs.
     *
     * @return array{id: int, name: string, isDefault: bool}|null
     */
    public function find(string $userId, int $collectionId): ?array
    {
        if (!$this->ready($userId) || $collectionId <= 0) {
            return null;
        }

        try {
            $row = $this->db?->select(['id', 'name', 'is_default'])
                ->from($this->table('collections'))
                ->where('id', $collectionId)
                ->where('user_id', $userId)
                ->run()
                ->fetch();
        } catch (\Throwable) {
            return null;
        }

        if (!is_array($row) || $row === []) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'name' => (string) ($row['name'] ?? ''),
            'isDefault' => (int) ($row['is_default'] ?? 0) === 1,
        ];
    }

    /**
     * @return list<array{id: int, name: string, is_default: int}>
     */
    private function rows(string $userId): array
    {
        if (!$this->ready($userId)) {
            return [];
        }

        try {
            $rows = $this->db?->select(['id', 'name', 'is_default'])
                ->from($this->table('collections'))
                ->where('user_id', $userId)
                ->orderBy('is_default', 'DESC')
                ->orderBy('created_at', 'ASC')
                ->orderBy('id', 'ASC')
                ->fetchAll() ?? [];
        } catch (\Throwable) {
            return [];
        }

        $collections = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $collections[] = [
                'id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'is_default' => (int) ($row['is_default'] ?? 0),
            ];
        }

        return $collections;
    }

    /**
     * Item counts per collection id (one query for the whole list).
     *
     * @param list<int> $collectionIds
     * @return array<int, int>
     */
    private function itemCounts(array $collectionIds): array
    {
        if ($collectionIds === []) {
            return [];
        }

        try {
            $rows = $this->db?->select('collection_id')
                ->from($this->table('collection_items'))
                ->where('collection_id', 'IN', $collectionIds)
                ->fetchAll() ?? [];
        } catch (\Throwable) {
            return [];
        }

        $counts = [];
        foreach ($rows as $row) {
            $id = (int) ($row['collection_id'] ?? 0);
            if ($id > 0) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
            }
        }

        return $counts;
    }

    private function owns(string $userId, int $collectionId): bool
    {
        return $collectionId > 0 && $this->find($userId, $collectionId) !== null;
    }

    private function hasItem(int $collectionId, string $bookKey): bool
    {
        try {
            $row = $this->db?->select(['id'])
                ->from($this->table('collection_items'))
                ->where('collection_id', $collectionId)
                ->where('book_key', $bookKey)
                ->run()
                ->fetch();

            return is_array($row) && $row !== [];
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Name of the collection already using $name (case-insensitive), or null
     * when the name is free.
     *
     * @param list<array{id: int, name: string, is_default: int}> $rows
     */
    private function nameTaken(array $rows, string $name): ?string
    {
        $needle = mb_strtolower($name);
        foreach ($rows as $row) {
            $existing = (string) ($row['name'] ?? '');

            if (mb_strtolower($existing) === $needle) {
                return $existing;
            }
        }

        return null;
    }

    /**
     * @return array{ok: bool, id: int|null} ok=false only when the insert failed;
     *         id is null when the row was written but could not be read back
     */
    private function insert(string $userId, string $name, bool $isDefault): array
    {
        $now = date('Y-m-d H:i:s');

        try {
            $this->db?->insert($this->table('collections'))->values([
                'user_id' => $userId,
                'name' => $name,
                'is_default' => $isDefault ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();
        } catch (\Throwable) {
            return ['ok' => false, 'id' => null];
        }

        // Read the id back instead of using lastInsertId(): the Cycle driver is
        // not PDO, and (user_id, name) is unique, so this is one indexed row.
        try {
            $row = $this->db?->select(['id'])
                ->from($this->table('collections'))
                ->where('user_id', $userId)
                ->where('name', $name)
                ->run()
                ->fetch();

            if (is_array($row) && isset($row['id'])) {
                return ['ok' => true, 'id' => (int) $row['id']];
            }
        } catch (\Throwable) {
            return ['ok' => true, 'id' => null];
        }

        return ['ok' => true, 'id' => null];
    }

    private function renameTo(int $collectionId, string $name): bool
    {
        try {
            $this->db?->update($this->table('collections'))
                ->set('name', $name)
                ->set('updated_at', date('Y-m-d H:i:s'))
                ->where('id', $collectionId)
                ->run();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Trim + collapse whitespace + length check; null when unusable. */
    private function normalizeName(string $name): ?string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        $length = mb_strlen($name);

        if ($length < 1 || $length > self::MAX_NAME_LENGTH) {
            return null;
        }

        return $name;
    }

    /**
     * A collection action needs a signed-in reader with the tables present.
     * user_id "0" is not an account (auto-increment starts at 1), so it counts
     * as signed out.
     */
    private function ready(string $userId): bool
    {
        if ($userId === '' || $userId === '0' || $this->db === null) {
            return false;
        }

        if ($this->tablesReady === null) {
            $this->tablesReady = $this->db->hasTable($this->table('collections'));
        }

        return $this->tablesReady;
    }

    /** @return non-empty-string */
    private function table(string $name): string
    {
        return $this->prefix() . $name;
    }

    /** @return non-empty-string */
    private function prefix(): string
    {
        $prefix = getenv('PW_TABLE_PREFIX');

        return is_string($prefix) && $prefix !== '' ? $prefix : 'pw_';
    }

    /**
     * @return array{ok: false, error: string}
     */
    private function fail(string $error): array
    {
        return ['ok' => false, 'error' => $error];
    }

    /**
     * @return array{ok: false, error: string, id: null}
     */
    private function failCreate(string $error): array
    {
        return ['ok' => false, 'error' => $error, 'id' => null];
    }
}