<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\WooCommerceApp\Storage\WooCommerceApp;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPress\Storage\AbstractRepository;

final class DomainRepository extends AbstractRepository
{
    public function findByDomain(string $domain): ?array
    {
        $row = $this->db->select('*')
            ->from($this->table('woocommerce_app_domains'))
            ->where('domain', $domain)
            ->run()
            ->fetch();

        return $row === false ? null : $this->decoded($row);
    }

    public function findAll(): array
    {
        $rows = $this->db->select('*')
            ->from($this->table('woocommerce_app_domains'))
            ->orderBy('created_at', 'DESC')
            ->run()
            ->fetchAll();

        return $this->rows($rows);
    }

    public function save(array $data): array
    {
        $domain = (string) ($data['domain'] ?? '');
        if ($domain === '') {
            throw new \InvalidArgumentException('Domain is required.');
        }

        $now = time();

        $values = [
            'domain' => $domain,
            'store_name' => (string) ($data['store_name'] ?? ''),
            'is_enabled' => (bool) ($data['is_enabled'] ?? true),
            'cors_origins' => $this->encode($data['cors_origins'] ?? []),
            'payload' => $this->encode($data['payload'] ?? []),
            'created_at' => (int) ($data['created_at'] ?? $now),
            'updated_at' => (int) ($data['updated_at'] ?? $now),
        ];

        $existing = $this->db->select('id')
            ->from($this->table('woocommerce_app_domains'))
            ->where('domain', $domain)
            ->run()
            ->fetch();

        if ($existing === false) {
            $result = $this->db->insert($this->table('woocommerce_app_domains'))->values($values)->run();
            $values['id'] = (int) $result;
        } else {
            $id = $this->toInt($existing, 'id');
            $this->db->update($this->table('woocommerce_app_domains'), $values, ['id' => $id])->run();
            $values['id'] = $id;
        }

        $values['cors_origins'] = $this->decode($values['cors_origins']);
        $values['payload'] = $this->decode($values['payload']);

        return $values;
    }

    public function delete(string $domain): bool
    {
        $result = $this->db->delete($this->table('woocommerce_app_domains'))
            ->where('domain', $domain)
            ->run();

        return $result > 0;
    }

    public function setEnabled(string $domain, bool $enabled): bool
    {
        $result = $this->db->update($this->table('woocommerce_app_domains'), [
            'is_enabled' => $enabled,
            'updated_at' => time(),
        ], [
            'domain' => $domain,
        ])->run();

        return $result > 0;
    }
}
