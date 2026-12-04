<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Gallery;
use App\Models\Photo;
use App\Models\ShareToken;
use App\Models\StoreOrder;
use App\Models\StoreOrderItem;
use App\Models\StoreProduct;
use App\Services\Store\CuratedCatalog;
use App\Services\Store\GalleryCart;
use App\Services\Store\PriceCalculator;
use App\Services\Store\ResolutionChecker;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON endpoints behind the share page's print store: product picker per photo
 * and the session cart. Every call re-checks the share token, its password
 * gate, and that the gallery has the store switched on.
 */
class GalleryStoreController extends Controller
{
    private const SESSION_KEY = 'gallery_shares_unlocked';

    public function __construct(
        private readonly GalleryCart $cart,
        private readonly PriceCalculator $prices,
        private readonly ResolutionChecker $resolution,
    ) {}

    public function cart(Request $request, string $token): JsonResponse
    {
        [$shareToken, $gallery] = $this->resolve($request, $token);

        return $this->cartResponse($request, $shareToken, $gallery);
    }

    public function products(Request $request, string $token, string $photo): JsonResponse
    {
        [, $gallery] = $this->resolve($request, $token);
        $model = $this->photoWithin($gallery, $photo);

        $products = StoreProduct::query()
            ->where('active', true)
            ->where('category', '!=', StoreProduct::CATEGORY_ALBUM)
            ->orderBy('wholesale_cost_cents')
            ->get()
            ->map(function (StoreProduct $product) use ($model): array {
                $check = $this->resolution->checkForProduct($model->width, $model->height, $product);

                $size = $product->sizeInches();

                return [
                    'id' => $product->id,
                    'width_in' => $size[0] ?? null,
                    'height_in' => $size[1] ?? null,
                    'label' => $product->label,
                    'category' => $product->category,
                    'group' => $product->whcc_attributes['group'] ?? 'other',
                    'group_label' => CuratedCatalog::GROUP_LABELS[$product->whcc_attributes['group'] ?? ''] ?? 'Other',
                    'price_cents' => $this->prices->retailCents($product),
                    'status' => $check['status'],
                    'warning' => $check['warning'],
                ];
            })
            ->sortBy(fn (array $row) => [array_search($row['group'], array_keys(CuratedCatalog::GROUP_LABELS), true), $row['price_cents']])
            ->values();

        return response()->json([
            'photo' => ['width' => $model->width, 'height' => $model->height],
            'products' => $products,
        ]);
    }

    public function addItem(Request $request, string $token): JsonResponse
    {
        [$shareToken, $gallery] = $this->resolve($request, $token);

        $data = $request->validate([
            'photo' => ['required', 'string'],
            'product' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.GalleryCart::MAX_QUANTITY],
            'crop' => ['nullable', 'array:x,y,zoom'],
            'crop.x' => ['required_with:crop', 'numeric', 'between:0,1'],
            'crop.y' => ['required_with:crop', 'numeric', 'between:0,1'],
            'crop.zoom' => ['required_with:crop', 'numeric', 'between:1,10'],
            'frame_color' => ['nullable', 'string', 'in:black,white,walnut'],
        ]);

        $photo = $this->photoWithin($gallery, $data['photo']);
        $product = StoreProduct::query()
            ->where('active', true)
            ->where('category', '!=', StoreProduct::CATEGORY_ALBUM)
            ->findOrFail($data['product']);

        $order = $this->cart->findOrCreate($request->session(), $gallery);
        $crop = isset($data['crop'])
            ? ['x' => round((float) $data['crop']['x'], 4), 'y' => round((float) $data['crop']['y'], 4), 'zoom' => round((float) $data['crop']['zoom'], 3)]
            : null;
        $this->cart->add($order, $photo, $product, (int) ($data['quantity'] ?? 1), $crop, $data['frame_color'] ?? null);

        return $this->cartResponse($request, $shareToken, $gallery);
    }

    public function updateItem(Request $request, string $token, int $item): JsonResponse
    {
        [$shareToken, $gallery] = $this->resolve($request, $token);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.GalleryCart::MAX_QUANTITY]]);

        $order = $this->cart->find($request->session(), $gallery);
        abort_if($order === null, 404);
        $line = $this->lineWithin($order->items(), $item);

        $this->cart->setQuantity($order, $line, $data['quantity']);

        return $this->cartResponse($request, $shareToken, $gallery);
    }

    public function removeItem(Request $request, string $token, int $item): JsonResponse
    {
        [$shareToken, $gallery] = $this->resolve($request, $token);

        $order = $this->cart->find($request->session(), $gallery);
        abort_if($order === null, 404);

        $this->cart->remove($order, $this->lineWithin($order->items(), $item));

        return $this->cartResponse($request, $shareToken, $gallery);
    }

    private function cartResponse(Request $request, ShareToken $shareToken, Gallery $gallery): JsonResponse
    {
        $summary = $this->cart->summary(
            $this->cart->find($request->session(), $gallery),
            fn (Photo $photo) => route('galleries.share.photo', ['token' => $shareToken->token, 'photo' => $photo->uuid]),
        );

        return response()->json($summary);
    }

    /**
     * @param  HasMany<StoreOrderItem, StoreOrder>  $items
     */
    private function lineWithin($items, int $id): StoreOrderItem
    {
        return $items->whereKey($id)->firstOrFail();
    }

    private function photoWithin(Gallery $gallery, string $uuid): Photo
    {
        $photo = $gallery->findPhotoByUuid($uuid);
        abort_if($photo === null, 404);

        return $photo;
    }

    /**
     * @return array{0: ShareToken, 1: Gallery}
     */
    private function resolve(Request $request, string $token): array
    {
        $shareToken = ShareToken::query()->with('shareable')->where('token', $token)->first();
        abort_if($shareToken === null || $shareToken->isExpired() || $shareToken->shareable === null, 404);

        if ($shareToken->isPasswordProtected()) {
            abort_unless(in_array($shareToken->token, (array) $request->session()->get(self::SESSION_KEY, []), true), 403);
        }

        $shareable = $shareToken->shareable;
        $gallery = match (true) {
            $shareable instanceof Gallery => $shareable,
            $shareable instanceof Album => $shareable->gallery,
            default => null,
        };

        abort_if($gallery === null || ! $gallery->store_enabled, 404);

        return [$shareToken, $gallery];
    }
}
