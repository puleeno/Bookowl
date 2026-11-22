<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\OrderCustomer;

/**
 * Default mapping: the order's customer fields are the customer, and the
 * recipient is the same (no separate recipient data).
 */
final class DefaultOrderCustomerTransformer implements OrderCustomerTransformerInterface
{
    public function key(): string
    {
        return 'default';
    }

    public function supports(array $row, ?array $payload): bool
    {
        return true;
    }

    public function transform(array $row, ?array $payload): array
    {
        $name = (string) ($row['customer_name'] ?? '');
        $phone = (string) ($row['customer_mobile'] ?? '');
        $email = (string) ($row['customer_email'] ?? '');
        $address = (string) ($row['customer_address'] ?? '');

        return [
            'customer_name' => $name,
            'customer_mobile' => $phone,
            'customer_email' => $email,
            'customer_address' => $address,
            'recipient_name' => $name,
            'recipient_mobile' => $phone,
            'recipient_email' => $email,
            'recipient_address' => $address,
            'source_customer_name' => $name,
            'source_customer_phone' => $phone,
        ];
    }
}