@php
    /** @var \App\Models\Invoice $invoice */
    $payOptions = $payOptions ?? [['cents' => $invoice->amountDueCents(), 'label' => 'Full balance']];
    $payerEmail = $invoice->billable?->email;
    $payerFirst = $invoice->billable?->first_name;
    $payerLast = $invoice->billable?->last_name;
    $uid = 'sq'.substr(md5($action), 0, 6);
@endphp
<section class="card stack" id="{{ $uid }}-card">
    <div>
        <h3>Pay with card</h3>
        <p style="margin:0;">
            Pay securely with Square. Cards are processed in Square's PCI-compliant iframe, so your card details never touch this site.
        </p>
    </div>

    @if (count($payOptions) > 1)
        <fieldset style="border:0; padding:0; margin:0;">
            <legend style="font-weight:600; margin-bottom:6px;">Amount to pay</legend>
            @foreach ($payOptions as $i => $option)
                <label style="display:block; margin:6px 0;">
                    <input type="radio" name="{{ $uid }}-amount" value="{{ $option['cents'] }}" @checked($i === 0)>
                    {{ $option['label'] }}: ${{ number_format($option['cents'] / 100, 2) }}
                </label>
            @endforeach
        </fieldset>
    @endif

    <div id="{{ $uid }}-form" data-app-id="{{ $squareApplicationId }}" data-location-id="{{ $squareLocationId }}">
        <div id="{{ $uid }}-container" style="padding:14px; border:1px solid #d9c8b8; border-radius:8px; background:#fff; min-height:90px;"></div>
        <p id="{{ $uid }}-error" role="alert" style="color:#a03030; margin:12px 0 0; min-height:1em;"></p>
        <button id="{{ $uid }}-button" type="button" class="btn btn-primary" style="margin-top:14px; width:100%;" disabled>
            Pay ${{ number_format($payOptions[0]['cents'] / 100, 2) }}
        </button>
        <p style="font-size:13px; margin:10px 0 0;">Trouble paying? Reply to your invoice email or call us and we will take it another way.</p>
    </div>

    <form id="{{ $uid }}-post" method="POST" action="{{ $action }}" style="display:none;">
        @csrf
        <input type="hidden" name="source_id" id="{{ $uid }}-source">
        <input type="hidden" name="verification_token" id="{{ $uid }}-verify">
        <input type="hidden" name="amount_cents" id="{{ $uid }}-cents" value="{{ $payOptions[0]['cents'] }}">
    </form>
</section>

<script src="{{ $squareSdkUrl }}" defer></script>
<script>
(function () {
    var uid = @json($uid);
    var formEl = document.getElementById(uid + '-form');
    var btn = document.getElementById(uid + '-button');
    var errEl = document.getElementById(uid + '-error');
    var postForm = document.getElementById(uid + '-post');
    var centsField = document.getElementById(uid + '-cents');
    var email = @json($payerEmail);
    var givenName = @json($payerFirst);
    var familyName = @json($payerLast);
    var radios = document.querySelectorAll('input[name="' + uid + '-amount"]');

    function selectedCents() {
        for (var i = 0; i < radios.length; i++) { if (radios[i].checked) { return parseInt(radios[i].value, 10); } }
        return parseInt(centsField.value, 10);
    }
    function money(c) { return (c / 100).toFixed(2); }
    function syncAmount() {
        var c = selectedCents();
        centsField.value = c;
        btn.textContent = 'Pay $' + money(c);
    }
    for (var r = 0; r < radios.length; r++) { radios[r].addEventListener('change', syncAmount); }

    function fail(msg) { errEl.textContent = msg; btn.disabled = false; }

    function init() {
        if (!window.Square) {
            errEl.textContent = 'Card form could not load (an ad blocker or in-app browser can cause this). Please open this page in Safari or Chrome, or contact us to pay another way.';
            return;
        }
        var payments;
        try {
            payments = window.Square.payments(formEl.dataset.appId, formEl.dataset.locationId);
        } catch (e) {
            errEl.textContent = 'Card form is unavailable right now. Please contact us to pay another way.';
            return;
        }
        payments.card().then(function (card) {
            return card.attach('#' + uid + '-container').then(function () {
                btn.disabled = false;
                btn.addEventListener('click', function () {
                    btn.disabled = true;
                    errEl.textContent = '';
                    var details = {
                        amount: money(selectedCents()),
                        currencyCode: 'USD',
                        intent: 'CHARGE',
                        customerInitiated: true,
                        sellerKeyedIn: false
                    };
                    var contact = {};
                    if (email) { contact.email = email; }
                    if (givenName) { contact.givenName = givenName; }
                    if (familyName) { contact.familyName = familyName; }
                    contact.countryCode = 'US';
                    details.billingContact = contact;
                    card.tokenize(details).then(function (result) {
                        if (result.status !== 'OK') {
                            fail((result.errors || []).map(function (e) { return e.message; }).join(' ') || 'Card could not be processed.');
                            return;
                        }
                        document.getElementById(uid + '-source').value = result.token;
                        document.getElementById(uid + '-verify').value = result.verificationToken || '';
                        syncAmount();
                        postForm.submit();
                    }).catch(function (err) {
                        fail(err && err.message ? err.message : 'Card processing failed. Please try again.');
                    });
                });
            });
        }).catch(function (err) {
            errEl.textContent = (err && err.message) ? err.message : 'Card form could not start.';
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
