<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class ThemeRepository extends AbstractRepository implements ThemeRepositoryInterface
{
    public function listAvailable(): array
    {
        $themeDir = getenv('PW_THEME_DIR');
        $fallbackDir = dirname(__DIR__, 4) . '/content/themes/';

        $themes = [
            'amber' => ['slug' => 'amber', 'label' => 'Amber', 'type' => 'storefront', 'preview' => 'preview-amber.png'],
            'blue' => ['slug' => 'blue', 'label' => 'Blue', 'type' => 'storefront', 'preview' => 'preview-blue.png'],
            'emerald' => ['slug' => 'emerald', 'label' => 'Emerald', 'type' => 'storefront', 'preview' => 'preview-emerald.png'],
            'rose' => ['slug' => 'rose', 'label' => 'Rose', 'type' => 'storefront', 'preview' => 'preview-rose.png'],
            'dark' => ['slug' => 'dark', 'label' => 'Dark', 'type' => 'storefront', 'preview' => 'preview-dark.png'],
        ];

        $configured = $themeDir ?: $fallbackDir;

        if (is_dir($configured)) {
            $entries = scandir($configured);

            if ($entries !== false) {
                foreach ($entries as $entry) {
                    if ($entry[0] === '.' || !is_dir($configured . '/' . $entry)) {
                        continue;
                    }

                    if (!isset($themes[$entry])) {
                        $themes[$entry] = [
                            'slug' => $entry,
                            'label' => ucfirst($entry),
                            'type' => 'storefront',
                            'preview' => 'preview-' . $entry . '.png',
                        ];
                    }
                }
            }
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_themes'))
            ->run()
            ->fetchAll();

        $themes = array_merge($themes, $this->rows($rows));

        $result = [];
        foreach ($themes as $slug => $theme) {
            $result[] = [
                'slug' => $theme['slug'] ?? $slug,
                'label' => $theme['label'] ?? $slug,
                'type' => $theme['type'] ?? 'storefront',
                'preview' => $theme['preview'] ?? null,
            ];
        }

        return $result;
    }

    public function findById(string $businessId, string $themeId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_themes'))
            ->where('business_id', $businessId)
            ->where('external_id', $themeId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findByStore(string $businessId, string $storeId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_themes'))
            ->where('business_id', $businessId)
            ->where('store_id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_theme_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'store_id' => $data['store_id'] ?? null,
            'name' => (string) ($data['name'] ?? ''),
            'label' => (string) ($data['label'] ?? ''),
            'type' => (string) ($data['type'] ?? 'storefront'),
            'slug' => (string) ($data['slug'] ?? ''),
            'config' => $this->encode($data['config'] ?? []),
            'is_active' => $data['is_active'] ?? false,
            'set_as_default_at' => $data['set_as_default_at'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_themes'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_themes'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_themes'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['config'] = $this->decode($values['config']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $themeId): bool
    {
        $result = $this->db->delete($this->table('bookpress_themes'))
            ->where('business_id', $businessId)
            ->where('external_id', $themeId)
            ->run();

        return $result > 0;
    }

    public function setDefault(string $businessId, string $storeId, string $themeId): bool
    {
        $result = $this->db->update($this->table('bookpress_themes'), [
            'is_active' => false,
        ], [
            'business_id' => $businessId,
            'store_id' => $storeId,
        ])->run();

        $result2 = $this->db->update($this->table('bookpress_themes'), [
            'is_active' => true,
            'set_as_default_at' => time(),
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'external_id' => $themeId,
        ])->run();

        return $result2 > 0;
    }
}
