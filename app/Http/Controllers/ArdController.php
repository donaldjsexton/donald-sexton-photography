<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Read-only agent resource discovery document. Lists public, crawlable
 * resources only; nothing here mutates state or exposes private data.
 */
class ArdController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'version' => '1',
            'name' => 'Donald Sexton Photography',
            'description' => 'Documentary wedding photography in Clearwater, Tampa, St. Petersburg, Sarasota and across Florida.',
            'url' => route('home'),
            'access' => 'read-only',
            'resources' => [
                ['name' => 'llms.txt', 'type' => 'text/plain', 'url' => route('llms')],
                ['name' => 'sitemap', 'type' => 'application/xml', 'url' => route('sitemap')],
                ['name' => 'weddings', 'type' => 'text/html', 'url' => route('weddings.index')],
                ['name' => 'collections', 'type' => 'text/html', 'url' => route('collections.index')],
                ['name' => 'journal', 'type' => 'text/html', 'url' => route('journal.index')],
                ['name' => 'venues', 'type' => 'text/html', 'url' => route('venues.index')],
                ['name' => 'inquiry', 'type' => 'text/html', 'url' => route('inquiry.create')],
            ],
        ])->header('Cache-Control', 'public, max-age=3600');
    }
}
