<?php

namespace App\Services\Whcc;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the WHCC commerce API. Auth is a static bearer key (no OAuth
 * token exchange); the key is read from config and never logged.
 */
class WhccClient
{
    public function __construct(
        private readonly ?string $key = null,
        private readonly ?string $baseUrl = null,
        private readonly ?string $version = null,
    ) {}

    public function isConfigured(): bool
    {
        return (string) ($this->key ?? config('services.whcc.key')) !== '';
    }

    /**
     * @param  array<string, mixed>  $query  e.g. category, q, limit, cursor
     * @return array<string, mixed>
     */
    public function catalog(array $query = []): array
    {
        return $this->decode($this->http()->retry(2, 300, null, false)->get('/v1/catalog/products', $query));
    }

    /**
     * Create a configured product (non-idempotent: store the returned id per cart line).
     *
     * @param  array<string, scalar>  $selections
     * @return array<string, mixed> the first created item (configuredProductId, status, unitPrice...)
     */
    public function buildProduct(string $productId, array $selections, string $imageUrl, int $quantity = 1): array
    {
        $data = $this->decode($this->http()->post('/v1/commerce/configured-products', [
            'configuredProducts' => [[
                'productId' => $productId,
                'selections' => $selections + ['quantity' => $quantity],
                'images' => [['url' => $imageUrl, 'printUrl' => $imageUrl]],
            ]],
        ]));

        $item = ($data['items'] ?? $data['configuredProducts'] ?? [])[0] ?? null;
        if (! is_array($item) || empty($item['configuredProductId'])) {
            throw new WhccException('WHCC build returned no configured product.', 200, $data);
        }

        return $item;
    }

    /**
     * @param  list<string>  $ids
     * @return list<array<string, mixed>>
     */
    public function pollProducts(array $ids): array
    {
        $data = $this->decode($this->http()->retry(2, 300, null, false)
            ->get('/v1/commerce/configured-products?ids='.implode(',', $ids)));

        return $data['items'] ?? $data['configuredProducts'] ?? [];
    }

    /**
     * Price, shipping and tax. Omit $address for a cart-stage product-only price.
     *
     * @param  list<array{configuredProductId: string, quantity: int}>  $items
     * @param  array<string, string>|null  $address  name, addr1, city, state, zip, country
     * @return array<string, mixed>
     */
    public function calculate(array $items, ?array $address = null, ?string $priority = null): array
    {
        return $this->decode($this->http()->retry(2, 300, null, false)
            ->post('/v1/commerce/submissions/calculate', $this->submissionBody($items, $address, $priority)));
    }

    /**
     * Submit an order. WHCC bills the account on file at submit, so only call this
     * after our own approval step. The idempotency key is required and must be
     * reused for any retry of the same order.
     *
     * @param  list<array{configuredProductId: string, quantity: int}>  $items
     * @param  array<string, string>  $address
     * @return array<string, mixed>
     */
    public function submitOrder(array $items, array $address, string $reference, string $idempotencyKey, ?string $priority = null): array
    {
        $body = $this->submissionBody($items, $address, $priority);
        $body['reference'] = substr($reference, 0, 32);

        return $this->decode($this->http()->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->post('/v1/commerce/submissions', $body));
    }

    /**
     * @return array<string, mixed>
     */
    public function getSubmission(string $id): array
    {
        return $this->decode($this->http()->retry(2, 300, null, false)->get('/v1/commerce/submissions/'.$id));
    }

    /**
     * @param  list<array{configuredProductId: string, quantity: int}>  $items
     * @param  array<string, string>|null  $address
     * @return array<string, mixed>
     */
    private function submissionBody(array $items, ?array $address, ?string $priority): array
    {
        $shipping = ['type' => 'dropship'];
        if ($priority !== null) {
            $shipping['priority'] = $priority;
        }
        if ($address !== null) {
            $shipping['address'] = $address + ['country' => 'US'];
        }

        return ['items' => $items, 'shipping' => $shipping];
    }

    private function http(): PendingRequest
    {
        $key = $this->key ?? config('services.whcc.key');
        if ((string) $key === '') {
            throw new WhccException('WHCC_API_KEY is not configured.');
        }

        return Http::baseUrl($this->baseUrl ?? config('services.whcc.base_url'))
            ->withToken($key)
            ->withHeaders(['WHCC-API-Version' => $this->version ?? config('services.whcc.version')])
            ->acceptJson()
            ->asJson()
            ->timeout(30);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $body = $response->json() ?? [];

        if ($response->failed()) {
            $message = is_array($body) ? (string) ($body['message'] ?? $body['error'] ?? 'request failed') : 'request failed';
            throw new WhccException('WHCC API error ('.$response->status().'): '.$message, $response->status(), is_array($body) ? $body : []);
        }

        return is_array($body) ? $body : [];
    }
}
