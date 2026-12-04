@extends('layouts.admin-v2')

@section('title', 'Print Store')
@section('eyebrow', 'Content')
@section('heading', 'Print Store')
@section('subheading', 'Products sold from client galleries. Cost comes from WHCC; set a markup or a fixed retail price.')
@section('content')
    @php
        $input = 'w-full rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-sm text-gray-900 placeholder-gray-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100';
        $money = fn (int $cents) => '$'.number_format($cents / 100, 2);
    @endphp
    @if (session('status'))
        <x-ui.alert>{{ session('status') }}</x-ui.alert>
    @endif
    @if ($errors->any())
        <ul class="mb-4 list-disc rounded-xl border border-rose-200 bg-rose-50 px-8 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    @if ($groups->isEmpty())
        <x-ui.card>
            <p class="text-sm text-gray-600 dark:text-gray-300">No products yet. Run <code>php artisan store:sync-catalog</code> to pull the WHCC catalog.</p>
        </x-ui.card>
    @endif

    @foreach ($groups as $group => $products)
        <x-ui.card flush class="mt-6 overflow-x-auto" :title="$groupLabels[$group] ?? ucfirst($group)">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-100 bg-gray-50 dark:border-gray-800 dark:bg-gray-800/60">
                    <tr>
                        @foreach (['Label', 'Cost', 'Markup', 'Retail override', 'Price', 'Margin', 'Active', ''] as $heading)
                            <th class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        @php
                            $retail = $prices->retailCents($product);
                            $margin = $retail > 0 && $product->wholesale_cost_cents > 0 ? round((1 - $product->wholesale_cost_cents / $retail) * 100) : null;
                            $formId = 'product-'.$product->id;
                        @endphp
                        <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                            <td class="px-4 py-3 align-middle">
                                <form id="{{ $formId }}" method="POST" action="{{ route('admin.store.products.update', $product) }}" class="max-w-none!">
                                    @csrf
                                    @method('PUT')
                                </form>
                                <input form="{{ $formId }}" class="{{ $input }} min-w-44" type="text" name="label" value="{{ $product->label }}" required>
                            </td>
                            <td class="px-4 py-3 align-middle text-gray-700 dark:text-gray-300">{{ $money($product->wholesale_cost_cents) }}</td>
                            <td class="px-4 py-3 align-middle">
                                <input form="{{ $formId }}" class="{{ $input }} w-24" type="number" step="0.05" min="1" name="markup_multiplier"
                                       value="{{ $product->markup_multiplier }}" placeholder="{{ $prices->markupFor($product) }}x">
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <input form="{{ $formId }}" class="{{ $input }} w-28" type="number" step="0.01" min="0" name="retail_price"
                                       value="{{ $product->retail_price_cents !== null ? number_format($product->retail_price_cents / 100, 2, '.', '') : '' }}" placeholder="auto">
                            </td>
                            <td class="px-4 py-3 align-middle font-medium text-gray-900 dark:text-white">{{ $money($retail) }}</td>
                            <td class="px-4 py-3 align-middle text-gray-700 dark:text-gray-300">{{ $margin !== null ? $margin.'%' : '-' }}</td>
                            <td class="px-4 py-3 align-middle">
                                <input form="{{ $formId }}" type="checkbox" name="active" value="1" class="rounded border-gray-300 text-brand-500 focus:ring-brand-500" @checked($product->active)>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <x-ui.button form="{{ $formId }}" type="submit" variant="secondary">Save</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    @endforeach
@endsection
