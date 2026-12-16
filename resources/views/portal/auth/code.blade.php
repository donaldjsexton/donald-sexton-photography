@extends('portal.layouts.app')

@section('title', 'Enter your code')

@section('layout')
    <div class="auth-shell">
        <div class="auth-card">
            <div class="brand">
                <p>{{ config('payments.business.name') }}</p>
                <h1>Enter your code</h1>
            </div>

            <div class="card">
                @if (session('status'))
                    <div class="flash">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <ul class="errors" style="list-style: none;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('portal.login.code.verify') }}">
                    @csrf
                    <label class="field">
                        <span>Email</span>
                        <input type="email" name="email" required autocomplete="email" value="{{ old('email', $email) }}">
                    </label>
                    <label class="field">
                        <span>6-digit code</span>
                        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
                    </label>
                    <button class="btn btn-primary" type="submit" style="width:100%;">Sign In</button>
                </form>

                <p class="meta" style="margin-top:18px; text-align:center;">
                    <a href="{{ route('portal.login') }}">Back to sign in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
