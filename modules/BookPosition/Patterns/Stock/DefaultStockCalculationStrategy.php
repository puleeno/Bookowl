<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Patterns\Stock;

/**
 * Chiến lược mặc định: available = on_hand - reserved.
 */
final class DefaultStockCalculationStrategy implements StockCalculationStrategy
{
    public function name(): string
    {
        return 'default';
    }

    /**
     * @param list<array<string, mixed>> $stockItems
     * @return array{on_hand: int, reserved: int, available: int, location_count: int}
     */
    public function calculate(array $stockItems): array
    {
        $onHand = 0;
        $reserved = 0;
        foreach ($stockItems as $item) {
            $onHand += (int) ($item['quantity_on_hand'] ?? 0);
            $reserved += (int) ($item['quantity_reserved'] ?? 0);
        }

        return [
            'on_hand' => $onHand,
            'reserved' => $reserved,
            'available' => max(0, $onHand - $reserved),
            'location_count' => count($stockItems),
        ];
    }
}
