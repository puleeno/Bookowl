<?php

declare(strict_types=1);

namespace Bookowl\Demo\Ai;

use Bookowl\Demo\Config;
use Bookowl\Demo\Db;
use Bookowl\Demo\Modules\ConversationService;
use Bookowl\Demo\Modules\InventoryService;
use Bookowl\Demo\Modules\OrderService;
use Bookowl\Demo\Modules\StreamNotifier;
use Bookowl\Demo\Render\Money;

/**
 * OrderDrafter (architecture.md §4.3) — sinh đơn nháp từ hội thoại.
 *
 * Ghép extractor + matcher, tính confidence TỪNG TRƯỜNG, tạo order status=draft
 * với drafted_by_bookowl = 1, và liệt kê needs_review cho field dưới
 * BOW_AI_MIN_CONFIDENCE để seller xem lại (specs/overview.md §5.4).
 */
final class OrderDrafter
{
    public function __construct(
        private Db $db,
        private IntentClassifier $classifier,
        private BookMatcher $matcher,
        private TemplateComposer $composer,
        private ConversationService $conversations,
        private InventoryService $inventory,
        private OrderService $orders,
        private StreamNotifier $stream,
    ) {
    }

    /**
     * @return array{
     *   order:?array<string,mixed>, fields:array<string,array{value:mixed,confidence:float}>,
     *   needs_review:list<string>, intent:string, intent_confidence:float,
     *   reply_text:string, book_match:array<string,mixed>, created:bool, error:?string
     * }
     */
    public function draftFromConversation(int $conversationId, int $sellerId): array
    {
        $conversation = $this->conversations->find($conversationId);

        if ($conversation === null) {
            return $this->emptyResult('Không tìm thấy hội thoại.');
        }

        $messages = $this->conversations->messages($conversationId, 0, 50);

        return $this->draftFromMessages($messages, $conversation, $sellerId, $conversationId);
    }

    /**
     * @param list<array<string,mixed>> $messages
     * @param array<string,mixed> $conversation
     * @return array<string,mixed>
     */
    public function draftFromMessages(
        array $messages,
        array $conversation,
        int $sellerId,
        int $conversationId = 0,
    ): array {
        $customerMessages = [];

        foreach ($messages as $message) {
            if ($message['sender_type'] === 'customer' && $message['message_type'] === 'text') {
                $customerMessages[] = (string) $message['body'];
            }
        }

        if ($customerMessages === []) {
            return $this->emptyResult('Hội thoại chưa có tin nhắn nào từ khách.');
        }

        $raw = implode("\n", $customerMessages);
        $normalized = TextNormalizer::normalize($raw);

        // ── 1. Intent ────────────────────────────────────────────────────────
        // Khách thường hỏi "còn hàng không" ở tin trước rồi "đặt cho mình 1 cuốn"
        // ở tin sau. Vì vậy chấm từng tin rồi lấy tin có điểm cao nhất, ưu tiên tin
        // gần nhất — thay vì gộp hết lại để tin cũ lấn át ý định mới.
        $intent = $this->classifyForOrder($customerMessages, $normalized);

        // ── 2. Trích xuất thực thể trên toàn bộ hội thoại ───────────────────
        $name = EntityExtractor::recipientName($raw);
        $phone = EntityExtractor::phone($raw);
        $email = EntityExtractor::email($raw);
        $address = EntityExtractor::address($raw);
        $quantity = EntityExtractor::quantity($raw);
        $book = $this->matcher->match($raw);

        // ── 3. Confidence từng trường ────────────────────────────────────────
        $fields = [
            'recipient_name' => ['value' => $name['value'], 'confidence' => $name['confidence']],
            'recipient_phone' => ['value' => $phone['value'], 'confidence' => $phone['confidence']],
            'recipient_address' => ['value' => $address['value'], 'confidence' => $address['confidence']],
            'customer_email' => ['value' => $email['value'], 'confidence' => $email['confidence']],
            'book' => [
                'value' => $book['title'] ?? '',
                'book_id' => $book['book_id'],
                'confidence' => $book['score'],
                'needs_review' => $book['needs_review'],
            ],
            'quantity' => ['value' => $quantity['value'], 'confidence' => $quantity['confidence']],
        ];

        // Dữ liệu đã có sẵn trong hồ sơ hội thoại: độ tin cậy cao vì không phải suy đoán
        if ($fields['recipient_name']['value'] === '' && $conversation['customer_name'] !== '') {
            $fields['recipient_name'] = ['value' => $conversation['customer_name'], 'confidence' => 0.9];
        }

        if ($fields['recipient_phone']['value'] === '' && $conversation['customer_phone'] !== '') {
            $fields['recipient_phone'] = ['value' => $conversation['customer_phone'], 'confidence' => 0.88];
        }

        if ($fields['recipient_address']['value'] === '' && $conversation['customer_address'] !== '') {
            $fields['recipient_address'] = ['value' => $conversation['customer_address'], 'confidence' => 0.7];
        }

        $minConfidence = Config::minConfidence();
        $needsReview = [];

        // Trường không bắt buộc mà vắng mặt thì không phải lỗi cần người bán xem lại
        $optional = ['customer_email'];

        foreach ($fields as $key => $field) {
            $isEmpty = $field['value'] === '' || $field['value'] === null;

            if ($isEmpty) {
                if (!in_array($key, $optional, true)) {
                    $needsReview[] = $key;
                }

                continue;
            }

            if ($field['confidence'] < $minConfidence || ($field['needs_review'] ?? false)) {
                $needsReview[] = $key;
            }
        }

        // ── 4. Có đủ điều kiện tạo draft không? ───────────────────────────────
        $isOrdering = in_array($intent['intent'], [
            IntentLabel::PlaceOrder->value,
            IntentLabel::Confirm->value,
            IntentLabel::Negotiate->value,
        ], true);

        $hasBook = $book['book_id'] !== null && $book['score'] >= Config::MATCH_VAGUE;

        $reply = $this->buildReply($intent, $fields, $book, $conversationId);

        if (!$isOrdering || !$hasBook) {
            return [
                'order' => null,
                'fields' => $fields,
                'needs_review' => $needsReview,
                'intent' => $intent['intent'],
                'intent_confidence' => $intent['confidence'],
                'reply_text' => $reply,
                'book_match' => $book,
                'created' => false,
                'error' => null,
                'reason' => $hasBook
                    ? 'intent không phải đặt hàng'
                    : 'chưa khớp được sách',
            ];
        }

        if (in_array('recipient_name', $needsReview, true)
            || in_array('recipient_phone', $needsReview, true)
            || in_array('recipient_address', $needsReview, true)) {
            // Thiếu dữ liệu giao hàng: chỉ trả lời, chưa tạo draft
            return [
                'order' => null,
                'fields' => $fields,
                'needs_review' => $needsReview,
                'intent' => $intent['intent'],
                'intent_confidence' => $intent['confidence'],
                'reply_text' => $reply,
                'book_match' => $book,
                'created' => false,
                'error' => null,
                'reason' => 'thiếu thông tin giao hàng',
            ];
        }

        // ── 5. Tạo đơn nháp ─────────────────────────────────────────────────
        $bookId = (int) $book['book_id'];
        $qty = max(1, min(99, (int) $fields['quantity']['value']));
        $price = $this->matcher->priceOf($bookId);
        $subtotal = $price * $qty;
        $shipping = Money::shippingFee($subtotal);

        $orderId = $this->db->insert('pw_posts', [
            'post_type' => 'bw_order',
            'post_status' => 'publish',
            'post_title' => 'Đơn nháp từ ' . strtoupper((string) $conversation['channel']),
            'post_name' => 'don-nhap-' . $conversationId . '-' . (int) ($this->db->value('SELECT COUNT(*) FROM pw_posts') + 1),
            'post_content' => '',
            'post_excerpt' => '',
            'post_author' => 1,
            'post_date' => gmdate('Y-m-d H:i:s'),
        ]);

        $code = sprintf('BW-DRAFT-%s-%03d', gmdate('Ymd'), $orderId);

        $confidenceMap = [];

        foreach ($fields as $key => $field) {
            $confidenceMap[$key] = round((float) $field['confidence'], 3);
        }

        $this->db->insert('pw_post_bw_order', [
            'post_id' => $orderId,
            'seller_id' => $sellerId,
            'order_code' => $code,
            'buyer_user_id' => null,
            'status' => 'draft',
            'channel' => (string) $conversation['channel'],
            'conversation_id' => $conversationId,
            'recipient_name' => (string) $fields['recipient_name']['value'],
            'recipient_phone' => (string) $fields['recipient_phone']['value'],
            'recipient_address' => (string) $fields['recipient_address']['value'],
            'payment_method' => 'cod',
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping,
            'total_amount' => $subtotal + $shipping,
            'drafted_by_bookowl' => 1,
            'ai_confidence' => json_encode([
                'fields' => $confidenceMap,
                'needs_review' => $needsReview,
                'book_score' => $book['score'],
                'book_reason' => $book['reason'],
                'intent' => $intent['intent'],
                'intent_confidence' => $intent['confidence'],
                'ruleset_version' => Config::rulesetVersion(),
            ], JSON_UNESCAPED_UNICODE) ?: '{}',
        ]);

        $this->db->insert('bow_order_items', [
            'order_id' => $orderId,
            'book_id' => $bookId,
            'title_snapshot' => (string) $book['title'],
            'unit_price' => $price,
            'quantity' => $qty,
            'line_total' => $subtotal,
        ]);

        $this->orders->addEvent($orderId, 'system', null, 'draft_created', [
            'intent' => $intent['intent'],
            'needs_review' => $needsReview,
        ]);

        $this->conversations->appendMessage(
            $conversationId,
            'system',
            null,
            sprintf('Bookowl đã soạn đơn nháp %s từ %d tin nhắn.', $code, count($customerMessages)),
            'order_card',
            $orderId,
            ['fields' => $fields, 'needs_review' => $needsReview],
            'draft_created'
        );

        $this->stream->publish('seller.' . $sellerId, 'order.updated', [
            'order_id' => $orderId,
            'status' => 'draft',
            'code' => $code,
            'drafted' => true,
        ]);

        return [
            'order' => $this->orders->find($orderId),
            'fields' => $fields,
            'needs_review' => $needsReview,
            'intent' => $intent['intent'],
            'intent_confidence' => $intent['confidence'],
            'reply_text' => $reply,
            'book_match' => $book,
            'created' => true,
            'error' => null,
            'reason' => 'đã tạo đơn nháp',
        ];
    }

    /**
     * Chấm intent trên từng tin nhắn khách, ưu tiên tin gần nhất có ý định rõ.
 * Gộp toàn bộ hội thoại lại sẽ để tín hiệu cũ ("còn hàng không") lấn át
 * tín hiệu mới ("đặt cho mình 1 cuốn").
 *
 * @param list<string> $messages
 * @return array{intent:string,confidence:float,scores:array<string,float>,matched_rule:?string,negated:list<string>}
 */
private function classifyForOrder(array $messages, string $normalizedAll): array
    {
        $orderIntents = [
            IntentLabel::PlaceOrder->value,
            IntentLabel::Confirm->value,
            IntentLabel::Negotiate->value,
        ];

        $best = null;

        foreach (array_reverse($messages) as $indexFromEnd => $message) {
            $result = $this->classifier->classify(TextNormalizer::normalize($message));

            // Tin cũ hơn bị trừ nhẹ để tin mới có tín hiệu rõ hơn thắng
            $recency = 1.0 - min(0.25, $indexFromEnd * 0.05);
            $confidence = $result['confidence'] * $recency;

            $isOrder = in_array($result['intent'], $orderIntents, true);

            if ($best === null
                || ($isOrder && !in_array($best['intent'], $orderIntents, true))
                || ($isOrder === in_array($best['intent'], $orderIntents, true) && $confidence > $best['confidence'])) {
                $result['confidence'] = round($confidence, 3);
                $best = $result;
            }
        }

        return $best ?? $this->classifier->classify($normalizedAll);
    }

    /**
     * Chọn câu trả lời phù hợp: ưu tiên hỏi thông tin còn thiếu.
     *
     * @param array<string,array{value:mixed,confidence:float}> $fields
     * @param array<string,mixed> $book
     */
    private function buildReply(array $intent, array $fields, array $book, int $conversationId): string
    {
        $prefer = null;

        $minConfidence = Config::minConfidence();

        if ($intent['intent'] === IntentLabel::PlaceOrder->value) {
            if ($book['book_id'] === null) {
                $prefer = 'need_book';
            } elseif ($this->isMissing($fields, 'recipient_name', $minConfidence)) {
                $prefer = 'ask_name';
            } elseif ($this->isMissing($fields, 'recipient_phone', $minConfidence)) {
                $prefer = 'ask_phone';
            } elseif ($this->isMissing($fields, 'recipient_address', $minConfidence)) {
                $prefer = 'ask_address';
            } else {
                // Đủ thông tin rồi → chốt đơn, không hỏi lại thứ đã có
                $prefer = 'confirm';
            }
        }

        $slots = [
            'ten_sach' => (string) ($book['title'] ?? ''),
            'ten_nguoi_nhan' => (string) ($fields['recipient_name']['value'] ?? ''),
            'so_luong' => (string) ($fields['quantity']['value'] ?? 1),
            'so_tien' => Money::format((int) $this->matcher->priceOf((int) ($book['book_id'] ?? 0))),
        ];

        $composed = $this->composer->compose(
            AiMode::Chat,
            (string) $intent['intent'],
            $slots,
            $conversationId . '|' . substr(sha1((string) $intent['intent']), 0, 6),
            $prefer
        );

        return $composed[0]['text'] ?? 'Dạ, em đã ghi nhận ạ.';
    }

    /** Trường còn thiếu hoặc suy ra chưa chắc chắn */
    private function isMissing(array $fields, string $key, float $minConfidence): bool
    {
        $field = $fields[$key] ?? null;

        if ($field === null) {
            return true;
        }

        return ($field['value'] === '' || $field['value'] === null)
            || (float) $field['confidence'] < $minConfidence;
    }

    /** @return array<string,mixed> */
    private function emptyResult(string $reason): array
    {
        return [
            'order' => null,
            'fields' => [],
            'needs_review' => [],
            'intent' => IntentLabel::Unknown->value,
            'intent_confidence' => 0.0,
            'reply_text' => '',
            'book_match' => [],
            'created' => false,
            'error' => null,
            'reason' => $reason,
        ];
    }

    /**
     * FeedbackStore (architecture.md §4.3) — seller sửa đơn nháp thì lưu lại
     * để bow:ai:tune đề xuất điều chỉnh trọng số rule.
     */
    public function recordFeedback(
        string $mode,
        string $input,
        array $correctedPayload,
        string $rating = 'corrected',
        ?int $actorId = null,
    ): int {
        return $this->db->insert('bow_ai_feedback', [
            'mode' => $mode,
            'input_hash' => hash('sha256', $input),
            'output_hash' => hash('sha256', json_encode($correctedPayload) ?: ''),
            'rating' => $rating,
            'corrected_payload' => json_encode($correctedPayload, JSON_UNESCAPED_UNICODE) ?: '{}',
            'actor_id' => $actorId,
        ]);
    }
}
