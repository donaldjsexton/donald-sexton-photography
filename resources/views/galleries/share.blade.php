@extends('layouts.gallery')

@section('title', $title)

@if ($storeEnabled)
    @push('meta')
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endpush
@endif

@section('content')
    @php
        $heroUrl = $heroPhoto ? route('galleries.share.photo', ['token' => $token, 'photo' => $heroPhoto->uuid]) : null;
        $heroShape = $heroPhoto && $heroPhoto->width && $heroPhoto->height && $heroPhoto->height > $heroPhoto->width ? 'portrait' : 'landscape';
    @endphp
    <header class="gallery-hero gallery-hero--{{ $heroUrl ? $heroShape : 'plain' }}">
        <div class="gallery-hero__inner">
            <div class="gallery-hero__text">
                <p class="eyebrow">Client gallery</p>
                <h1 class="gallery-hero__title">{{ $title }}</h1>
                <div class="gallery-hero__meta">
                    @if ($heroDate)<span>{{ $heroDate->format('F j, Y') }}</span>@endif
                    <span>{{ trans_choice(':count photo|:count photos', $photos->count(), ['count' => $photos->count()]) }}</span>
                </div>
            </div>
            @if ($heroUrl)
                <div class="gallery-hero__photo">
                    <img src="{{ $heroUrl }}" alt="" fetchpriority="high"
                         @if ($heroPhoto->width && $heroPhoto->height) width="{{ $heroPhoto->width }}" height="{{ $heroPhoto->height }}" @endif>
                </div>
            @endif
        </div>
    </header>

    @if ($photos->isNotEmpty())
        <nav class="gallery-bar" aria-label="Gallery actions">
            <div class="gallery-bar__inner">
                @if ($storeEnabled)
                    <button type="button" class="cta gallery-btn" id="buyPrints"><span class="gallery-btn__long">Buy prints</span><span class="gallery-btn__short">Buy</span></button>
                    <button type="button" class="cta-secondary gallery-btn" id="cartOpen" aria-label="Open cart">Cart <span class="gallery-badge" id="cartCount">0</span></button>
                @endif
                <button type="button" class="cta-secondary gallery-btn" id="favFilter" aria-pressed="false" aria-label="Favorites"><span aria-hidden="true">&#9825;</span><span class="gallery-btn__long">Favorites</span> <span class="gallery-badge" id="favCount">0</span></button>
                @unless ($downloadsLocked)
                    <a class="cta-secondary gallery-btn" href="{{ route('galleries.share.download', $token) }}"><span aria-hidden="true" class="gallery-btn__icon">&#8595;</span><span class="gallery-btn__long">Download all</span><span class="gallery-btn__short">Download</span></a>
                @endunless
            </div>
        </nav>
    @endif

    <div class="gallery-shell">
        @if ($downloadsLocked && $photos->isNotEmpty())
            <p class="gallery-note">Downloads are unavailable until the account balance is settled.</p>
        @endif

        @if ($photos->isEmpty())
            <p class="gallery-empty">No photos have been added to this gallery yet.</p>
        @else
            <div class="gallery-grid {{ $photos->count() <= 6 ? 'gallery-grid--few' : '' }}" id="grid" style="--cols: {{ min($photos->count(), 3) }}">
                @foreach ($photos as $photo)
                    <figure class="gallery-tile" data-id="{{ $photo->uuid }}"
                            data-src="{{ route('galleries.share.photo', ['token' => $token, 'photo' => $photo->uuid]) }}"
                            data-dl="{{ $downloadsLocked ? '' : route('galleries.share.photo.download', ['token' => $token, 'photo' => $photo->uuid]) }}">
                        <button type="button" class="gallery-tile__open" aria-label="View photo {{ $loop->iteration }}">
                            <img src="{{ route('galleries.share.photo', ['token' => $token, 'photo' => $photo->uuid]) }}"
                                 alt="{{ $photo->original_name }}" loading="lazy">
                        </button>
                        <button type="button" class="gallery-tile__fav" aria-pressed="false" aria-label="Favorite">&#9825;</button>
                        @if ($storeEnabled)
                            <button type="button" class="gallery-tile__buy" aria-label="Buy prints of photo {{ $loop->iteration }}">Buy</button>
                        @endif
                        @unless ($downloadsLocked)
                            <a class="gallery-tile__download" title="Download" aria-label="Download"
                               href="{{ route('galleries.share.photo.download', ['token' => $token, 'photo' => $photo->uuid]) }}">&#8595;</a>
                        @endunless
                    </figure>
                @endforeach
            </div>

            <div class="gallery-lb" id="lb" role="dialog" aria-modal="true" aria-label="Photo viewer">
                <img id="lbImg" alt="">
                <button type="button" class="gallery-lb__ctl gallery-lb__close" id="lbClose" aria-label="Close">&times;</button>
                <button type="button" class="gallery-lb__ctl gallery-lb__prev" id="lbPrev" aria-label="Previous">&#8249;</button>
                <button type="button" class="gallery-lb__ctl gallery-lb__next" id="lbNext" aria-label="Next">&#8250;</button>
                <button type="button" class="gallery-lb__ctl gallery-lb__fav" id="lbFav" aria-pressed="false" aria-label="Favorite">&#9825;</button>
                @if ($storeEnabled)
                    <button type="button" class="gallery-lb__ctl gallery-lb__buy" id="lbBuy">Buy prints</button>
                @endif
                @unless ($downloadsLocked)
                    <a class="gallery-lb__ctl gallery-lb__dl" id="lbDl" aria-label="Download" href="#">&#8595;</a>
                @endunless
                <div class="gallery-lb__pos" id="lbPos"></div>
            </div>

            @if ($storeEnabled)
                <div class="gallery-scrim" id="scrim"></div>
                <section class="gallery-sheet gallery-sheet--picker" id="picker" role="dialog" aria-modal="true" aria-label="Choose a print">
                    <header><h2 id="pickerTitle">Choose a print</h2><button type="button" id="pickerClose" aria-label="Close">&times;</button></header>
                    <div class="gallery-sheet__body" id="pickerBody"></div>
                </section>
                <aside class="gallery-sheet gallery-sheet--drawer" id="drawer" role="dialog" aria-modal="true" aria-label="Your cart">
                    <header><h2>Your cart</h2><button type="button" id="drawerClose" aria-label="Close">&times;</button></header>
                    <div class="gallery-sheet__body" id="drawerBody"></div>
                    <footer class="gallery-sheet__foot">
                        <div class="gallery-sum"><span>Subtotal</span><span id="cartSubtotal">$0</span></div>
                        <p class="gallery-fine" id="cartNote">Shipping and tax are calculated at checkout.</p>
                        <button type="button" class="cta gallery-btn gallery-btn--block" id="checkoutBtn" disabled>Checkout coming soon</button>
                    </footer>
                </aside>
                <div class="gallery-toast" id="toast" role="status"></div>
            @endif
            <script>
            (function () {
                var key = 'gallery-favs-{{ $token }}';
                var favs = {};
                try { favs = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) {}
                var tiles = Array.prototype.slice.call(document.querySelectorAll('.gallery-tile'));
                var filterBtn = document.getElementById('favFilter');
                var countEl = document.getElementById('favCount');
                var lb = document.getElementById('lb'), lbImg = document.getElementById('lbImg');
                var lbFav = document.getElementById('lbFav'), lbDl = document.getElementById('lbDl'), lbPos = document.getElementById('lbPos');
                var onlyFavs = false, current = -1, touchX = null;

                function save() { try { localStorage.setItem(key, JSON.stringify(favs)); } catch (e) {} }
                function paint(btn, on) { btn.setAttribute('aria-pressed', on ? 'true' : 'false'); btn.innerHTML = on ? '&#9829;' : '&#9825;'; }
                function refresh() {
                    var n = 0;
                    tiles.forEach(function (t) {
                        var on = !!favs[t.dataset.id];
                        if (on) n++;
                        paint(t.querySelector('.gallery-tile__fav'), on);
                        t.hidden = onlyFavs && !on;
                    });
                    countEl.textContent = n;
                    if (current > -1) paint(lbFav, !!favs[tiles[current].dataset.id]);
                }
                function toggle(i) {
                    var id = tiles[i].dataset.id;
                    if (favs[id]) { delete favs[id]; } else { favs[id] = 1; }
                    save(); refresh();
                }
                function visible() { return tiles.filter(function (t) { return !t.hidden; }); }
                function show(i) {
                    current = i;
                    var t = tiles[i];
                    lbImg.src = t.dataset.src;
                    lbImg.alt = t.querySelector('img').alt;
                    if (lbDl) lbDl.href = t.dataset.dl;
                    var v = visible();
                    lbPos.textContent = (v.indexOf(t) + 1) + ' / ' + v.length;
                    lb.classList.add('is-open');
                    document.body.style.overflow = 'hidden';
                    paint(lbFav, !!favs[t.dataset.id]);
                }
                function step(d) {
                    var v = visible();
                    if (!v.length) return;
                    var n = (v.indexOf(tiles[current]) + d + v.length) % v.length;
                    show(tiles.indexOf(v[n]));
                }
                function close() { lb.classList.remove('is-open'); document.body.style.overflow = ''; lbImg.removeAttribute('src'); current = -1; }

                tiles.forEach(function (t, i) {
                    t.querySelector('.gallery-tile__open').addEventListener('click', function () { show(i); });
                    t.querySelector('.gallery-tile__fav').addEventListener('click', function () { toggle(i); });
                });
                filterBtn.addEventListener('click', function () {
                    onlyFavs = !onlyFavs;
                    filterBtn.setAttribute('aria-pressed', onlyFavs ? 'true' : 'false');
                    refresh();
                });
                document.getElementById('lbClose').addEventListener('click', close);
                document.getElementById('lbPrev').addEventListener('click', function () { step(-1); });
                document.getElementById('lbNext').addEventListener('click', function () { step(1); });
                lbFav.addEventListener('click', function () { toggle(current); });
                lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
                window.addEventListener('keydown', function (e) {
                    if (current < 0) return;
                    if (e.key === 'Escape' || e.key === 'Esc') { if (!document.querySelector('.gallery-sheet.is-open, .sp-crop.is-open')) close(); }
                    else if (e.key === 'ArrowLeft') step(-1);
                    else if (e.key === 'ArrowRight') step(1);
                });
                lb.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
                lb.addEventListener('touchend', function (e) {
                    if (touchX === null) return;
                    var dx = e.changedTouches[0].clientX - touchX;
                    touchX = null;
                    if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
                }, { passive: true });
                refresh();
            })();
            </script>

            @if ($storeEnabled)
            @include('galleries.partials.store-preview')
            <script>
            (function () {
                var base = @json(url('/g/'.$token.'/store'));
                var cacheKey = 'gallery-cart-{{ $token }}';
                var csrf = document.querySelector('meta[name="csrf-token"]').content;
                var $ = function (id) { return document.getElementById(id); };
                var scrim = $('scrim'), picker = $('picker'), drawer = $('drawer'), toastEl = $('toast');
                var cart = { items: [], count: 0, subtotal_cents: 0 };
                try { cart = JSON.parse(localStorage.getItem(cacheKey)) || cart; } catch (e) {}
                var activePhoto = null, toastTimer = null;

                function money(c) { var d = c / 100; return '$' + (c % 100 === 0 ? d.toFixed(0) : d.toFixed(2)); }
                function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
                function toast(msg) { toastEl.textContent = msg; toastEl.classList.add('is-open'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.classList.remove('is-open'); }, 2200); }
                function api(method, path, body) {
                    return fetch(base + path, {
                        method: method,
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body ? JSON.stringify(body) : undefined,
                        credentials: 'same-origin'
                    }).then(function (r) { if (!r.ok) throw new Error('request failed'); return r.json(); });
                }
                function closeSheets() { [picker, drawer, scrim].forEach(function (n) { n.classList.remove('is-open'); }); }
                function openSheet(sheet) { closeSheets(); sheet.classList.add('is-open'); scrim.classList.add('is-open'); }

                function renderCart() {
                    try { localStorage.setItem(cacheKey, JSON.stringify(cart)); } catch (e) {}
                    $('cartCount').textContent = cart.count;
                    $('cartSubtotal').textContent = money(cart.subtotal_cents);
                    var body = $('drawerBody');
                    body.textContent = '';
                    if (!cart.items.length) { body.appendChild(el('p', 'gallery-empty', 'Your cart is empty. Tap Buy on any photo to choose a print.')); return; }
                    cart.items.forEach(function (it) {
                        var line = el('div', 'gallery-line');
                        var img = el('img'); img.src = it.thumb; img.alt = ''; line.appendChild(img);
                        var info = el('div');
                        info.appendChild(el('div', 'gallery-line__title', it.label));
                        if (it.warning) info.appendChild(el('div', 'gallery-line__warn', it.warning));
                        var row = el('div', 'gallery-line__row');
                        var qty = el('div', 'gallery-qty');
                        var minus = el('button', null, '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Decrease quantity');
                        var plus = el('button', null, '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Increase quantity');
                        minus.addEventListener('click', function () { it.quantity > 1 ? setQty(it, it.quantity - 1) : removeItem(it); });
                        plus.addEventListener('click', function () { setQty(it, it.quantity + 1); });
                        qty.appendChild(minus); qty.appendChild(el('span', null, String(it.quantity))); qty.appendChild(plus);
                        var rm = el('button', 'gallery-line__remove', 'Remove'); rm.type = 'button'; rm.addEventListener('click', function () { removeItem(it); });
                        row.appendChild(qty); row.appendChild(rm); row.appendChild(el('span', 'gallery-line__price', money(it.line_cents)));
                        info.appendChild(row);
                        line.appendChild(info);
                        body.appendChild(line);
                    });
                }
                function apply(next) { cart = next; renderCart(); }
                function setQty(it, q) { api('PATCH', '/cart/items/' + it.id, { quantity: q }).then(apply).catch(function () { toast('Could not update the cart.'); }); }
                function removeItem(it) { api('DELETE', '/cart/items/' + it.id).then(apply).catch(function () { toast('Could not update the cart.'); }); }

                function openPicker(photoId) {
                    activePhoto = photoId;
                    var body = $('pickerBody');
                    body.textContent = '';
                    body.appendChild(el('p', 'gallery-fine', 'Loading prints…'));
                    openSheet(picker);
                    var tile = Array.prototype.filter.call(document.querySelectorAll('.gallery-tile'), function (t) { return t.dataset.id === photoId; })[0];
                    api('GET', '/p/' + photoId + '/products').then(function (data) {
                        body.textContent = '';
                        if (!data.products.length) { body.appendChild(el('p', 'gallery-empty', 'No prints are available for this gallery yet.')); return; }
                        StoreUI.open(body, data, {
                            photoUrl: tile ? tile.dataset.src : '',
                            money: money,
                            setTitle: function (t) { $('pickerTitle').textContent = t; },
                            add: function (p, crop, frameColor) {
                                return api('POST', '/cart/items', { photo: activePhoto, product: p.id, quantity: 1, crop: crop, frame_color: frameColor }).then(function (next) {
                                    apply(next); toast(p.label + ' added to cart');
                                }, function (e) { toast('Could not add to cart.'); throw e; });
                            }
                        });
                    }).catch(function () { body.textContent = ''; body.appendChild(el('p', 'gallery-empty', 'Prints could not be loaded. Please try again.')); });
                }
                function currentLightboxId() {
                    var src = $('lbImg').getAttribute('src');
                    var tile = Array.prototype.filter.call(document.querySelectorAll('.gallery-tile'), function (t) { return t.dataset.src === src; })[0];
                    return tile ? tile.dataset.id : null;
                }

                Array.prototype.forEach.call(document.querySelectorAll('.gallery-tile .gallery-tile__buy'), function (b) {
                    b.addEventListener('click', function () { openPicker(b.closest('.gallery-tile').dataset.id); });
                });
                $('lbBuy').addEventListener('click', function () { var id = currentLightboxId(); if (id) openPicker(id); });
                $('buyPrints').addEventListener('click', function () {
                    var shown = Array.prototype.filter.call(document.querySelectorAll('.gallery-tile'), function (t) { return !t.hidden; });
                    if (shown.length === 1) { openPicker(shown[0].dataset.id); return; }
                    $('grid').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    toast('Tap Buy on a photo to choose a print');
                });
                $('cartOpen').addEventListener('click', function () { openSheet(drawer); });
                $('pickerClose').addEventListener('click', closeSheets);
                $('drawerClose').addEventListener('click', closeSheets);
                scrim.addEventListener('click', closeSheets);
                window.addEventListener('keydown', function (e) { if (e.key === 'Escape' || e.key === 'Esc') closeSheets(); });

                renderCart();
                api('GET', '/cart').then(apply).catch(function () {});
            })();
            </script>
            @endif
        @endif
    </div>
@endsection
