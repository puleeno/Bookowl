<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Storage\OwlPress;

use PrestoWorld\Modules\OwlPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Storage\AbstractRepository;

final class SubsiteRepository extends AbstractRepository implements SubsiteRepositoryInterface
{
    public function all(string $businessId): array
    {
        try {
            $rows = $this->db->select('*')
                ->from($this->table('owlpress_subsites'))
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'ASC')
                ->run()
                ->fetchAll();

            return $this->rows($rows);
        } catch (\Throwable $e) {
            return [$this->defaultSubsite($businessId)];
        }
    }

    public function findById(string $businessId, string $subsiteId): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_subsites'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        } catch (\Throwable $e) {
        }

        if ($subsiteId === 'owlpress' || $subsiteId === '') {
            return $this->defaultSubsite($businessId);
        }

        $all = $this->all($businessId);
        foreach ($all as $subsite) {
            if (($subsite['subsite_id'] ?? '') === $subsiteId) {
                return $subsite;
            }
        }

        return $this->defaultSubsite($businessId);
    }

    public function findByStore(string $businessId, string $storeId): array
    {
        try {
            $rows = $this->db->select('*')
                ->from($this->table('owlpress_subsites'))
                ->where('business_id', $businessId)
                ->where('store_id', $storeId)
                ->orderBy('created_at', 'ASC')
                ->run()
                ->fetchAll();

            return $this->rows($rows);
        } catch (\Throwable $e) {
            return [$this->defaultSubsite($businessId)];
        }
    }

    public function save(string $businessId, array $data): array
    {
        try {
            $subsiteId = (string) ($data['subsite_id'] ?? 'owlpress');
            $now = time();
            $values = [
                'business_id' => $businessId,
                'store_id' => (string) ($data['store_id'] ?? 'default'),
                'subsite_id' => $subsiteId,
                'title' => (string) ($data['title'] ?? 'OwlPress'),
                'theme' => (string) ($data['theme'] ?? 'timeless'),
                'custom_domain' => ($data['custom_domain'] ?? '') === '' ? null : (string) $data['custom_domain'],
                'ssl_status' => (string) ($data['ssl_status'] ?? 'none'),
                'settings' => $this->encode($data['settings'] ?? []),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => (int) ($data['created_at'] ?? $now),
                'updated_at' => $now,
            ];

            $existing = $this->db->select('id')
                ->from($this->table('owlpress_subsites'))
                ->where('business_id', $businessId)
                ->where('subsite_id', $subsiteId)
                ->run()
                ->fetch();

            if ($existing === false) {
                $result = $this->db->insert($this->table('owlpress_subsites'))->values($values)->run();
                $values['id'] = (int) $result;
            } else {
                $id = $this->toInt($existing, 'id');
                $this->db->update($this->table('owlpress_subsites'), $values, ['id' => $id])->run();
                $values['id'] = $id;
            }

            $values['settings'] = $this->decode($values['settings']);
            return $values;
        } catch (\Throwable $e) {
            return $this->defaultSubsite($businessId);
        }
    }

    private function defaultSubsite(string $businessId): array
    {
        return [
            'id' => null,
            'business_id' => $businessId,
            'store_id' => 'default',
            'subsite_id' => 'owlpress',
            'title' => 'OwlPress',
            'theme' => 'timeless',
            'custom_domain' => null,
            'ssl_status' => 'none',
            'settings' => [],
            'is_active' => true,
            'created_at' => 0,
            'updated_at' => 0,
        ];
    }
}
