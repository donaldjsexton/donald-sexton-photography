<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'Helvetica Neue', Arial, sans-serif; color: #2d1d15; background: #f6efe6; }
        .shell { max-width: 1400px; margin: 0 auto; padding: 24px 16px 64px; }
        .brand { font-size: 12px; letter-spacing: 0.22em; text-transform: uppercase; color: #6b5446; margin-bottom: 6px; }
        .topbar { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .topbar h1 { margin: 0; font-family: Georgia, 'Playfair Display', serif; font-weight: 500; font-size: clamp(24px, 5vw, 38px); letter-spacing: 0.01em; }
        .count { color: #6b5446; font-size: 13px; margin-top: 4px; }
        .actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 18px; border-radius: 999px; background: #2d1d15; color: #fff; text-decoration: none; font-size: 14px; font-weight: 600; border: 1px solid #2d1d15; cursor: pointer; }
        .btn:hover { background: #43291d; }
        .btn.ghost { background: transparent; color: #2d1d15; }
        .btn.ghost[aria-pressed="true"] { background: #2d1d15; color: #fff; }
        .grid { columns: 2 160px; column-gap: 10px; }
        @media (min-width: 640px) { .grid { columns: 3 220px; column-gap: 14px; } }
        @media (min-width: 1100px) { .grid { columns: 4 240px; } }
        .tile { position: relative; break-inside: avoid; margin: 0 0 10px; border-radius: 10px; overflow: hidden; background: #e7d8c5; }
        @media (min-width: 640px) { .tile { margin-bottom: 14px; } }
        .tile > button.open { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
        .tile img { width: 100%; height: auto; display: block; }
        .tile .fav, .tile a.download { position: absolute; bottom: 8px; width: 44px; height: 44px; border-radius: 999px; background: rgba(45, 29, 21, 0.78); color: #fff; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 20px; border: 0; cursor: pointer; }
        .tile .fav { left: 8px; }
        .tile a.download { right: 8px; }
        .tile .fav[aria-pressed="true"] { color: #ff8a8a; }
        .tile[hidden] { display: none; }
        .empty { padding: 48px 0; text-align: center; color: #6b5446; }
        .note { color: #6b5446; font-size: 13px; margin: 0 0 16px; }
        .lb { position: fixed; inset: 0; z-index: 50; background: rgba(15, 9, 6, 0.95); display: none; align-items: center; justify-content: center; }
        .lb.on { display: flex; }
        .lb img { max-width: 100vw; max-height: 100vh; object-fit: contain; touch-action: pan-y; }
        .lb .ctl { position: absolute; width: 48px; height: 48px; border-radius: 999px; border: 0; background: rgba(255, 255, 255, 0.14); color: #fff; font-size: 24px; cursor: pointer; display: flex; align-items: center; justify-content: center; text-decoration: none; }
        .lb .close { top: 12px; right: 12px; }
        .lb .prev { left: 12px; top: 50%; transform: translateY(-50%); }
        .lb .next { right: 12px; top: 50%; transform: translateY(-50%); }
        .lb .lfav { bottom: 16px; left: 12px; }
        .lb .ldl { bottom: 16px; right: 12px; }
        .lb .lfav[aria-pressed="true"] { color: #ff8a8a; }
        .lb .pos { position: absolute; bottom: 28px; left: 0; right: 0; text-align: center; color: #d9c9b8; font-size: 13px; pointer-events: none; }
    </style>
</head>
<body>
    <div class="shell">
        <div class="topbar">
            <div>
                <div class="brand">{{ config('app.name') }}</div>
                <h1>{{ $title }}</h1>
                <div class="count">{{ trans_choice(':count photo|:count photos', $photos->count(), ['count' => $photos->count()]) }}</div>
            </div>
            @if ($photos->isNotEmpty())
                <div class="actions">
                    <button type="button" class="btn ghost" id="favFilter" aria-pressed="false">&#9825; Favorites <span id="favCount">0</span></button>
                    @unless ($downloadsLocked)
                        <a class="btn" href="{{ route('galleries.share.download', $token) }}">Download all</a>
                    @endunless
                </div>
            @endif
        </div>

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
                @unless ($downloadsLocked)
                    <a class="ctl ldl" id="lbDl" aria-label="Download" href="#">&#8595;</a>
                @endunless
                <div class="pos" id="lbPos"></div>
            </div>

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
        @endif
    </div>
</body>
</html>
