<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Db;

/**
 * AiCache (architecture.md §4.5) — cache kết quả suy luận trong `bow_ai_cache`.
 *
 * Khoá đã nhúng ruleset_version nên đổi BOW_AI_RULESET_VERSION là cache cũ
 * không còn được đọc nữa; prune() dọn phần còn sót.
 */
final class AiCache
{
    public function __construct(
        private Db $db,
        private int $ttl = 86400,
    ) {
    }

    /** @return array<string,mixed>|null */
    public function get(string $key): ?array
    {
        $row = $this->db->first(
            'SELECT payload, expires_at, hit_count FROM bow_ai_cache WHERE cache_key = :k',
            ['k' => $key]
        );

        if ($row === null) {
            return null;
        }

        if (strtotime((string) $row['expires_at']) < time()) {
            $this->forget($key);

            return null;
        }

        $this->db->run(
            'UPDATE bow_ai_cache SET hit_count = hit_count + 1 WHERE cache_key = :k',
            ['k' => $key]
        );

        $value = json_decode((string) $row['payload'], true);

        return is_array($value) ? $value : null;
    }

    /** @param array<string,mixed> $value */
    public function put(string $mode, string $key, array $value, int $ttl = 0): void
    {
        $ttl = $ttl > 0 ? $ttl : $this->ttl;
        $row = [
            'mode' => $mode,
            'payload' => json_encode($value, JSON_UNESCAPED_UNICODE) ?: '{}',
            'ruleset_version' => \Bookowl\Demo\Config::rulesetVersion(),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + $ttl),
        ];

        $exists = $this->db->value(
            'SELECT cache_key FROM bow_ai_cache WHERE cache_key = :k LIMIT 1',
            ['k' => $key]
        );

        if ($exists !== null) {
            $this->db->update('bow_ai_cache', $row, 'cache_key = :k', ['k' => $key]);
        } else {
            $this->db->insert('bow_ai_cache', ['cache_key' => $key] + $row);
        }
    }

    public function forget(string $key): void
    {
        $this->db->run('DELETE FROM bow_ai_cache WHERE cache_key = :k', ['k' => $key]);
    }

    /** Dọn cache hết hạn + cache ứng với ruleset cũ — gọi từ CLI `bow:cache:prune` */
    public function prune(): int
    {
        return (int) $this->db->run(
            'DELETE FROM bow_ai_cache WHERE expires_at < :now OR ruleset_version <> :v',
            ['now' => gmdate('Y-m-d H:i:s'), 'v' => \Bookowl\Demo\Config::rulesetVersion()]
        )->rowCount();
    }

    /** @return array<string,int> */
    public function stats(): array
    {
        $rows = $this->db->all('SELECT mode, COUNT(*) AS total FROM bow_ai_cache GROUP BY mode');

        $out = [];

        foreach ($rows as $row) {
            $out[(string) $row['mode']] = (int) $row['total'];
        }

        return $out;
    }
}