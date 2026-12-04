<?php

namespace Tests\Feature\Store;

use App\Models\Photo;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\StoreProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_with_items_round_trips(): void
    {
        $order = StoreOrder::factory()->create(['shipping_address' => ['city' => 'Tampa']]);
        $item = StoreOrderItem::factory()->for($order, 'order')->create(['resolution_warning' => 'low']);

        $this->assertSame('cart', $order->fresh()->status);
        $this->assertNotEmpty($order->uuid);
        $this->assertSame('Tampa', $order->fresh()->shipping_address['city']);
        $this->assertTrue($order->items->first()->is($item));
        $this->assertInstanceOf(Photo::class, $item->photo);
        $this->assertInstanceOf(StoreProduct::class, $item->product);
    }

    public function test_product_size_parsing(): void
    {
        $product = StoreProduct::factory()->create(['whcc_attributes' => ['size' => '11x14']]);

        $this->assertSame([11.0, 14.0], $product->fresh()->sizeInches());
    }
}
