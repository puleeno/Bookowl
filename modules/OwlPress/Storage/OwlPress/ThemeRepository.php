<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress\Storage\OwlPress;

use PrestoWorld\Modules\OwlPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\OwlPress\Storage\AbstractRepository;

final class ThemeRepository extends AbstractRepository implements ThemeRepositoryInterface
{
    public function listAvailable(): array
    {
        try {
            $rows = $this->db->select('*')
                ->from($this->table('owlpress_themes'))
                ->orderBy('created_at', 'ASC')
                ->run()
                ->fetchAll();
            return $this->rows($rows);
        } catch (\Throwable $e) {
            return $this->defaults();
        }
    }

    public function all(string $businessId): array
    {
        try {
            $rows = $this->db->select('*')
                ->from($this->table('owlpress_themes'))
                ->where('business_id', $businessId)
                ->orderBy('created_at', 'ASC')
                ->run()
                ->fetchAll();

            return $this->rows($rows);
        } catch (\Throwable $e) {
            return $this->defaults();
        }
    }

    public function findByStore(string $businessId, string $storeId): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_themes'))
                ->where('business_id', $businessId)
                ->where('store_id', $storeId)
                ->run()
                ->fetch();

            if ($row !== false) {
                return $this->decoded($row);
            }
        } catch (\Throwable $e) {
        }

        $all = $this->all($businessId);
        if ($all !== []) {
            foreach ($all as $theme) {
                if (($theme['is_default'] ?? false) === true) {
                    return $theme;
                }
            }
            return $all[0];
        }

        return null;
    }

    public function findById(string $businessId, string $themeId): ?array
    {
        try {
            $row = $this->db->select('*')
                ->from($this->table('owlpress_themes'))
                ->where('business_id', $businessId)
                ->where('external_id', $themeId)
                ->run()
                ->fetch();

            return $row === false ? null : $this->decoded($row);
        } catch (\Throwable $e) {
            foreach ($this->defaults() as $theme) {
                if (($theme['external_id'] ?? '') === $themeId) {
                    return $theme;
                }
            }
            return null;
        }
    }

    public function save(string $businessId, array $data): array
    {
        try {
            $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');
            if ($externalId === '') {
                $externalId = 'owlpress_theme_' . bin2hex(random_bytes(6));
            }

            $now = time();
            $values = [
                'business_id' => $businessId,
                'external_id' => $externalId,
                'store_id' => (string) ($data['store_id'] ?? ''),
                'name' => (string) ($data['name'] ?? 'Default'),
                'slug' => (string) ($data['slug'] ?? 'default'),
                'preview' => ($data['preview'] ?? '') === '' ? null : (string) $data['preview'],
                'config' => $this->encode($data['config'] ?? []),
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'created_at' => (int) ($data['created_at'] ?? $now),
                'updated_at' => $now,
            ];

            $existing = $this->db->select('id')
                ->from($this->table('owlpress_themes'))
                ->where('business_id', $businessId)
                ->where('external_id', $externalId)
                ->run()
                ->fetch();

            if ($existing === false) {
                $result = $this->db->insert($this->table('owlpress_themes'))->values($values)->run();
                $values['id'] = (int) $result;
            } else {
                $id = $this->toInt($existing, 'id');
                $this->db->update($this->table('owlpress_themes'), $values, ['id' => $id])->run();
                $values['id'] = $id;
            }

            $values['config'] = $this->decode($values['config']);
            return $values;
        } catch (\Throwable $e) {
            return ['external_id' => $data['external_id'] ?? 'default', 'name' => $data['name'] ?? 'Default', 'config' => $data['config'] ?? []];
        }
    }

    public function delete(string $businessId, string $themeId): bool
    {
        try {
            $result = $this->db->delete($this->table('owlpress_themes'))
                ->where('business_id', $businessId)
                ->where('external_id', $themeId)
                ->run();
            return $result > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function setDefault(string $businessId, string $storeId, string $themeId): bool
    {
        try {
            $this->db->update($this->table('owlpress_themes'), ['is_default' => false], ['business_id' => $businessId, 'store_id' => $storeId])->run();
            $this->db->update($this->table('owlpress_themes'), ['is_default' => true], ['business_id' => $businessId, 'store_id' => $storeId, 'external_id' => $themeId])->run();
            return true;
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function defaults(): array
    {
        return [
            ['external_id' => 'timeless', 'name' => 'Timeless', 'slug' => 'timeless', 'is_default' => true, 'is_active' => true, 'config' => []],
            ['external_id' => 'amber', 'name' => 'Amber', 'slug' => 'amber', 'is_default' => false, 'is_active' => true, 'config' => []],
        ];
    }
}
