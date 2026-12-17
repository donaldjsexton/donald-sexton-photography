<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Client;
use App\Models\Gallery;
use App\Models\Invoice;
use App\Models\Photo;
use App\Models\ShareToken;
use App\Models\Site;
use App\Services\Galleries\PhotoFormat;
use App\Services\Galleries\PhotoVariant;
use App\Tenancy\CurrentSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryShareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
    }

    public function test_a_shared_gallery_renders_its_photos(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(2);

        $response = $this->get(route('galleries.share.show', $token->token));

        $response->assertOk();
        $response->assertSee($token->shareable->title);
        foreach ($photos as $photo) {
            $response->assertSee($photo->uuid, escape: false);
        }
    }

    public function test_the_share_page_offers_a_lightbox_favorites_and_downloads(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(2);

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertSee('id="lb"', escape: false)
            ->assertSee('id="favFilter"', escape: false)
            ->assertSee(route('galleries.share.download', $token->token), escape: false)
            ->assertSee(route('galleries.share.photo.download', ['token' => $token->token, 'photo' => $photos->first()->uuid]), escape: false);
    }

    public function test_an_expired_token_is_not_found(): void
    {
        $gallery = Gallery::factory()->create();
        $token = ShareToken::factory()->expired()->create([
            'shareable_type' => Gallery::class,
            'shareable_id' => $gallery->id,
        ]);

        $this->get(route('galleries.share.show', $token->token))->assertNotFound();
    }

    public function test_a_token_from_another_site_is_not_resolvable(): void
    {
        $other = Site::factory()->create(['subdomain' => 'studio']);
        app(CurrentSite::class)->set($other);
        $gallery = Gallery::factory()->create();
        $token = ShareToken::factory()->create([
            'shareable_type' => Gallery::class,
            'shareable_id' => $gallery->id,
        ]);
        app(CurrentSite::class)->set(Site::default());

        $this->get(route('galleries.share.show', $token->token))->assertNotFound();
    }

    public function test_a_password_protected_gallery_prompts_then_unlocks(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1, password: 'secret');
        $photo = $photos->first();

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertSee('This gallery is protected')
            ->assertDontSee($photo->uuid, escape: false);

        $this->post(route('galleries.share.unlock', $token->token), ['password' => 'nope'])
            ->assertOk()
            ->assertSee('not correct');

        $this->post(route('galleries.share.unlock', $token->token), ['password' => 'secret'])
            ->assertRedirect(route('galleries.share.show', $token->token));

        $this->get(route('galleries.share.show', $token->token))
            ->assertOk()
            ->assertSee($photo->uuid, escape: false);
    }

    public function test_a_locked_gallery_blocks_asset_access(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1, password: 'secret');

        $this->get(route('galleries.share.photo', ['token' => $token->token, 'photo' => $photos->first()->uuid]))
            ->assertForbidden();
    }

    public function test_a_photo_streams_and_foreign_photos_are_rejected(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1);
        $foreign = Photo::factory()->create();

        $this->get(route('galleries.share.photo', ['token' => $token->token, 'photo' => $photos->first()->uuid]))
            ->assertOk();

        $this->get(route('galleries.share.photo', ['token' => $token->token, 'photo' => $foreign->uuid]))
            ->assertNotFound();
    }

    public function test_download_all_returns_a_zip(): void
    {
        ['token' => $token] = $this->makeSharedGallery(2);

        $response = $this->get(route('galleries.share.download', $token->token));

        $response->assertOk();
        $response->assertDownload();
        $this->assertStringContainsString('.zip', (string) $response->headers->get('content-disposition'));
    }

    public function test_share_link_downloads_honor_the_galleries_payment_gate(): void
    {
        $client = Client::factory()->create();
        Invoice::factory()->sent()->create([
            'billable_type' => Client::class,
            'billable_id' => $client->id,
            'total_cents' => 50000,
            'amount_paid_cents' => 0,
        ]);

        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1, gallery: [
            'client_id' => $client->id,
            'requires_payment' => true,
        ]);
        $photo = $photos->first();

        // Viewing and the web preview remain available.
        $this->get(route('galleries.share.show', $token->token))->assertOk();
        $this->get(route('galleries.share.photo', ['token' => $token->token, 'photo' => $photo->uuid]))->assertOk();

        // The page hides download controls while the balance is owed.
        $this->get(route('galleries.share.show', $token->token))
            ->assertDontSee(route('galleries.share.download', $token->token), escape: false)
            ->assertDontSee(route('galleries.share.photo.download', ['token' => $token->token, 'photo' => $photo->uuid]), escape: false)
            ->assertSee('Downloads are unavailable');

        // Full-resolution downloads are withheld while the balance is owed.
        $this->get(route('galleries.share.photo.download', ['token' => $token->token, 'photo' => $photo->uuid]))
            ->assertForbidden();
        $this->get(route('galleries.share.download', $token->token))->assertForbidden();
    }

    /**
     * Build a gallery + album with ingested-style photos and a share token.
     *
     * @param  array<string, mixed>  $gallery
     * @return array{token: ShareToken, gallery: Gallery, album: Album, photos: Collection<int, Photo>}
     */
    public function test_a_photo_is_served_as_avif_only_when_the_client_accepts_it(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1);
        $photo = $photos->first();

        $disk = Storage::disk('s3');
        $disk->put($photo->variantPath(PhotoVariant::Web), 'webp-bytes');
        $disk->put($photo->variantPath(PhotoVariant::Web, PhotoFormat::Avif), 'avif-bytes');

        $url = route('galleries.share.photo', ['token' => $token->token, 'photo' => $photo->uuid]);

        $avifResponse = $this->get($url, ['Accept' => 'image/avif,image/webp,*/*']);
        $avifResponse->assertOk();
        $this->assertSame('avif-bytes', $avifResponse->streamedContent());

        $webpResponse = $this->get($url, ['Accept' => 'image/webp,*/*']);
        $webpResponse->assertOk();
        $this->assertSame('webp-bytes', $webpResponse->streamedContent());
    }

    public function test_a_negotiated_photo_response_varies_on_accept(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1);
        $photo = $photos->first();

        Storage::disk('s3')->put($photo->variantPath(PhotoVariant::Web), 'webp-bytes');

        $this->get(
            route('galleries.share.photo', ['token' => $token->token, 'photo' => $photo->uuid]),
            ['Accept' => 'image/avif,image/webp,*/*'],
        )->assertOk()->assertHeader('Vary', 'Accept');
    }

    public function test_a_photo_without_an_avif_rendition_falls_back_to_webp(): void
    {
        ['token' => $token, 'photos' => $photos] = $this->makeSharedGallery(1);
        $photo = $photos->first();

        // A photo ingested before AVIF support: WebP only.
        Storage::disk('s3')->put($photo->variantPath(PhotoVariant::Web), 'webp-bytes');

        $response = $this->get(
            route('galleries.share.photo', ['token' => $token->token, 'photo' => $photo->uuid]),
            ['Accept' => 'image/avif,image/webp,*/*'],
        );

        $response->assertOk();
        $this->assertSame('webp-bytes', $response->streamedContent());
    }

    public function test_new_share_tokens_are_friendly_and_legacy_tokens_still_work(): void
    {
        $gallery = Gallery::factory()->create(['title' => 'Nathan']);
        $a = new ShareToken;
        $a->shareable()->associate($gallery);
        $a->save();
        $b = new ShareToken;
        $b->shareable()->associate($gallery);
        $b->save();

        $this->assertMatchesRegularExpression('/^nathan-[a-z0-9]{10}$/', $a->token);
        $this->assertNotSame($a->token, $b->token);
        $this->get(route('galleries.share.show', $a->token))->assertOk();

        $legacy = ShareToken::factory()->create([
            'token' => str_repeat('A', 48),
            'shareable_type' => Gallery::class,
            'shareable_id' => $gallery->id,
        ]);
        $this->get(route('galleries.share.show', $legacy->token))->assertOk();

        $a->delete();
        $this->get(route('galleries.share.show', $a->token))->assertNotFound();
    }

    private function makeSharedGallery(int $photoCount, ?string $password = null, array $gallery = []): array
    {
        $gallery = Gallery::factory()->create($gallery);
        $album = Album::factory()->for($gallery)->create();

        $photos = collect(range(1, $photoCount))->map(function (int $index) use ($album): Photo {
            $photo = Photo::factory()->create();
            Storage::disk('s3')->put($photo->path, 'binary-image-data-'.$index);
            $album->photos()->attach($photo, ['sort_order' => $index, 'added_at' => now()]);

            return $photo;
        });

        $token = ShareToken::factory()
            ->when($password !== null, fn ($factory) => $factory->passwordProtected($password))
            ->create([
                'shareable_type' => Gallery::class,
                'shareable_id' => $gallery->id,
            ]);

        return ['token' => $token, 'gallery' => $gallery, 'album' => $album, 'photos' => $photos];
    }
}
