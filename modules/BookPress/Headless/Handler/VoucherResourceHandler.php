<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Headless\Handler;

use PrestoWorld\Modules\BookPress\Contracts\VoucherRepositoryInterface;
use PrestoWorld\Modules\HeadlessCMS\Http\Query;

final class VoucherResourceHandler extends ResourceHandler
{
    public function __construct(
        private VoucherRepositoryInterface $vouchers,
        string $businessId,
    ) {
        parent::__construct($businessId);
    }

    public function list(Query $query): array
    {
        $result = $this->vouchers->search(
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
        $row = $this->vouchers->findById($this->businessId, $key);

        return $row === null ? null : $this->unwrap($row);
    }

    public function create(array $data): array
    {
        $this->assertExternalId($data);

        return $this->unwrap($this->vouchers->save($this->businessId, $data));
    }

    public function update(string $key, array $data): ?array
    {
        if ($this->vouchers->findById($this->businessId, $key) === null) {
            return null;
        }

        $data['external_id'] = $key;

        return $this->unwrap($this->vouchers->save($this->businessId, $data));
    }

    public function delete(string $key): bool
    {
        return $this->vouchers->delete($this->businessId, $key);
    }

    public function findByStore(string $storeId): array
    {
        return $this->vouchers->findByStore($this->businessId, $storeId);
    }

    public function findByCode(string $code): ?array
    {
        $row = $this->vouchers->findByCode($this->businessId, $code);

        return $row === null ? null : $this->unwrap($row);
    }
}
