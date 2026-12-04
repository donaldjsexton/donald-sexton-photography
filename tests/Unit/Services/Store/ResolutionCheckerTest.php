<?php

namespace Tests\Unit\Services\Store;

use App\Models\StoreProduct;
use App\Services\Store\ResolutionChecker;
use Tests\TestCase;

class ResolutionCheckerTest extends TestCase
{
    public function test_good_at_200_dpi_or_more(): void
    {
        $r = (new ResolutionChecker)->check(6000, 4000, 16, 24);

        $this->assertSame('good', $r['status']);
        $this->assertSame(250, $r['ppi']);
        $this->assertNull($r['warning']);
    }

    public function test_acceptable_between_150_and_200(): void
    {
        $r = (new ResolutionChecker)->check(6000, 4000, 24, 36);

        $this->assertSame('acceptable', $r['status']);
        $this->assertSame(166, $r['ppi']);
    }

    public function test_low_below_150_warns(): void
    {
        $r = (new ResolutionChecker)->check(6000, 4000, 40, 60);

        $this->assertSame('low', $r['status']);
        $this->assertSame(100, $r['ppi']);
        $this->assertNotNull($r['warning']);
    }

    public function test_orientation_is_ignored(): void
    {
        $landscape = (new ResolutionChecker)->check(6000, 4000, 8, 12);
        $portrait = (new ResolutionChecker)->check(4000, 6000, 12, 8);

        $this->assertSame($landscape, $portrait);
    }

    public function test_aspect_mismatch_uses_limiting_side(): void
    {
        // 3:2 photo on a 1:1 print: the short side limits (4000px / 20in = 200).
        $this->assertSame(200, (new ResolutionChecker)->check(6000, 4000, 20, 20)['ppi']);
    }

    public function test_unknown_when_dimensions_missing(): void
    {
        $this->assertSame('unknown', (new ResolutionChecker)->check(null, null, 5, 7)['status']);
    }

    public function test_check_for_product_parses_size_attribute(): void
    {
        $product = new StoreProduct(['whcc_attributes' => ['size' => '40x60']]);

        $this->assertSame('low', (new ResolutionChecker)->checkForProduct(6000, 4000, $product)['status']);
        $this->assertSame('unknown', (new ResolutionChecker)->checkForProduct(6000, 4000, new StoreProduct)['status']);
    }
}
