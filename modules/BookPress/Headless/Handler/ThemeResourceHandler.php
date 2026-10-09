<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless\Handler;

use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\HeadlessCMS\Http\Query;

final class ThemeResourceHandler extends ResourceHandler
{
    public function __construct(
        private ThemeRepositoryInterface $themes,
        string $businessId,
    ) {
        parent::__construct($businessId);
    }

    public function list(Query $query): array
    {
        $filters = $this->filters($query);
        $storeId = $filters['store_id'] ?? null;

        if (is_string($storeId) && $storeId !== '') {
            $row = $this->themes->findByStore($this->businessId, $storeId);

            return [
                'items' => $row !== null ? [$this->unwrap($row)] : [],
                'total' => $row !== null ? 1 : 0,
            ];
        }

        $available = $this->themes->listAvailable();

        return [
            'items' => $this->items($available),
            'total' => count($available),
        ];
    }

    public function read(string $key): ?array
    {
        $row = $this->themes->findById($this->businessId, $key);

        return $row === null ? null : $this->unwrap($row);
    }

    public function create(array $data): array
    {
        $this->assertExternalId($data);

        return $this->unwrap($this->themes->save($this->businessId, $data));
    }

    public function update(string $key, array $data): ?array
    {
        if ($this->themes->findById($this->businessId, $key) === null) {
            return null;
        }

        $data['external_id'] = $key;

        return $this->unwrap($this->themes->save($this->businessId, $data));
    }

    public function delete(string $key): bool
    {
        return $this->themes->delete($this->businessId, $key);
    }
}
