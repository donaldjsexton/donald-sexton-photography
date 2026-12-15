<?php

namespace App\Http\Controllers;

use App\Http\Requests\Portal\SignContractRequest;
use App\Mail\ContractSigned;
use App\Models\Contract;
use App\Services\Invoicing\InvoicePdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use App\Services\Contracts\ContractPdfRenderer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractPublicController extends Controller
{
    public function show(Request $request, string $contract): View
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();

        if ($model->viewed_at === null) {
            $model->forceFill(['viewed_at' => now()])->save();
        }

        $model->load(['billable', 'bookedJob', 'invoice']);

        return view('contracts.public', [
            'contract' => $model,
            'payUrl' => $model->isSigned() && $model->invoice && ! $model->invoice->isPaid()
                ? app(InvoicePdfRenderer::class)->signedPayUrl($model->invoice)
                : null,
        ]);
    }

    /** E-sign from the emailed signed link: no portal login needed. */
    public function sign(SignContractRequest $request, string $contract): RedirectResponse
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();

        if (! $model->isAwaitingSignature()) {
            return $this->back($model, 'This contract is no longer awaiting a signature.');
        }

        if ($model->hasExpired()) {
            return $this->back($model, 'This offer has expired. Please reach out to renegotiate.');
        }

        $model->forceFill([
            'status' => Contract::STATUS_SIGNED,
            'signer_name' => $request->validated('signer_name'),
            'signer_email' => $model->billableEmail(),
            'signer_ip' => $request->ip(),
            'signer_user_agent' => substr((string) $request->userAgent(), 0, 512),
            'signed_at' => now(),
        ])->save();

        Mail::to(config('payments.business.email') ?: config('mail.from.address'))
            ->send(new ContractSigned(contract: $model));

        return $this->back($model, 'Thank you, your agreement is signed.');
    }

    private function back(Contract $model, string $message): RedirectResponse
    {
        $url = URL::temporarySignedRoute(
            'contracts.public.show',
            now()->addDays((int) config('contracts.signed_url_ttl_days', 90)),
            ['contract' => $model->uuid],
        );

        return redirect($url)->with('status', $message);
    }

    public function downloadPdf(Request $request, string $contract, ContractPdfRenderer $renderer)
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();

        return $renderer->build($model)->download();
    }
}
