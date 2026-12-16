<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\PortalActivity;
use App\Models\Venue;
use App\Services\Auth\OneTimeCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('portal.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        $authenticated = Auth::guard('client')->attempt($credentials, $remember);

        if (! $authenticated) {
            $authenticated = Auth::guard('venue')->attempt([
                'billing_email' => $credentials['email'],
                'password' => $credentials['password'],
            ], $remember);
        }

        if (! $authenticated) {
            return back()
                ->withErrors(['email' => 'Those credentials do not match a portal account.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::guard('client')->user() ?? Auth::guard('venue')->user();

        if ($user !== null) {
            $user->forceFill(['last_login_at' => now()])->save();
            PortalActivity::record($user, PortalActivity::TYPE_LOGIN, $request);
        }

        $intended = $request->session()->pull('url.intended');

        return $intended
            ? redirect($intended)
            : redirect()->route('portal.dashboard');
    }

    /** Step 1 of code login: email a code. Same response whether or not the account exists. */
    public function sendCode(Request $request, OneTimeCodeService $codes): RedirectResponse
    {
        $email = mb_strtolower(trim($request->validate(['email' => ['required', 'email']])['email']));

        if (Client::where('email', $email)->exists() || Venue::where('billing_email', $email)->exists()) {
            $codes->issue($email, 'portal', 'sign in to your client portal');
        }

        return redirect()->route('portal.login.code.show', ['email' => $email])
            ->with('status', 'If that email has a portal account, we sent a 6-digit code to it.');
    }

    public function showCode(Request $request): View
    {
        return view('portal.auth.code', ['email' => (string) $request->query('email')]);
    }

    /** Step 2: verify the code and sign in. */
    public function verifyCode(Request $request, OneTimeCodeService $codes): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'code' => ['required', 'string']]);
        $email = mb_strtolower(trim($data['email']));

        $user = Client::where('email', $email)->first();
        $guard = 'client';
        if (! $user) {
            $user = Venue::where('billing_email', $email)->first();
            $guard = 'venue';
        }

        if (! $user || ! $codes->verify($email, 'portal', $data['code'])) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Request a new one.'])->withInput(['email' => $email]);
        }

        Auth::guard($guard)->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        PortalActivity::record($user, PortalActivity::TYPE_LOGIN, $request);

        $intended = $request->session()->pull('url.intended');

        return $intended ? redirect($intended) : redirect()->route('portal.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        Auth::guard('venue')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
