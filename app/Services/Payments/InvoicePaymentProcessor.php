<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Shared Square checkout flow for the portal and the signed public invoice
 * page: validates the amount, charges, records the payment (or the failed
 * attempt) and applies it to installments.
 */
class InvoicePaymentProcessor
{
    /** Smallest amount Square lets us charge in a single payment, in cents. */
    private const MIN_CENTS = 100;

    public function __construct(private readonly SquareGateway $gateway) {}

    /**
     * Amounts a payer may choose: the full balance, plus the next unpaid
     * installment (for example the deposit) when it is smaller.
     *
     * @return array<int, array{cents: int, label: string}>
     */
    public function options(Invoice $invoice): array
    {
        $due = $invoice->amountDueCents();
        if ($due <= 0) {
            return [];
        }

        $options = [];
        $next = $this->nextInstallment($invoice);

        if ($next !== null) {
            $remaining = $next->amount_cents - (int) $next->amount_paid_cents;
            if ($remaining >= self::MIN_CENTS && $remaining < $due) {
                $options[] = [
                    'cents' => $remaining,
                    'label' => ($next->label ?: 'Installment '.$next->sequence),
                ];
            }
        }

        $options[] = ['cents' => $due, 'label' => 'Full balance'];

        return $options;
    }

    public function isAllowedAmount(Invoice $invoice, int $cents): bool
    {
        foreach ($this->options($invoice) as $option) {
            if ($option['cents'] === $cents) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function pay(Invoice $invoice, string $sourceId, ?string $verificationToken, ?int $amountCents = null): array
    {
        if (! $this->gateway->isConfigured()) {
            return ['ok' => false, 'message' => 'Online payments are not currently available. Please contact us to pay.'];
        }

        if ($invoice->amountDueCents() <= 0) {
            return ['ok' => true, 'message' => 'This invoice is already paid.'];
        }

        $amountCents ??= $invoice->amountDueCents();

        if (! $this->isAllowedAmount($invoice, $amountCents)) {
            return ['ok' => false, 'message' => 'That payment amount is not available for this invoice. Please reload the page and try again.'];
        }

        $result = $this->gateway->charge($invoice, $sourceId, $verificationToken, $amountCents);

        if (! $result->success) {
            $this->recordFailure($invoice, $amountCents, $result);

            return [
                'ok' => false,
                'message' => $result->failureReason === SquareGateway::UNAVAILABLE_MESSAGE
                    ? $result->failureReason
                    : 'Payment failed: '.$result->failureReason,
            ];
        }

        if (Payment::findByGatewayPaymentId(Payment::GATEWAY_SQUARE, $result->gatewayPaymentId)) {
            return ['ok' => true, 'message' => 'Payment already recorded. Thank you!'];
        }

        DB::transaction(function () use ($invoice, $result, $amountCents) {
            $invoice->payments()->create([
                'gateway' => Payment::GATEWAY_SQUARE,
                'mode' => $this->gateway->mode(),
                'status' => Payment::STATUS_COMPLETED,
                'amount_cents' => $amountCents,
                'currency' => $invoice->currency,
                'gateway_payment_id' => $result->gatewayPaymentId,
                'gateway_order_id' => $result->gatewayOrderId,
                'received_at' => now(),
                'payload' => $result->payload,
            ]);

            $invoice->syncStatusFromPayments();
            $this->applyToInstallments($invoice, $amountCents);
        });

        return ['ok' => true, 'message' => 'Payment received. Thank you!'];
    }

    private function recordFailure(Invoice $invoice, int $amountCents, PaymentResult $result): void
    {
        try {
            $invoice->payments()->create([
                'gateway' => Payment::GATEWAY_SQUARE,
                'mode' => $this->gateway->mode(),
                'status' => Payment::STATUS_FAILED,
                'amount_cents' => $amountCents,
                'currency' => $invoice->currency,
                'failure_reason' => mb_substr((string) $result->failureReason, 0, 500),
                'received_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Spread a payment over the unpaid installments in sequence order.
     */
    private function applyToInstallments(Invoice $invoice, int $amountCents): void
    {
        $left = $amountCents;

        $installments = $invoice->installments()
            ->whereNotIn('status', [InvoiceInstallment::STATUS_PAID, InvoiceInstallment::STATUS_VOID])
            ->orderBy('sequence')
            ->get();

        foreach ($installments as $installment) {
            if ($left <= 0) {
                break;
            }

            $room = $installment->amount_cents - (int) $installment->amount_paid_cents;
            $apply = min($room, $left);
            $left -= $apply;

            $paid = (int) $installment->amount_paid_cents + $apply;
            $installment->forceFill([
                'amount_paid_cents' => $paid,
                'status' => $paid >= $installment->amount_cents
                    ? InvoiceInstallment::STATUS_PAID
                    : InvoiceInstallment::STATUS_PARTIALLY_PAID,
                'paid_at' => $paid >= $installment->amount_cents ? ($installment->paid_at ?? now()) : $installment->paid_at,
            ])->save();
        }

        if ($invoice->fresh()->isPaid()) {
            $invoice->installments()
                ->whereNotIn('status', [InvoiceInstallment::STATUS_PAID, InvoiceInstallment::STATUS_VOID])
                ->get()
                ->each(fn (InvoiceInstallment $i) => $i->forceFill([
                    'amount_paid_cents' => $i->amount_cents,
                    'status' => InvoiceInstallment::STATUS_PAID,
                    'paid_at' => $i->paid_at ?? now(),
                ])->save());
        }
    }

    private function nextInstallment(Invoice $invoice): ?InvoiceInstallment
    {
        return $invoice->installments()
            ->whereNotIn('status', [InvoiceInstallment::STATUS_PAID, InvoiceInstallment::STATUS_VOID])
            ->orderBy('sequence')
            ->first();
    }
}
