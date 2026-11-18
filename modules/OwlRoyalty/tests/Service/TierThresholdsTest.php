<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Tests\Service;

use PHPUnit\Framework\TestCase;
use PrestoWorld\Modules\OwlRoyalty\Service\TierThresholds;

class TierThresholdsTest extends TestCase
{
    public function test_defaults_and_bronze_always_zero(): void
    {
        $defaults = TierThresholds::defaults();

        $this->assertSame(0, $defaults['bronze']);
        $this->assertSame(['bronze', 'silver', 'gold', 'platinum', 'diamond'], TierThresholds::ORDER);
        $this->assertSame($defaults, TierThresholds::fromConfig(null));
        $this->assertSame($defaults, TierThresholds::fromConfig(['tier_thresholds' => 'garbage']));
    }

    public function test_from_config_applies_stored_values(): void
    {
        $thresholds = TierThresholds::fromConfig([
            'tier_thresholds' => ['bronze' => 999, 'silver' => '500', 'gold' => 5000],
        ]);

        // Bronze is the entry tier — never configurable.
        $this->assertSame(0, $thresholds['bronze']);
        $this->assertSame(500, $thresholds['silver']);
        $this->assertSame(5000, $thresholds['gold']);
        // Unset tiers keep their defaults.
        $this->assertSame(500000, $thresholds['platinum']);
        $this->assertSame(1000000, $thresholds['diamond']);
    }

    public function test_from_config_enforces_ascending_order(): void
    {
        $thresholds = TierThresholds::fromConfig([
            'tier_thresholds' => ['silver' => 900000, 'gold' => 100, 'platinum' => 10, 'diamond' => 5],
        ]);

        $values = array_values($thresholds);
        $sorted = $values;
        sort($sorted);
        $this->assertSame($sorted, $values, 'thresholds must stay monotonic even with bad config');
    }

    public function test_normalize_accepts_increasing_integers(): void
    {
        $thresholds = TierThresholds::normalize([
            'silver' => 100,
            'gold' => '2000',
            'platinum' => 3000.0,
            'diamond' => 4000,
        ]);

        $this->assertSame(
            ['bronze' => 0, 'silver' => 100, 'gold' => 2000, 'platinum' => 3000, 'diamond' => 4000],
            $thresholds
        );
    }

    public function test_normalize_rejects_non_increasing_values(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TierThresholds::normalize(['silver' => 100, 'gold' => 100, 'platinum' => 300, 'diamond' => 400]);
    }

    public function test_normalize_rejects_non_positive_or_fractional(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TierThresholds::normalize(['silver' => 0, 'gold' => 100, 'platinum' => 300, 'diamond' => 400]);
    }

    public function test_tier_for_maps_lifetime_earned_to_tier(): void
    {
        $thresholds = TierThresholds::defaults();

        $this->assertSame('bronze', TierThresholds::tierFor(0, $thresholds));
        $this->assertSame('bronze', TierThresholds::tierFor(9999, $thresholds));
        $this->assertSame('silver', TierThresholds::tierFor(10000, $thresholds));
        $this->assertSame('gold', TierThresholds::tierFor(100000, $thresholds));
        $this->assertSame('platinum', TierThresholds::tierFor(999999, $thresholds));
        $this->assertSame('diamond', TierThresholds::tierFor(1000000, $thresholds));
    }

    public function test_meta_covers_every_tier(): void
    {
        $meta = TierThresholds::meta();

        foreach (TierThresholds::ORDER as $tier) {
            $this->assertArrayHasKey($tier, $meta);
            $this->assertNotEmpty($meta[$tier]['label']);
            $this->assertNotEmpty($meta[$tier]['color']);
            $this->assertNotEmpty($meta[$tier]['icon']);
        }
    }
}
