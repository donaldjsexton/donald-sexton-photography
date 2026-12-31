<footer class="site-footer">
    <nav class="shell site-footer__nav" aria-label="Footer">
        <a href="{{ route('weddings.index') }}">Weddings</a>
        <a href="{{ route('collections.index') }}">Collections</a>
        <a href="{{ route('journal.index') }}">Journal</a>
        <a href="{{ route('inquiry.create') }}">Inquire</a>
    </nav>
    <nav class="shell site-footer__nav site-footer__services" aria-label="Services">
        <a href="{{ url('/clearwater-wedding-photographer') }}">Clearwater Weddings</a>
        <a href="{{ url('/clearwater-beach-elopement-photographer') }}">Elopements</a>
        <a href="{{ url('/clearwater-beach-proposal-photographer') }}">Proposals</a>
        <a href="{{ url('/clearwater-studio-portraits') }}">Studio Portraits</a>
        <a href="{{ url('/family-portraits') }}">Family</a>
    </nav>
    <div class="shell site-footer__bar">
        <p>Donald Sexton Photography</p>
        <p>Calm wedding photography for Clearwater, Tampa, and wherever your people gather.</p>
    </div>
    <nav class="shell site-footer__legal" aria-label="Legal">
        <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
        <a href="{{ route('legal.terms') }}">Terms of Service</a>
        <a href="{{ route('legal.accessibility') }}">Accessibility</a>
        <a href="{{ route('legal.data-deletion') }}">Data Deletion</a>
    </nav>
</footer>
