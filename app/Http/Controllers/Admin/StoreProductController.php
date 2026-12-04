<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreProduct;
use App\Services\Store\CuratedCatalog;
use App\Services\Store\PriceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreProductController extends Controller
{
    public function index(PriceCalculator $prices): View
    {
        $products = StoreProduct::query()->orderBy('category')->orderBy('wholesale_cost_cents')->get();

        $groups = $products
            ->groupBy(fn (StoreProduct $product) => $product->whcc_attributes['group'] ?? 'other')
            ->sortBy(fn ($items, string $group) => array_search($group, array_keys(CuratedCatalog::GROUP_LABELS), true) ?: 99);

        return view('admin.store.products.index', [
            'groups' => $groups,
            'groupLabels' => CuratedCatalog::GROUP_LABELS,
            'prices' => $prices,
        ]);
    }

    public function update(Request $request, StoreProduct $product): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'markup_multiplier' => ['nullable', 'numeric', 'min:1', 'max:99'],
            'retail_price' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'active' => ['nullable', 'boolean'],
        ]);

        $product->label = $validated['label'];
        $product->markup_multiplier = $validated['markup_multiplier'] ?? null;
        $product->retail_price_cents = ($validated['retail_price'] ?? null) === null
            ? null
            : (int) round(((float) $validated['retail_price']) * 100);
        $product->active = $request->boolean('active');
        $product->save();

        return redirect()
            ->route('admin.store.products.index')
            ->with('status', $product->label.' updated.');
    }
}
