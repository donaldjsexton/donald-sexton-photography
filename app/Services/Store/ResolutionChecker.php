<?php

namespace App\Services\Store;

use App\Models\StoreProduct;

class ResolutionChecker
{
    public const MIN_PPI = 150;

    public const GOOD_PPI = 200;

    public const STATUS_GOOD = 'good';

    public const STATUS_ACCEPTABLE = 'acceptable';

    public const STATUS_LOW = 'low';

    public const STATUS_UNKNOWN = 'unknown';

    /**
     * @return array{status: string, ppi: int|null, warning: string|null}
     */
    public function check(?int $pixelWidth, ?int $pixelHeight, float $inchesWide, float $inchesTall): array
    {
        if (! $pixelWidth || ! $pixelHeight || $inchesWide <= 0 || $inchesTall <= 0) {
            return ['status' => self::STATUS_UNKNOWN, 'ppi' => null, 'warning' => null];
        }

        // Orientation-agnostic: match long side to long side.
        [$pLong, $pShort] = [max($pixelWidth, $pixelHeight), min($pixelWidth, $pixelHeight)];
        [$iLong, $iShort] = [max($inchesWide, $inchesTall), min($inchesWide, $inchesTall)];

        $ppi = (int) floor(min($pLong / $iLong, $pShort / $iShort));

        if ($ppi >= self::GOOD_PPI) {
            return ['status' => self::STATUS_GOOD, 'ppi' => $ppi, 'warning' => null];
        }

        if ($ppi >= self::MIN_PPI) {
            return ['status' => self::STATUS_ACCEPTABLE, 'ppi' => $ppi, 'warning' => null];
        }

        return [
            'status' => self::STATUS_LOW,
            'ppi' => $ppi,
            'warning' => "This photo is only {$ppi} dpi at this size; the print may look soft. Try a smaller size.",
        ];
    }

    /**
     * @return array{status: string, ppi: int|null, warning: string|null}
     */
    public function checkForProduct(?int $pixelWidth, ?int $pixelHeight, StoreProduct $product): array
    {
        $size = $product->sizeInches();

        return $size === null
            ? ['status' => self::STATUS_UNKNOWN, 'ppi' => null, 'warning' => null]
            : $this->check($pixelWidth, $pixelHeight, $size[0], $size[1]);
    }
}
