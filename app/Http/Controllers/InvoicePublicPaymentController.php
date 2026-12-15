<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Payments\InvoicePaymentProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Card payment from the emailed invoice link. The POST URL is signed when the
 * public invoice page renders, so only someone who opened the invoice page can
 * pay it; no portal login is needed.
 */
class InvoicePublicPaymentController extends Controller
{
    public function store(Request $request, string $invoice, InvoicePaymentProcessor $processor): RedirectResponse
    {
        $model = Invoice::where('uuid', $invoice)->firstOrFail();

        $back = URL::temporarySignedRoute('invoices.public.show', now()->addDays(
            (int) config('payments.invoice_signed_url_ttl_days', 90)
        ), ['invoice' => $model->uuid]);

        if (! $model->canPayOnline()) {
            return redirect($back)->with('status_error', 'This invoice cannot be paid online.');
        }

        $data = $request->validate([
            'source_id' => ['required', 'string'],
            'verification_token' => ['nullable', 'string'],
            'amount_cents' => ['nullable', 'integer', 'min:1'],
        ]);

        $outcome = $processor->pay(
            $model,
            $data['source_id'],
            $data['verification_token'] ?? null,
            isset($data['amount_cents']) ? (int) $data['amount_cents'] : null,
        );

        return redirect($back)->with($outcome['ok'] ? 'status' : 'status_error', $outcome['message']);
    }
}
