<?php

namespace Tests\Feature;

use App\Mail\OneTimeCodeMail;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PortalCodeLoginTest extends TestCase
{
    use RefreshDatabase;

    private function sentCode(): ?string
    {
        $code = null;
        Mail::assertSent(OneTimeCodeMail::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });

        return $code;
    }

    public function test_client_without_password_can_log_in_with_code(): void
    {
        Mail::fake();
        $client = Client::factory()->create(['email' => 'julia@example.com', 'password' => null]);

        $this->post(route('portal.login.code'), ['email' => 'julia@example.com'])->assertRedirect(route('portal.login.code.show', ['email' => 'julia@example.com']));
        $code = $this->sentCode();

        $this->post(route('portal.login.code.verify'), ['email' => 'julia@example.com', 'code' => $code])
            ->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_unknown_email_gets_same_response_and_no_mail(): void
    {
        Mail::fake();

        $this->post(route('portal.login.code'), ['email' => 'nobody@example.com'])
            ->assertRedirect(route('portal.login.code.show', ['email' => 'nobody@example.com']));
        Mail::assertNothingSent();
    }

    public function test_wrong_code_does_not_log_in(): void
    {
        Mail::fake();
        Client::factory()->create(['email' => 'julia@example.com']);

        $this->post(route('portal.login.code'), ['email' => 'julia@example.com']);
        $code = $this->sentCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post(route('portal.login.code.verify'), ['email' => 'julia@example.com', 'code' => $wrong])
            ->assertSessionHasErrors('code');
        $this->assertGuest('client');
    }

    public function test_password_login_still_works(): void
    {
        Client::factory()->create(['email' => 'pw@example.com', 'password' => 'secret-pass-123']);

        $this->post(route('portal.login.store'), ['email' => 'pw@example.com', 'password' => 'secret-pass-123'])
            ->assertRedirect(route('portal.dashboard'));
    }
}
