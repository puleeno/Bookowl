<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Domain\Contracts;

/**
 * Destination for expired sync payload versions (90-day retention).
 *
 * Until Google Sheets credentials exist the app binds a CSV implementation
 * under storage/archive/; swapping in the real client only changes the
 * binding in SyncCore's Module.
 */
interface SheetArchiveInterface
{
    /**
     * Append expired payload rows to the external backup.
     *
     * @param list<array<string, mixed>> $rows rows from
     *        SyncPayloadVersionRepository::findExpired()
     *
     * @return string reference to what was written (file + row range, or
     *         spreadsheet + row range once Google Sheets is connected)
     *
     * @throws \RuntimeException when the backup cannot be written — callers
     *         must then leave every row active so the next run retries
     */
    public function archive(array $rows): string;
}
