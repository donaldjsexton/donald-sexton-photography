<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ContractTemplate;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Payment;
use App\Services\Payments\PaymentResult;
use App\Services\Payments\SquareGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Mockery;
use Tests\TestCase;

class SquarePublicInvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_public_invoice_page_shows_card_form_without_login(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(fn ($m) => $m->shouldNotReceive('charge'));

        $this->get($this->showUrl($invoice))
            ->assertOk()
            ->assertSee('Pay now')
            ->assertSee('-container" style=', false)
            ->assertSee('square.js', false)
            ->assertSee("currencyCode: 'USD'", false)
            ->assertDontSee('coming soon');
    }

    public function test_public_page_hides_card_form_when_gateway_not_configured(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(function ($m) {
            $m->shouldReceive('isConfigured')->andReturnFalse();
            $m->shouldReceive('applicationId')->andReturnNull();
            $m->shouldReceive('locationId')->andReturnNull();
            $m->shouldReceive('isLive')->andReturnFalse();
        }, configured: false);

        $this->get($this->showUrl($invoice))->assertOk()->assertDontSee('Pay now');
    }

    public function test_unsigned_post_is_rejected(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(fn ($m) => $m->shouldNotReceive('charge'));

        $this->post(route('invoices.public.pay', ['invoice' => $invoice->uuid]), ['source_id' => 'cnon:x'])
            ->assertForbidden();
    }

    public function test_signed_post_pays_full_balance_and_marks_paid(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(function ($m) {
            $m->shouldReceive('charge')->once()->withArgs(fn ($inv, $src, $tok, $amt) => $amt === 45000)
                ->andReturn(PaymentResult::completed('sq-1', ['payment' => ['id' => 'sq-1']]));
        });

        $this->post($this->payUrl($invoice), ['source_id' => 'cnon:ok', 'amount_cents' => 45000])
            ->assertRedirect()
            ->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(45000, $invoice->amount_paid_cents);
    }

    public function test_deposit_installment_can_be_paid_alone(): void
    {
        $invoice = $this->invoice(45000);
        InvoiceInstallment::create(['invoice_id' => $invoice->id, 'sequence' => 1, 'label' => 'Deposit', 'amount_cents' => 15000, 'amount_paid_cents' => 0, 'status' => InvoiceInstallment::STATUS_PENDING, 'due_date' => now()->addDay()]);
        InvoiceInstallment::create(['invoice_id' => $invoice->id, 'sequence' => 2, 'label' => 'Balance', 'amount_cents' => 30000, 'amount_paid_cents' => 0, 'status' => InvoiceInstallment::STATUS_PENDING, 'due_date' => now()->addDays(10)]);

        $this->gateway(function ($m) {
            $m->shouldReceive('charge')->once()->withArgs(fn ($inv, $src, $tok, $amt) => $amt === 15000)
                ->andReturn(PaymentResult::completed('sq-dep'));
        });

        $this->post($this->payUrl($invoice), ['source_id' => 'cnon:ok', 'amount_cents' => 15000])
            ->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->status);
        $this->assertSame(30000, $invoice->amountDueCents());
        $this->assertSame(InvoiceInstallment::STATUS_PAID, $invoice->installments()->where('sequence', 1)->first()->status);
        $this->assertSame(InvoiceInstallment::STATUS_PENDING, $invoice->installments()->where('sequence', 2)->first()->status);
    }

    public function test_arbitrary_amount_is_rejected_without_charging(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(fn ($m) => $m->shouldNotReceive('charge'));

        $this->post($this->payUrl($invoice), ['source_id' => 'cnon:ok', 'amount_cents' => 100])
            ->assertSessionHas('status_error');

        $this->assertSame(0, $invoice->payments()->count());
    }

    public function test_failed_attempt_is_stored_and_not_counted(): void
    {
        $invoice = $this->invoice(45000);
        $this->gateway(fn ($m) => $m->shouldReceive('charge')->once()->andReturn(PaymentResult::failed('Card declined.')));

        $this->post($this->payUrl($invoice), ['source_id' => 'cnon:bad'])
            ->assertSessionHas('status_error', 'Payment failed: Card declined.');

        $payment = $invoice->payments()->first();
        $this->assertSame(Payment::STATUS_FAILED, $payment->status);
        $this->assertSame('Card declined.', $payment->failure_reason);
        $this->assertSame(0, $invoice->fresh()->amount_paid_cents);
    }

    public function test_install_portrait_template_command_is_additive_and_idempotent(): void
    {
        $this->artisan('contracts:install-portrait-template')->assertSuccessful();
        $this->artisan('contracts:install-portrait-template')->assertSuccessful();

        $this->assertSame(1, ContractTemplate::query()->where('name', 'Portrait Session Agreement')->count());
        $this->assertFalse((bool) ContractTemplate::query()->where('name', 'Portrait Session Agreement')->first()->is_default);
    }

    private function invoice(int $total): Invoice
    {
        $client = Client::factory()->create();

        return Invoice::factory()->sent()->create([
            'billable_type' => Client::class, 'billable_id' => $client->id,
            'currency' => 'USD', 'total_cents' => $total, 'amount_paid_cents' => 0,
        ]);
    }

    private function showUrl(Invoice $invoice): string
    {
        return URL::temporarySignedRoute('invoices.public.show', now()->addDay(), ['invoice' => $invoice->uuid]);
    }

    private function payUrl(Invoice $invoice): string
    {
        return URL::temporarySignedRoute('invoices.public.pay', now()->addHour(), ['invoice' => $invoice->uuid]);
    }

    private function gateway(callable $configure, bool $configured = true): void
    {
        $mock = Mockery::mock(SquareGateway::class);
        if ($configured) {
            $mock->shouldReceive('isConfigured')->andReturnTrue();
            $mock->shouldReceive('applicationId')->andReturn('app-id');
            $mock->shouldReceive('locationId')->andReturn('loc-id');
            $mock->shouldReceive('isLive')->andReturnFalse();
            $mock->shouldReceive('mode')->andReturn('sandbox');
        }
        $configure($mock);
        $this->app->instance(SquareGateway::class, $mock);
    }
}
