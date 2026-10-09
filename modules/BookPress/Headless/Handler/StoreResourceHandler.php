<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless\Handler;

use PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface;
use PrestoWorld\Modules\HeadlessCMS\Http\Query;

final class StoreResourceHandler extends ResourceHandler
{
    public function __construct(
        private StoreRepositoryInterface $stores,
        string $businessId,
    ) {
        parent::__construct($businessId);
    }

    public function list(Query $query): array
    {
        $result = $this->stores->search(
            $this->businessIdFor($query),
            $this->filters($query),
            $query->offset,
            $query->limit,
            $query->sort,
        );

        return [
            'items' => $this->items($result['items'] ?? []),
            'total' => $this->toInt($result['total'] ?? 0),
        ];
    }

    public function read(string $key): ?array
    {
        $row = $this->stores->findById($this->businessId, $key);

        return $row === null ? null : $this->unwrap($row);
    }

    public function create(array $data): array
    {
        $this->assertExternalId($data);

        return $this->unwrap($this->stores->save($this->businessId, $data));
    }

    public function update(string $key, array $data): ?array
    {
        if ($this->stores->findById($this->businessId, $key) === null) {
            return null;
        }

        $data['external_id'] = $key;

        return $this->unwrap($this->stores->save($this->businessId, $data));
    }

    public function delete(string $key): bool
    {
        return $this->stores->delete($this->businessId, $key);
    }

    public function findBySlug(string $slug): ?array
    {
        $row = $this->stores->findBySlug($this->businessId, $slug);

        return $row === null ? null : $this->unwrap($row);
    }

    public function findByOwnerId(string $ownerId): ?array
    {
        $row = $this->stores->findByOwnerId($this->businessId, $ownerId);

        return $row === null ? null : $this->unwrap($row);
    }
}
