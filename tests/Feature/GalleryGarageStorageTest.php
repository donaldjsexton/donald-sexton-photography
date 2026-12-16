<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Photo;
use App\Services\Galleries\PhotoFormat;
use App\Services\Galleries\PhotoIngestionService;
use App\Services\Galleries\PhotoVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryGarageStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        Storage::fake('gallery_originals');
        Storage::fake('gallery_web');
    }

    private function jpeg(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gar').'.jpg';
        $image = imagecreatetruecolor(1200, 800);
        imagefilledrectangle($image, 0, 0, 1200, 800, imagecolorallocate($image, 5, 60, 90));
        imagejpeg($image, $path, 90);
        imagedestroy($image);

        return $path;
    }

    public function test_originals_go_to_private_disk_and_renditions_to_web_disk(): void
    {
        $album = Album::factory()->create();

        $result = (new PhotoIngestionService('gallery_originals'))->ingest($this->jpeg(), $album, 'a.jpg');
        $photo = $result->photo;

        $this->assertSame('gallery_originals', $photo->disk);
        Storage::disk('gallery_originals')->assertExists($photo->path);
        Storage::disk('gallery_web')->assertMissing($photo->path);

        $web = $photo->variantPath(PhotoVariant::Web, PhotoFormat::Webp);
        Storage::disk('gallery_web')->assertExists($web);
        Storage::disk('gallery_originals')->assertMissing($web);

        $this->assertSame('gallery_web', $photo->variantDiskName());
        [$disk, $path] = $photo->diskAndPathForVariant(PhotoVariant::Web, [PhotoFormat::Webp]);
        $this->assertSame(['gallery_web', $web], [$disk, $path]);
    }

    public function test_legacy_photos_keep_renditions_beside_the_original(): void
    {
        $album = Album::factory()->create();

        $photo = (new PhotoIngestionService('s3'))->ingest($this->jpeg(), $album, 'b.jpg')->photo;

        $this->assertSame('s3', $photo->variantDiskName());
        Storage::disk('s3')->assertExists($photo->variantPath(PhotoVariant::Web, PhotoFormat::Webp));
    }

    public function test_deleting_a_photo_removes_original_and_renditions_from_both_disks(): void
    {
        $album = Album::factory()->create();
        $photo = (new PhotoIngestionService('gallery_originals'))->ingest($this->jpeg(), $album, 'c.jpg')->photo;
        $web = $photo->variantPath(PhotoVariant::Web, PhotoFormat::Webp);

        $photo->delete();

        Storage::disk('gallery_originals')->assertMissing($photo->path);
        Storage::disk('gallery_web')->assertMissing($web);
    }

    public function test_migrate_command_copies_to_garage_and_keeps_source(): void
    {
        $album = Album::factory()->create();
        $photo = (new PhotoIngestionService('s3'))->ingest($this->jpeg(), $album, 'd.jpg')->photo;
        $web = $photo->variantPath(PhotoVariant::Web, PhotoFormat::Webp);

        $this->artisan('galleries:migrate-storage')->assertSuccessful();

        $photo->refresh();
        $this->assertSame('gallery_originals', $photo->disk);
        Storage::disk('gallery_originals')->assertExists($photo->path);
        Storage::disk('gallery_web')->assertExists($web);
        Storage::disk('s3')->assertExists($photo->path);
        Storage::disk('s3')->assertExists($web);
        $this->assertInstanceOf(Photo::class, $photo);
    }
}
