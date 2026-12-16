<?php

namespace Tests\Feature;

use App\Events\GalleryUploadProgressed;
use App\Models\Album;
use App\Models\Photo;
use App\Support\StorageProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryFolderImportTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        Event::fake([GalleryUploadProgressed::class]);
        config(['galleries.disk' => 's3']);
        $this->dir = sys_get_temp_dir().'/import-'.uniqid();
        mkdir($this->dir.'/sub', 0777, true);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/{*.jpg,sub/*.jpg}', GLOB_BRACE) ?: []);
        @rmdir($this->dir.'/sub');
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function jpeg(string $path, int $r): void
    {
        $im = imagecreatetruecolor(400, 300);
        imagefill($im, 0, 0, imagecolorallocate($im, $r, 50, 90));
        imagejpeg($im, $path);
        imagedestroy($im);
    }

    public function test_imports_folder_and_is_resumable(): void
    {
        $album = Album::factory()->create();
        $this->jpeg($this->dir.'/a.jpg', 10);
        $this->jpeg($this->dir.'/sub/b.jpg', 200);
        file_put_contents($this->dir.'/notes.txt', 'ignore');

        $this->artisan('galleries:import', ['gallery' => $album->gallery_id, 'path' => $this->dir])->assertSuccessful();
        $this->assertSame(2, $album->photos()->count());

        // Second run: nothing new, nothing duplicated.
        $this->artisan('galleries:import', ['gallery' => $album->gallery_id, 'path' => $this->dir])
            ->expectsOutputToContain('already there 2')
            ->assertSuccessful();
        $this->assertSame(2, Photo::query()->count());
        @unlink($this->dir.'/notes.txt');
    }

    public function test_imports_from_a_bucket_prefix_and_prunes_staging(): void
    {
        $album = Album::factory()->create();
        $this->jpeg($this->dir.'/a.jpg', 33);
        Storage::disk('s3')->put('imports/wed/a.jpg', file_get_contents($this->dir.'/a.jpg'));
        Storage::disk('s3')->put('imports/wed/readme.txt', 'x');

        $this->artisan('galleries:import', ['gallery' => $album->gallery_id, 'path' => 's3:imports/wed/'])->assertSuccessful();
        $this->assertSame(1, $album->photos()->count());
        $this->artisan('galleries:import', ['gallery' => $album->gallery_id, 'path' => 's3:imports/wed'])
            ->expectsOutputToContain('already there 1')->assertSuccessful();

        Storage::disk('s3')->put('staging/b/old', 'x');
        $this->artisan('galleries:prune-staging', ['--hours' => 0])->assertSuccessful();
        Storage::disk('s3')->assertMissing('staging/b/old');
    }

    public function test_uploader_script_does_not_depend_on_a_global_axios(): void
    {
        // Admin pages load this script without bootstrap.js, so window.axios is
        // undefined there; relying on it made every browser upload fail.
        $js = file_get_contents(resource_path('js/gallery-uploader.js'));

        $this->assertStringContainsString("import axios from 'axios'", $js);
        $this->assertStringNotContainsString('window.axios', $js);
    }

    public function test_storage_probe_treats_errors_as_missing(): void
    {
        Storage::disk('s3')->put('x.txt', 'hi');
        $this->assertTrue(StorageProbe::exists('s3', 'x.txt'));
        $this->assertFalse(StorageProbe::exists('s3', 'nope.txt'));
        $this->assertSame(2, StorageProbe::size('s3', 'x.txt'));
        $this->assertFalse(StorageProbe::exists('no-such-disk', 'x', 1));
    }
}
