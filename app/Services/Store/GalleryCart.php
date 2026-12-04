<?php

namespace App\Services\Store;

use App\Models\Gallery;
use App\Models\Photo;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\StoreProduct;
use Illuminate\Contracts\Session\Session;

/**
 * Server-side cart for a gallery's print store. The cart is a store_orders row
 * in the "cart" status, bound to the visitor's session.
 */
class GalleryCart
{
    public const MAX_QUANTITY = 25;

    public function __construct(
        private readonly PriceCalculator $prices,
        private readonly ResolutionChecker $resolution,
    ) {}

    public function find(Session $session, Gallery $gallery): ?StoreOrder
    {
        $uuid = $session->get($this->sessionKey($gallery));

        if (! is_string($uuid)) {
            return null;
        }

        return StoreOrder::query()
            ->where('uuid', $uuid)
            ->where('gallery_id', $gallery->id)
            ->where('status', StoreOrder::STATUS_CART)
            ->first();
    }

    public function findOrCreate(Session $session, Gallery $gallery): StoreOrder
    {
        $order = $this->find($session, $gallery)
            ?? StoreOrder::query()->create(['gallery_id' => $gallery->id, 'status' => StoreOrder::STATUS_CART]);

        $session->put($this->sessionKey($gallery), $order->uuid);

        return $order;
    }

    /**
     * @param  array{x: float, y: float, zoom: float}|null  $crop
     */
    public function add(StoreOrder $order, Photo $photo, StoreProduct $product, int $quantity, ?array $crop = null, ?string $frameColor = null): StoreOrderItem
    {
        $quantity = max(1, min(self::MAX_QUANTITY, $quantity));
        $check = $this->resolution->checkForProduct($photo->width, $photo->height, $product);

        $item = $order->items()->where('photo_id', $photo->id)->where('store_product_id', $product->id)
            ->get()
            ->first(fn (StoreOrderItem $line) => $line->crop == $crop && $line->frame_color === $frameColor);

        if ($item !== null) {
            $item->quantity = min(self::MAX_QUANTITY, $item->quantity + $quantity);
            $item->unit_price_cents = $this->prices->retailCents($product);
            $item->save();
        } else {
            $item = $order->items()->create([
                'photo_id' => $photo->id,
                'store_product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price_cents' => $this->prices->retailCents($product),
                'crop' => $crop,
                'frame_color' => $frameColor,
                'resolution_warning' => in_array($check['status'], [ResolutionChecker::STATUS_LOW, ResolutionChecker::STATUS_ACCEPTABLE], true) ? $check['status'] : null,
            ]);
        }

        $this->recalculate($order);

        return $item;
    }

    public function setQuantity(StoreOrder $order, StoreOrderItem $item, int $quantity): void
    {
        $item->update(['quantity' => max(1, min(self::MAX_QUANTITY, $quantity))]);
        $this->recalculate($order);
    }

    public function remove(StoreOrder $order, StoreOrderItem $item): void
    {
        $item->delete();
        $this->recalculate($order);
    }

    public function recalculate(StoreOrder $order): void
    {
        $order->subtotal_cents = (int) $order->items()->get()->sum(fn (StoreOrderItem $i) => $i->quantity * $i->unit_price_cents);
        $order->total_cents = $order->subtotal_cents + $order->shipping_cents + $order->tax_cents;
        $order->save();
    }

    /**
     * @param  callable(Photo): string  $thumbUrl
     * @return array{items: list<array<string, mixed>>, count: int, subtotal_cents: int, shipping_note: string}
     */
    public function summary(?StoreOrder $order, callable $thumbUrl): array
    {
        $items = $order?->items()->with(['photo', 'product'])->orderBy('id')->get() ?? collect();

        $lines = $items->map(function (StoreOrderItem $item) use ($thumbUrl): array {
            $check = $this->resolution->checkForProduct($item->photo->width, $item->photo->height, $item->product);

            return [
                'id' => $item->id,
                'photo' => $item->photo->uuid,
                'thumb' => $thumbUrl($item->photo),
                'label' => $item->product->label,
                'quantity' => $item->quantity,
                'unit_cents' => $item->unit_price_cents,
                'line_cents' => $item->quantity * $item->unit_price_cents,
                'warning' => $check['warning'],
                'crop' => $item->crop,
                'frame_color' => $item->frame_color,
            ];
        })->values()->all();

        return [
            'items' => $lines,
            'count' => (int) $items->sum('quantity'),
            'subtotal_cents' => (int) $items->sum(fn (StoreOrderItem $i) => $i->quantity * $i->unit_price_cents),
            'shipping_note' => 'Shipping and tax are calculated at checkout.',
        ];
    }

    private function sessionKey(Gallery $gallery): string
    {
        return 'store_cart.'.$gallery->id;
    }
}
