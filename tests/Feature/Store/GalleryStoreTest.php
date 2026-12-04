<?php

namespace Tests\Feature\Store;

use App\Models\Album;
use App\Models\Gallery;
use App\Models\Photo;
use App\Models\ShareToken;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
    }

    public function test_store_off_hides_all_store_ui_and_endpoints(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(false);

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertDontSee('Buy prints')
            ->assertDontSee('id="cartOpen"', escape: false);

        $this->getJson(route('galleries.share.store.cart', $token->token))->assertNotFound();
        $this->getJson(route('galleries.share.store.products', [$token->token, $photo->uuid]))->assertNotFound();
    }

    public function test_store_on_renders_buy_buttons_and_cart_drawer(): void
    {
        ['token' => $token] = $this->makeShared(true);

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertSee('Buy prints')
            ->assertSee('id="cartOpen"', escape: false)
            ->assertSee('Checkout coming soon')
            ->assertSee('class="gallery-tile__buy"', escape: false);
    }

    public function test_hero_shows_title_and_date(): void
    {
        ['token' => $token, 'gallery' => $gallery] = $this->makeShared(false);

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertSee('class="gallery-hero', escape: false)
            ->assertSee($gallery->title)
            ->assertSee($gallery->created_at->format('F j, Y'));
    }

    public function test_product_picker_lists_active_products_with_resolution_warnings(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true, ['width' => 1200, 'height' => 800]);
        StoreProduct::factory()->create(['label' => '4x6 Print', 'whcc_attributes' => ['size' => '4x6', 'group' => 'small_prints'], 'wholesale_cost_cents' => 125]);
        StoreProduct::factory()->create(['label' => '24x36 Canvas', 'category' => StoreProduct::CATEGORY_WALL_ART, 'whcc_attributes' => ['size' => '24x36', 'group' => 'canvas'], 'wholesale_cost_cents' => 24200]);
        StoreProduct::factory()->create(['label' => 'Hidden', 'active' => false]);
        StoreProduct::factory()->create(['label' => 'Albums', 'category' => StoreProduct::CATEGORY_ALBUM]);

        $rows = collect($this->getJson(route('galleries.share.store.products', [$token->token, $photo->uuid]))
            ->assertOk()->json('products'))->keyBy('label');

        $this->assertSame(['24x36 Canvas', '4x6 Print'], $rows->keys()->sort()->values()->all());
        $this->assertSame('good', $rows['4x6 Print']['status']);
        $this->assertNull($rows['4x6 Print']['warning']);
        $this->assertSame('low', $rows['24x36 Canvas']['status']);
        $this->assertStringContainsString('soft', $rows['24x36 Canvas']['warning']);
        $this->assertSame(600, $rows['4x6 Print']['price_cents']);
    }

    public function test_cart_add_update_remove_and_summary(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true, ['width' => 1200, 'height' => 800]);
        $print = StoreProduct::factory()->create(['label' => '5x7 Print', 'wholesale_cost_cents' => 200]);
        $canvas = StoreProduct::factory()->create(['label' => '24x36 Canvas', 'category' => StoreProduct::CATEGORY_WALL_ART, 'whcc_attributes' => ['size' => '24x36'], 'wholesale_cost_cents' => 24200]);

        $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => $photo->uuid, 'product' => $print->id, 'quantity' => 2])
            ->assertOk()->assertJsonPath('count', 2)->assertJsonPath('subtotal_cents', 2000);

        $cart = $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => $photo->uuid, 'product' => $canvas->id])
            ->assertOk()->assertJsonPath('count', 3)->json();
        $this->assertSame(2000 + 84900, $cart['subtotal_cents']);
        $canvasLine = collect($cart['items'])->firstWhere('label', '24x36 Canvas');
        $this->assertNotNull($canvasLine['warning']);

        $printLine = collect($cart['items'])->firstWhere('label', '5x7 Print');
        $this->patchJson(route('galleries.share.store.cart.update', [$token->token, $printLine['id']]), ['quantity' => 3])
            ->assertOk()->assertJsonPath('subtotal_cents', 3000 + 84900);

        $this->deleteJson(route('galleries.share.store.cart.remove', [$token->token, $canvasLine['id']]))
            ->assertOk()->assertJsonPath('count', 3)->assertJsonPath('subtotal_cents', 3000);

        $this->getJson(route('galleries.share.store.cart', $token->token))->assertOk()->assertJsonPath('count', 3);
        $this->assertSame(1, StoreOrder::query()->where('status', StoreOrder::STATUS_CART)->count());
        $this->assertSame(3000, StoreOrder::query()->first()->subtotal_cents);
    }

    public function test_products_expose_dimensions_and_cart_stores_crop_and_frame_color(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true, ['width' => 6000, 'height' => 4000]);
        $framed = StoreProduct::factory()->create(['label' => '16x20 Framed', 'whcc_attributes' => ['size' => '16x20', 'group' => 'framed'], 'wholesale_cost_cents' => 5000]);

        $json = $this->getJson(route('galleries.share.store.products', [$token->token, $photo->uuid]))->assertOk()->json();
        $this->assertSame(['width' => 6000, 'height' => 4000], $json['photo']);
        $this->assertSame(16, (int) $json['products'][0]['width_in']);
        $this->assertSame(20, (int) $json['products'][0]['height_in']);

        $crop = ['x' => 0.4, 'y' => 0.5, 'zoom' => 1.5];
        $url = route('galleries.share.store.cart.add', $token->token);
        $cart = $this->postJson($url, ['photo' => $photo->uuid, 'product' => $framed->id, 'crop' => $crop, 'frame_color' => 'walnut'])
            ->assertOk()->json();
        $this->assertEquals($crop, $cart['items'][0]['crop']);
        $this->assertSame('walnut', $cart['items'][0]['frame_color']);

        // Same crop merges; a different crop is its own line.
        $this->postJson($url, ['photo' => $photo->uuid, 'product' => $framed->id, 'crop' => $crop, 'frame_color' => 'walnut'])->assertJsonPath('count', 2);
        $this->postJson($url, ['photo' => $photo->uuid, 'product' => $framed->id, 'crop' => ['x' => 0.5, 'y' => 0.5, 'zoom' => 1], 'frame_color' => 'black'])
            ->assertJsonCount(2, 'items');
    }

    public function test_cart_rejects_invalid_crop_and_frame_color(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true);
        $product = StoreProduct::factory()->create();
        $url = route('galleries.share.store.cart.add', $token->token);

        $this->postJson($url, ['photo' => $photo->uuid, 'product' => $product->id, 'crop' => ['x' => 2, 'y' => 0.5, 'zoom' => 1]])->assertUnprocessable();
        $this->postJson($url, ['photo' => $photo->uuid, 'product' => $product->id, 'crop' => ['x' => 0.5, 'y' => 0.5, 'zoom' => 99]])->assertUnprocessable();
        $this->postJson($url, ['photo' => $photo->uuid, 'product' => $product->id, 'frame_color' => 'neon'])->assertUnprocessable();
    }

    public function test_cart_add_without_crop_still_works(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true);
        $product = StoreProduct::factory()->create();

        $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => $photo->uuid, 'product' => $product->id])
            ->assertOk()->assertJsonPath('items.0.crop', null);
    }

    public function test_cart_rejects_photos_and_products_outside_the_gallery_or_inactive(): void
    {
        ['token' => $token] = $this->makeShared(true);
        $foreign = Photo::factory()->create();
        $inactive = StoreProduct::factory()->create(['active' => false]);
        $active = StoreProduct::factory()->create();

        $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => $foreign->uuid, 'product' => $active->id])->assertNotFound();
        $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => 'nope', 'product' => $inactive->id])->assertNotFound();
    }

    public function test_carts_are_per_session(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true);
        $product = StoreProduct::factory()->create();

        $this->postJson(route('galleries.share.store.cart.add', $token->token), ['photo' => $photo->uuid, 'product' => $product->id])->assertOk();
        $line = $this->getJson(route('galleries.share.store.cart', $token->token))->json('items.0.id');

        $this->flushSession();
        $this->getJson(route('galleries.share.store.cart', $token->token))->assertJsonPath('count', 0);
        $this->deleteJson(route('galleries.share.store.cart.remove', [$token->token, $line]))->assertNotFound();
    }

    public function test_password_protected_share_requires_unlock_for_store_endpoints(): void
    {
        ['token' => $token, 'photo' => $photo] = $this->makeShared(true, [], 'secret');

        $this->getJson(route('galleries.share.store.products', [$token->token, $photo->uuid]))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $photoAttributes
     * @return array{token: ShareToken, gallery: Gallery, photo: Photo}
     */
    private function makeShared(bool $storeEnabled, array $photoAttributes = [], ?string $password = null): array
    {
        $gallery = Gallery::factory()->create(['store_enabled' => $storeEnabled]);
        $album = Album::factory()->for($gallery)->create();
        $photo = Photo::factory()->create($photoAttributes);
        Storage::disk('s3')->put($photo->path, 'bytes');
        $album->photos()->attach($photo, ['sort_order' => 1, 'added_at' => now()]);

        $token = ShareToken::factory()
            ->when($password !== null, fn ($factory) => $factory->passwordProtected($password))
            ->create(['shareable_type' => Gallery::class, 'shareable_id' => $gallery->id]);

        return ['token' => $token, 'gallery' => $gallery, 'photo' => $photo];
    }
}
