<?php

namespace App\Http\Controllers;

use App\Http\Requests\Portal\SignContractRequest;
use App\Mail\ContractSigned;
use App\Models\Contract;
use App\Services\Auth\OneTimeCodeService;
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

    /** Email a 6-digit code to the client's email on file. */
    public function sendCode(string $contract, OneTimeCodeService $codes): RedirectResponse
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();
        $email = (string) $model->billableEmail();

        if (! $model->isAwaitingSignature() || $email === '') {
            return $this->back($model, 'This contract is not open for signing.');
        }

        $ok = $codes->issue($email, 'sign:'.$model->uuid, 'sign your agreement');

        return $this->back($model, $ok
            ? 'We emailed a 6-digit code to '.OneTimeCodeService::mask($email).'. Enter it below to sign.'
            : 'Too many codes requested. Please try again in an hour.');
    }

    /** E-sign from the emailed signed link: no portal login, but an emailed code is required. */
    public function sign(SignContractRequest $request, string $contract, OneTimeCodeService $codes): RedirectResponse
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();

        if (! $model->isAwaitingSignature()) {
            return $this->back($model, 'This contract is no longer awaiting a signature.');
        }

        if ($model->hasExpired()) {
            return $this->back($model, 'This offer has expired. Please reach out to renegotiate.');
        }

        $request->validate(['code' => ['required', 'string']], ['code.required' => 'Enter the 6-digit code we emailed you.']);

        if (! $codes->verify((string) $model->billableEmail(), 'sign:'.$model->uuid, (string) $request->input('code'))) {
            return $this->back($model, 'That code is wrong or has expired. Request a new one.', true);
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

    private function back(Contract $model, string $message, bool $error = false): RedirectResponse
    {
        $url = URL::temporarySignedRoute(
            'contracts.public.show',
            now()->addDays((int) config('contracts.signed_url_ttl_days', 90)),
            ['contract' => $model->uuid],
        );

        return redirect($url)->with($error ? 'sign_error' : 'status', $message)->withInput();
    }

    public function downloadPdf(Request $request, string $contract, ContractPdfRenderer $renderer)
    {
        $model = Contract::where('uuid', $contract)->firstOrFail();

        return $renderer->build($model)->download();
    }
}
