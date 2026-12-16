<?php

namespace Tests\Feature;

use App\Mail\ContractSigned;
use App\Models\Client;
use App\Mail\OneTimeCodeMail;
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

    private function codeUrl(Contract $c): string
    {
        return URL::temporarySignedRoute('contracts.public.code', now()->addDay(), ['contract' => $c->uuid]);
    }

    private function requestCode(Contract $c): string
    {
        $code = null;
        $this->post($this->codeUrl($c))->assertRedirect();
        Mail::assertSent(OneTimeCodeMail::class, function ($m) use (&$code, $c) {
            $code = $m->code;

            return $m->hasTo($c->billableEmail());
        });

        return $code;
    }

    public function test_can_sign_without_login_with_emailed_code(): void
    {
        Mail::fake();
        $c = $this->contract();
        $code = $this->requestCode($c);

        $this->post($this->signUrl($c), ['signer_name' => 'Julia Luce', 'agreement' => '1', 'code' => $code])->assertRedirect();

        $c->refresh();
        $this->assertTrue($c->isSigned());
        $this->assertSame('Julia Luce', $c->signer_name);
        Mail::assertSent(ContractSigned::class);
    }

    public function test_wrong_or_missing_code_does_not_sign(): void
    {
        Mail::fake();
        $c = $this->contract();
        $code = $this->requestCode($c);
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post($this->signUrl($c), ['signer_name' => 'Julia', 'agreement' => '1', 'code' => $wrong])->assertSessionHas('sign_error');
        $this->post($this->signUrl($c), ['signer_name' => 'Julia', 'agreement' => '1'])->assertSessionHasErrors('code');
        $this->assertFalse($c->fresh()->isSigned());
    }

    public function test_code_locks_after_five_wrong_tries_and_is_single_use(): void
    {
        Mail::fake();
        $c = $this->contract();
        $code = $this->requestCode($c);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post($this->signUrl($c), ['signer_name' => 'J', 'agreement' => '1', 'code' => $wrong]);
        }
        $this->post($this->signUrl($c), ['signer_name' => 'J', 'agreement' => '1', 'code' => $code])->assertSessionHas('sign_error');
        $this->assertFalse($c->fresh()->isSigned());
    }

    public function test_send_limit_is_three_per_hour(): void
    {
        Mail::fake();
        $c = $this->contract();

        for ($i = 0; $i < 4; $i++) {
            $this->post($this->codeUrl($c));
        }
        Mail::assertSent(OneTimeCodeMail::class, 3);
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
