<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Service;

/**
 * Membership tier thresholds.
 *
 * Thresholds live in the royalty's `config.tier_thresholds` (set from the
 * owner console screen "Hạng Thành Viên"); every value falls back to the
 * historical hard-coded defaults so royalties without config keep behaving
 * exactly as before. Bronze is always 0 — it is the entry tier.
 */
final class TierThresholds
{
    /** Tier keys from lowest to highest. */
    public const ORDER = ['bronze', 'silver', 'gold', 'platinum', 'diamond'];

    /**
     * Minimum lifetime-earned points per tier (defaults).
     *
     * @return array<string, int>
     */
    public static function defaults(): array
    {
        return [
            'bronze' => 0,
            'silver' => 10000,
            'gold' => 100000,
            'platinum' => 500000,
            'diamond' => 1000000,
        ];
    }

    /**
     * Stored config merged over the defaults, coerced to ints and forced
     * monotonic (each tier at least the previous one) so a bad row can never
     * make calculateTier() unreachable for a tier.
     *
     * @return array<string, int>
     */
    public static function fromConfig(mixed $config): array
    {
        $thresholds = self::defaults();
        $stored = is_array($config) && is_array($config['tier_thresholds'] ?? null)
            ? $config['tier_thresholds']
            : [];

        foreach (self::ORDER as $tier) {
            $value = $stored[$tier] ?? null;
            if ($tier !== 'bronze' && is_numeric($value) && (int) $value > 0) {
                $thresholds[$tier] = (int) $value;
            }
        }

        // Enforce ascending order regardless of what was stored.
        $max = 0;
        foreach (self::ORDER as $tier) {
            $max = max($max, $thresholds[$tier]);
            $thresholds[$tier] = $max;
        }
        $thresholds['bronze'] = 0;

        return $thresholds;
    }

    /**
     * Validate + normalize user-supplied thresholds (silver → diamond).
     *
     * @param array<string, mixed> $input
     *
     * @throws \InvalidArgumentException on non-positive or non-increasing values
     *
     * @return array<string, int>
     */
    public static function normalize(array $input): array
    {
        $thresholds = ['bronze' => 0];
        $previous = 0;

        foreach (['silver', 'gold', 'platinum', 'diamond'] as $tier) {
            $value = $input[$tier] ?? null;

            if (!is_numeric($value) || (float) $value != (int) $value || (int) $value <= 0) {
                throw new \InvalidArgumentException('Ngưỡng điểm của mỗi hạng phải là số nguyên lớn hơn 0');
            }

            $value = (int) $value;
            if ($value <= $previous) {
                throw new \InvalidArgumentException('Ngưỡng điểm phải tăng dần: Bạc < Vàng < Bạch Kim < Kim Cương');
            }

            $thresholds[$tier] = $value;
            $previous = $value;
        }

        return $thresholds;
    }

    /**
     * Tier key for a lifetime-earned amount under the given thresholds.
     *
     * @param array<string, int> $thresholds
     */
    public static function tierFor(int $lifetimeEarned, array $thresholds): string
    {
        $result = 'bronze';
        foreach (self::ORDER as $tier) {
            if ($lifetimeEarned >= $thresholds[$tier]) {
                $result = $tier;
            }
        }

        return $result;
    }

    /**
     * Presentation metadata for the 5 tiers (labels/colors/icons are fixed
     * brand assets — only the thresholds are configurable).
     *
     * @return array<string, array{label: string, color: string, icon: string}>
     */
    public static function meta(): array
    {
        return [
            'bronze' => ['label' => 'Đồng', 'color' => '#CD7F32', 'icon' => '🥉'],
            'silver' => ['label' => 'Bạc', 'color' => '#C0C0C0', 'icon' => '🥈'],
            'gold' => ['label' => 'Vàng', 'color' => '#FFD700', 'icon' => '🥇'],
            'platinum' => ['label' => 'Bạch Kim', 'color' => '#E5E4E2', 'icon' => '💎'],
            'diamond' => ['label' => 'Kim Cương', 'color' => '#B9F2FF', 'icon' => '💠'],
        ];
    }
}
