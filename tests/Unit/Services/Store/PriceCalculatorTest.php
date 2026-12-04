<?php

namespace Tests\Unit\Services\Store;

use App\Models\StoreProduct;
use App\Services\Store\PriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PriceCalculatorTest extends TestCase
{
    public function test_small_print_default_markup_is_five_times_rounded_to_dollar(): void
    {
        $product = new StoreProduct(['category' => 'small_print', 'wholesale_cost_cents' => 199]);

        $this->assertSame(1000, (new PriceCalculator)->retailCents($product));
    }

    public function test_wall_art_and_album_defaults(): void
    {
        $calc = new PriceCalculator;

        $this->assertSame(3.5, $calc->markupFor(new StoreProduct(['category' => 'wall_art'])));
        $this->assertSame(4.0, $calc->markupFor(new StoreProduct(['category' => 'album'])));
        // 116.80 * 3.5 = 408.80 -> nearest of 405/409 is 409
        $this->assertSame(40900, $calc->retailCents(new StoreProduct(['category' => 'wall_art', 'wholesale_cost_cents' => 11680])));
    }

    public function test_product_markup_overrides_category_default(): void
    {
        $product = new StoreProduct(['category' => 'small_print', 'wholesale_cost_cents' => 200, 'markup_multiplier' => '6.00']);

        $this->assertSame(1200, (new PriceCalculator)->retailCents($product));
    }

    public function test_retail_override_wins(): void
    {
        $product = new StoreProduct(['category' => 'wall_art', 'wholesale_cost_cents' => 10000, 'retail_price_cents' => 12345]);

        $this->assertSame(12345, (new PriceCalculator)->retailCents($product));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function roundingCases(): array
    {
        return [
            'tiny floors at one dollar' => [20, 100],
            'small rounds to dollar' => [1249, 1200],
            'just under threshold' => [2950, 3000],
            '31 -> 29 or 35, nearest 29' => [3100, 2900],
            '33 -> 35' => [3300, 3500],
            '42 tie goes up' => [4200, 4500],
            '43 -> 45' => [4300, 4500],
            '408.80 -> 409' => [40880, 40900],
            '411 -> 409' => [41100, 40900],
            '414 -> 415' => [41400, 41500],
        ];
    }

    #[DataProvider('roundingCases')]
    public function test_rounding(int $raw, int $expected): void
    {
        $this->assertSame($expected, (new PriceCalculator)->round($raw));
    }
}
