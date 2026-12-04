<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Database\Factories\StoreProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreProduct extends Model
{
    use BelongsToSite;

    /** @use HasFactory<StoreProductFactory> */
    use HasFactory;

    public const CATEGORY_SMALL_PRINT = 'small_print';

    public const CATEGORY_WALL_ART = 'wall_art';

    public const CATEGORY_ALBUM = 'album';

    protected $fillable = [
        'site_id',
        'whcc_product_id',
        'whcc_attributes',
        'label',
        'category',
        'wholesale_cost_cents',
        'markup_multiplier',
        'retail_price_cents',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'whcc_attributes' => 'array',
            'wholesale_cost_cents' => 'integer',
            'markup_multiplier' => 'decimal:2',
            'retail_price_cents' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * Print size in inches parsed from the "size" attribute (e.g. "5x7"), or null.
     *
     * @return array{0: float, 1: float}|null
     */
    public function sizeInches(): ?array
    {
        $size = $this->whcc_attributes['size'] ?? null;

        if (is_string($size) && preg_match('/^(\d+(?:\.\d+)?)\s*x\s*(\d+(?:\.\d+)?)/i', $size, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }

        return null;
    }
}
