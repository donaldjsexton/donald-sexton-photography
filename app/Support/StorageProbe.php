<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Existence checks for the S3-backed gallery disks.
 *
 * A HEAD on S3 behind Cloudflare can fail transiently (or be answered 403 for
 * a missing key), and a thrown exception must not take a gallery page down.
 * A failed probe is retried with backoff and then reported as "not there".
 * Positive answers are cached: renditions are immutable once written.
 */
class StorageProbe
{
    public static function exists(string $disk, string $path, int $tries = 3): bool
    {
        $key = 'storage-probe:'.md5($disk.'|'.$path);

        if (Cache::get($key) === true) {
            return true;
        }

        for ($i = 0; $i < $tries; $i++) {
            try {
                if (Storage::disk($disk)->exists($path)) {
                    Cache::put($key, true, now()->addDay());

                    return true;
                }

                return false;
            } catch (\Throwable) {
                // fall through to retry
            }

            if ($i < $tries - 1) {
                usleep((int) (200000 * (2 ** $i)));
            }
        }

        return false;
    }

    /** Size in bytes, retrying transient failures; null when it cannot be read. */
    public static function size(string $disk, string $path, int $tries = 3): ?int
    {
        for ($i = 0; $i < $tries; $i++) {
            try {
                return Storage::disk($disk)->size($path);
            } catch (\Throwable) {
                if ($i < $tries - 1) {
                    usleep((int) (200000 * (2 ** $i)));
                }
            }
        }

        return null;
    }
}
