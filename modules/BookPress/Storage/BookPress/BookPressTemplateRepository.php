<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class BookPressTemplateRepository extends AbstractRepository implements BookPressTemplateRepositoryInterface
{
    public function findTemplate(string $subsiteId, string $theme, string $templateType, string $slug): ?array
    {
        if (!$this->hasTemplatesTable()) {
            return null;
        }

        $row = $this->db->select('*')
            ->from($this->table('bookpress_templates'))
            ->where('subsite_id', $subsiteId)
            ->where('theme', $theme)
            ->where('template_type', $templateType)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        if ($row === false || !is_array($row)) {
            return null;
        }

        return $this->normalizeRow($row);
    }

    public function findAllByTheme(string $subsiteId, string $theme, string $templateType): array
    {
        if (!$this->hasTemplatesTable()) {
            return [];
        }

        $rows = $this->db->select('*')
            ->from($this->table('bookpress_templates'))
            ->where('subsite_id', $subsiteId)
            ->where('theme', $theme)
            ->where('template_type', $templateType)
            ->run()
            ->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['slug'])) {
                continue;
            }
            $normalized = $this->normalizeRow($row);
            $out[(string) $normalized['slug']] = $normalized;
        }

        return $out;
    }

    public function saveTemplate(
        string $businessId,
        string $storeId,
        string $subsiteId,
        string $theme,
        string $templateType,
        string $slug,
        string $content,
        array $meta = [],
    ): array {
        if (!$this->hasTemplatesTable()) {
            return [];
        }

        $now = time();

        $existing = $this->db->select('id, meta')
            ->from($this->table('bookpress_templates'))
            ->where('subsite_id', $subsiteId)
            ->where('theme', $theme)
            ->where('template_type', $templateType)
            ->where('slug', $slug)
            ->run()
            ->fetch();

        $existingMeta = [];
        if (is_array($existing) && isset($existing['meta'])) {
            $decoded = $this->decode($existing['meta']);
            if (is_array($decoded)) {
                $existingMeta = $decoded;
            }
        }

        $mergedMeta = $meta !== [] ? array_merge($existingMeta, $meta) : $existingMeta;

        $payload = [
            'business_id' => $businessId,
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'theme' => $theme,
            'template_type' => $templateType,
            'slug' => $slug,
            'content' => $content,
            'meta' => $this->encode($mergedMeta),
            'status' => 'published',
            'updated_at' => $now,
        ];

        if ($existing === false || !is_array($existing)) {
            $payload['created_at'] = $now;
            $id = $this->db->insert($this->table('bookpress_templates'))->values($payload)->run();
            $payload['id'] = (int) $id;
        } else {
            $id = (int) ($existing['id'] ?? 0);
            $this->db->update($this->table('bookpress_templates'), $payload, ['id' => $id])->run();
            $payload['id'] = $id;
        }

        $payload['meta'] = $mergedMeta;

        return $payload;
    }

    public function saveMeta(
        string $businessId,
        string $storeId,
        string $subsiteId,
        string $theme,
        string $templateType,
        string $slug,
        array $meta,
        string $fallbackContent = '',
    ): void {
        if (!$this->hasTemplatesTable() || $meta === []) {
            return;
        }

        $existing = $this->findTemplate($subsiteId, $theme, $templateType, $slug);
        $content = $existing !== null
            ? (string) ($existing['content'] ?? '')
            : $fallbackContent;

        $this->saveTemplate(
            $businessId,
            $storeId,
            $subsiteId,
            $theme,
            $templateType,
            $slug,
            $content,
            $meta,
        );
    }

    public function deleteTemplate(string $subsiteId, string $theme, string $templateType, string $slug): bool
    {
        if (!$this->hasTemplatesTable()) {
            return false;
        }

        $deleted = $this->db->delete($this->table('bookpress_templates'))
            ->where('subsite_id', $subsiteId)
            ->where('theme', $theme)
            ->where('template_type', $templateType)
            ->where('slug', $slug)
            ->run();

        return $deleted > 0;
    }

    private function hasTemplatesTable(): bool
    {
        try {
            return $this->db->hasTable($this->table('bookpress_templates'));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $row['meta'] = $this->decode($row['meta'] ?? null);
        if (!is_array($row['meta'])) {
            $row['meta'] = [];
        }

        return $row;
    }
}
