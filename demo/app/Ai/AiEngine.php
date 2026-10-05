<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Config;
use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\BookRepository;
use Bookowl\Demo\Modules\ConversationService;
use Bookowl\Demo\Modules\InventoryService;
use Bookowl\Demo\Modules\OrderService;
use Bookowl\Demo\Modules\StreamNotifier;

/**
 * AiEngine — facade duy nhất mà controller gọi tới (architecture.md §4.3).
 *
 * Năm mode đều đi qua cùng một pipeline và đều offline:
 *   normalize → classify → extract → (mode-specific) → guard → cache
 */
final class AiEngine
{
    private IntentClassifier $classifier;
    private BookMatcher $matcher;
    private Summarizer $summarizer;
    private ReviewGenerator $reviews;
    private Recommender $recommender;
    private OrderDrafter $drafter;
    private TemplateComposer $composer;
    private AiCache $cache;
    private OutputGuard $guard;

    private string $templatePath;

    public function __construct(private Db $db, ?string $templatePath = null)
    {
        $this->templatePath = $templatePath
            ?? dirname(__DIR__, 2) . '/resources/ai-templates';

        $books = new BookRepository($db);
        $inventory = new InventoryService($db);
        $stream = new StreamNotifier($db);
        $conversations = new ConversationService($db, $stream);
        $orders = new OrderService($db, $inventory, $conversations, $stream);

        $this->classifier = new IntentClassifier($db, AiMode::Chat->value);
        $this->matcher = new BookMatcher($db, $books);
        $this->summarizer = new Summarizer($db, $books);
        $this->reviews = new ReviewGenerator($books, $this->summarizer);
        $this->recommender = new Recommender($db, $books);
        $this->composer = new TemplateComposer($this->templatePath);
        $this->drafter = new OrderDrafter(
            $db,
            $this->classifier,
            $this->matcher,
            $this->composer,
            $conversations,
            $inventory,
            $orders,
            $stream
        );
        $this->cache = new AiCache($db);
        $this->guard = new OutputGuard();
    }

    /** Chat tổng quát: trả lời bằng template + dữ liệu thật từ DB */
    public function chat(string $text, int $conversationId = 0): array
    {
        $key = 'chat:' . hash('sha256', TextNormalizer::normalize($text) . '|' . $conversationId);
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return $cached + ['cached' => true];
        }

        $normalized = TextNormalizer::normalize($text);
        $intent = $this->classifier->classify($normalized);
        $slots = [];
        $prefer = null;
        $book = ['book_id' => null, 'title' => null, 'score' => 0.0, 'needs_review' => true, 'reason' => ''];

        if ($intent['intent'] === IntentLabel::PlaceOrder->value) {
            $book = $this->matcher->match($text);
            $slots['ten_sach'] = (string) ($book['title'] ?? '');
            $slots['ten_nguoi_nhan'] = (string) (EntityExtractor::recipientName($text)['value'] ?? '');
            $slots['so_luong'] = (string) (EntityExtractor::quantity($text)['value'] ?? 1);
            $prefer = $this->preferIdForOrder($text, $book);
        } elseif (in_array($intent['intent'], [
            IntentLabel::AskPrice->value,
            IntentLabel::AskStock->value,
            IntentLabel::AskShipping->value,
        ], true)) {
            $book = $this->matcher->match($text);
            $slots['ten_sach'] = (string) ($book['title'] ?? '');
            $slots['so_tien'] = \Bookowl\Demo\Render\Money::format($this->matcher->priceOf((int) ($book['book_id'] ?? 0)));
        }

        $composed = $this->composer->compose(
            AiMode::Chat,
            $intent['intent'],
            $slots,
            (string) $conversationId,
            $prefer
        );

        $reply = $composed[0]['text'] ?? $this->fallbackReply($intent['intent']);

        $guard = $this->guard->review($reply, ['mode' => AiMode::Chat->value]);

        $result = [
            'intent' => $intent['intent'],
            'confidence' => $intent['confidence'],
            'matched_rule' => $intent['matched_rule'],
            'book' => $book,
            'reply' => $guard['text'],
            'guard' => ['blocked' => $guard['blocked'], 'notes' => $guard['notes']],
            'ruleset_version' => Config::rulesetVersion(),
        ];

        $this->cache->put(AiMode::Chat->value, $key, $result);

        return $result + ['cached' => false];
    }

    /**
     * Câu hỏi phù hợp với thứ còn thiếu, thay vì hỏi lại thứ khách đã gửi.
     * Ưu tiên hỏi tên trước vì đơn không có người nhận thì chưa tạo được.
     */
    private function preferIdForOrder(string $text, array $book): ?string
    {
        if (($book['book_id'] ?? null) === null) {
            return 'need_book';
        }

        $min = Config::minConfidence();
        $name = EntityExtractor::recipientName($text);
        $phone = EntityExtractor::phone($text);
        $address = EntityExtractor::address($text);

        foreach ([
            'ask_name' => $name,
            'ask_phone' => $phone,
            'ask_address' => $address,
        ] as $id => $field) {
            $value = (string) ($field['value'] ?? '');
            $confidence = (float) ($field['confidence'] ?? 0.0);

            if ($value === '' || $confidence < $min) {
                return $id;
            }
        }

        return 'confirm';
    }

    /** @return array<string,mixed> */
    public function summarize(int $bookId): array
    {
        $key = 'summary:' . $bookId . ':' . Config::rulesetVersion();
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return $cached + ['cached' => true];
        }

        $summary = $this->summarizer->summarize($bookId);
        $composed = $this->composer->compose(AiMode::Summary, 'book', [
            'ten_sach' => (string) ($this->booksTitle($bookId) ?? ''),
            'y_chinh' => $summary['core_idea'],
            'bai_hoc_1' => $summary['lessons'][0] ?? '',
            'bai_hoc_2' => $summary['lessons'][1] ?? '',
            'bai_hoc_3' => $summary['lessons'][2] ?? '',
            'doi_tuong' => $summary['audience'],
        ], (string) $bookId);

        $body = $composed[0]['text'] ?? $summary['core_idea'];
        $guard = $this->guard->review($body, ['mode' => AiMode::Summary->value]);

        $result = [
            'book_id' => $bookId,
            'body' => $guard['text'],
            'structured' => $summary,
            'source' => 'extractive:description+excerpt',
            'ruleset_version' => Config::rulesetVersion(),
        ];

        $this->cache->put(AiMode::Summary->value, $key, $result);

        return $result + ['cached' => false];
    }

    /** @return array<string,mixed> */
    public function review(int $bookId, int $rating = 4, string $tone = ''): array
    {
        $key = 'review:' . $bookId . ':' . $rating . ':' . $tone . ':' . Config::rulesetVersion();
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return $cached + ['cached' => true];
        }

        $generated = $this->reviews->generate($bookId, $rating, $tone);
        $guard = $this->guard->review($generated['text'], ['mode' => AiMode::ReviewGenerator->value]);

        $result = [
            'book_id' => $bookId,
            'text' => $guard['text'],
            'html' => OutputGuard::renderRichText($guard['text']),
            'word_count' => $generated['word_count'],
            'tone_used' => $generated['tone_used'],
            'ruleset_version' => Config::rulesetVersion(),
        ];

        $this->cache->put(AiMode::ReviewGenerator->value, $key, $result);

        return $result + ['cached' => false];
    }

    /**
     * @param list<string> $moods
     * @return array<string,mixed>
     */
    public function recommend(?string $query = null, array $moods = [], int $limit = 3): array
    {
        $key = 'recommendation:' . hash('sha256', (string) $query . '|' . implode(',', $moods) . '|' . $limit);

        $cached = $this->cache->get($key);

        if ($cached !== null) {
            return $cached + ['cached' => true];
        }

        $items = $this->recommender->recommend($query, $moods, $limit);

        $lines = [];

        foreach ($items as $item) {
            $lines[] = sprintf(
                '• %s — %s (%s)',
                $item['title'],
                $item['author'],
                \Bookowl\Demo\Render\Money::format($item['price'])
            );
        }

        $composed = $this->composer->compose(
            AiMode::Recommendation,
            'books',
            ['danh_sach' => implode("\n", $lines)],
            (string) $query
        );

        $guard = $this->guard->review($composed[0]['text'] ?? '', ['mode' => AiMode::Recommendation->value]);

        $result = [
            'query' => $query,
            'moods' => $moods,
            'items' => $items,
            'body' => $guard['text'],
            'ruleset_version' => Config::rulesetVersion(),
        ];

        $this->cache->put(AiMode::Recommendation->value, $key, $result);

        return $result + ['cached' => false];
    }

    /**
     * Đơn nháp — điểm vào chính của luồng features-seller.md §5.
     *
     * @return array<string,mixed>
     */
    public function draftOrder(int $conversationId, int $sellerId = 1): array
    {
        $result = $this->drafter->draftFromConversation($conversationId, $sellerId);

        if (($result['reply_text'] ?? '') !== '') {
            $guard = $this->guard->review((string) $result['reply_text'], [
                'mode' => AiMode::OrderDraft->value,
            ]);

            $result['reply_text'] = $guard['text'];
            $result['guard'] = ['blocked' => $guard['blocked'], 'notes' => $guard['notes']];
        }

        $result['ruleset_version'] = Config::rulesetVersion();

        return $result;
    }

    /** Điểm vào cho webhook kênh ngoài: tin nhắn mới → thử soạn nháp */
    public function ingestChannelMessage(int $conversationId, int $sellerId = 1): array
    {
        return $this->draftOrder($conversationId, $sellerId);
    }

    public function matcher(): BookMatcher
    {
        return $this->matcher;
    }

    public function recommender(): Recommender
    {
        return $this->recommender;
    }

    public function drafter(): OrderDrafter
    {
        return $this->drafter;
    }

    public function classifier(): IntentClassifier
    {
        return $this->classifier;
    }

    public function composer(): TemplateComposer
    {
        return $this->composer;
    }

    public function cache(): AiCache
    {
        return $this->cache;
    }

    public function stats(): array
    {
        return [
            'rules_loaded' => $this->classifier->rulesCount(),
            'ruleset_version' => Config::rulesetVersion(),
            'min_confidence' => Config::minConfidence(),
            'template_path' => $this->templatePath,
            'intl_available' => class_exists('\Normalizer'),
        ];
    }

    private function fallbackReply(string $intent): string
    {
        return match ($intent) {
            IntentLabel::AskPrice->value => 'Dạ, giá cuốn này shop đang để ở mức thị trường ạ.',
            IntentLabel::AskStock->value => 'Dạ, em kiểm tra kho cho shop nhé ạ.',
            IntentLabel::AskShipping->value => 'Dạ, shop giao COD toàn quốc ạ.',
            IntentLabel::Cancel->value => 'Dạ, đã ghi nhận. Shop sẽ xử lý cho mình ạ.',
            IntentLabel::Thanks->value => 'Dạ, không có gì ạ!',
            IntentLabel::Greet->value => 'Dạ em chào shop ạ, shop cần em hỗ trợ gì ạ?',
            default => 'Dạ, em ghi nhận rồi ạ. Shop cần em hỗ trợ thêm gì không ạ?',
        };
    }

    private function booksTitle(int $bookId): ?string
    {
        $title = $this->db->value(
            'SELECT post_title FROM pw_posts WHERE id = :id AND post_type = "book" LIMIT 1',
            ['id' => $bookId]
        );

        return $title === null ? null : (string) $title;
    }
}