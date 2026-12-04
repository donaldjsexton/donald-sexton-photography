<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use Database\Factories\StoreOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StoreOrder extends Model
{
    use BelongsToSite;

    /** @use HasFactory<StoreOrderFactory> */
    use HasFactory;

    public const STATUS_CART = 'cart';

    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_SHIPPED = 'shipped';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    public const STATUSES = [
        self::STATUS_CART,
        self::STATUS_PAID,
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_SUBMITTED,
        self::STATUS_SHIPPED,
        self::STATUS_CANCELLED,
        self::STATUS_FAILED,
    ];

    protected $fillable = [
        'site_id',
        'uuid',
        'gallery_id',
        'buyer_name',
        'buyer_email',
        'shipping_address',
        'status',
        'subtotal_cents',
        'shipping_cents',
        'tax_cents',
        'total_cents',
        'square_payment_id',
        'whcc_confirmation_id',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'subtotal_cents' => 'integer',
            'shipping_cents' => 'integer',
            'tax_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $order->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * @return BelongsTo<Gallery, $this>
     */
    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    /**
     * @return HasMany<StoreOrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(StoreOrderItem::class);
    }
}
