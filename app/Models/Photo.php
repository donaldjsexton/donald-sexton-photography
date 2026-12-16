<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSite;
use App\Services\Galleries\PhotoFormat;
use App\Services\Galleries\PhotoVariant;
use App\Support\StorageProbe;
use Database\Factories\PhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Photo extends Model
{
    use BelongsToSite;

    /** @use HasFactory<PhotoFactory> */
    use HasFactory;

    protected $fillable = [
        'site_id',
        'uuid',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size_bytes',
        'sha256',
        'width',
        'height',
        'camera',
        'lens',
        'taken_at',
        'exif',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'taken_at' => 'datetime',
            'exif' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Photo $photo): void {
            if (empty($photo->uuid)) {
                $photo->uuid = (string) Str::uuid();
            }
        });

        static::deleting(function (Photo $photo): void {
            $photo->deleteFiles();
        });
    }

    /**
     * Remove the original and every generated rendition from storage.
     */
    public function deleteFiles(): void
    {
        if (! $this->path) {
            return;
        }

        Storage::disk($this->disk ?? 's3')->delete($this->path);

        $variants = Storage::disk($this->variantDiskName());

        foreach (PhotoVariant::cases() as $variant) {
            foreach (PhotoFormat::cases() as $format) {
                $variants->delete($this->variantPath($variant, $format));
            }
        }
    }

    /**
     * @return BelongsToMany<Album, $this>
     */
    public function albums(): BelongsToMany
    {
        return $this->belongsToMany(Album::class)
            ->withPivot(['site_id', 'sort_order', 'added_at'])
            ->withTimestamps();
    }

    public function url(): ?string
    {
        if (! $this->path) {
            return null;
        }

        return Storage::disk($this->disk ?? 's3')->url($this->path);
    }

    /** Disk holding this photo's renditions (public web bucket for Garage, else same as the original). */
    public function variantDiskName(): string
    {
        $disk = $this->disk ?? 's3';

        return (string) (config('galleries.variant_disks')[$disk] ?? $disk);
    }

    public function variantPath(PhotoVariant $variant, PhotoFormat $format = PhotoFormat::Webp): string
    {
        return $variant->pathFor((string) $this->path, $format);
    }

    /**
     * Resolve the best available path for a rendition, trying each format in
     * preference order and falling back to the original when none of them was
     * generated.
     *
     * Each miss costs one existence check, which is a HEAD request on the S3
     * disk. Passing the client's preferred format first keeps that at a single
     * call for photos whose renditions are fully backfilled.
     *
     * @param  list<PhotoFormat>  $formats
     */
    public function pathForVariant(PhotoVariant $variant, array $formats = [PhotoFormat::Webp]): string
    {
        return $this->diskAndPathForVariant($variant, $formats)[1];
    }

    /**
     * Like pathForVariant() but also says which disk to read from, since the
     * original (fallback) and the renditions can live on different disks.
     *
     * @param  list<PhotoFormat>  $formats
     * @return array{0: string, 1: string} [disk name, path]
     */
    public function diskAndPathForVariant(PhotoVariant $variant, array $formats = [PhotoFormat::Webp]): array
    {
        $variantDisk = $this->variantDiskName();

        foreach ($formats as $format) {
            $variantPath = $this->variantPath($variant, $format);

            if (StorageProbe::exists($variantDisk, $variantPath)) {
                return [$variantDisk, $variantPath];
            }
        }

        return [$this->disk ?? 's3', (string) $this->path];
    }

    public function downloadName(): string
    {
        return $this->original_name ?: $this->uuid.'.'.pathinfo((string) $this->path, PATHINFO_EXTENSION);
    }
}
