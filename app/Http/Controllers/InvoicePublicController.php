<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\Invoicing\InvoicePdfRenderer;
use App\Services\Payments\InvoicePaymentProcessor;
use App\Services\Payments\SquareGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class InvoicePublicController extends Controller
{
    public function show(Request $request, string $invoice, SquareGateway $square, InvoicePaymentProcessor $processor): View
    {
        $model = Invoice::where('uuid', $invoice)->firstOrFail();

        if ($model->viewed_at === null) {
            $model->forceFill(['viewed_at' => now()])->save();
        }

        $model->load(['billable', 'lineItems', 'installments', 'payments']);
        $payable = $model->canPayOnline() && $square->isConfigured();

        return view('invoices.public', [
            'invoice' => $model,
            'squareEnabled' => $payable,
            'squareApplicationId' => $square->applicationId(),
            'squareLocationId' => $square->locationId(),
            'squareSdkUrl' => $square->isLive()
                ? 'https://web.squarecdn.com/v1/square.js'
                : 'https://sandbox.web.squarecdn.com/v1/square.js',
            'payOptions' => $payable ? $processor->options($model) : [],
            'payAction' => $payable
                ? URL::temporarySignedRoute('invoices.public.pay', now()->addHours(6), ['invoice' => $model->uuid])
                : null,
        ]);
    }

    public function downloadPdf(Request $request, string $invoice, InvoicePdfRenderer $renderer)
    {
        $model = Invoice::where('uuid', $invoice)->firstOrFail();

        return $renderer->build($model)->download();
    }
}
