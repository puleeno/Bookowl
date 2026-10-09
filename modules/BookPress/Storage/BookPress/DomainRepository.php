<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Storage\BookPress;

use PrestoWorld\Modules\BookPress\Contracts\DomainRepositoryInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class DomainRepository extends AbstractRepository implements DomainRepositoryInterface
{
    public function findById(string $businessId, string $domainId): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_store_domains'))
            ->where('business_id', $businessId)
            ->where('external_id', $domainId)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findBySubsiteId(string $businessId, string $subsiteId): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('bookpress_store_domains'))
            ->where('business_id', $businessId)
            ->where('subsite_id', $subsiteId)
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function findByDomain(string $businessId, string $domain): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('bookpress_store_domains'))
            ->where('business_id', $businessId)
            ->where('domain', $domain)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function save(string $businessId, array $data): array
    {
        $externalId = (string) ($data['external_id'] ?? $data['id'] ?? '');

        if ($externalId === '') {
            $externalId = 'bp_domain_' . bin2hex(random_bytes(8));
        }

        $now = time();

        $values = [
            'business_id' => $businessId,
            'external_id' => $externalId,
            'subsite_id' => (string) ($data['subsite_id'] ?? ''),
            'domain' => (string) ($data['domain'] ?? ''),
            'ssl_status' => (string) ($data['ssl_status'] ?? 'none'),
            'is_primary' => $data['is_primary'] ?? false,
            'status' => (string) ($data['status'] ?? 'pending'),
            'activated_at' => $data['activated_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('bookpress_store_domains'))
            ->where('business_id', $businessId)
            ->where('external_id', $externalId)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('bookpress_store_domains'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('bookpress_store_domains'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $businessId, string $domainId): bool
    {
        $result = $this->db->delete($this->table('bookpress_store_domains'))
            ->where('business_id', $businessId)
            ->where('external_id', $domainId)
            ->run();

        return $result > 0;
    }

    public function activate(string $businessId, string $domainId): bool
    {
        $result = $this->db->update($this->table('bookpress_store_domains'), [
            'status' => 'active',
            'ssl_status' => 'active',
            'activated_at' => time(),
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'external_id' => $domainId,
        ])->run();

        return $result > 0;
    }

    public function deactivate(string $businessId, string $domainId): bool
    {
        $result = $this->db->update($this->table('bookpress_store_domains'), [
            'status' => 'inactive',
            'ssl_status' => 'none',
            'activated_at' => null,
            'updated_at' => time(),
        ], [
            'business_id' => $businessId,
            'external_id' => $domainId,
        ])->run();

        return $result > 0;
    }
}
