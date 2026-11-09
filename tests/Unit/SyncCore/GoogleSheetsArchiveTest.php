<?php

declare(strict_types=1);

namespace Tests\Unit\SyncCore;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Core\SyncCore\Archive\CsvSheetArchive;
use PrestoWorld\Core\SyncCore\Archive\GoogleSheetsArchive;

/**
 * Google Sheets webhook client — transport is injected, no network.
 */
class GoogleSheetsArchiveTest extends TestCase
{
    public function test_empty_batch_posts_nothing(): void
    {
        $called = false;
        $archive = new GoogleSheetsArchive('https://script.google.com/exec', static function () use (&$called): array {
            $called = true;

            return ['status' => 200, 'body' => '{}'];
        });

        $this->assertSame('', $archive->archive([]));
        $this->assertFalse($called);
    }

    public function test_posts_ordered_rows_and_returns_ref_from_json(): void
    {
        $captured = [];
        $archive = new GoogleSheetsArchive(
            'https://script.google.com/exec',
            static function (string $url, array $payload) use (&$captured): array {
                $captured = ['url' => $url, 'payload' => $payload];

                return ['status' => 200, 'body' => '{"ref":"Archive!A2:K3"}'];
            },
        );

        $ref = $archive->archive([$this->row(1), $this->row(2)]);

        $this->assertSame('Archive!A2:K3', $ref);
        $this->assertSame('https://script.google.com/exec', $captured['url']);
        $this->assertSame(CsvSheetArchive::HEADER, $captured['payload']['columns']);

        $rows = $captured['payload']['rows'];
        $this->assertCount(2, $rows);
        // Row shape follows HEADER: archived_at, platform, ..., payload.
        $this->assertSame('nhanh', $rows[0][1]);
        $this->assertSame('product', $rows[0][2]);
        $this->assertSame('ext-1', $rows[0][3]);
        $this->assertSame(1, $rows[0][6], 'version stays an int');
        $this->assertSame(2, $rows[1][6]);
        $this->assertSame('{"id":"ext-2"}', $rows[1][10]);
    }

    public function test_http_failure_throws_so_rows_stay_active(): void
    {
        $archive = new GoogleSheetsArchive(
            'https://script.google.com/exec',
            static fn (): array => ['status' => 500, 'body' => 'Internal error'],
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('HTTP 500');

        $archive->archive([$this->row(1)]);
    }

    public function test_missing_webhook_url_throws(): void
    {
        $archive = new GoogleSheetsArchive('  ');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('SYNC_SHEET_ARCHIVE_URL');

        $archive->archive([$this->row(1)]);
    }

    public function test_plain_text_body_becomes_the_reference(): void
    {
        $archive = new GoogleSheetsArchive(
            'https://script.google.com/exec',
            static fn (): array => ['status' => 200, 'body' => "Archive!A99\n"],
        );

        $this->assertSame('Archive!A99', $archive->archive([$this->row(1)]));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $version): array
    {
        return [
            'id' => $version,
            'platform' => 'nhanh',
            'resource' => 'product',
            'external_id' => 'ext-' . $version,
            'scope_type' => 'global',
            'scope_id' => '',
            'version' => $version,
            'synced_at' => time(),
            'expires_at' => time() + 90 * 86400,
            'mapping_id' => 9,
            'payload' => '{"id":"ext-' . $version . '"}',
        ];
    }
}
