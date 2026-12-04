<?php

namespace App\Services\Store;

use App\Models\StoreProduct;

/**
 * The curated slice of the WHCC catalog we sell. WHCC's catalog endpoints list
 * configuration options but not prices, so each entry here is a concrete
 * configuration whose wholesale cost is read by building it once.
 */
class CuratedCatalog
{
    public const GROUP_SMALL = 'small_prints';

    public const GROUP_LARGE = 'large_prints';

    public const GROUP_CANVAS = 'canvas';

    public const GROUP_METAL = 'metal';

    public const GROUP_ACRYLIC = 'acrylic';

    public const GROUP_FRAMED = 'framed';

    public const GROUP_ALBUMS = 'albums';

    public const GROUP_LABELS = [
        self::GROUP_SMALL => 'Small prints',
        self::GROUP_LARGE => 'Large prints',
        self::GROUP_CANVAS => 'Canvas',
        self::GROUP_METAL => 'Metal',
        self::GROUP_ACRYLIC => 'Acrylic',
        self::GROUP_FRAMED => 'Framed',
        self::GROUP_ALBUMS => 'Albums',
    ];

    /**
     * @return list<array{sku: string, group: string, category: string, product: string, label: string, selections: array<string, string>}>
     */
    public static function all(): array
    {
        $specs = [];

        foreach (['4x6', '5x7', '8x10'] as $size) {
            $specs[] = self::print(self::GROUP_SMALL, $size);
        }
        foreach (['11x14', '16x20', '20x30'] as $size) {
            $specs[] = self::print(self::GROUP_LARGE, $size);
        }
        foreach (['12x18', '16x24', '24x36'] as $size) {
            $specs[] = self::make('canvas-'.$size, self::GROUP_CANVAS, 'portrait-canvas', str_replace('x', '×', $size).' Canvas', [
                'size' => $size,
                'surface' => 'giclee_printed',
                'varnish_surface' => 'matte_varnish',
                'mounting' => 'stretcher_frame',
            ]);
        }
        foreach (['8x12', '16x24', '24x36'] as $size) {
            $specs[] = self::make('metal-'.$size, self::GROUP_METAL, 'metal-print', str_replace('x', '×', $size).' Metal Print', [
                'size' => $size,
                'surface' => 'white_high_gloss',
                'display_options' => 'no',
            ]);
        }
        foreach (['8x12', '16x24'] as $size) {
            $specs[] = self::make('acrylic-'.$size, self::GROUP_ACRYLIC, 'acrylic-print', str_replace('x', '×', $size).' Acrylic Print', [
                'size' => $size,
                'surface' => '1_4in_acrylic_with_styrene_backing',
                'display_options' => 'no',
            ]);
        }
        foreach (['8x10', '16x20'] as $size) {
            $specs[] = self::make('framed-'.$size, self::GROUP_FRAMED, 'framed-print', str_replace('x', '×', $size).' Framed Print', [
                'size' => $size,
                'moulding' => 'academie_black',
                'surface' => 'photo_print',
                'photo_print' => 'lustre_photo_print',
                'mat' => 'no',
                'acrylic' => 'no',
                'mounting' => 'standard',
                'backing' => 'wire_wall_hanger_paper_backing',
            ]);
        }

        return $specs;
    }

    /**
     * @return array{sku: string, group: string, category: string, product: string, label: string, selections: array<string, string>}
     */
    private static function print(string $group, string $size): array
    {
        return self::make('print-'.$size, $group, 'photo-print', str_replace('x', '×', $size).' Lustre Print', [
            'size' => $size,
            'printing_material' => 'paper',
            'surface' => 'lustre',
        ]);
    }

    /**
     * @param  array<string, string>  $selections
     * @return array{sku: string, group: string, category: string, product: string, label: string, selections: array<string, string>}
     */
    private static function make(string $sku, string $group, string $product, string $label, array $selections): array
    {
        return [
            'sku' => $sku,
            'group' => $group,
            'category' => $group === self::GROUP_SMALL ? StoreProduct::CATEGORY_SMALL_PRINT : StoreProduct::CATEGORY_WALL_ART,
            'product' => $product,
            'label' => $label,
            'selections' => $selections,
        ];
    }
}
