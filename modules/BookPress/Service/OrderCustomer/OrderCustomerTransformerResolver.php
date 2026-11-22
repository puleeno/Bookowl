<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service\OrderCustomer;

/**
 * Selects the appropriate OrderCustomerTransformer for a row/payload,
 * preferring the subsite config `order_customer_format` and falling back
 * to auto-detection.
 */
final class OrderCustomerTransformerResolver
{
    /** @var list<OrderCustomerTransformerInterface> */
    private array $transformers;

    public function __construct()
    {
        $this->transformers = [
            new NhanhOrderCustomerTransformer(),
            new DefaultOrderCustomerTransformer(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed> $config
     */
    public function resolve(array $row, ?array $payload, array $config = []): OrderCustomerTransformerInterface
    {
        $preferred = (string) ($config['order_customer_format'] ?? '');
        if ($preferred !== '') {
            foreach ($this->transformers as $transformer) {
                if ($transformer->key() === $preferred) {
                    return $transformer;
                }
            }
        }

        foreach ($this->transformers as $transformer) {
            if ($transformer->supports($row, $payload)) {
                return $transformer;
            }
        }

        return $this->transformers[1] ?? new DefaultOrderCustomerTransformer();
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed>|null $payload
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function transform(array $row, ?array $payload, array $config = []): array
    {
        return $this->resolve($row, $payload, $config)->transform($row, $payload);
    }
}