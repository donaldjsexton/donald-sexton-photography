<?php

namespace Tests\Feature\Admin;

use App\Models\Gallery;
use App\Models\StoreProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreProductAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_requires_authentication(): void
    {
        $this->get(route('admin.store.products.index'))->assertRedirect('/admin/login');
    }

    public function test_index_shows_cost_price_and_margin(): void
    {
        StoreProduct::factory()->create([
            'label' => '5x7 Lustre Print',
            'wholesale_cost_cents' => 200,
            'whcc_attributes' => ['size' => '5x7', 'group' => 'small_prints'],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.store.products.index'))
            ->assertOk()
            ->assertSee('Small prints')
            ->assertSee('5x7 Lustre Print')
            ->assertSee('$2.00')
            ->assertSee('$10.00')
            ->assertSee('80%');
    }

    public function test_admin_can_update_label_markup_override_and_active(): void
    {
        $product = StoreProduct::factory()->create(['wholesale_cost_cents' => 200]);

        $this->actingAs(User::factory()->create())->put(route('admin.store.products.update', $product), [
            'label' => 'Lab Print',
            'markup_multiplier' => '6',
            'retail_price' => '12.50',
        ])->assertRedirect(route('admin.store.products.index'));

        $product->refresh();
        $this->assertSame('Lab Print', $product->label);
        $this->assertSame('6.00', $product->markup_multiplier);
        $this->assertSame(1250, $product->retail_price_cents);
        $this->assertFalse($product->active);
    }

    public function test_blank_override_clears_it(): void
    {
        $product = StoreProduct::factory()->create(['retail_price_cents' => 1250, 'markup_multiplier' => 4]);

        $this->actingAs(User::factory()->create())->put(route('admin.store.products.update', $product), [
            'label' => 'X', 'markup_multiplier' => '', 'retail_price' => '', 'active' => '1',
        ])->assertRedirect();

        $product->refresh();
        $this->assertNull($product->retail_price_cents);
        $this->assertNull($product->markup_multiplier);
        $this->assertTrue($product->active);
    }

    public function test_gallery_store_toggle_defaults_off_and_can_be_enabled(): void
    {
        $gallery = Gallery::factory()->create();
        $this->assertFalse($gallery->fresh()->store_enabled);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.galleries.update', $gallery), ['title' => 'T', 'visibility' => 'private', 'store_enabled' => '1'])
            ->assertRedirect();
        $this->assertTrue($gallery->fresh()->store_enabled);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.galleries.edit', $gallery))
            ->assertOk()
            ->assertSee('name="store_enabled"', escape: false);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.galleries.update', $gallery), ['title' => 'T', 'visibility' => 'private'])
            ->assertRedirect();
        $this->assertFalse($gallery->fresh()->store_enabled);
    }
}
