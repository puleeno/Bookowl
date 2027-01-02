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

    /** Base fee rate against the sale price for a 45-day rental. */
    public const FEE_RATE = 0.20;

    /** Minimum rental fee per book, in VND. */
    public const MIN_FEE = 5000;

    /** Maximum rental fee per book as a share of the sale price. */
    public const MAX_FEE_RATE = 0.40;

    /** Books cheaper than this always keep a 100% deposit. */
    public const LOW_PRICE_THRESHOLD = 50000;

    /** Minimum deposit share of the sale price. */
    public const MIN_DEPOSIT_RATE = 0.50;

    /** Dynamic fee adjustment bounds. */
    public const MIN_RISK_FACTOR = 0.80;
    public const MAX_RISK_FACTOR = 1.20;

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

    /**
     * Quote a rental using the value-based pricing algorithm.
     *
     * The fee depends on the book value, rental days, stock pressure,
     * condition, quantity and returning-customer status. The deposit
     * depends on the customer's on-time return history. The final fee is
     * always between MIN_FEE and 40% of the sale price.
     *
     * Options (all optional):
     *  - days: rental period, default 45
     *  - on_time_returns: number of on-time returns by this customer
     *  - stock_days: days this copy has been unsold
     *  - stock_remaining: copies left in stock
     *  - has_waitlist: true when another customer is waiting
     *  - condition: like_new | normal | worn
     *  - returning_customer: true for a repeat customer
     *
     * @param array<string, mixed> $options
     *
     * @return array{
     *     sale_price: int,
     *     quantity: int,
     *     days: int,
     *     fee: int,
     *     fee_per_book: int,
     *     deposit: int,
     *     refund: int,
     *     risk_factor: float,
     *     deposit_rate: float
     * }
     */
    public static function quote(int $salePrice, int $quantity = 1, array $options = []): array
    {
        $price = max(0, $salePrice);
        $qty   = max(1, $quantity);
        $days  = max(1, (int) ($options['days'] ?? self::RENTAL_DAYS));

        if ($price === 0) {
            return [
                'sale_price'   => 0,
                'quantity'     => $qty,
                'days'         => $days,
                'fee'          => 0,
                'fee_per_book' => 0,
                'deposit'      => 0,
                'refund'       => 0,
                'risk_factor'  => 1.0,
                'deposit_rate' => 1.0,
            ];
        }

        // 1. Base fee for 45 days, rounded to 1,000 VND and capped.
        $cap     = (float) $price * self::MAX_FEE_RATE;
        $rawBase = min(max((float) $price * self::FEE_RATE, (float) self::MIN_FEE), $cap);
        $baseFee = min((float) self::roundThousand($rawBase), $cap);

        // 2. Time factor: cheaper per day for long rentals, dearer when late.
        if ($days < self::RENTAL_DAYS) {
            $timeFactor = 0.5 + 0.5 * ($days / self::RENTAL_DAYS) ** 0.7;
        } elseif ($days > self::RENTAL_DAYS) {
            $timeFactor = 1.0 + 0.3 * (($days - self::RENTAL_DAYS) / self::RENTAL_DAYS) ** 0.8;
        } else {
            $timeFactor = 1.0;
        }
        $feeByDays = max((float) self::MIN_FEE, $baseFee * $timeFactor);

        // 3. Dynamic risk / demand factor, clamped to +/-20%.
        $risk = 1.0;
        if ((int) ($options['stock_days'] ?? 0) > 60) {
            $risk *= 0.85;
        }
        if (isset($options['stock_remaining']) && (int) $options['stock_remaining'] <= 1) {
            $risk *= 1.10;
        }
        if (!empty($options['has_waitlist'])) {
            $risk *= 1.10;
        }
        $condition = strtolower(trim((string) ($options['condition'] ?? '')));
        if (in_array($condition, ['like_new', 'new', 'mint'], true)) {
            $risk *= 1.10;
        } elseif (in_array($condition, ['worn', 'old', 'used', 'poor'], true)) {
            $risk *= 0.90;
        }
        if ($qty >= 2) {
            $risk *= max(0.80, 1.0 - 0.10 * $qty);
        }
        if (!empty($options['returning_customer'])) {
            $risk *= 0.90;
        }
        $risk = min(max($risk, self::MIN_RISK_FACTOR), self::MAX_RISK_FACTOR);

        // 4. Final fee per book: floor 5,000 VND, cap 40% of the sale price.
        $feePerBook = $feeByDays * $risk;
        $feePerBook = min(max($feePerBook, (float) self::MIN_FEE), $cap);
        if ($cap < self::MIN_FEE) {
            $feePerBook = $cap;
        }
        $feePerBook = min((float) self::roundThousand($feePerBook), $cap);
        $feePerBook = (int) round($feePerBook);
        $feeTotal   = $feePerBook * $qty;

        // 5. Deposit by customer risk. Low-price books always keep 100%.
        $onTimeReturns = max(0, (int) ($options['on_time_returns'] ?? 0));
        $depositRate   = 1.0;
        if ($price >= self::LOW_PRICE_THRESHOLD) {
            if ($onTimeReturns >= 5) {
                $depositRate = 0.50;
            } elseif ($onTimeReturns >= 3) {
                $depositRate = 0.70;
            }
        }
        $depositRate = max(self::MIN_DEPOSIT_RATE, min(1.0, $depositRate));
        $deposit     = (int) round($price * $depositRate) * $qty;

        return [
            'sale_price'   => $price,
            'quantity'     => $qty,
            'days'         => $days,
            'fee'          => $feeTotal,
            'fee_per_book' => $feePerBook,
            'deposit'      => $deposit,
            'refund'       => max(0, $deposit - $feeTotal),
            'risk_factor'  => round($risk, 4),
            'deposit_rate' => $depositRate,
        ];
    }

    /** Round a VND amount to the nearest 1,000. */
    private static function roundThousand(float $amount): int
    {
        return (int) (round($amount / 1000) * 1000);
    }
}
