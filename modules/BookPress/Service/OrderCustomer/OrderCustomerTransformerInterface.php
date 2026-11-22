<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\OrderCustomer;

/**
 * Strategy for mapping a raw order row + payload into customer/recipient
 * fields. Different BookPress sites may use different source formats
 * (default, Nhanh.vn, ...).
 */
interface OrderCustomerTransformerInterface
{
    /** Unique key used in subsite config: order_customer_format. */
    public function key(): string;

    /** Whether this transformer should handle the given order. */
    public function supports(array $row, ?array $payload): bool;

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $payload
     * @return array{
     *     customer_name: string,
     *     customer_mobile: string,
     *     customer_email: string,
     *     customer_address: string,
     *     recipient_name: string,
     *     recipient_mobile: string,
     *     recipient_email: string,
     *     recipient_address: string,
     *     source_customer_name: string,
     *     source_customer_phone: string
     * }
     */
    public function transform(array $row, ?array $payload): array;
}