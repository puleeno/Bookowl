<?php

declare(strict_types=1);

use Bookowl\Demo\Db;
use Bookowl\Demo\Migrator;
use Bookowl\Demo\Seeder;

/**
 * Điểm gọi cho công cụ dòng lệnh.
 *
 *   php demo/cli.php migrate            — tạo bảng
 *   php demo/cli.php seed               — migrate + reset + nạp dữ liệu demo
 *   php demo/cli.php reindex            — dựng lại bow_book_vectors
 *   php demo/cli.php cache:prune        — dọn cache AI hết hạn / ruleset cũ
 *   php demo/cli.php ai:stats           — số rule, ruleset, trạng thái cache
 *   php demo/cli.php ai:test "mua sách gì" — chạy thử pipeline chat
 *   php demo/cli.php doctor             — kiểm tra kết nối DB
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('CLI only');
}

require __DIR__ . '/bootstrap/autoload.php';

$command = $argv[1] ?? 'help';
$argument = $argv[2] ?? null;

function out(string $line = ''): void
{
    echo $line . PHP_EOL;
}

/**
 * @param list<array<string,mixed>> $rows
 */
function table(array $rows): void
{
    if ($rows === []) {
        out('  (trống)');

        return;
    }

    // Mảng phẳng name => value (ví dụ kết quả seed) chuyển thành một dòng
    if (!is_array(reset($rows))) {
        $rows = [$rows];
    }

    $rows = array_values($rows);

    $widths = [];

    foreach (array_keys(reset($rows)) as $key) {
        $widths[$key] = mb_strlen((string) $key);
    }

    foreach ($rows as $row) {
        foreach ($row as $key => $value) {
            $widths[$key] = max($widths[$key], mb_strlen((string) $value));
        }
    }

    $format = [];

    foreach ($widths as $width) {
        $format[] = '%-' . $width . 's';
    }

    $format = implode('  ', $format);

    out('  ' . sprintf($format, ...array_keys(reset($rows))));
    out('  ' . str_repeat('-', array_sum($widths) + 2 * (count($widths) - 1)));

    foreach ($rows as $row) {
        out('  ' . sprintf($format, ...array_map(
            static fn (mixed $v): string => (string) $v,
            array_values($row)
        )));
    }
}

try {
    switch ($command) {
        case 'migrate':
            $db = Db::instance();
            Migrator::migrate($db);
            out('Đã migrate xong (' . $db->driver() . ').');
            break;

        case 'seed':
            $db = Db::instance();
            $counts = (new Seeder($db))->run();
            out('Đã nạp dữ liệu demo:');
            table($counts);
            break;

        case 'reindex':
            $db = Db::instance();
            $recommender = new Bookowl\Demo\Ai\Recommender($db, new Bookowl\Demo\Modules\BookRepository($db));
            out('Đã dựng vector cho ' . $recommender->reindex() . ' cuốn sách.');
            break;

        case 'cache:prune':
            $db = Db::instance();
            $cache = new Bookowl\Demo\Ai\AiCache($db);
            out('Đã xoá ' . $cache->prune() . ' mục cache.');
            break;

        case 'ai:stats':
            $db = Db::instance();
            $engine = new Bookowl\Demo\Ai\AiEngine($db);
            out('Engine AI:');
            table($engine->stats());
            out('Cache theo mode:');
            table($engine->cache()->stats());
            break;

        case 'ai:test':
            if ($argument === null) {
                out('Cần truyền nội dung tin nhắn, ví dụ: php demo/cli.php ai:test "mua 1 cuốn đắc nhân tâm"');
                exit(1);
            }

            $engine = new Bookowl\Demo\Ai\AiEngine(Db::instance());
            $result = $engine->chat($argument, 1);
            out('intent      : ' . $result['intent'] . ' (' . $result['confidence'] . ')');
            out('rule        : ' . ($result['matched_rule'] ?? '-'));
            out('book        : ' . ($result['book']['title'] ?? '-') . ' score=' . ($result['book']['score'] ?? 0));
            out('reply       : ' . $result['reply']);
            out('guard       : ' . json_encode($result['guard'], JSON_UNESCAPED_UNICODE));
            break;

        case 'ai:draft':
            $conversationId = (int) ($argument ?? 0);

            if ($conversationId <= 0) {
                out('Cần conversation_id, ví dụ: php demo/cli.php ai:draft 9');
                exit(1);
            }

            $engine = new Bookowl\Demo\Ai\AiEngine(Db::instance());
            $result = $engine->draftOrder($conversationId);
            out('intent      : ' . $result['intent'] . ' (' . $result['intent_confidence'] . ')');
            out('created     : ' . ($result['created'] ? 'có' : 'không') . ' — ' . $result['reason']);
            out('needs_review: ' . implode(', ', $result['needs_review']));
            out('reply       : ' . $result['reply_text']);

            foreach ($result['fields'] as $name => $field) {
                out(sprintf(
                    '  %-18s conf=%.2f  %s',
                    $name,
                    (float) $field['confidence'],
                    is_scalar($field['value']) ? (string) $field['value'] : json_encode($field['value'], JSON_UNESCAPED_UNICODE)
                ));
            }
            break;

        case 'doctor':
            $db = Db::instance();
            out('driver      : ' . $db->driver());
            out('database    : ' . ($db->isMySql() ? Bookowl\Demo\Config::dbName() : Bookowl\Demo\Config::sqlitePath()));
            out('version     : ' . (string) $db->value(
                $db->isMySql() ? 'SELECT VERSION()' : 'SELECT sqlite_version()'
            ));
            out('installed   : ' . (Migrator::isInstalled($db) ? 'có' : 'chưa'));
            out('ruleset     : ' . Bookowl\Demo\Config::rulesetVersion());
            out('min_conf    : ' . Bookowl\Demo\Config::minConfidence());
            out('intl ext    : ' . (class_exists('\Normalizer') ? 'có' : 'không (chỉ dùng fallback)'));
            out('mbstring    : ' . (extension_loaded('mbstring') ? 'có' : 'không'));
            break;

        default:
            out('Lệnh khả dụng: migrate, seed, reindex, cache:prune, ai:stats, ai:test, ai:draft, doctor');
            break;
    }
} catch (Throwable $e) {
    out('LỖI: ' . $e->getMessage());
    exit(1);
}