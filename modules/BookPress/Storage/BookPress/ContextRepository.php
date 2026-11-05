<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class ContextRepository extends AbstractRepository implements ContextRepositoryInterface
{
    public function findByKey(string $businessId, string $subsiteId, string $pageType): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_contexts'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('page_type', $pageType)
            ->run()
            ->fetch();

        if ($row === false) {
            return null;
        }

        $row['layout'] = $this->maybeDecodeJson($row['layout'] ?? null);
        $row['data'] = $this->maybeDecodeJson($row['data'] ?? null);
        $row['settings'] = $this->maybeDecodeJson($row['settings'] ?? null);

        return $row;
    }

    public function findByContextType(string $businessId, string $subsiteId, string $contextType): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_contexts'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('context_type', $contextType)
            ->run()
            ->fetch();

        if ($row === false) {
            return null;
        }

        $row['layout'] = $this->maybeDecodeJson($row['layout'] ?? null);
        $row['data'] = $this->maybeDecodeJson($row['data'] ?? null);
        $row['settings'] = $this->maybeDecodeJson($row['settings'] ?? null);

        return $row;
    }

    public function save(string $businessId, string $storeId, string $subsiteId, string $pageType, string $contextType, array $data): array
    {
        $now = time();
        $layout = $data['layout'] ?? ($data['regions'] ?? null);
        $payload = [
            'business_id' => $businessId,
            'store_id' => $storeId,
            'subsite_id' => $subsiteId,
            'context_type' => $contextType,
            'page_type' => $pageType,
            'layout' => is_string($layout) ? $layout : json_encode($layout ?? [], JSON_UNESCAPED_UNICODE),
            'data' => json_encode($data['data'] ?? [], JSON_UNESCAPED_UNICODE),
            'settings' => json_encode($data['settings'] ?? [], JSON_UNESCAPED_UNICODE),
            'status' => (string) ($data['status'] ?? 'published'),
            'updated_at' => $now,
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_contexts'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('page_type', $pageType)
            ->run()
            ->fetch();

        if ($existing === false) {
            $payload['created_at'] = $now;
            $result = $this->db->insert($this->table('bookpress_contexts'))->values($payload)->run();
            $payload['id'] = (int) $result;
        } else {
            $id = (int) ($existing['id'] ?? 0);
            $this->db->update($this->table('bookpress_contexts'), $payload, ['id' => $id])->run();
            $payload['id'] = $id;
        }

        return $payload;
    }

    public function delete(string $businessId, string $subsiteId, string $pageType): bool
    {
        $result = $this->db->delete($this->table('bookpress_contexts'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->where('page_type', $pageType)
            ->run();

        return $result > 0;
    }

    private function maybeDecodeJson($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }
        return $value;
    }
}
