<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PrestoWorld\Core\SyncCore\Archive\CsvSheetArchive;
use PrestoWorld\Core\SyncCore\Archive\PayloadArchiveService;
use PrestoWorld\Core\SyncCore\Domain\Contracts\SheetArchiveInterface;
use PrestoWorld\Core\SyncCore\Domain\Dto\SyncScope;

/**
 * Versioned payload storage + 90-day archive flow (sheet backup, then clear
 * the payload from the DB).
 */
class SyncPayloadArchiveTest extends ScopeDatabaseTestCase
{
    private const PLATFORM = 'nhanh';
    private const RESOURCE = 'product';

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrate();
        $this->migratePayloadVersions();
    }

    public function test_record_appends_incrementing_versions_with_90_day_ttl(): void
    {
        $scope = SyncScope::account('user-1');

        $first = $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1'], $scope);
        $second = $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1', 'name' => 'v2'], $scope);

        $this->assertSame(1, $first);
        $this->assertSame(2, $second);

        $rows = $this->payloadVersions()->findBetween(0, time() + 1, self::PLATFORM, 10, 0);
        $this->assertCount(2, $rows);

        $latest = $rows[0]; // newest synced_at first
        $this->assertSame(2, (int) $latest['version']);
        $this->assertSame('active', $latest['status']);
        $this->assertStringContainsString('"name":"v2"', (string) $latest['payload']);

        $expectedTtl = 90 * 86400;
        $this->assertSame((int) $latest['synced_at'] + $expectedTtl, (int) $latest['expires_at']);
    }

    public function test_versions_are_scoped_per_account(): void
    {
        $this->payloadVersions()->record(1, self::PLATFORM, self::RESOURCE, 'ext-1', ['v' => 1], SyncScope::account('user-1'));
        $this->payloadVersions()->record(2, self::PLATFORM, self::RESOURCE, 'ext-1', ['v' => 1], SyncScope::account('user-2'));

        $rows = $this->payloadVersions()->findBetween(0, time() + 1, self::PLATFORM, 10, 0);
        $this->assertCount(2, $rows);

        foreach ($rows as $row) {
            $this->assertSame(1, (int) $row['version'], 'each scope keeps its own version sequence');
        }
    }

    public function test_archive_moves_expired_rows_to_sheet_and_clears_payload(): void
    {
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1']);
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1', 'name' => 'v2']);
        $this->expireEverything();

        $sheet = new FakeSheetArchive();
        $service = new PayloadArchiveService($this->payloadVersions(), $sheet);

        $result = $service->archiveExpired();

        $this->assertSame(2, $result['pending']);
        $this->assertSame(2, $result['archived']);
        $this->assertSame('sheet:fake#1', $result['ref']);
        $this->assertCount(2, $sheet->batches[0]);

        $rows = $this->payloadVersions()->findBetween(0, time() + 1, self::PLATFORM, 10, 0);
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertSame('archived', $row['status']);
            $this->assertNull($row['payload'], 'payload lives in the sheet backup only');
            $this->assertSame('sheet:fake#1', $row['archive_ref']);
            $this->assertNotNull($row['archived_at']);
        }

        // Nothing left to archive on the next pass.
        $again = $service->archiveExpired();
        $this->assertSame(0, $again['pending']);
        $this->assertCount(1, $sheet->batches);
    }

    public function test_dry_run_reports_due_rows_without_writing(): void
    {
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1']);
        $this->expireEverything();

        $sheet = new FakeSheetArchive();
        $service = new PayloadArchiveService($this->payloadVersions(), $sheet);

        $result = $service->archiveExpired(500, true);

        $this->assertSame(1, $result['pending']);
        $this->assertSame(0, $result['archived']);
        $this->assertNull($result['ref']);
        $this->assertSame([], $sheet->batches);

        $rows = $this->payloadVersions()->findExpired();
        $this->assertCount(1, $rows, 'dry run leaves the rows active');
    }

    public function test_failed_sheet_write_leaves_rows_active_for_retry(): void
    {
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1']);
        $this->expireEverything();

        $sheet = new FakeSheetArchive();
        $sheet->fail = true;
        $service = new PayloadArchiveService($this->payloadVersions(), $sheet);

        try {
            $service->archiveExpired();
            $this->fail('Expected the sheet failure to propagate.');
        } catch (\RuntimeException $e) {
            $this->assertSame('sheet unavailable', $e->getMessage());
        }

        $rows = $this->payloadVersions()->findExpired();
        $this->assertCount(1, $rows, 'rows stay active until the backup succeeded');
        $this->assertNotNull($rows[0]['payload']);
    }

    public function test_stats_are_keyed_on_synced_at(): void
    {
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-1', ['id' => 'ext-1']);
        $this->payloadVersions()->record(7, self::PLATFORM, self::RESOURCE, 'ext-2', ['id' => 'ext-2']);
        $this->expireEverything();
        (new PayloadArchiveService($this->payloadVersions(), new FakeSheetArchive()))->archiveExpired();

        $stats = $this->payloadVersions()->stats(self::PLATFORM);

        $this->assertSame(2, $stats['total']);
        $this->assertSame(0, $stats['active']);
        $this->assertSame(0, $stats['pending_archive']);
        $this->assertSame(2, $stats['archived']);
        $this->assertNotNull($stats['first_synced_at']);
        $this->assertNotNull($stats['last_synced_at']);
        $this->assertLessThanOrEqual($stats['last_synced_at'], $stats['first_synced_at']);

        // Restricting the window excludes rows synced outside it.
        $windowed = $this->payloadVersions()->stats(self::PLATFORM, null, time() - 3600);
        $this->assertSame(0, $windowed['total']);
    }

    public function test_csv_sheet_archive_writes_one_file_per_day(): void
    {
        $dir = sys_get_temp_dir() . '/bookowl-archive-' . uniqid();
        $archive = new CsvSheetArchive($dir);

        $rows = $this->payloadVersions()->findExpired(); // empty on purpose
        $this->assertSame('', $archive->archive($rows));

        $row = [
            'platform' => 'nhanh',
            'resource' => 'product',
            'external_id' => 'ext-1',
            'scope_type' => 'account',
            'scope_id' => 'user-1',
            'version' => 3,
            'synced_at' => time(),
            'expires_at' => time(),
            'mapping_id' => 9,
            'payload' => '{"id":"ext-1","name":"Sách hay"}',
        ];

        $ref = $archive->archive([$row]);
        $file = $dir . '/sync-payloads-' . date('Y-m-d') . '.csv';

        $this->assertFileExists($file);
        $this->assertStringStartsWith('csv:sync-payloads-', $ref);
        $this->assertStringContainsString('#L2-L2', $ref);
        // Payload JSON lands RFC4180-escaped (quotes doubled inside the field).
        $content = (string) file_get_contents($file);
        $this->assertStringContainsString('Sách hay', $content);
        $this->assertStringContainsString('""id"":""ext-1""', $content);

        // Second batch appends below the header and reports the right range.
        $ref2 = $archive->archive([$row, $row]);
        $this->assertStringContainsString('#L3-L4', $ref2);
        $this->assertCount(4, array_filter(explode("\n", (string) file_get_contents($file)), fn ($l) => $l !== ''));

        @unlink($file);
        @rmdir($dir);
    }

    /** Force every active row past its TTL. */
    private function expireEverything(): void
    {
        $this->db->update(
            'pw_sync_payload_versions',
            ['expires_at' => time() - 60],
            ['status' => 'active'],
        )->run();
    }
}

/** Records every batch; can simulate a backup outage. */
final class FakeSheetArchive implements SheetArchiveInterface
{
    /** @var list<list<array<string, mixed>>> */
    public array $batches = [];

    public bool $fail = false;

    public function archive(array $rows): string
    {
        if ($this->fail) {
            throw new \RuntimeException('sheet unavailable');
        }

        $this->batches[] = $rows;

        return 'sheet:fake#' . count($this->batches);
    }
}
