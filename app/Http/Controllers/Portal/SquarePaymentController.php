<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\Payments\InvoicePaymentProcessor;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SquarePaymentController extends Controller
{
    public function store(Request $request, string $invoice, InvoicePaymentProcessor $processor): RedirectResponse
    {
        $invoiceModel = $this->locate($invoice);

        $data = $request->validate([
            'source_id' => ['required', 'string'],
            'verification_token' => ['nullable', 'string'],
            'amount_cents' => ['nullable', 'integer', 'min:1'],
        ]);

        $outcome = $processor->pay(
            $invoiceModel,
            $data['source_id'],
            $data['verification_token'] ?? null,
            isset($data['amount_cents']) ? (int) $data['amount_cents'] : null,
        );

        if (! $outcome['ok']) {
            return back()->with('status_error', $outcome['message']);
        }

        return redirect()
            ->route('portal.invoices.show', ['invoice' => $invoiceModel->uuid])
            ->with('status', $outcome['message']);
    }

    private function locate(string $uuid): Invoice
    {
        $client = Portal::user();

        if (! $client instanceof Client) {
            throw new NotFoundHttpException;
        }

        $invoice = Invoice::where('uuid', $uuid)
            ->where('billable_type', Client::class)
            ->where('billable_id', $client->id)
            ->whereNotIn('status', [Invoice::STATUS_DRAFT, Invoice::STATUS_VOID])
            ->first();

        if (! $invoice) {
            throw new NotFoundHttpException;
        }

        return $invoice;
    }
}
