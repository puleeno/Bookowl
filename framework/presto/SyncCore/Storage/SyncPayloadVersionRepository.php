<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Storage;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;

/**
 * Versioned raw payloads (one row per sync of one reference).
 *
 * Rows are append-only while active; once past their 90-day TTL the archive
 * service moves them to the sheet backup, clears `payload` and flips
 * `status` to archived. Statistics are keyed on `synced_at`.
 */
final class SyncPayloadVersionRepository
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    /** Payload retention in days — after that the sheet backup owns it. */
    public const TTL_DAYS = 90;

    public function __construct(
        private DatabaseInterface $db,
        private string $prefix = 'pw_',
    ) {
    }

    /**
     * Append one payload version for a reference. Version = previous + 1 for
     * the same (platform, scope, resource, external_id) key.
     *
     * @param mixed $payload raw platform payload — an array is JSON-encoded,
     *                        a string is stored as received
     *
     * @return int the new version number
     */
    public function record(
        int $mappingId,
        string $platform,
        string $resource,
        string $externalId,
        mixed $payload,
        ?SyncScope $scope = null,
    ): int {
        if ($externalId === '') {
            return 0;
        }

        $scope ??= SyncScope::global();
        $now = time();
        $table = $this->table('sync_payload_versions');

        $last = $this->db->select('version')->from($table)
            ->where('platform', $platform)
            ->where('resource', $resource)
            ->where('external_id', substr($externalId, 0, 96))
            ->where('scope_type', $scope->type->value)
            ->where('scope_id', $scope->id)
            ->orderBy('version', 'DESC')
            ->limit(1)
            ->run()->fetch();

        $version = $last === false ? 1 : (int) ((array) $last)['version'] + 1;

        $this->db->insert($table)->values([
            'mapping_id' => $mappingId,
            'platform' => substr($platform, 0, 48),
            'scope_type' => $scope->type->value,
            'scope_id' => $scope->id,
            'resource' => substr($resource, 0, 96),
            'external_id' => substr($externalId, 0, 96),
            'version' => $version,
            'payload' => $this->encodePayload($payload),
            'synced_at' => $now,
            'expires_at' => $now + self::TTL_DAYS * 86400,
            'status' => self::STATUS_ACTIVE,
            'archived_at' => null,
            'archive_ref' => null,
            'created_at' => $now,
        ])->run();

        return $version;
    }

    /**
     * Active rows whose TTL has passed, oldest first — the archive queue.
     *
     * @return list<array<string, mixed>>
     */
    public function findExpired(int $limit = 500, ?int $now = null): array
    {
        $now ??= time();
        $limit = max(1, $limit);

        $rows = $this->db->select('*')->from($this->table('sync_payload_versions'))
            ->where('status', self::STATUS_ACTIVE)
            ->where('expires_at', '<=', $now)
            ->orderBy('expires_at', 'ASC')
            ->limit($limit)
            ->run()->fetchAll();

        return array_map(static fn ($row): array => (array) $row, $rows);
    }

    /**
     * Move one row to the sheet backup: drop the payload (the sheet is the
     * backup of record) and flag it archived.
     */
    public function markArchived(int $id, string $archiveRef, ?int $now = null): bool
    {
        $updated = $this->db->update($this->table('sync_payload_versions'), [
            'status' => self::STATUS_ARCHIVED,
            'archived_at' => $now ?? time(),
            'archive_ref' => substr($archiveRef, 0, 512),
            'payload' => null,
        ], ['id' => $id])->run();

        return $updated > 0;
    }

    /**
     * Rows synced within [from, to] (unix seconds, inclusive), newest first.
     * Used by processing/statistics flows keyed on synced_at.
     *
     * @return list<array<string, mixed>>
     */
    public function findBetween(int $from, int $to, ?string $platform = null, int $limit = 100, int $offset = 0): array
    {
        $query = $this->db->select('*')->from($this->table('sync_payload_versions'))
            ->where('synced_at', '>=', $from)
            ->where('synced_at', '<=', $to)
            ->orderBy('synced_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->offset(max(0, $offset))
            ->limit(max(1, $limit));

        if ($platform !== null && $platform !== '') {
            $query->where('platform', $platform);
        }

        $rows = $query->run()->fetchAll();

        return array_map(static fn ($row): array => (array) $row, $rows);
    }

    /**
     * Statistics keyed on synced_at. Null range/platform = no restriction;
     * a null scope counts every scope (admin view), pass an explicit scope
     * to restrict to one account.
     *
     * @return array{
     *     total: int,
     *     active: int,
     *     archived: int,
     *     pending_archive: int,
     *     first_synced_at: int|null,
     *     last_synced_at: int|null,
     * }
     */
    public function stats(
        ?string $platform = null,
        ?int $from = null,
        ?int $to = null,
        ?SyncScope $scope = null,
    ): array {
        $now = time();

        $base = fn () => $this->applyFilters(
            $this->db->select('*')->from($this->table('sync_payload_versions')),
            $platform,
            $from,
            $to,
            $scope,
        );

        $activeQuery = $base()->where('status', self::STATUS_ACTIVE);
        $archivedQuery = $base()->where('status', self::STATUS_ARCHIVED);
        $pendingQuery = $base()
            ->where('status', self::STATUS_ACTIVE)
            ->where('expires_at', '<=', $now);

        $first = $base()->orderBy('synced_at', 'ASC')->limit(1)->run()->fetch();
        $last = $base()->orderBy('synced_at', 'DESC')->limit(1)->run()->fetch();

        return [
            'total' => (int) $base()->count(),
            'active' => (int) $activeQuery->count(),
            'archived' => (int) $archivedQuery->count(),
            'pending_archive' => (int) $pendingQuery->count(),
            'first_synced_at' => $first === false ? null : (int) ((array) $first)['synced_at'],
            'last_synced_at' => $last === false ? null : (int) ((array) $last)['synced_at'],
        ];
    }

    /**
     * @param \Cycle\Database\Query\SelectQuery $query
     *
     * @return \Cycle\Database\Query\SelectQuery
     */
    private function applyFilters(
        $query,
        ?string $platform,
        ?int $from,
        ?int $to,
        ?SyncScope $scope,
    ) {
        if ($platform !== null && $platform !== '') {
            $query->where('platform', $platform);
        }
        if ($from !== null) {
            $query->where('synced_at', '>=', $from);
        }
        if ($to !== null) {
            $query->where('synced_at', '<=', $to);
        }
        if ($scope !== null) {
            $query
                ->where('scope_type', $scope->type->value)
                ->where('scope_id', $scope->id);
        }

        return $query;
    }

    private function encodePayload(mixed $payload): ?string
    {
        if ($payload === null) {
            return null;
        }
        if (is_string($payload)) {
            return $payload;
        }

        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function table(string $name): string
    {
        return $this->prefix . $name;
    }
}
