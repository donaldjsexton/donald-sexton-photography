<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Streams one object from a storage disk into a short-lived temp file, runs a
 * callback with its path, and always deletes the temp file afterwards. Nothing
 * persistent ever lands on the server's own disk.
 */
class TempLocalCopy
{
    /**
     * @template T
     *
     * @param  callable(string): T  $callback
     * @return T
     */
    public static function with(string $disk, string $path, callable $callback): mixed
    {
        $tmp = tempnam((string) (config('galleries.tmp_dir') ?: sys_get_temp_dir()), 'gal');

        if ($tmp === false) {
            throw new \RuntimeException('Could not create a temp file.');
        }

        try {
            $in = Storage::disk($disk)->readStream($path);

            if (! is_resource($in)) {
                throw new \RuntimeException("Could not read {$disk}:{$path}");
            }

            $out = fopen($tmp, 'wb');

            try {
                stream_copy_to_stream($in, $out);
            } finally {
                fclose($in);
                fclose($out);
            }

            return $callback($tmp);
        } finally {
            @unlink($tmp);
        }
    }
}
