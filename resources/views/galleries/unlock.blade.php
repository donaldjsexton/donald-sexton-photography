@extends('layouts.gallery')

@section('title', 'Protected gallery')

@section('content')
    <section class="gallery-unlock page-shell--tight">
        <p class="eyebrow">Client gallery</p>
        <h1 class="gallery-unlock__title">This gallery is protected</h1>
        <div class="panel gallery-unlock__card">
            <p class="gallery-unlock__lede">Enter the password you were given to view the photos.</p>
            <form method="POST" action="{{ route('galleries.share.unlock', $token) }}">
                @csrf
                <label class="gallery-label" for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" autofocus required>
                @if ($error)
                    <p class="gallery-error" role="alert">{{ $error }}</p>
                @endif
                <button class="cta gallery-btn gallery-btn--block" type="submit">View gallery</button>
            </form>
        </div>
    </section>
@endsection
