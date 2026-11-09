<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Archive;

use PrestoWorld\Core\SyncCore\Domain\Contracts\SheetArchiveInterface;
use Symfony\Component\HttpClient\HttpClient;

/**
 * Google Sheets backup via an Apps Script web app (doPost) — no OAuth, no
 * service-account JSON: deploy the script (see docs/nhanh-import-pipeline.md),
 * paste its /exec URL into SYNC_SHEET_ARCHIVE_URL and set
 * SYNC_SHEET_ARCHIVE=PrestoWorld\Core\SyncCore\Archive\GoogleSheetsArchive.
 *
 * Posts one JSON batch per run:
 *   {archived_at, columns: HEADER, rows: [[...], ...]}
 *
 * The script should append the rows and answer {"ref": "<sheet!range>"};
 * any plain-text body is used as the reference when `ref` is absent.
 * Network/HTTP failures throw, so PayloadArchiveService leaves every row
 * active for the next run — a backup is never marked done unless the
 * sheet accepted it.
 */
final class GoogleSheetsArchive implements SheetArchiveInterface
{
    /**
     * Injectable transport for tests: fn(string $url, array $payload):
     * array{status: int, body: string}. Null = real HTTP POST.
     *
     * @var null|callable(string, array<string, mixed>): array{status: int, body: string}
     */
    private $poster;

    public function __construct(
        private string $webhookUrl,
        ?callable $poster = null,
    ) {
        $this->poster = $poster;
    }

    public function archive(array $rows): string
    {
        if ($rows === []) {
            return '';
        }

        if (trim($this->webhookUrl) === '') {
            throw new \RuntimeException(
                'Google Sheets webhook URL is not configured (SYNC_SHEET_ARCHIVE_URL).',
            );
        }

        $now = time();
        $payload = [
            'archived_at' => date('c', $now),
            'columns' => CsvSheetArchive::HEADER,
            'rows' => array_map(
                static fn (array $row): array => CsvSheetArchive::toRow($row, $now),
                $rows,
            ),
        ];

        [$status, $body] = $this->post($payload);

        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException(sprintf(
                'Google Sheets archive failed: HTTP %d %s',
                $status,
                mb_substr($body, 0, 200),
            ));
        }

        $decoded = json_decode($body, true);
        $ref = is_array($decoded) ? trim((string) ($decoded['ref'] ?? '')) : trim($body);

        return $ref !== '' ? $ref : sprintf('sheet:http-%d', $status);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{0: int, 1: string} [status, raw body]
     */
    private function post(array $payload): array
    {
        if ($this->poster !== null) {
            $result = ($this->poster)($this->webhookUrl, $payload);

            return [(int) ($result['status'] ?? 0), (string) ($result['body'] ?? '')];
        }

        $response = HttpClient::create(['timeout' => 30])->request('POST', $this->webhookUrl, [
            'json' => $payload,
        ]);

        // getContent(false) — non-2xx bodies come back instead of throwing so
        // the HTTP status can drive the error message.
        return [$response->getStatusCode(), (string) $response->getContent(false)];
    }
}
