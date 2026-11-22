<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\OrderCustomer;

/**
 * Nhanh.vn mapping: the shipping address is the recipient (who receives the
 * books), while the order source (Nhanh.vn) is treated as the customer.
 */
final class NhanhOrderCustomerTransformer implements OrderCustomerTransformerInterface
{
    public function key(): string
    {
        return 'nhanh';
    }

    public function supports(array $row, ?array $payload): bool
    {
        // Nhanh orders carry a structured info/shippingAddress payload.
        return is_array($payload)
            && isset($payload['info'])
            && is_array($payload['info'])
            && isset($payload['shippingAddress']);
    }

    public function transform(array $row, ?array $payload): array
    {
        $shipping = is_array($payload['shippingAddress'] ?? null) ? $payload['shippingAddress'] : [];

        $recipientName = (string) ($shipping['name'] ?? $row['customer_name'] ?? '');
        $recipientPhone = (string) ($shipping['mobile'] ?? $row['customer_mobile'] ?? '');
        $recipientEmail = (string) ($shipping['email'] ?? '');
        $recipientAddress = (string) ($shipping['address'] ?? $row['customer_address'] ?? '');

        $source = (string) ($row['source'] ?? '');
        $sourceLabel = $source !== '' ? $source : 'Nhanh.vn';

        return [
            'customer_name' => $sourceLabel,
            'customer_mobile' => '',
            'customer_email' => '',
            'customer_address' => '',
            'recipient_name' => $recipientName,
            'recipient_mobile' => $recipientPhone,
            'recipient_email' => $recipientEmail,
            'recipient_address' => $recipientAddress,
            'source_customer_name' => $sourceLabel,
            'source_customer_phone' => '',
        ];
    }
}