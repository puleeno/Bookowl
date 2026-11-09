<?php

declare(strict_types=1);

namespace PrestoWorld\Core\SyncCore\Archive;

use PrestoWorld\Core\SyncCore\Domain\Contracts\SheetArchiveInterface;
use PrestoWorld\Core\SyncCore\Storage\SyncPayloadVersionRepository;

/**
 * 90-day retention pass for sync payload versions:
 *
 *   SELECT expired active rows
 *     → write them to the sheet backup (SheetArchiveInterface)
 *     → clear the payload from the DB and flag the row archived.
 *
 * The sheet is the backup of record, so a row is only marked archived after
 * the write succeeded; any failure leaves every row active for the next run.
 */
final class PayloadArchiveService
{
    public function __construct(
        private SyncPayloadVersionRepository $versions,
        private SheetArchiveInterface $sheet,
    ) {
    }

    /**
     * @param int  $limit maximum rows handled in one run (batching)
     * @param bool $dryRun only report how many rows are due
     *
     * @return array{pending: int, archived: int, ref: string|null}
     */
    public function archiveExpired(int $limit = 500, bool $dryRun = false): array
    {
        $rows = $this->versions->findExpired($limit);
        if ($rows === []) {
            return ['pending' => 0, 'archived' => 0, 'ref' => null];
        }

        if ($dryRun) {
            return ['pending' => count($rows), 'archived' => 0, 'ref' => null];
        }

        $ref = $this->sheet->archive($rows);
        if ($ref === '') {
            throw new \RuntimeException('Sheet archive returned an empty reference; nothing was marked archived.');
        }

        $now = time();
        foreach ($rows as $row) {
            $this->versions->markArchived((int) $row['id'], $ref, $now);
        }

        return ['pending' => count($rows), 'archived' => count($rows), 'ref' => $ref];
    }
}
