<?php

declare(strict_types=1);

namespace Bookowl\Demo\Modules;

use Bookowl\Demo\Config;
use Bookowl\Demo\Db;

/**
 * StreamNotifier — cursor-based long-poll trên bow_stream_events.
 * Đối chiếu specs/data-models.md §5.10 và overview.md §6: không cần WebSocket,
 * client giữ cursor (id lớn nhất đã thấy) và poll lại.
 */
final class StreamNotifier
{
    public function __construct(private Db $db)
    {
    }

    public function publish(string $channel, string $eventType, array $payload): int
    {
        return $this->db->insert('bow_stream_events', [
            'channel' => $channel,
            'event_type' => $eventType,
            'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Đọc event mới theo channel + cursor.
     *
     * @param list<string> $channels
     * @return array{cursor:int,events:list<array<string,mixed>>}
     */
    public function since(array $channels, int $cursor = 0, int $limit = 40): array
    {
        if ($channels === []) {
            return ['cursor' => $cursor, 'events' => []];
        }

        $placeholders = [];
        $params = ['cursor' => $cursor, 'limit' => $limit];

        foreach (array_values($channels) as $i => $channel) {
            $placeholders[] = ':ch' . $i;
            $params['ch' . $i] = $channel;
        }

        $rows = $this->db->all(
            'SELECT id, channel, event_type, payload, created_at
             FROM bow_stream_events
             WHERE id > :cursor AND channel IN (' . implode(', ', $placeholders) . ')
             ORDER BY id ASC' . $this->db->limitClause($limit),
            $params
        );

        $events = [];
        $newCursor = $cursor;

        foreach ($rows as $row) {
            $events[] = [
                'id' => (int) $row['id'],
                'channel' => (string) $row['channel'],
                'type' => (string) $row['event_type'],
                'payload' => json_decode((string) $row['payload'], true) ?: [],
                'created_at' => (string) $row['created_at'],
            ];

            $newCursor = max($newCursor, (int) $row['id']);
        }

        return ['cursor' => $newCursor, 'events' => $events];
    }

    /** Long-poll: chờ tối đa $timeoutMs cho event mới rồi trả về */
    public function poll(array $channels, int $cursor, int $timeoutMs = 25000): array
    {
        $deadline = microtime(true) + ($timeoutMs / 1000);
        $intervalMs = 120;

        do {
            $result = $this->since($channels, $cursor);

            if ($result['events'] !== []) {
                return $result;
            }

            usleep($intervalMs * 1000);
        } while (microtime(true) < $deadline);

        return ['cursor' => $cursor, 'events' => []];
    }

    /** Cursor khởi tạo khi island hydrate: id lớn nhất đang có trong các channel đó */
    public function currentCursor(array $channels): int
    {
        if ($channels === []) {
            return 0;
        }

        $placeholders = [];
        $params = [];

        foreach (array_values($channels) as $i => $channel) {
            $placeholders[] = ':ch' . $i;
            $params['ch' . $i] = $channel;
        }

        $max = $this->db->value(
            'SELECT MAX(id) FROM bow_stream_events WHERE channel IN (' . implode(', ', $placeholders) . ')',
            $params
        );

        return (int) ($max ?? 0);
    }

    /** Chu kỳ poll client đọc từ config server, không hardcode trong JS (overview.md §9) */
    public function pollIntervalMs(): int
    {
        return Config::pollInterval();
    }
}
