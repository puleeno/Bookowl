<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless\Handler;

use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\HeadlessCMS\Http\Query;

final class DomainResourceHandler extends ResourceHandler
{
    public function __construct(
        private DomainRepositoryInterface $domains,
        string $businessId,
    ) {
        parent::__construct($businessId);
    }

    public function list(Query $query): array
    {
        $subsiteId = $this->filters($query)['subsite_id'] ?? '';

        if (!is_string($subsiteId) || $subsiteId === '') {
            return ['items' => [], 'total' => 0];
        }

        $items = $this->domains->findBySubsiteId($this->businessIdFor($query), $subsiteId);

        return [
            'items' => $this->items($items),
            'total' => count($items),
        ];
    }

    public function read(string $key): ?array
    {
        $row = $this->domains->findById($this->businessId, $key);

        return $row === null ? null : $this->unwrap($row);
    }

    public function create(array $data): array
    {
        $this->assertExternalId($data);

        return $this->unwrap($this->domains->save($this->businessId, $data));
    }

    public function update(string $key, array $data): ?array
    {
        if ($this->domains->findById($this->businessId, $key) === null) {
            return null;
        }

        $data['external_id'] = $key;

        return $this->unwrap($this->domains->save($this->businessId, $data));
    }

    public function delete(string $key): bool
    {
        return $this->domains->delete($this->businessId, $key);
    }

    public function findBySubsiteId(string $subsiteId): array
    {
        return $this->domains->findBySubsiteId($this->businessId, $subsiteId);
    }
}
