<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Gallery;
use App\Models\Photo;
use App\Models\ShareToken;
use App\Services\Galleries\GalleryArchive;
use App\Services\Galleries\PhotoFormat;
use App\Services\Galleries\PhotoVariant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public, token-gated delivery of client galleries and albums. The opaque
 * share token is the only credential; the global site scope keeps a token
 * resolvable only on its own tenant's domain. Originals are streamed through
 * the app so access stays gated rather than exposing the storage bucket.
 */
class GalleryShareController extends Controller
{
    private const SESSION_KEY = 'gallery_shares_unlocked';

    public function show(Request $request, string $token): View
    {
        $shareToken = $this->resolveToken($token);

        if ($this->isLocked($request, $shareToken)) {
            return view('galleries.unlock', [
                'token' => $shareToken->token,
                'error' => null,
            ]);
        }

        $gallery = $this->galleryFor($shareToken);
        $photos = $this->photosFor($shareToken);
        $heroPhoto = $gallery?->coverPhoto ?? $photos->first();

        return view('galleries.share', [
            'token' => $shareToken->token,
            'title' => $this->titleFor($shareToken),
            'photos' => $photos,
            'downloadsLocked' => $this->downloadsLockedFor($shareToken),
            'storeEnabled' => (bool) $gallery?->store_enabled,
            'heroPhoto' => $heroPhoto !== null && $photos->contains('id', $heroPhoto->id) ? $heroPhoto : $photos->first(),
            'heroDate' => $gallery?->bookedJob?->event_date ?? $gallery?->created_at,
        ]);
    }

    public function unlock(Request $request, string $token): RedirectResponse|View
    {
        $shareToken = $this->resolveToken($token);

        if (! $shareToken->isPasswordProtected()) {
            return redirect()->route('galleries.share.show', $shareToken->token);
        }

        $validated = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($validated['password'], (string) $shareToken->password)) {
            return view('galleries.unlock', [
                'token' => $shareToken->token,
                'error' => 'That password is not correct.',
            ]);
        }

        $request->session()->push(self::SESSION_KEY, $shareToken->token);

        return redirect()->route('galleries.share.show', $shareToken->token);
    }

    public function photo(Request $request, string $token, string $photo): StreamedResponse
    {
        $shareToken = $this->resolveUnlockedToken($request, $token);
        $model = $this->photoWithin($shareToken, $photo);

        [$disk, $path] = $model->diskAndPathForVariant(PhotoVariant::Web, PhotoFormat::negotiate($request->header('Accept')));

        return Storage::disk($disk)->response($path, null, ['Vary' => 'Accept']);
    }

    public function downloadPhoto(Request $request, string $token, string $photo): StreamedResponse
    {
        $shareToken = $this->resolveUnlockedToken($request, $token);
        $this->ensureDownloadable($shareToken);
        $model = $this->photoWithin($shareToken, $photo);

        return Storage::disk($model->disk ?? 's3')->download($model->path, $model->downloadName());
    }

    public function downloadAll(Request $request, string $token, GalleryArchive $archive): BinaryFileResponse
    {
        $shareToken = $this->resolveUnlockedToken($request, $token);
        $this->ensureDownloadable($shareToken);
        $photos = $this->photosFor($shareToken);

        abort_if($photos->isEmpty(), 404);

        $filename = str($this->titleFor($shareToken))->slug()->value().'.zip';

        return $archive->download($photos, $filename);
    }

    private function resolveToken(string $token): ShareToken
    {
        $shareToken = ShareToken::query()->with('shareable')->where('token', $token)->first();

        abort_if($shareToken === null || $shareToken->isExpired() || $shareToken->shareable === null, 404);

        return $shareToken;
    }

    private function resolveUnlockedToken(Request $request, string $token): ShareToken
    {
        $shareToken = $this->resolveToken($token);

        abort_if($this->isLocked($request, $shareToken), 403);

        return $shareToken;
    }

    private function isLocked(Request $request, ShareToken $shareToken): bool
    {
        if (! $shareToken->isPasswordProtected()) {
            return false;
        }

        return ! in_array($shareToken->token, (array) $request->session()->get(self::SESSION_KEY, []), true);
    }

    /**
     * @return Collection<int, Photo>
     */
    private function photosFor(ShareToken $shareToken): Collection
    {
        $shareable = $shareToken->shareable;

        if ($shareable instanceof Album) {
            return $shareable->photos()->get();
        }

        if ($shareable instanceof Gallery) {
            return $shareable->orderedPhotos();
        }

        return new Collection;
    }

    private function photoWithin(ShareToken $shareToken, string $photoUuid): Photo
    {
        $shareable = $shareToken->shareable;

        $photo = match (true) {
            $shareable instanceof Album => $shareable->findPhotoByUuid($photoUuid),
            $shareable instanceof Gallery => $shareable->findPhotoByUuid($photoUuid),
            default => null,
        };

        abort_if($photo === null, 404);

        return $photo;
    }

    /**
     * Withhold full-resolution downloads when the underlying gallery's payment
     * gate is engaged (its owning client still owes a balance).
     */
    private function ensureDownloadable(ShareToken $shareToken): void
    {
        $shareable = $shareToken->shareable;

        $gallery = match (true) {
            $shareable instanceof Gallery => $shareable,
            $shareable instanceof Album => $shareable->gallery,
            default => null,
        };

        abort_if($gallery?->downloadsLocked() ?? false, 403);
    }

    private function galleryFor(ShareToken $shareToken): ?Gallery
    {
        $shareable = $shareToken->shareable;

        return match (true) {
            $shareable instanceof Gallery => $shareable,
            $shareable instanceof Album => $shareable->gallery,
            default => null,
        };
    }

    private function downloadsLockedFor(ShareToken $shareToken): bool
    {
        return $this->galleryFor($shareToken)?->downloadsLocked() ?? false;
    }

    private function titleFor(ShareToken $shareToken): string
    {
        $shareable = $shareToken->shareable;

        return match (true) {
            $shareable instanceof Album => $shareable->name,
            $shareable instanceof Gallery => $shareable->title,
            default => 'Gallery',
        };
    }
}
