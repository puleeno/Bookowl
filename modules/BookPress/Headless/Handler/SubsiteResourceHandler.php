<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless\Handler;

use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\HeadlessCMS\Http\Query;

final class SubsiteResourceHandler extends ResourceHandler
{
    public function __construct(
        private SubsiteRepositoryInterface $subsites,
        string $businessId,
    ) {
        parent::__construct($businessId);
    }

    public function list(Query $query): array
    {
        $result = $this->subsites->search(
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
        $row = $this->subsites->findById($this->businessId, $key);

        return $row === null ? null : $this->unwrap($row);
    }

    public function create(array $data): array
    {
        $this->assertExternalId($data);

        return $this->unwrap($this->subsites->save($this->businessId, $data));
    }

    public function update(string $key, array $data): ?array
    {
        if ($this->subsites->findById($this->businessId, $key) === null) {
            return null;
        }

        $data['external_id'] = $key;

        return $this->unwrap($this->subsites->save($this->businessId, $data));
    }

    public function delete(string $key): bool
    {
        return $this->subsites->delete($this->businessId, $key);
    }

    public function findBySiteId(string $siteId): ?array
    {
        $row = $this->subsites->findBySiteId($this->businessId, $siteId);

        return $row === null ? null : $this->unwrap($row);
    }
}
