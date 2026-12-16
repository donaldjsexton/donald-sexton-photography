<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Client Gallery Storage Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk that client-gallery originals and their generated
    | WebP renditions are written to and streamed from. Defaults to the
    | S3-compatible `s3` disk, which is R2-ready via AWS_ENDPOINT. Point this
    | at any configured disk if galleries should live somewhere else.
    |
    */

    'disk' => env('GALLERY_DISK', 's3'),

    /*
    | Where a photo's generated renditions live, keyed by the disk holding its
    | original. Disks not listed keep renditions next to the original (R2).
    */
    'variant_disks' => [
        'gallery_originals' => 'gallery_web',
    ],

    /* Renditions are content-addressed by path, so cache them hard. */
    'variant_write_options' => [
        'CacheControl' => 'public, max-age=31536000, immutable',
    ],

];
