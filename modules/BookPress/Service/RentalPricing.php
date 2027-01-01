<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Service;

/**
 * Canonical book-rental pricing (mirrors the /calculator logic):
 *  - deposit = full sale price of the book (100%)
 *  - rental fee = 20,000 VND per book for a 45-day rental
 *  - refund on return = deposit - rental fee (never below 0)
 *
 * The deposit is collected upfront. The rental fee is deducted from the
 * deposit when the book is returned, so it is not added on top of the
 * deposit at checkout.
 */
final class RentalPricing
{
    /** Rental period package, in days. */
    public const RENTAL_DAYS = 45;

    /** Rental fee per rented book for the 45-day package, in VND. */
    public const FEE_PER_BOOK = 20000;

    /** Deposit for one book: 100% of its sale price. */
    public static function deposit(int $salePrice): int
    {
        return max(0, $salePrice);
    }

    /** Rental fee for a number of rented books. */
    public static function fee(int $quantity = 1): int
    {
        return max(0, $quantity) * self::FEE_PER_BOOK;
    }

    /** Refund when books are returned: deposit minus rental fee. */
    public static function refund(int $depositTotal, int $quantity = 1): int
    {
        return max(0, $depositTotal - self::fee($quantity));
    }

    /**
     * @return array{deposit: int, fee: int, refund: int}
     */
    public static function forBook(int $salePrice, int $quantity = 1): array
    {
        $qty     = max(1, $quantity);
        $deposit = self::deposit($salePrice) * $qty;
        $fee     = self::fee($qty);

        return [
            'deposit' => $deposit,
            'fee'     => $fee,
            'refund'  => max(0, $deposit - $fee),
        ];
    }
}
