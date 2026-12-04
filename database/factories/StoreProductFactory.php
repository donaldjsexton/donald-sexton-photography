<?php

namespace Database\Factories;

use App\Models\StoreProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreProduct>
 */
class StoreProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'whcc_product_id' => 'photo-print',
            'whcc_attributes' => ['size' => '5x7', 'printing_material' => 'paper', 'surface' => 'lustre'],
            'label' => '5x7 Lustre Print',
            'category' => StoreProduct::CATEGORY_SMALL_PRINT,
            'wholesale_cost_cents' => 199,
            'active' => true,
        ];
    }
}
