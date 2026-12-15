<?php

namespace Tests\Feature;

use App\Mail\ContractSigned;
use App\Models\Client;
use App\Models\Contract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ContractPublicSignTest extends TestCase
{
    use RefreshDatabase;

    private function contract(): Contract
    {
        $client = Client::factory()->create();

        return Contract::factory()->sent()->create([
            'billable_type' => Client::class, 'billable_id' => $client->id,
        ]);
    }

    private function signUrl(Contract $c): string
    {
        return URL::temporarySignedRoute('contracts.public.sign', now()->addDay(), ['contract' => $c->uuid]);
    }

    public function test_signed_link_shows_sign_form_without_login(): void
    {
        $c = $this->contract();
        $url = URL::temporarySignedRoute('contracts.public.show', now()->addDay(), ['contract' => $c->uuid]);

        $this->get($url)->assertOk()->assertSee('Sign agreement')->assertDontSee('Sign in to sign');
    }

    public function test_can_sign_without_login(): void
    {
        Mail::fake();
        $c = $this->contract();

        $this->post($this->signUrl($c), ['signer_name' => 'Julia Luce', 'agreement' => '1'])->assertRedirect();

        $c->refresh();
        $this->assertTrue($c->isSigned());
        $this->assertSame('Julia Luce', $c->signer_name);
        Mail::assertSent(ContractSigned::class);
    }

    public function test_unsigned_url_is_rejected(): void
    {
        $c = $this->contract();

        $this->post(route('contracts.public.sign', ['contract' => $c->uuid]), ['signer_name' => 'X', 'agreement' => '1'])->assertForbidden();
        $this->assertFalse($c->fresh()->isSigned());
    }

    public function test_requires_name_and_agreement(): void
    {
        $c = $this->contract();

        $this->post($this->signUrl($c), ['signer_name' => ''])->assertSessionHasErrors(['signer_name', 'agreement']);
        $this->assertFalse($c->fresh()->isSigned());
    }
}
