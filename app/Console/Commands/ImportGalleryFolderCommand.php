<?php

namespace App\Console\Commands;

use App\Events\GalleryUploadProgressed;
use App\Models\Album;
use App\Models\Gallery;
use App\Models\Site;
use App\Services\Galleries\IngestionResult;
use App\Services\Galleries\PhotoIngestionService;
use App\Support\TempLocalCopy;
use App\Tenancy\CurrentSite;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Bulk-import a folder of images (for example a Pic-Time gallery export) into a
 * gallery album. Safe to re-run: files already in the album (same name and size,
 * or same content hash) are skipped. Progress is broadcast to the admin gallery
 * page and failures are listed at the end and in storage/logs/gallery-import.log.
 */
class ImportGalleryFolderCommand extends Command
{
    protected $signature = 'galleries:import
        {gallery : Gallery id}
        {path : Folder on this server, or s3:<prefix> to read from the private gallery bucket (e.g. s3:imports/smith-wedding/)}
        {--album= : Album id (defaults to the gallery\'s first album)}
        {--limit=0 : Stop after this many files}
        {--dry-run : List what would be imported}';

    protected $description = 'Import a folder of images into a gallery album (resumable)';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function handle(PhotoIngestionService $ingestion): int
    {
        $gallery = Gallery::withoutGlobalScopes()->findOrFail((int) $this->argument('gallery'));
        app(CurrentSite::class)->set(Site::find($gallery->site_id));

        $album = $this->option('album')
            ? Album::withoutGlobalScopes()->where('gallery_id', $gallery->id)->findOrFail((int) $this->option('album'))
            : Album::withoutGlobalScopes()->where('gallery_id', $gallery->id)->orderBy('sort_order')->orderBy('id')->first();

        if ($album === null) {
            $this->error('Gallery has no album; create one first.');

            return self::FAILURE;
        }

        $dir = (string) $this->argument('path');
        $remoteDisk = (string) (config('galleries.import_disk') ?: config('galleries.disk', 's3'));
        $remote = str_starts_with($dir, 's3:');

        if ($remote) {
            $prefix = trim(substr($dir, 3), '/');
            $files = collect(Storage::disk($remoteDisk)->getDriver()->listContents($prefix, true)->toArray())
                ->filter(fn ($a) => $a->isFile() && in_array(strtolower(pathinfo($a->path(), PATHINFO_EXTENSION)), self::EXTENSIONS, true))
                ->map(fn ($a) => ['rel' => ltrim(substr($a->path(), strlen($prefix)), '/'), 'name' => basename($a->path()), 'size' => (int) $a->fileSize(), 'path' => $a->path()]);
        } else {
            if (! is_dir($dir)) {
                $this->error("Not a folder: {$dir}");

                return self::FAILURE;
            }

            $files = collect(File::allFiles($dir))
                ->filter(fn (\SplFileInfo $f) => in_array(strtolower($f->getExtension()), self::EXTENSIONS, true))
                ->map(fn (\SplFileInfo $f) => ['rel' => $f->getRelativePathname(), 'name' => $f->getFilename(), 'size' => $f->getSize(), 'path' => $f->getRealPath()]);
        }

        $files = $files->sortBy(fn ($f) => strtolower($f['rel']), SORT_NATURAL)->values();

        $have = $album->photos()->get(['photos.original_name', 'photos.size_bytes'])
            ->mapWithKeys(fn ($p) => [$p->original_name.'|'.$p->size_bytes => true]);

        $limit = (int) $this->option('limit');
        $total = $files->count();
        $batch = 'cli-'.now()->format('YmdHis');
        $counts = ['created' => 0, 'duplicate' => 0, 'skipped' => 0, 'failed' => 0];
        $failures = [];

        $this->info("{$total} image(s) in {$dir} -> gallery {$gallery->id}, album {$album->id}");

        foreach ($files as $i => $file) {
            $name = $file['name'];

            if (isset($have[$name.'|'.$file['size']])) {
                $counts['skipped']++;

                continue;
            }

            if ($limit > 0 && $limit <= $counts['created'] + $counts['duplicate'] + $counts['failed']) {
                break;
            }

            if ($this->option('dry-run')) {
                $this->line("would import {$file['rel']}");

                continue;
            }

            try {
                $result = $remote
                    ? TempLocalCopy::with($remoteDisk, $file['path'], fn (string $tmp) => $ingestion->ingest($tmp, $album, $name))
                    : $ingestion->ingest($file['path'], $album, $name);
            } catch (\Throwable $e) {
                report($e);
                $result = IngestionResult::failed('exception: '.$e->getMessage());
            }

            $counts[$result->status->value === 'failed' ? 'failed' : $result->status->value]++;

            if ($result->isFailed()) {
                $failures[] = $file['rel'].': '.$result->reason;
                $this->warn('FAILED '.$file['rel'].' ('.$result->reason.')');
            }

            GalleryUploadProgressed::dispatch(
                $album->gallery_id, $album->id, $batch, $i + 1, $total,
                $result->status->value,
                $result->photo ? [
                    'uuid' => $result->photo->uuid,
                    'id' => $result->photo->id,
                    'thumb_url' => route('admin.galleries.photos.thumb', [$album->gallery_id, $result->photo->id]),
                    'original_name' => $result->photo->original_name,
                ] : null,
                $result->reason,
            );

            if (($i + 1) % 25 === 0) {
                $this->line(sprintf('  %d/%d  created %d, duplicate %d, skipped %d, failed %d  (mem %d MB)', $i + 1, $total, $counts['created'], $counts['duplicate'], $counts['skipped'], $counts['failed'], memory_get_peak_usage(true) / 1048576));
            }

            gc_collect_cycles();
        }

        $this->info(sprintf('Done: created %d, duplicate %d, already there %d, failed %d.', $counts['created'], $counts['duplicate'], $counts['skipped'], $counts['failed']));

        if ($failures !== []) {
            file_put_contents(storage_path('logs/gallery-import.log'), '['.now()."] gallery {$gallery->id}\n".implode("\n", $failures)."\n", FILE_APPEND);
            $this->warn('Failures logged to storage/logs/gallery-import.log; re-run to retry them.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
