<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Remove abandoned staged uploads (staging/ prefix) older than N hours. */
class PruneGalleryStagingCommand extends Command
{
    protected $signature = 'galleries:prune-staging {--hours=24}';

    protected $description = 'Delete staged gallery uploads older than the given age';

    public function handle(): int
    {
        $disk = (string) (config('galleries.staging_disk') ?: config('galleries.disk', 's3'));
        $cutoff = now()->subHours((int) $this->option('hours'))->getTimestamp();
        $removed = 0;

        foreach (Storage::disk($disk)->getDriver()->listContents('staging', true) as $item) {
            if ($item->isFile() && (int) $item->lastModified() <= $cutoff) {
                Storage::disk($disk)->delete($item->path());
                $removed++;
            }
        }

        $this->info("Removed {$removed} stale staged file(s) from {$disk}:staging/");

        return self::SUCCESS;
    }
}
