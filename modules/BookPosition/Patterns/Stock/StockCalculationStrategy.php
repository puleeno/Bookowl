<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition\Patterns\Stock;

/**
 * Strategy Pattern: tính toán tồn kho linh động tùy theo subsite/loại kho.
 * Mỗi cửa hàng online có thể cấu hình cách tính tồn kho khác nhau
 * (ví dụ: chỉ tính on_hand, hoặc on_hand - reserved, hoặc tính theo batch...)
 */
interface StockCalculationStrategy
{
    public function name(): string;

    /**
     * Tính tồn kho khả dụng từ một mảng stock items.
     *
     * @param list<array<string, mixed>> $stockItems
     * @return array{on_hand: int, reserved: int, available: int, location_count: int}
     */
    public function calculate(array $stockItems): array;
}
