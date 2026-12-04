<?php

namespace App\Services\Store;

use App\Models\StoreProduct;

class PriceCalculator
{
    public const DEFAULT_MARKUPS = [
        StoreProduct::CATEGORY_SMALL_PRINT => 5.0,
        StoreProduct::CATEGORY_WALL_ART => 3.5,
        StoreProduct::CATEGORY_ALBUM => 4.0,
    ];

    /** Below this retail price (cents) we round to whole dollars; above, to a 5 or 9 ending. */
    private const CLEAN_ENDING_THRESHOLD_CENTS = 3000;

    public function markupFor(StoreProduct $product): float
    {
        if ($product->markup_multiplier !== null) {
            return (float) $product->markup_multiplier;
        }

        return self::DEFAULT_MARKUPS[$product->category] ?? 4.0;
    }

    /**
     * Retail price in cents. An explicit retail override always wins.
     */
    public function retailCents(StoreProduct $product): int
    {
        if ($product->retail_price_cents !== null) {
            return $product->retail_price_cents;
        }

        return $this->round((int) round($product->wholesale_cost_cents * $this->markupFor($product)));
    }

    /**
     * Small prices: nearest whole dollar (min $1). Larger: nearest whole dollar
     * ending in 5 or 9 (ties go up).
     */
    public function round(int $rawCents): int
    {
        $dollars = $rawCents / 100;

        if ($rawCents < self::CLEAN_ENDING_THRESHOLD_CENTS) {
            return max(1, (int) round($dollars)) * 100;
        }

        $best = null;
        $base = (int) floor($dollars / 10) * 10;
        foreach ([$base - 1, $base + 5, $base + 9, $base + 15] as $candidate) {
            if ($best === null || abs($candidate - $dollars) < abs($best - $dollars)
                || (abs($candidate - $dollars) === abs($best - $dollars) && $candidate > $best)) {
                $best = $candidate;
            }
        }

        return $best * 100;
    }
}
