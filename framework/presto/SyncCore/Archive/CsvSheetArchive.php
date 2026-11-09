<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Archive;

use PrestoWorld\Core\SyncCore\Domain\Contracts\SheetArchiveInterface;

/**
 * Placeholder sheet backup: appends one CSV file per day under
 * storage/archive/sync-payloads-YYYY-MM-DD.csv.
 *
 * Stands in for Google Sheets until credentials arrive — same contract, so
 * PayloadArchiveService and `sync:archive-expired` do not change when the
 * real client is bound.
 */
final class CsvSheetArchive implements SheetArchiveInterface
{
    /** @var list<string> */
    public const HEADER = [
        'archived_at',
        'platform',
        'resource',
        'external_id',
        'scope_type',
        'scope_id',
        'version',
        'synced_at',
        'expires_at',
        'mapping_id',
        'payload',
    ];

    public function __construct(private string $directory)
    {
    }

    public function archive(array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        $dir = rtrim($this->directory, '/');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('Cannot create archive directory %s', $dir));
        }

        $file = $dir . '/sync-payloads-' . date('Y-m-d') . '.csv';
        $existing = is_file($file)
            ? count(file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [])
            : 0;

        $handle = fopen($file, 'a');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Cannot open archive file %s', $file));
        }

        try {
            $writesHeader = $existing === 0;
            if ($writesHeader) {
                fputcsv($handle, self::HEADER, ',', '"', '');
            }

            $now = time();
            foreach ($rows as $row) {
                fputcsv($handle, self::toRow($row, $now), ',', '"', '');
            }
        } finally {
            fclose($handle);
        }

        // Header occupies line 1 on a fresh file, so the first row lands at 2.
        $first = $existing + ($writesHeader ? 2 : 1);

        return sprintf('csv:%s#L%d-L%d', basename($file), $first, $first + count($rows) - 1);
    }

    /**
     * One payload-version row as a HEADER-ordered CSV/Sheets line — shared
     * with GoogleSheetsArchive so both backups carry identical columns.
     *
     * @param array<string, mixed> $row
     *
     * @return list<string|int>
     */
    public static function toRow(array $row, int $now): array
    {
        return [
            date('c', $now),
            (string) ($row['platform'] ?? ''),
            (string) ($row['resource'] ?? ''),
            (string) ($row['external_id'] ?? ''),
            (string) ($row['scope_type'] ?? ''),
            (string) ($row['scope_id'] ?? ''),
            (int) ($row['version'] ?? 0),
            date('c', (int) ($row['synced_at'] ?? 0)),
            date('c', (int) ($row['expires_at'] ?? 0)),
            (int) ($row['mapping_id'] ?? 0),
            (string) ($row['payload'] ?? ''),
        ];
    }
}
