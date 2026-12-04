<?php

namespace Tests\Feature\Store;

use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StoreSyncCatalogCommandTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'https://whcc.test/api';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.whcc.key' => 'test-key', 'services.whcc.base_url' => self::HOST, 'services.whcc.version' => '2026-10']);
    }

    private string $price = '1.99';

    private function fakeWhcc(string $price = '1.99'): void
    {
        $this->price = $price;
        Http::fake([
            self::HOST.'/v1/catalog/products*' => Http::response(['products' => [
                ['ref' => 'photo-print'], ['ref' => 'portrait-canvas'], ['ref' => 'metal-print'],
                ['ref' => 'acrylic-print'], ['ref' => 'framed-print'], ['ref' => 'album'],
            ]]),
            self::HOST.'/v1/commerce/configured-products' => fn () => Http::response(
                ['items' => [['configuredProductId' => 'CF_1', 'unitPrice' => ['value' => $this->price, 'code' => 'USD']]]], 202),
        ]);
    }

    public function test_it_seeds_curated_products_with_cost_and_default_markup(): void
    {
        $this->fakeWhcc('2.00');

        $this->artisan('store:sync-catalog')->assertSuccessful();

        $product = StoreProduct::query()->where('whcc_attributes->sku', 'print-5x7')->firstOrFail();
        $this->assertSame(200, $product->wholesale_cost_cents);
        $this->assertSame(StoreProduct::CATEGORY_SMALL_PRINT, $product->category);
        $this->assertNull($product->markup_multiplier);
        $this->assertSame('5x7', $product->whcc_attributes['size']);

        $groups = StoreProduct::query()->get()->pluck('whcc_attributes.group')->unique()->values()->all();
        foreach (['small_prints', 'large_prints', 'canvas', 'metal', 'acrylic', 'framed', 'albums'] as $group) {
            $this->assertContains($group, $groups);
        }

        $album = StoreProduct::query()->where('category', StoreProduct::CATEGORY_ALBUM)->firstOrFail();
        $this->assertFalse($album->active);
    }

    public function test_rerunning_refreshes_cost_but_keeps_admin_edits(): void
    {
        $this->fakeWhcc('2.00');
        $this->artisan('store:sync-catalog')->assertSuccessful();
        $count = StoreProduct::query()->count();

        StoreProduct::query()->where('whcc_attributes->sku', 'print-5x7')->update([
            'label' => 'Custom', 'markup_multiplier' => 6, 'active' => false,
        ]);

        $this->price = '2.50';
        $this->artisan('store:sync-catalog')->assertSuccessful();

        $this->assertSame($count, StoreProduct::query()->count());
        $product = StoreProduct::query()->where('whcc_attributes->sku', 'print-5x7')->firstOrFail();
        $this->assertSame(250, $product->wholesale_cost_cents);
        $this->assertSame('Custom', $product->label);
        $this->assertFalse($product->active);
        $this->assertSame('6.00', $product->markup_multiplier);
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->fakeWhcc();

        $this->artisan('store:sync-catalog --dry-run')->assertSuccessful();

        $this->assertSame(0, StoreProduct::query()->count());
    }

    public function test_it_fails_without_an_api_key(): void
    {
        config(['services.whcc.key' => null]);
        Http::fake();

        $this->artisan('store:sync-catalog')->assertFailed();

        Http::assertNothingSent();
    }
}
