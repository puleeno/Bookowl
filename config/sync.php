<?php

declare(strict_types=1);

use PrestoWorld\Core\SyncCore\Archive\CsvSheetArchive;
use PrestoWorld\Core\SyncCore\Archive\GoogleSheetsArchive;

return [
    /*
     * Backend used by `php witals sync:archive-expired` to back up payload
     * versions past their 90-day retention:
     *
     *   CsvSheetArchive    (default) — CSV files under storage/archive/
     *   GoogleSheetsArchive          — POST batches to an Apps Script web app
     *                                  (requires sheet_webhook_url; falls
     *                                  back to CSV when the URL is missing)
     *
     * Any class implementing SheetArchiveInterface also works. Swap without
     * touching the command or PayloadArchiveService.
     */
    'sheet_archive' => getenv('SYNC_SHEET_ARCHIVE') ?: CsvSheetArchive::class,

    /*
     * Apps Script /exec URL for GoogleSheetsArchive (SYNC_SHEET_ARCHIVE_URL).
     * Deployment steps: docs/sync-payload-retention.md §8.
     */
    'sheet_webhook_url' => getenv('SYNC_SHEET_ARCHIVE_URL') ?: '',

    // Kept referenced so the class above is discoverable in the config cache.
    'sheet_archive_classes' => [
        'csv' => CsvSheetArchive::class,
        'google_sheets' => GoogleSheetsArchive::class,
    ],
];
