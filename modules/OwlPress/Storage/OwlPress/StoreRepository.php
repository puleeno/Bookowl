<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Storage\OwlPress;

use PrestoWorld\Modules\OwlPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Storage\AbstractRepository;

final class StoreRepository extends AbstractRepository implements StoreRepositoryInterface
{
    public function all(string $businessId): array
    {
        try {
            $rows = $this->db->select('*')
                ->from($this->table('owlpress_stores'))
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'ASC')
                ->run()
                ->fetchAll();

            return $this->rows($rows);
        } catch (\Throwable $e) {
            return [$this->defaultStore($businessId)];
        }
    }

    public function findById(string $businessId, string $storeId): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_stores'))
                ->where('business_id', $businessId)
                ->where(function ($q) use ($storeId): void {
                    $q->where('external_id', $storeId)->orWhere('store_id', $storeId)->orWhere('id', $storeId);
                })
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        } catch (\Throwable $e) {
        }

        $all = $this->all($businessId);
        foreach ($all as $store) {
            if (($store['external_id'] ?? '') === $storeId || ($store['store_id'] ?? '') === $storeId || ($store['id'] ?? '') == $storeId) {
                return $store;
            }
        }

        if ($all !== []) {
            return $all[0];
        }

        return $this->defaultStore($businessId);
    }

    public function findByOwner(string $businessId, string $ownerId): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_stores'))
                ->where('business_id', $businessId)
                ->where('owner_id', $ownerId)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        } catch (\Throwable $e) {
        }

        $all = $this->all($businessId);
        if ($all !== []) {
            return $all[0];
        }

        return $this->defaultStore($businessId);
    }

    public function save(string $businessId, array $data): array
    {
        try {
            $externalId = (string) ($data['external_id'] ?? $data['store_id'] ?? '');
            if ($externalId === '') {
                $externalId = 'owlpress_store_' . bin2hex(random_bytes(6));
            }

            $now = time();
            $values = [
                'business_id' => $businessId,
                'external_id' => $externalId,
                'owner_id' => (string) ($data['owner_id'] ?? ''),
                'store_name' => (string) ($data['store_name'] ?? 'OwlPress'),
                'slug' => (string) ($data['slug'] ?? 'owlpress'),
                'slogan' => (string) ($data['slogan'] ?? ''),
                'description' => ($data['description'] ?? '') === '' ? null : (string) $data['description'],
                'logo' => ($data['logo'] ?? '') === '' ? null : (string) $data['logo'],
                'banner' => ($data['banner'] ?? '') === '' ? null : (string) $data['banner'],
                'theme' => (string) ($data['theme'] ?? 'timeless'),
                'rating' => (int) ($data['rating'] ?? 0),
                'reviews_count' => (int) ($data['reviews_count'] ?? 0),
                'followers_count' => (int) ($data['followers_count'] ?? 0),
                'sales_count' => (int) ($data['sales_count'] ?? 0),
                'location' => ($data['location'] ?? '') === '' ? null : (string) $data['location'],
                'phone' => ($data['phone'] ?? '') === '' ? null : (string) $data['phone'],
                'email' => ($data['email'] ?? '') === '' ? null : (string) $data['email'],
                'status' => (string) ($data['status'] ?? 'active'),
                'verified_at' => $data['verified_at'] ?? null,
                'payload' => $this->encode($data['payload'] ?? []),
                'created_at' => (int) ($data['created_at'] ?? $now),
                'updated_at' => $now,
            ];

            $existing = $this->db->select('id')
                ->from($this->table('owlpress_stores'))
                ->where('business_id', $businessId)
                ->where('external_id', $externalId)
                ->run()
                ->fetch();

            if ($existing === false) {
                $result = $this->db->insert($this->table('owlpress_stores'))->values($values)->run();
                $values['id'] = (int) $result;
            } else {
                $id = $this->toInt($existing, 'id');
                $this->db->update($this->table('owlpress_stores'), $values, ['id' => $id])->run();
                $values['id'] = $id;
            }

            $values['payload'] = $this->decode($values['payload']);
            return $values;
        } catch (\Throwable $e) {
            return $this->defaultStore($businessId);
        }
    }

    private function defaultStore(string $businessId): array
    {
        return [
            'id' => null,
            'store_id' => 'default',
            'external_id' => 'default',
            'business_id' => $businessId,
            'owner_id' => '',
            'store_name' => 'OwlPress',
            'slug' => 'owlpress',
            'slogan' => '',
            'description' => '',
            'logo' => '',
            'banner' => '',
            'theme' => 'timeless',
            'rating' => 0,
            'reviews_count' => 0,
            'followers_count' => 0,
            'sales_count' => 0,
            'location' => null,
            'phone' => null,
            'email' => null,
            'status' => 'active',
            'verified_at' => null,
            'payload' => [],
            'created_at' => 0,
            'updated_at' => 0,
        ];
    }
}
