<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contract {{ $contract->number }} — {{ config('payments.business.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        :root { color-scheme: light; }
        body { margin: 0; font-family: 'Helvetica Neue', Arial, sans-serif; color: #2d1d15; background: #f6efe6; }
        .doc-shell { max-width: 820px; margin: 0 auto; padding: 32px 20px; }
        .doc-card { background: #fff; border: 1px solid #e7d8c5; border-radius: 12px; padding: 32px; }
        .doc-card__header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid #e7d8c5; }
        .doc-card__brand h1 { margin: 0; font-size: 22px; letter-spacing: 0.04em; }
        .meta { color: #6b5446; font-size: 13px; line-height: 1.5; }
        .doc-card__meta { text-align: right; }
        .doc-card__meta strong { display: block; font-size: 22px; }
        .pill { display: inline-block; padding: 4px 12px; border-radius: 999px; background: #f1e7da; color: #6b5446; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; margin-top: 8px; }
        .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 16px; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; min-height: 44px; line-height: 24px; box-sizing: border-box; }
        .btn-primary { background: #2d1d15; color: #fff; }
        .btn-secondary { background: transparent; color: #2d1d15; border: 1px solid #2d1d15; }
        .stack > * + * { margin-top: 24px; }
        .body-copy { white-space: pre-line; line-height: 1.65; font-size: 14px; }
        h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; color: #6b5446; margin: 0 0 8px; }
        @media (max-width: 600px) {
            .doc-card { padding: 20px; border-radius: 8px; }
            .doc-card__header { flex-direction: column; align-items: flex-start; }
            .doc-card__meta { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="doc-shell">
        <div class="doc-card stack">
            <div class="doc-card__header">
                <div class="doc-card__brand">
                    <h1>{{ config('payments.business.name') }}</h1>
                    <p class="meta">
                        @if ($email = config('payments.business.email')){{ $email }}<br>@endif
                        @if ($phone = config('payments.business.phone')){{ $phone }}@endif
                    </p>
                </div>
                <div class="doc-card__meta">
                    <strong>{{ $contract->number }}</strong>
                    <span class="meta">Issued {{ $contract->issue_date?->format('M j, Y') }}</span>
                    @if ($contract->expires_at)
                        <br><span class="meta">Offer expires {{ $contract->expires_at->format('M j, Y') }}</span>
                    @endif
                    <div class="pill">{{ \App\Models\Contract::statusOptions()[$contract->status] ?? $contract->status }}</div>
                </div>
            </div>

            <div>
                <h3>Between</h3>
                <p style="margin:0;"><strong>{{ config('payments.business.name') }}</strong></p>
                <p style="margin:6px 0 0;"><strong>{{ $contract->billableName() }}</strong><br>
                <span class="meta">{{ $contract->billableEmail() }}</span></p>
            </div>

            <div>
                <h3>{{ $contract->title }}</h3>
                <div class="body-copy">{{ $contract->body }}</div>
            </div>

            @if ($contract->isSigned())
                <div>
                    <h3>Signature</h3>
                    <p style="margin:0;"><strong>{{ $contract->signer_name }}</strong></p>
                    <p class="meta" style="margin:6px 0 0;">
                        Signed {{ $contract->signed_at?->format('M j, Y g:i a') }}
                    </p>
                </div>
            @endif

            <div class="actions">
                <a class="btn btn-secondary" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('contracts.public.pdf', now()->addDays((int) config('contracts.signed_url_ttl_days', 90)), ['contract' => $contract->uuid]) }}">Download PDF</a>
                @if (! empty($payUrl))
                    <a class="btn btn-primary" href="{{ $payUrl }}">Continue to invoice</a>
                @endif
            </div>

            @if (session('status'))
                <p style="margin:0; padding:12px 16px; background:#eef6ea; border-radius:8px; font-size:14px;">{{ session('status') }}</p>
            @endif
            @if (session('sign_error'))
                <div style="padding:12px 16px; background:#fbeaea; border-radius:8px; font-size:14px;">{{ session('sign_error') }}</div>
            @endif
            @if ($errors->any())
                <div style="padding:12px 16px; background:#fbeaea; border-radius:8px; font-size:14px;">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            @if ($contract->isAwaitingSignature() && ! $contract->hasExpired())
                <form method="POST" action="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('contracts.public.code', now()->addDays((int) config('contracts.signed_url_ttl_days', 90)), ['contract' => $contract->uuid]) }}">
                    @csrf
                    <h3>Step 1: verify it's you</h3>
                    <p class="meta" style="margin:0 0 12px;">We'll email a 6-digit code to {{ \App\Services\Auth\OneTimeCodeService::mask((string) $contract->billableEmail()) }}.</p>
                    <button type="submit" class="btn btn-secondary" style="cursor:pointer; background:transparent;">Email me a code</button>
                </form>

                <form method="POST" action="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('contracts.public.sign', now()->addDays((int) config('contracts.signed_url_ttl_days', 90)), ['contract' => $contract->uuid]) }}">
                    @csrf
                    <h3>Step 2: sign this agreement</h3>
                    <p class="meta" style="margin:0 0 12px;">Type your full legal name to sign. We record the signature with a timestamp.</p>
                    <input type="text" name="signer_name" maxlength="255" required autocomplete="name" value="{{ old('signer_name', $contract->billableName()) }}" style="width:100%; box-sizing:border-box; padding:12px; font-size:16px; border:1px solid #cdb9a3; border-radius:8px;">
                    <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required placeholder="6-digit code" style="width:100%; box-sizing:border-box; padding:12px; font-size:16px; border:1px solid #cdb9a3; border-radius:8px; margin-top:10px;">
                    <label style="display:flex; gap:10px; align-items:flex-start; margin:14px 0; font-size:14px; line-height:1.4;">
                        <input type="checkbox" name="agreement" value="1" required style="margin-top:3px;">
                        <span>I have read this agreement and agree to its terms. I understand my typed name is my electronic signature and is legally binding.</span>
                    </label>
                    <button type="submit" class="btn btn-primary" style="border:0; cursor:pointer;">Sign agreement</button>
                </form>
            @elseif ($contract->isAwaitingSignature())
                <p class="meta">This contract's signing window has closed. Please contact the studio.</p>
            @endif
        </div>
    </div>
</body>
</html>
