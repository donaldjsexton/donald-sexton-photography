<?php

namespace App\Console\Commands;

use App\Models\StoreProduct;
use App\Services\Store\CuratedCatalog;
use App\Services\Store\PriceCalculator;
use App\Services\Whcc\WhccClient;
use App\Services\Whcc\WhccException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('store:sync-catalog
    {--image=https://www.w3.org/People/mimasa/test/imgformat/img/w3c_home.jpg : Public image URL used to build each product so WHCC returns its price}
    {--dry-run : Show the prices without writing}
')]
#[Description('Seed store_products from the curated WHCC catalog with wholesale cost and default markup.')]
class StoreSyncCatalogCommand extends Command
{
    public function handle(WhccClient $whcc, PriceCalculator $prices): int
    {
        if (! $whcc->isConfigured()) {
            $this->error('WHCC_API_KEY is not configured.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $image = (string) $this->option('image');

        try {
            $available = collect($whcc->catalog(['limit' => 200])['products'] ?? [])->pluck('ref')->all();
        } catch (WhccException $e) {
            $this->error('Could not read the WHCC catalog: '.$e->getMessage());

            return self::FAILURE;
        }

        $rows = [];
        $failed = 0;

        foreach (CuratedCatalog::all() as $spec) {
            if (! in_array($spec['product'], $available, true)) {
                $this->warn("Skipping {$spec['label']}: {$spec['product']} is not in the WHCC catalog.");
                $failed++;

                continue;
            }

            try {
                $item = $whcc->buildProduct($spec['product'], $spec['selections'], $image);
            } catch (WhccException $e) {
                $this->warn("Skipping {$spec['label']}: ".$e->getMessage());
                $failed++;

                continue;
            }

            $cost = (int) round(((float) ($item['unitPrice']['value'] ?? 0)) * 100);
            if ($cost <= 0) {
                $this->warn("Skipping {$spec['label']}: WHCC returned no price.");
                $failed++;

                continue;
            }

            $product = $this->upsert($spec, $cost, $dryRun);
            $rows[] = [
                CuratedCatalog::GROUP_LABELS[$spec['group']],
                $product->label,
                '$'.number_format($cost / 100, 2),
                $prices->markupFor($product).'x',
                '$'.number_format($prices->retailCents($product) / 100, 2),
            ];
        }

        $this->upsertAlbums($dryRun);
        $rows[] = [CuratedCatalog::GROUP_LABELS[CuratedCatalog::GROUP_ALBUMS], 'Albums (category only)', '-', '-', '-'];

        $this->table(['Group', 'Product', 'Cost', 'Markup', 'Retail'], $rows);
        $this->info(($dryRun ? 'Dry run: ' : '').count($rows).' products listed'.($failed ? ", {$failed} skipped" : '').'.');

        return self::SUCCESS;
    }

    /**
     * New products get the default markup. Existing ones only have wholesale cost
     * and WHCC attributes refreshed so edits to label, markup, override and
     * active stay put.
     *
     * @param  array{sku: string, group: string, category: string, product: string, label: string, selections: array<string, string>}  $spec
     */
    private function upsert(array $spec, int $costCents, bool $dryRun): StoreProduct
    {
        $attributes = $spec['selections'] + ['sku' => $spec['sku'], 'group' => $spec['group']];

        $product = StoreProduct::query()->where('whcc_attributes->sku', $spec['sku'])->first();

        if ($product === null) {
            $product = new StoreProduct([
                'whcc_product_id' => $spec['product'],
                'label' => $spec['label'],
                'category' => $spec['category'],
                'active' => true,
            ]);
        }

        $product->whcc_attributes = $attributes;
        $product->wholesale_cost_cents = $costCents;

        if (! $dryRun) {
            $product->save();
        }

        return $product;
    }

    private function upsertAlbums(bool $dryRun): void
    {
        if ($dryRun || StoreProduct::query()->where('whcc_attributes->sku', 'albums')->exists()) {
            return;
        }

        StoreProduct::query()->create([
            'whcc_product_id' => 'album',
            'whcc_attributes' => ['sku' => 'albums', 'group' => CuratedCatalog::GROUP_ALBUMS],
            'label' => 'Albums',
            'category' => StoreProduct::CATEGORY_ALBUM,
            'wholesale_cost_cents' => 0,
            'active' => false,
        ]);
    }
}
