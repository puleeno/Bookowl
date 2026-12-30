<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

use Cycle\Database\DatabaseInterface;

/**
 * Resolves the physical warehouse / storage location of a product from the
 * Nhanh.vn inventory payload (`inventory.depots`) and `bow_depots`.
 *
 * In Nhanh.vn the depot id inside a product payload is the API-side id stored
 * in `bow_depots.payload.id` (e.g. 226215), not the local primary key. We
 * match by that id first, then by depot code, and finally by local id.
 */
final class WarehouseLocator
{
    /** @var array<string, list<array<string, mixed>>> */
    private array $depotCache = [];

    public function __construct(
        private DatabaseInterface $db,
        private string $prefix,
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @return array{
     *     name: string,
     *     code: string,
     *     address: string,
     *     location: string,
     *     stock: int,
     *     depot_count: int,
     *     is_known: bool
     * }
     */
    public function locate(string $businessId, array $payload, int $fallbackStock = 0): array
    {
        $inventory = $payload['inventory'] ?? [];
        $depots = is_array($inventory) ? ($inventory['depots'] ?? []) : [];
        if (!is_array($depots)) {
            $depots = [];
        }

        // Pick the depot with the most sellable copies.
        $chosen = null;
        $best = -1;
        foreach ($depots as $depot) {
            if (!is_array($depot)) {
                continue;
            }
            $available = (int) ($depot['available'] ?? $depot['remain'] ?? 0);
            if ($available > $best) {
                $best = $available;
                $chosen = $depot;
            }
        }

        $externalId = (string) ($chosen['id'] ?? '');
        $available = $chosen !== null
            ? (int) ($chosen['available'] ?? $chosen['remain'] ?? $fallbackStock)
            : $fallbackStock;

        $row = $this->findDepotRow($businessId, $externalId);
        $depotPayload = [];
        if ($row !== null && is_string($row['payload'] ?? null) && $row['payload'] !== '') {
            $decoded = json_decode($row['payload'], true);
            if (is_array($decoded)) {
                $depotPayload = $decoded;
            }
        }

        $loc = is_array($depotPayload['location'] ?? null)
            ? $depotPayload['location']
            : (is_array($depotPayload['locationV2'] ?? null) ? $depotPayload['locationV2'] : []);

        $name = trim((string) ($depotPayload['name'] ?? $row['name'] ?? ''));
        $code = trim((string) ($depotPayload['code'] ?? $row['code'] ?? ''));
        $address = trim((string) (
            $loc['address']
            ?? $depotPayload['address']
            ?? $row['address']
            ?? ''
        ));

        $ward = trim((string) ($loc['wardName'] ?? ''));
        $district = trim((string) ($loc['districtName'] ?? ''));
        $city = trim((string) ($loc['cityName'] ?? ''));

        $locationParts = array_filter([$district, $city], static fn (string $part): bool => $part !== '');
        $location = implode(', ', $locationParts);
        if ($location === '' && $address !== '') {
            $location = $address;
        }

        if ($name !== '' && !str_starts_with(mb_strtolower($name, 'UTF-8'), 'kho ')) {
            $name = 'Kho ' . $name;
        }
        if ($name === '') {
            $name = 'Kho lưu trữ';
        }

        return [
            'name'        => $name,
            'code'        => $code,
            'address'     => $address,
            'location'    => $location,
            'stock'       => max(0, $available),
            'depot_count' => count($depots),
            'is_known'    => $row !== null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findDepotRow(string $businessId, string $externalId): ?array
    {
        if ($businessId === '') {
            return null;
        }

        if (!array_key_exists($businessId, $this->depotCache)) {
            $table = $this->prefix . 'depots';
            $rows = $this->db->hasTable($table)
                ? $this->db->select('*')->from($table)->where('business_id', $businessId)->run()->fetchAll()
                : [];

            $this->depotCache[$businessId] = array_map(static fn ($row): array => (array) $row, $rows);
        }

        foreach ($this->depotCache[$businessId] as $row) {
            $payload = is_string($row['payload'] ?? null) ? json_decode($row['payload'], true) : [];
            $apiId = (string) (is_array($payload) ? ($payload['id'] ?? '') : '');
            if ($externalId !== '' && $apiId === $externalId) {
                return $row;
            }
        }

        if ($externalId !== '') {
            foreach ($this->depotCache[$businessId] as $row) {
                if ((string) ($row['code'] ?? '') === $externalId || (string) ($row['id'] ?? '') === $externalId) {
                    return $row;
                }
            }
        }

        // Single-depot business: safe fallback even if the API id is absent.
        if (count($this->depotCache[$businessId]) === 1) {
            return $this->depotCache[$businessId][0];
        }

        // Last resort: match the Nhanh depot API id across businesses.
        if ($externalId !== '') {
            $table = $this->prefix . 'depots';
            if ($this->db->hasTable($table)) {
                $rows = $this->db->select('*')->from($table)->run()->fetchAll();
                foreach ($rows as $row) {
                    $row = (array) $row;
                    $decoded = is_string($row['payload'] ?? null) ? json_decode($row['payload'], true) : [];
                    if (is_array($decoded) && (string) ($decoded['id'] ?? '') === $externalId) {
                        return $row;
                    }
                    if ((string) ($row['code'] ?? '') === $externalId) {
                        return $row;
                    }
                }
            }
        }

        return null;
    }
}
