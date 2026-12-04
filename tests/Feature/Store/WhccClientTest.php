<?php

namespace Tests\Feature\Store;

use App\Services\Whcc\WhccClient;
use App\Services\Whcc\WhccException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhccClientTest extends TestCase
{
    private const HOST = 'https://apis-stage.whcc.com/api';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.whcc.key' => 'test-key', 'services.whcc.base_url' => self::HOST, 'services.whcc.version' => '2026-10']);
    }

    public function test_catalog_sends_auth_and_version_headers(): void
    {
        Http::fake([self::HOST.'/v1/catalog/products*' => Http::response(['totalCount' => 1, 'products' => [['ref' => 'photo-print']]])]);

        $data = (new WhccClient)->catalog(['limit' => 200]);

        $this->assertSame('photo-print', $data['products'][0]['ref']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-key')
            && $r->hasHeader('WHCC-API-Version', '2026-10')
            && str_contains($r->url(), 'limit=200'));
    }

    public function test_build_product_posts_selections_and_returns_item(): void
    {
        Http::fake([self::HOST.'/v1/commerce/configured-products' => Http::response(
            ['items' => [['configuredProductId' => 'CF_1', 'status' => 'pending']]], 202)]);

        $item = (new WhccClient)->buildProduct('photo-print', ['size' => '5x7'], 'https://example.test/a.jpg', 2);

        $this->assertSame('CF_1', $item['configuredProductId']);
        Http::assertSent(function (Request $r) {
            $p = $r['configuredProducts'][0];

            return $p['productId'] === 'photo-print'
                && $p['selections']['quantity'] === 2
                && $p['images'][0]['url'] === 'https://example.test/a.jpg';
        });
    }

    public function test_poll_products(): void
    {
        Http::fake([self::HOST.'/v1/commerce/configured-products*' => Http::response(['items' => [['configuredProductId' => 'CF_1', 'status' => 'ready']]])]);

        $items = (new WhccClient)->pollProducts(['CF_1', 'CF_2']);

        $this->assertSame('ready', $items[0]['status']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'ids=CF_1,CF_2'));
    }

    public function test_calculate_with_and_without_address(): void
    {
        Http::fake([self::HOST.'/v1/commerce/submissions/calculate' => Http::response(['validation' => ['isValidForSubmit' => true]])]);
        $items = [['configuredProductId' => 'CF_1', 'quantity' => 1]];
        $address = ['name' => 'A B', 'addr1' => '1 Main', 'city' => 'Tampa', 'state' => 'FL', 'zip' => '33602'];

        $client = new WhccClient;
        $client->calculate($items);
        $client->calculate($items, $address, 'dropship_lowest_cost');

        Http::assertSent(fn (Request $r) => ! isset($r['shipping']['address']) && ! $r->hasHeader('Idempotency-Key'));
        Http::assertSent(fn (Request $r) => ($r['shipping']['address']['country'] ?? null) === 'US'
            && $r['shipping']['priority'] === 'dropship_lowest_cost');
    }

    public function test_submit_sends_idempotency_key_and_reference(): void
    {
        Http::fake([self::HOST.'/v1/commerce/submissions' => Http::response(['id' => 'SUB_1', 'status' => 'accepted'], 201)]);

        $res = (new WhccClient)->submitOrder(
            [['configuredProductId' => 'CF_1', 'quantity' => 1]],
            ['name' => 'A B', 'addr1' => '1 Main', 'city' => 'Tampa', 'state' => 'FL', 'zip' => '33602'],
            str_repeat('R', 40),
            'order-uuid-1',
        );

        $this->assertSame('SUB_1', $res['id']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Idempotency-Key', 'order-uuid-1')
            && strlen($r['reference']) === 32);
    }

    public function test_api_errors_raise_exception_with_status(): void
    {
        Http::fake([self::HOST.'/*' => Http::response(['message' => 'bad request'], 400)]);

        try {
            (new WhccClient)->calculate([['configuredProductId' => 'CF_1', 'quantity' => 1]]);
            $this->fail('Expected WhccException');
        } catch (WhccException $e) {
            $this->assertSame(400, $e->status);
            $this->assertStringContainsString('bad request', $e->getMessage());
        }
    }

    public function test_missing_key_throws_without_calling_api(): void
    {
        Http::fake();
        config(['services.whcc.key' => null]);

        $this->expectException(WhccException::class);
        try {
            (new WhccClient)->catalog();
        } finally {
            Http::assertNothingSent();
        }
    }
}
