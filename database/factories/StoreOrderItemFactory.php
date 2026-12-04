<?php

namespace Database\Factories;

use App\Models\Photo;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\StoreProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreOrderItem>
 */
class StoreOrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_order_id' => StoreOrder::factory(),
            'photo_id' => Photo::factory(),
            'store_product_id' => StoreProduct::factory(),
            'quantity' => 1,
            'unit_price_cents' => 995,
        ];
    }
}
