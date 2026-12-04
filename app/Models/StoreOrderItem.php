<?php

namespace App\Models;

use Database\Factories\StoreOrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOrderItem extends Model
{
    /** @use HasFactory<StoreOrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'store_order_id',
        'photo_id',
        'store_product_id',
        'quantity',
        'unit_price_cents',
        'whcc_configured_product_id',
        'resolution_warning',
        'crop',
        'frame_color',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
            'crop' => 'array',
        ];
    }

    /**
     * @return BelongsTo<StoreOrder, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(StoreOrder::class, 'store_order_id');
    }

    /**
     * @return BelongsTo<Photo, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class);
    }

    /**
     * @return BelongsTo<StoreProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(StoreProduct::class, 'store_product_id');
    }
}
