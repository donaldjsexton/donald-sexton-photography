<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @if ($storeEnabled)
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        :root { color-scheme: light; --ink: #2d1d15; --muted: #6b5446; --paper: #f6efe6; --card: #e7d8c5; --accent: #2d1d15; }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body { margin: 0; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; line-height: 1.5; color: var(--ink); background: var(--paper); -webkit-font-smoothing: antialiased; }
        button { font: inherit; }

        .hero { position: relative; display: flex; align-items: flex-end; min-height: 52svh; padding: 0 20px 36px; color: #fff; background: #3a2a21; overflow: hidden; }
        .hero.plain { min-height: 0; padding-top: 72px; background: var(--paper); color: var(--ink); }
        .hero img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
        .hero::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, rgba(20, 11, 7, 0.78) 0%, rgba(20, 11, 7, 0.2) 55%, rgba(20, 11, 7, 0.1) 100%); }
        .hero.plain::after { display: none; }
        .hero-inner { position: relative; z-index: 1; width: 100%; max-width: 1400px; margin: 0 auto; }
        .brand { font-size: 11px; letter-spacing: 0.28em; text-transform: uppercase; opacity: 0.85; margin-bottom: 10px; }
        .hero h1 { margin: 0; font-family: Georgia, 'Playfair Display', serif; font-weight: 400; font-size: clamp(32px, 9vw, 64px); line-height: 1.08; letter-spacing: -0.005em; }
        .hero .meta { color: inherit; opacity: 0.9; margin-top: 12px; font-size: 13px; font-weight: 500; letter-spacing: 0.06em; }
        .meta span + span::before { content: '\00b7'; margin: 0 8px; }

        .bar { position: sticky; top: 0; z-index: 20; background: rgba(246, 239, 230, 0.94); -webkit-backdrop-filter: blur(10px); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(45, 29, 21, 0.1); }
        .bar-inner { display: flex; gap: 8px; max-width: 1400px; margin: 0 auto; padding: 10px 16px; overflow-x: auto; scrollbar-width: none; }
        .bar-inner::-webkit-scrollbar { display: none; }
        .bar-inner .spacer { flex: 1 0 0; }
        .btn { flex: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 44px; padding: 0 18px; border-radius: 999px; background: var(--accent); color: #fff; text-decoration: none; font-size: 14px; font-weight: 600; border: 1px solid var(--accent); cursor: pointer; white-space: nowrap; }
        .btn:hover { background: #43291d; }
        .btn.ghost { background: transparent; color: var(--ink); }
        .btn.ghost:hover { background: rgba(45, 29, 21, 0.06); }
        .btn.ghost[aria-pressed="true"] { background: var(--accent); color: #fff; }
        .btn[disabled] { opacity: 0.55; cursor: not-allowed; }
        .badge { display: inline-flex; min-width: 20px; height: 20px; padding: 0 6px; align-items: center; justify-content: center; border-radius: 999px; background: #fff; color: var(--ink); font-size: 12px; }
        .btn.ghost .badge { background: rgba(45, 29, 21, 0.1); }

        .shell { max-width: 1400px; margin: 0 auto; padding: 20px 10px 72px; }
        @media (min-width: 640px) { .shell { padding: 28px 20px 96px; } .hero { padding: 0 32px 52px; } .bar-inner { padding: 12px 20px; } }
        .note { color: var(--muted); font-size: 13px; margin: 0 6px 16px; }
        .grid { columns: 2 160px; column-gap: 8px; }
        @media (min-width: 640px) { .grid { columns: 3 220px; column-gap: 14px; } }
        @media (min-width: 1100px) { .grid { columns: 4 240px; } }
        .tile { position: relative; break-inside: avoid; margin: 0 0 8px; border-radius: 8px; overflow: hidden; background: var(--card); }
        @media (min-width: 640px) { .tile { margin-bottom: 14px; border-radius: 10px; } }
        .tile > button.open { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
        .tile img { width: 100%; height: auto; display: block; }
        .tile .fav, .tile a.download { position: absolute; bottom: 8px; width: 44px; height: 44px; border-radius: 999px; background: rgba(45, 29, 21, 0.72); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 20px; border: 0; cursor: pointer; }
        .tile .fav { left: 8px; }
        .tile a.download { right: 8px; }
        .tile .buy { position: absolute; top: 8px; right: 8px; min-height: 36px; padding: 0 14px; border-radius: 999px; border: 0; background: rgba(255, 255, 255, 0.92); color: var(--ink); font-size: 13px; font-weight: 600; cursor: pointer; }
        .tile .fav[aria-pressed="true"] { color: #ff8a8a; }
        .tile[hidden] { display: none; }
        .empty { padding: 64px 0; text-align: center; color: var(--muted); }

        .lb { position: fixed; inset: 0; z-index: 50; background: rgba(15, 9, 6, 0.95); display: none; align-items: center; justify-content: center; }
        .lb.on { display: flex; }
        .lb img { max-width: 100vw; max-height: 100vh; object-fit: contain; touch-action: pan-y; }
        .lb .ctl { position: absolute; width: 48px; height: 48px; border-radius: 999px; border: 0; background: rgba(255, 255, 255, 0.14); color: #fff; font-size: 24px; cursor: pointer; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .lb .close { top: 12px; right: 12px; }
        .lb .prev { left: 12px; top: 50%; transform: translateY(-50%); }
        .lb .next { right: 12px; top: 50%; transform: translateY(-50%); }
        .lb .lfav { bottom: 16px; left: 12px; }
        .lb .ldl { bottom: 16px; right: 12px; }
        .lb .lbuy { bottom: 16px; left: 50%; transform: translateX(-50%); width: auto; padding: 0 22px; font-size: 15px; font-weight: 600; background: #fff; color: var(--ink); }
        .lb .lfav[aria-pressed="true"] { color: #ff8a8a; }
        .lb .pos { position: absolute; bottom: 74px; left: 0; right: 0; text-align: center; color: #d9c9b8; font-size: 13px; pointer-events: none; }

        .scrim { position: fixed; inset: 0; z-index: 60; background: rgba(15, 9, 6, 0.55); display: none; }
        .scrim.on { display: block; }
        .sheet { position: fixed; z-index: 61; background: var(--paper); color: var(--ink); display: none; flex-direction: column; }
        .sheet.on { display: flex; }
        .sheet.picker { left: 0; right: 0; bottom: 0; max-height: 82svh; border-radius: 18px 18px 0 0; }
        .sheet.drawer { top: 0; right: 0; bottom: 0; width: 100%; max-width: 440px; }
        @media (min-width: 640px) { .sheet.picker { left: 50%; right: auto; bottom: 50%; transform: translate(-50%, 50%); width: 520px; max-height: 80svh; border-radius: 18px; } }
        .sheet header { display: flex; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid rgba(45, 29, 21, 0.12); }
        .sheet header h2 { margin: 0; flex: 1; font-family: Georgia, serif; font-weight: 500; font-size: 20px; }
        .sheet header button { width: 44px; height: 44px; border: 0; border-radius: 999px; background: transparent; font-size: 28px; cursor: pointer; color: var(--ink); }
        .sheet .body { flex: 1; overflow-y: auto; padding: 8px 18px 18px; -webkit-overflow-scrolling: touch; }
        .sheet footer { padding: 14px 18px calc(14px + env(safe-area-inset-bottom)); border-top: 1px solid rgba(45, 29, 21, 0.12); }
        .grp { margin: 16px 0 6px; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); }
        .prod { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 56px; padding: 8px 0; border: 0; border-bottom: 1px solid rgba(45, 29, 21, 0.08); background: none; text-align: left; cursor: pointer; color: inherit; }
        .prod .nm { flex: 1; font-size: 15px; }
        .prod .nm small { display: block; color: #a4491f; font-size: 12px; line-height: 1.35; margin-top: 2px; }
        .prod .pr { font-weight: 600; }
        .prod .add { flex: none; min-height: 36px; padding: 0 14px; border-radius: 999px; background: var(--accent); color: #fff; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; }
        .line { display: grid; grid-template-columns: 64px 1fr; gap: 12px; padding: 14px 0; border-bottom: 1px solid rgba(45, 29, 21, 0.08); }
        .line img { width: 64px; height: 64px; object-fit: cover; border-radius: 6px; background: var(--card); }
        .line .t { font-size: 15px; font-weight: 600; }
        .line .w { color: #a4491f; font-size: 12px; margin-top: 2px; }
        .line .row { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
        .qty { display: inline-flex; align-items: center; border: 1px solid rgba(45, 29, 21, 0.25); border-radius: 999px; }
        .qty button { width: 40px; height: 40px; border: 0; background: none; font-size: 18px; cursor: pointer; color: var(--ink); }
        .qty span { min-width: 22px; text-align: center; }
        .line .lp { margin-left: auto; font-weight: 600; }
        .line .rm { border: 0; background: none; color: var(--muted); text-decoration: underline; font-size: 12px; cursor: pointer; min-height: 40px; }
        .sum { display: flex; justify-content: space-between; font-size: 17px; font-weight: 600; margin-bottom: 4px; }
        .fine { color: var(--muted); font-size: 12px; margin: 0 0 12px; }
        .toast { position: fixed; z-index: 70; left: 50%; bottom: 24px; transform: translateX(-50%); background: var(--ink); color: #fff; padding: 12px 20px; border-radius: 999px; font-size: 14px; display: none; }
        .toast.on { display: block; }
    </style>
</head>
<body>
    @php
        $heroUrl = $heroPhoto ? route('galleries.share.photo', ['token' => $token, 'photo' => $heroPhoto->uuid]) : null;
    @endphp
    <header class="hero {{ $heroUrl ? '' : 'plain' }}">
        @if ($heroUrl)
            <img src="{{ $heroUrl }}" alt="" fetchpriority="high">
        @endif
        <div class="hero-inner">
            <div class="brand">{{ config('app.name') }}</div>
            <h1>{{ $title }}</h1>
            <div class="meta">
                @if ($heroDate)<span>{{ $heroDate->format('F j, Y') }}</span>@endif
                <span>{{ trans_choice(':count photo|:count photos', $photos->count(), ['count' => $photos->count()]) }}</span>
            </div>
        </div>
    </header>

    @if ($photos->isNotEmpty())
        <nav class="bar" aria-label="Gallery actions">
            <div class="bar-inner">
                @if ($storeEnabled)
                    <button type="button" class="btn" id="buyPrints">Buy prints</button>
                    <button type="button" class="btn ghost" id="cartOpen" aria-label="Open cart">Cart <span class="badge" id="cartCount">0</span></button>
                @endif
                <button type="button" class="btn ghost" id="favFilter" aria-pressed="false">&#9825; Favorites <span class="badge" id="favCount">0</span></button>
                @unless ($downloadsLocked)
                    <a class="btn ghost" href="{{ route('galleries.share.download', $token) }}">Download all</a>
                @endunless
            </div>
        </nav>
    @endif

    <div class="shell">
        @if ($downloadsLocked && $photos->isNotEmpty())
            <p class="note">Downloads are unavailable until the account balance is settled.</p>
        @endif

        @if ($photos->isEmpty())
            <p class="empty">No photos have been added to this gallery yet.</p>
        @else
            <div class="grid" id="grid">
                @foreach ($photos as $photo)
                    <figure class="tile" data-id="{{ $photo->uuid }}"
                            data-src="{{ route('galleries.share.photo', ['token' => $token, 'photo' => $photo->uuid]) }}"
                            data-dl="{{ $downloadsLocked ? '' : route('galleries.share.photo.download', ['token' => $token, 'photo' => $photo->uuid]) }}">
                        <button type="button" class="open" aria-label="View photo {{ $loop->iteration }}">
                            <img src="{{ route('galleries.share.photo', ['token' => $token, 'photo' => $photo->uuid]) }}"
                                 alt="{{ $photo->original_name }}" loading="lazy">
                        </button>
                        <button type="button" class="fav" aria-pressed="false" aria-label="Favorite">&#9825;</button>
                        @if ($storeEnabled)
                            <button type="button" class="buy" aria-label="Buy prints of photo {{ $loop->iteration }}">Buy</button>
                        @endif
                        @unless ($downloadsLocked)
                            <a class="download" title="Download" aria-label="Download"
                               href="{{ route('galleries.share.photo.download', ['token' => $token, 'photo' => $photo->uuid]) }}">&#8595;</a>
                        @endunless
                    </figure>
                @endforeach
            </div>

            <div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Photo viewer">
                <img id="lbImg" alt="">
                <button type="button" class="ctl close" id="lbClose" aria-label="Close">&times;</button>
                <button type="button" class="ctl prev" id="lbPrev" aria-label="Previous">&#8249;</button>
                <button type="button" class="ctl next" id="lbNext" aria-label="Next">&#8250;</button>
                <button type="button" class="ctl lfav" id="lbFav" aria-pressed="false" aria-label="Favorite">&#9825;</button>
                @if ($storeEnabled)
                    <button type="button" class="ctl lbuy" id="lbBuy">Buy prints</button>
                @endif
                @unless ($downloadsLocked)
                    <a class="ctl ldl" id="lbDl" aria-label="Download" href="#">&#8595;</a>
                @endunless
                <div class="pos" id="lbPos"></div>
            </div>

            @if ($storeEnabled)
                <div class="scrim" id="scrim"></div>
                <section class="sheet picker" id="picker" role="dialog" aria-modal="true" aria-label="Choose a print">
                    <header><h2>Choose a print</h2><button type="button" id="pickerClose" aria-label="Close">&times;</button></header>
                    <div class="body" id="pickerBody"></div>
                </section>
                <aside class="sheet drawer" id="drawer" role="dialog" aria-modal="true" aria-label="Your cart">
                    <header><h2>Your cart</h2><button type="button" id="drawerClose" aria-label="Close">&times;</button></header>
                    <div class="body" id="drawerBody"></div>
                    <footer>
                        <div class="sum"><span>Subtotal</span><span id="cartSubtotal">$0</span></div>
                        <p class="fine" id="cartNote">Shipping and tax are calculated at checkout.</p>
                        <button type="button" class="btn" style="width:100%" id="checkoutBtn" disabled>Checkout coming soon</button>
                    </footer>
                </aside>
                <div class="toast" id="toast" role="status"></div>
            @endif
            <script>
            (function () {
                var key = 'gallery-favs-{{ $token }}';
                var favs = {};
                try { favs = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) {}
                var tiles = Array.prototype.slice.call(document.querySelectorAll('.tile'));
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
                        paint(t.querySelector('.fav'), on);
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
                    lb.classList.add('on');
                    document.body.style.overflow = 'hidden';
                    paint(lbFav, !!favs[t.dataset.id]);
                }
                function step(d) {
                    var v = visible();
                    if (!v.length) return;
                    var n = (v.indexOf(tiles[current]) + d + v.length) % v.length;
                    show(tiles.indexOf(v[n]));
                }
                function close() { lb.classList.remove('on'); document.body.style.overflow = ''; lbImg.removeAttribute('src'); current = -1; }

                tiles.forEach(function (t, i) {
                    t.querySelector('.open').addEventListener('click', function () { show(i); });
                    t.querySelector('.fav').addEventListener('click', function () { toggle(i); });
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
                document.addEventListener('keydown', function (e) {
                    if (current < 0) return;
                    if (e.key === 'Escape') close();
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
                function toast(msg) { toastEl.textContent = msg; toastEl.classList.add('on'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { toastEl.classList.remove('on'); }, 2200); }
                function api(method, path, body) {
                    return fetch(base + path, {
                        method: method,
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: body ? JSON.stringify(body) : undefined,
                        credentials: 'same-origin'
                    }).then(function (r) { if (!r.ok) throw new Error('request failed'); return r.json(); });
                }
                function closeSheets() { [picker, drawer, scrim].forEach(function (n) { n.classList.remove('on'); }); }
                function openSheet(sheet) { closeSheets(); sheet.classList.add('on'); scrim.classList.add('on'); }

                function renderCart() {
                    try { localStorage.setItem(cacheKey, JSON.stringify(cart)); } catch (e) {}
                    $('cartCount').textContent = cart.count;
                    $('cartSubtotal').textContent = money(cart.subtotal_cents);
                    var body = $('drawerBody');
                    body.textContent = '';
                    if (!cart.items.length) { body.appendChild(el('p', 'empty', 'Your cart is empty. Tap Buy on any photo to choose a print.')); return; }
                    cart.items.forEach(function (it) {
                        var line = el('div', 'line');
                        var img = el('img'); img.src = it.thumb; img.alt = ''; line.appendChild(img);
                        var info = el('div');
                        info.appendChild(el('div', 't', it.label));
                        if (it.warning) info.appendChild(el('div', 'w', it.warning));
                        var row = el('div', 'row');
                        var qty = el('div', 'qty');
                        var minus = el('button', null, '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Decrease quantity');
                        var plus = el('button', null, '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Increase quantity');
                        minus.addEventListener('click', function () { it.quantity > 1 ? setQty(it, it.quantity - 1) : removeItem(it); });
                        plus.addEventListener('click', function () { setQty(it, it.quantity + 1); });
                        qty.appendChild(minus); qty.appendChild(el('span', null, String(it.quantity))); qty.appendChild(plus);
                        var rm = el('button', 'rm', 'Remove'); rm.type = 'button'; rm.addEventListener('click', function () { removeItem(it); });
                        row.appendChild(qty); row.appendChild(rm); row.appendChild(el('span', 'lp', money(it.line_cents)));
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
                    body.appendChild(el('p', 'fine', 'Loading prints…'));
                    openSheet(picker);
                    api('GET', '/p/' + photoId + '/products').then(function (data) {
                        body.textContent = '';
                        if (!data.products.length) { body.appendChild(el('p', 'empty', 'No prints are available for this gallery yet.')); return; }
                        var group = null;
                        data.products.forEach(function (p) {
                            if (p.group !== group) { group = p.group; body.appendChild(el('div', 'grp', p.group_label)); }
                            var b = el('button', 'prod'); b.type = 'button';
                            var nm = el('span', 'nm', p.label);
                            if (p.warning) nm.appendChild(el('small', null, p.warning));
                            b.appendChild(nm);
                            b.appendChild(el('span', 'pr', money(p.price_cents)));
                            b.appendChild(el('span', 'add', 'Add'));
                            b.addEventListener('click', function () {
                                api('POST', '/cart/items', { photo: activePhoto, product: p.id, quantity: 1 }).then(function (next) {
                                    apply(next); toast(p.label + ' added to cart');
                                }).catch(function () { toast('Could not add to cart.'); });
                            });
                            body.appendChild(b);
                        });
                    }).catch(function () { body.textContent = ''; body.appendChild(el('p', 'empty', 'Prints could not be loaded. Please try again.')); });
                }
                function currentLightboxId() {
                    var src = $('lbImg').getAttribute('src');
                    var tile = Array.prototype.filter.call(document.querySelectorAll('.tile'), function (t) { return t.dataset.src === src; })[0];
                    return tile ? tile.dataset.id : null;
                }

                Array.prototype.forEach.call(document.querySelectorAll('.tile .buy'), function (b) {
                    b.addEventListener('click', function () { openPicker(b.closest('.tile').dataset.id); });
                });
                $('lbBuy').addEventListener('click', function () { var id = currentLightboxId(); if (id) openPicker(id); });
                $('buyPrints').addEventListener('click', function () {
                    var first = Array.prototype.filter.call(document.querySelectorAll('.tile'), function (t) { return !t.hidden; })[0];
                    if (first) first.querySelector('.open').click();
                });
                $('cartOpen').addEventListener('click', function () { openSheet(drawer); });
                $('pickerClose').addEventListener('click', closeSheets);
                $('drawerClose').addEventListener('click', closeSheets);
                scrim.addEventListener('click', closeSheets);
                document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeSheets(); });

                renderCart();
                api('GET', '/cart').then(apply).catch(function () {});
            })();
            </script>
            @endif
        @endif
    </div>
</body>
</html>
