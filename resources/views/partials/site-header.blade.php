<header class="site-header" data-nav-root>
    <div class="site-header__bar">
        <div class="brand-lockup">
            <strong class="brand-mark"><a href="{{ route('home') }}">Donald Sexton Photography</a></strong>
            <span class="brand-note">Calm wedding photography for Clearwater, Tampa, and beyond.</span>
        </div>
        <button
            class="site-nav__toggle"
            type="button"
            aria-label="Menu"
            aria-expanded="false"
            aria-controls="site-nav"
            data-nav-toggle
        >
            <span class="site-nav__toggle-lines" aria-hidden="true">
                <span></span>
                <span></span>
            </span>
        </button>
        <nav class="site-nav" id="site-nav" data-nav-panel>
            <a href="{{ route('weddings.index') }}">Weddings</a>
            <a href="{{ route('collections.index') }}">Collections</a>
            <a href="{{ route('journal.index') }}">Journal</a>
            <a href="{{ route('inquiry.create') }}">Check Availability</a>
        </nav>
    </div>
</header>
