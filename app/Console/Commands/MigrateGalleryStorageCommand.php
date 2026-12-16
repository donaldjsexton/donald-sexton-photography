<?php

namespace App\Console\Commands;

use App\Models\Gallery;
use App\Models\Photo;
use App\Services\Galleries\PhotoFormat;
use App\Services\Galleries\PhotoVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Copy gallery photos from their current disk (R2) to the self-hosted Garage
 * disks, then repoint photo.disk. The source files are never deleted.
 */
class MigrateGalleryStorageCommand extends Command
{
    protected $signature = 'galleries:migrate-storage
        {--gallery= : Only photos in this gallery id}
        {--from=s3 : Disk the photos are on now}
        {--to=gallery_originals : Disk to move the originals to}
        {--limit=0 : Stop after this many photos}
        {--dry-run : Report what would be copied}';

    protected $description = 'Copy gallery originals and renditions to the Garage S3 disks and repoint photos (source is kept)';

    public function handle(): int
    {
        $from = (string) $this->option('from');
        $to = (string) $this->option('to');
        $dry = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $toVariants = (string) (config('galleries.variant_disks')[$to] ?? $to);
        $fromVariants = (string) (config('galleries.variant_disks')[$from] ?? $from);
        $opts = (array) config('galleries.variant_write_options', []);

        $query = Photo::query()->withoutGlobalScopes()->where('disk', $from)->whereNotNull('path');

        if ($this->option('gallery')) {
            $gallery = Gallery::withoutGlobalScopes()->findOrFail((int) $this->option('gallery'));
            $query->whereIn('id', $gallery->orderedPhotos()->pluck('id'));
        }

        $done = 0;
        $failed = 0;

        foreach ($query->orderBy('id')->cursor() as $photo) {
            if ($limit > 0 && $done + $failed >= $limit) {
                break;
            }

            $path = (string) $photo->path;

            if (! Storage::disk($from)->exists($path)) {
                $this->warn("photo {$photo->id}: original missing on {$from}, skipped");
                $failed++;

                continue;
            }

            if ($dry) {
                $this->line("photo {$photo->id}: would copy {$path}");
                $done++;

                continue;
            }

            if (! $this->copy($from, $to, $path, [])) {
                $this->error("photo {$photo->id}: original copy failed");
                $failed++;

                continue;
            }

            foreach (PhotoVariant::cases() as $variant) {
                foreach (PhotoFormat::cases() as $format) {
                    $vp = $variant->pathFor($path, $format);

                    if (Storage::disk($fromVariants)->exists($vp)) {
                        $this->copy($fromVariants, $toVariants, $vp, $opts);
                    }
                }
            }

            $photo->forceFill(['disk' => $to])->saveQuietly();
            $done++;
            $this->line("photo {$photo->id}: moved");
        }

        $this->info(($dry ? 'Would move ' : 'Moved ')."{$done} photo(s); {$failed} failed/skipped. Source files kept.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function copy(string $from, string $to, string $path, array $options): bool
    {
        $src = Storage::disk($from);
        $dst = Storage::disk($to);
        $size = $src->size($path);

        if ($this->sameSize($dst, $path, $size)) {
            return true;
        }

        $stream = $src->readStream($path);

        if (! $stream) {
            return false;
        }

        try {
            $ok = $dst->writeStream($path, $stream, $options) !== false;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return $ok && $this->sameSize($dst, $path, $size, 3);
    }

    /**
     * HEAD on a missing image key can return 403 through Cloudflare instead of 404,
     * so a failed probe counts as "not there yet"; retries cover transient errors.
     */
    private function sameSize($disk, string $path, int $size, int $tries = 1): bool
    {
        for ($i = 0; $i < $tries; $i++) {
            try {
                return $disk->exists($path) && $disk->size($path) === $size;
            } catch (\Throwable) {
                usleep(300000);
            }
        }

        return false;
    }
}
