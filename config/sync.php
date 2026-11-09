<?php

declare(strict_types=1);

use PrestoWorld\Core\SyncCore\Archive\CsvSheetArchive;

return [
    /*
     * Backend used by `php witals sync:archive-expired` to back up payload
     * versions past their 90-day retention. Defaults to CSV files under
     * storage/archive/; point SYNC_SHEET_ARCHIVE (or this value) at a class
     * implementing SheetArchiveInterface once Google Sheets credentials
     * exist — the command and archive service stay unchanged.
     */
    'sheet_archive' => getenv('SYNC_SHEET_ARCHIVE') ?: CsvSheetArchive::class,
];
