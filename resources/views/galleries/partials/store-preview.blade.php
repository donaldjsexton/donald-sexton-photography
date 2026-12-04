{{-- Product previews for the share page print store: drawn in CSS/SVG, no images needed. --}}
<style>
    .sp-grp { margin: 18px 0 8px; font-size: 11px; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); }
    .sp-tiles { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    @media (min-width: 640px) { .sp-tiles { grid-template-columns: repeat(3, 1fr); } }
    .sp-tile { display: flex; flex-direction: column; padding: 0; border: 1px solid rgba(45, 29, 21, 0.12); border-radius: 12px; background: #fff; overflow: hidden; text-align: left; cursor: pointer; color: inherit; min-width: 0; }
    .sp-tile:hover { border-color: rgba(45, 29, 21, 0.4); }
    .sp-tile .sp-thumb { display: flex; align-items: center; justify-content: center; height: 140px; background: linear-gradient(#ece3d6, #e2d6c5); overflow: hidden; }
    .sp-tile .sp-meta { padding: 8px 10px 10px; }
    .sp-tile .sp-name { font-size: 14px; font-weight: 600; }
    .sp-tile .sp-from { font-size: 12px; color: var(--muted); }

    .sp-top { display: flex; align-items: center; gap: 8px; margin: 4px 0 8px; }
    .sp-top h3 { margin: 0; font-family: Georgia, serif; font-weight: 500; font-size: 18px; flex: 1; }
    .sp-back { min-height: 44px; padding: 0 12px 0 0; border: 0; background: none; font-size: 14px; cursor: pointer; color: var(--ink); }
    .sp-tabs { display: inline-flex; border: 1px solid rgba(45, 29, 21, 0.25); border-radius: 999px; overflow: hidden; margin-bottom: 10px; }
    .sp-tabs button { min-height: 40px; padding: 0 16px; border: 0; background: none; font-size: 13px; font-weight: 600; cursor: pointer; color: var(--ink); }
    .sp-tabs button[aria-pressed="true"] { background: var(--accent); color: #fff; }
    .sp-stage { position: relative; display: flex; align-items: center; justify-content: center; width: 100%; height: 220px; border-radius: 12px; overflow: hidden; background: linear-gradient(#ece3d6, #e2d6c5); }
    @media (min-width: 640px) { .sp-stage { height: 340px; } }
    .sp-stage.wall { display: block; height: auto; }
    .sp-badge { position: absolute; left: 8px; top: 8px; z-index: 3; padding: 3px 9px; border-radius: 999px; background: rgba(45, 29, 21, 0.78); color: #fff; font-size: 11px; font-weight: 600; }
    .sp-scale { margin: 6px 0 0; font-size: 12px; color: var(--muted); }
    .sp-lbl { margin: 14px 0 6px; font-size: 12px; font-weight: 600; color: var(--muted); }
    .sp-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .sp-chip { min-height: 44px; padding: 0 14px; border: 1px solid rgba(45, 29, 21, 0.25); border-radius: 999px; background: #fff; font-size: 14px; cursor: pointer; color: var(--ink); }
    .sp-chip[aria-pressed="true"] { background: var(--accent); border-color: var(--accent); color: #fff; }
    .sp-sw { display: flex; gap: 14px; }
    .sp-sw button { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 56px; min-height: 64px; padding: 4px; border: 0; background: none; font-size: 12px; cursor: pointer; color: var(--ink); }
    .sp-sw i { width: 34px; height: 34px; border-radius: 50%; border: 2px solid rgba(45, 29, 21, 0.2); box-shadow: inset 0 0 0 3px #fff; }
    .sp-sw button[aria-pressed="true"] i { border-color: var(--ink); }
    .sp-warn { margin: 10px 0 0; padding: 8px 10px; border-radius: 8px; background: #fbeee6; color: #a4491f; font-size: 12px; line-height: 1.4; }
    .sp-warn button { border: 0; background: none; color: inherit; text-decoration: underline; cursor: pointer; padding: 0; font-size: inherit; }
    .sp-buy { position: sticky; bottom: -18px; z-index: 4; display: flex; align-items: center; gap: 10px; margin: 16px -18px -18px; padding: 10px 18px calc(10px + env(safe-area-inset-bottom)); background: var(--paper); border-top: 1px solid rgba(45, 29, 21, 0.12); }
    .sp-price { font-size: 22px; font-weight: 600; margin-right: auto; }
    .sp-buy .btn { min-height: 48px; }

    /* Products, drawn at width = inches x --ppi (set per element in px by JS). */
    .sp-prod { position: relative; flex: none; }
    .sp-art { position: absolute; background-color: #cfc3b3; background-repeat: no-repeat; overflow: hidden; }
    .sp-k-framed { box-shadow: 0 1px 1px rgba(0, 0, 0, 0.3), 0 6px 14px rgba(40, 24, 12, 0.35); }
    .sp-k-framed .sp-frame { position: absolute; inset: 0; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.18), inset 2px 2px 2px rgba(255, 255, 255, 0.22), inset -2px -2px 3px rgba(0, 0, 0, 0.4); }
    .sp-k-framed .sp-mat { position: absolute; background: #f7f4ee; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.08), inset 0 2px 5px rgba(0, 0, 0, 0.12); }
    .sp-k-framed .sp-art { box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.18), inset 0 0 6px rgba(0, 0, 0, 0.25); }
    .sp-k-print { background: #fbfaf7; box-shadow: 0 1px 1px rgba(0, 0, 0, 0.18), 0 4px 10px rgba(40, 24, 12, 0.28); }
    .sp-k-canvas { box-shadow: 4px 8px 14px rgba(40, 24, 12, 0.35); }
    .sp-k-canvas .sp-art { inset: 0; }
    .sp-k-canvas .sp-art::after { content: ''; position: absolute; inset: 0; box-shadow: inset 0 0 8px rgba(0, 0, 0, 0.18); background: linear-gradient(120deg, rgba(255, 255, 255, 0.07), transparent 40%); }
    .sp-edge { position: absolute; background-repeat: no-repeat; filter: brightness(0.62); transform-origin: 0 0; }
    .sp-k-metal, .sp-k-acrylic { box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.5), 0 0 0 2px rgba(60, 60, 60, 0.55), 0 7px 14px rgba(40, 24, 12, 0.35); }
    .sp-k-acrylic { box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.7), 0 0 0 3px rgba(190, 215, 225, 0.5), 0 9px 16px rgba(40, 24, 12, 0.32); }
    .sp-k-metal .sp-art, .sp-k-acrylic .sp-art { inset: 0; }
    .sp-gloss { position: absolute; inset: 0; pointer-events: none; background: linear-gradient(115deg, transparent 32%, rgba(255, 255, 255, 0.3) 44%, rgba(255, 255, 255, 0.05) 52%, transparent 60%), linear-gradient(to bottom, rgba(255, 255, 255, 0.12), transparent 30%); }

    /* Wall scene */
    .sp-room { position: relative; width: 100%; overflow: hidden; background: linear-gradient(#e4dccf, #d7cdbd); }
    .sp-room .floor { position: absolute; left: 0; right: 0; bottom: 0; background: repeating-linear-gradient(90deg, #9b7b5d 0 var(--plank), #8f7054 var(--plank) calc(var(--plank) + 1px)); }
    .sp-room .floor::before { content: ''; position: absolute; inset: 0; background: linear-gradient(rgba(0, 0, 0, 0.18), transparent 60%); }
    .sp-room .base { position: absolute; left: 0; right: 0; background: #efe9de; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2); }
    .sp-room svg { position: absolute; display: block; }

    /* Crop modal */
    .sp-crop { position: fixed; inset: 0; z-index: 80; display: none; flex-direction: column; background: var(--paper); }
    .sp-crop.on { display: flex; }
    .sp-crop header { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid rgba(45, 29, 21, 0.12); }
    .sp-crop header h2 { margin: 0; flex: 1; font-family: Georgia, serif; font-weight: 500; font-size: 20px; }
    .sp-crop .sp-cbody { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; padding: 16px; min-height: 0; }
    .sp-cstage { position: relative; overflow: hidden; touch-action: none; user-select: none; -webkit-user-select: none; background: #ddd; }
    .sp-cstage img { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
    .sp-cwin { position: absolute; cursor: grab; box-shadow: 0 0 0 4000px rgba(246, 239, 230, 0.78); outline: 2px solid #fff; }
    .sp-cwin:active { cursor: grabbing; }
    .sp-ctl { display: flex; align-items: center; gap: 12px; width: 100%; max-width: 420px; padding: 10px 14px; border-radius: 14px; background: #fff; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1); }
    .sp-ctl input[type=range] { flex: 1; min-height: 44px; accent-color: var(--accent); }
    .sp-crop .sp-warn { max-width: 420px; margin: 0; }
    @media (min-width: 640px) { .sheet.picker { width: 600px; } }
    .toast { z-index: 90; bottom: 96px; }
</style>
<script>
window.StoreUI = (function () {
    var MIN_PPI = 150;
    var COLORS = { black: { name: 'Black', c: '#1d1b1a' }, white: { name: 'White', c: '#f3f0ea' }, walnut: { name: 'Walnut', c: '#5b3a26' } };
    var KINDS = { small_prints: 'print', large_prints: 'print', framed: 'framed', canvas: 'canvas', metal: 'metal', acrylic: 'acrylic' };
    var PRINT_GROUPS = { small_prints: 1, large_prints: 1 };
    /* Wall scene, in inches. The sofa is 84in wide, so everything on screen is to scale. */
    var ROOM_W = 132, ROOM_H = 110, FLOOR_Y = 98, SOFA_W = 84, SOFA_H = 36, SOFA_CX = 66, HANG_CENTER = 57, SOFA_CLEAR = 8;
    var SOFA_TOP_ABOVE_FLOOR = 33;
    var SVGNS = 'http://www.w3.org/2000/svg';

    function el(tag, cls) { var n = document.createElement(tag); if (cls) n.className = cls; return n; }
    function txt(tag, cls, t) { var n = el(tag, cls); n.textContent = t; return n; }
    function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
    function px(n) { return Math.round(n * 100) / 100 + 'px'; }
    function kindOf(p) { return KINDS[p.group] || 'print'; }
    function inch(n) { return (Math.round(n * 10) / 10) + ''; }

    /* Product size as hung: long side follows the photo's orientation. */
    function artSize(p, photo) {
        var a = p.width_in || 8, b = p.height_in || 10;
        var long = Math.max(a, b), short = Math.min(a, b);
        if (photo && photo.width && photo.height) {
            if (photo.height > photo.width) return { w: short, h: long };
            if (photo.width > photo.height) return { w: long, h: short };
        }
        return { w: a, h: b };
    }
    function layout(kind, art) {
        var short = Math.min(art.w, art.h), f = 0, m = 0, depth = 0;
        if (kind === 'framed') { f = 0.8; m = clamp(short * 0.14, 1, 2); }
        if (kind === 'print') { m = short <= 7 ? 0.25 : 0.4; }
        if (kind === 'canvas') { depth = 1.5; }
        return { f: f, m: m, depth: depth, w: art.w + 2 * (f + m), h: art.h + 2 * (f + m) };
    }
    /* Visible part of the photo: centre (x, y) and size (fw, fh) as fractions of the photo. */
    function view(photo, ar, crop) {
        var pa = photo && photo.width && photo.height ? photo.width / photo.height : ar;
        var fw = pa > ar ? ar / pa : 1, fh = pa > ar ? 1 : pa / ar;
        var z = Math.max(1, crop.zoom || 1);
        fw /= z; fh /= z;
        return { fw: fw, fh: fh, x: clamp(crop.x, fw / 2, 1 - fw / 2), y: clamp(crop.y, fh / 2, 1 - fh / 2) };
    }
    function isCropped(photo, ar, crop) { var v = view(photo, ar, crop); return v.fw < 0.995 || v.fh < 0.995; }
    function paintArt(node, url, v, wpx, hpx) {
        node.style.backgroundImage = 'url("' + url + '")';
        node.style.backgroundSize = px(wpx / v.fw) + ' ' + px(hpx / v.fh);
        node.style.backgroundPosition = px(-(v.x - v.fw / 2) * wpx / v.fw) + ' ' + px(-(v.y - v.fh / 2) * hpx / v.fh);
    }

    /* Draw one product: opts {kind, art, ppi, url, photo, crop, color}. Returns the element. */
    function product(o) {
        var P = o.ppi, L = layout(o.kind, o.art), v = view(o.photo, o.art.w / o.art.h, o.crop);
        var root = el('div', 'sp-prod sp-k-' + o.kind);
        root.style.width = px(L.w * P); root.style.height = px(L.h * P);
        var art = el('div', 'sp-art');
        var off = (L.f + L.m) * P;
        if (o.kind === 'framed') {
            var frame = el('div', 'sp-frame'); frame.style.background = (COLORS[o.color] || COLORS.black).c; root.appendChild(frame);
            var mat = el('div', 'sp-mat'); var fo = L.f * P; mat.style.inset = px(fo); root.appendChild(mat);
        }
        if (o.kind === 'canvas') {
            var d = L.depth * P * 0.5;
            var edge = el('div', 'sp-edge');
            edge.style.left = '100%'; edge.style.top = '0'; edge.style.width = px(d); edge.style.height = '100%';
            edge.style.transform = 'skewY(-40deg)';
            var bgW = L.w * P / v.fw, bgH = L.h * P / v.fh;
            edge.style.backgroundImage = 'url("' + o.url + '")';
            edge.style.backgroundSize = px(bgW) + ' ' + px(bgH);
            edge.style.backgroundPosition = px(-((v.x + v.fw / 2) * bgW - d)) + ' ' + px(-(v.y - v.fh / 2) * bgH);
            root.appendChild(edge);
        }
        if (o.kind !== 'framed' && o.kind !== 'print') { art.style.inset = '0'; }
        else { art.style.left = px(off); art.style.top = px(off); art.style.width = px(o.art.w * P); art.style.height = px(o.art.h * P); }
        paintArt(art, o.url, v, o.kind === 'framed' || o.kind === 'print' ? o.art.w * P : L.w * P, o.kind === 'framed' || o.kind === 'print' ? o.art.h * P : L.h * P);
        root.appendChild(art);
        if (o.kind === 'metal' || o.kind === 'acrylic') root.appendChild(el('div', 'sp-gloss'));
        root.dataset.outerW = L.w; root.dataset.outerH = L.h;
        return { el: root, w: L.w, h: L.h };
    }

    function sofa() {
        var s = document.createElementNS(SVGNS, 'svg');
        s.setAttribute('viewBox', '0 0 84 36');
        s.innerHTML =
            '<rect x="7" y="1" width="70" height="22" rx="6" fill="#a89b8a"/>' +
            '<rect x="9" y="3" width="31" height="18" rx="4" fill="#b6a998"/><rect x="44" y="3" width="31" height="18" rx="4" fill="#b6a998"/>' +
            '<rect x="6" y="19" width="72" height="11" rx="4" fill="#9a8d7b"/>' +
            '<rect x="9" y="15" width="33" height="12" rx="4" fill="#c4b8a7"/><rect x="42" y="15" width="33" height="12" rx="4" fill="#c4b8a7"/>' +
            '<rect x="0" y="10" width="11" height="21" rx="5" fill="#a89b8a"/><rect x="73" y="10" width="11" height="21" rx="5" fill="#a89b8a"/>' +
            '<rect x="6" y="30" width="3" height="5" fill="#4a3a2c"/><rect x="75" y="30" width="3" height="5" fill="#4a3a2c"/>';
        return s;
    }
    function plant() {
        var s = document.createElementNS(SVGNS, 'svg');
        s.setAttribute('viewBox', '0 0 14 44');
        s.innerHTML = '<path d="M7 30 C2 22 3 12 7 2 C11 12 12 22 7 30Z" fill="#6f8a64"/><path d="M7 30 C0 26 0 18 2 14 C6 18 8 24 7 30Z" fill="#82a074"/><path d="M7 30 C14 25 14 17 12 13 C8 18 6 24 7 30Z" fill="#5f7a55"/><path d="M2 30 H12 L11 43 H3Z" fill="#d9cdbb"/>';
        return s;
    }

    /* Room with the product hung at true scale. Redraws on resize. */
    function wallScene(host, opt) {
        var room = el('div', 'sp-room');
        host.appendChild(room);
        function draw() {
            var W = host.clientWidth; if (!W) return;
            var P = W / ROOM_W;
            room.textContent = '';
            room.style.height = px(ROOM_H * P);
            var floor = el('div', 'floor'); floor.style.height = px((ROOM_H - FLOOR_Y) * P); floor.style.setProperty('--plank', px(14 * P)); room.appendChild(floor);
            var base = el('div', 'base'); base.style.top = px((FLOOR_Y - 5) * P); base.style.height = px(5 * P); room.appendChild(base);
            var s = sofa(); s.style.width = px(SOFA_W * P); s.style.height = px(SOFA_H * P); s.style.left = px((SOFA_CX - SOFA_W / 2) * P); s.style.top = px((FLOOR_Y + 3 - SOFA_H) * P);
            room.appendChild(s);
            var pl = plant(); pl.style.width = px(14 * P); pl.style.height = px(44 * P); pl.style.left = px(113 * P); pl.style.top = px((FLOOR_Y + 3 - 44) * P); room.appendChild(pl);
            var made = product({ kind: opt.kind, art: opt.art, ppi: P, url: opt.url, photo: opt.photo, crop: opt.crop, color: opt.color });
            var maxBottom = FLOOR_Y - SOFA_TOP_ABOVE_FLOOR - SOFA_CLEAR;
            var cy = Math.min(FLOOR_Y - HANG_CENTER, maxBottom - made.h / 2);
            made.el.style.position = 'absolute';
            made.el.style.left = px((SOFA_CX - made.w / 2) * P); made.el.style.top = px(Math.max(2, cy - made.h / 2) * P);
            room.appendChild(made.el);
        }
        draw();
        if (window.ResizeObserver) new ResizeObserver(draw).observe(host); else window.addEventListener('resize', draw);
        return room;
    }

    function open(body, data, ctx) {
        var photo = data.photo, products = data.products;
        var groups = [], byGroup = {};
        products.forEach(function (p) { if (!byGroup[p.group]) { byGroup[p.group] = []; groups.push(p.group); } byGroup[p.group].push(p); });
        Object.keys(byGroup).forEach(function (g) { byGroup[g].sort(function (a, b) { return a.price_cents - b.price_cents; }); });

        function showList() {
            body.textContent = '';
            ctx.setTitle('Choose a print');
            [['Prints', true], ['Wall art', false]].forEach(function (sec) {
                var gs = groups.filter(function (g) { return !!PRINT_GROUPS[g] === sec[1]; });
                if (!gs.length) return;
                body.appendChild(txt('div', 'sp-grp', sec[0]));
                var grid = el('div', 'sp-tiles');
                gs.forEach(function (g) {
                    var list = byGroup[g], mid = list[Math.floor(list.length / 2)];
                    var t = el('button', 'sp-tile'); t.type = 'button';
                    var th = el('div', 'sp-thumb'); t.appendChild(th);
                    var art = artSize(mid, photo), L = layout(kindOf(mid), art);
                    var ppi = Math.min(104 / L.w, 104 / L.h);
                    th.appendChild(product({ kind: kindOf(mid), art: art, ppi: ppi, url: ctx.photoUrl, photo: photo, crop: { x: 0.5, y: 0.5, zoom: 1 }, color: 'black' }).el);
                    var m = el('div', 'sp-meta');
                    m.appendChild(txt('div', 'sp-name', mid.group_label));
                    m.appendChild(txt('div', 'sp-from', 'From ' + ctx.money(list[0].price_cents)));
                    t.appendChild(m);
                    t.addEventListener('click', function () { showProduct(g); });
                    grid.appendChild(t);
                });
                body.appendChild(grid);
            });
        }

        function showProduct(g) {
            var list = byGroup[g];
            var S = { idx: Math.floor((list.length - 1) / 2), color: 'black', tab: 'preview', crop: { x: 0.5, y: 0.5, zoom: 1 }, ar: null };
            ctx.setTitle(list[0].group_label);

            function render() {
                var p = list[S.idx], kind = kindOf(p), art = artSize(p, photo), ar = art.w / art.h;
                if (S.ar !== null && Math.abs(S.ar - ar) > 0.001) S.crop = { x: 0.5, y: 0.5, zoom: 1 };
                S.ar = ar;
                body.textContent = '';

                var top = el('div', 'sp-top');
                var back = txt('button', 'sp-back', '‹ All products'); back.type = 'button'; back.addEventListener('click', showList);
                top.appendChild(back);
                body.appendChild(top);

                var tabs = el('div', 'sp-tabs');
                [['preview', 'Preview'], ['wall', 'View on wall']].forEach(function (t) {
                    var b = txt('button', null, t[1]); b.type = 'button'; b.setAttribute('aria-pressed', String(S.tab === t[0]));
                    b.addEventListener('click', function () { S.tab = t[0]; render(); });
                    tabs.appendChild(b);
                });
                body.appendChild(tabs);

                var stage = el('div', 'sp-stage' + (S.tab === 'wall' ? ' wall' : ''));
                body.appendChild(stage);
                var cropped = isCropped(photo, ar, S.crop);
                if (S.tab === 'wall') {
                    wallScene(stage, { kind: kind, art: art, url: ctx.photoUrl, photo: photo, crop: S.crop, color: S.color });
                    var L0 = layout(kind, art);
                    body.appendChild(txt('p', 'sp-scale', 'Shown to scale: ' + inch(L0.w) + ' × ' + inch(L0.h) + ' in overall, on a 7 ft sofa.'));
                } else {
                    var L = layout(kind, art), sw = stage.clientWidth - 40, sh = stage.clientHeight - 40;
                    var ppi = Math.min(sw / L.w, sh / L.h);
                    stage.appendChild(product({ kind: kind, art: art, ppi: ppi, url: ctx.photoUrl, photo: photo, crop: S.crop, color: S.color }).el);
                }
                if (cropped) stage.appendChild(txt('span', 'sp-badge', 'Cropped'));

                if (kind === 'framed') {
                    body.appendChild(txt('div', 'sp-lbl', 'Frame color'));
                    var sw2 = el('div', 'sp-sw');
                    Object.keys(COLORS).forEach(function (k) {
                        var b = el('button'); b.type = 'button'; b.setAttribute('aria-pressed', String(S.color === k));
                        var i = el('i'); i.style.background = COLORS[k].c; b.appendChild(i); b.appendChild(txt('span', null, COLORS[k].name));
                        b.addEventListener('click', function () { S.color = k; render(); });
                        sw2.appendChild(b);
                    });
                    body.appendChild(sw2);
                }

                body.appendChild(txt('div', 'sp-lbl', 'Size'));
                var chips = el('div', 'sp-chips');
                list.forEach(function (q, i) {
                    var b = txt('button', 'sp-chip', inch(q.width_in) + ' × ' + inch(q.height_in) + '"'); b.type = 'button'; b.setAttribute('aria-pressed', String(i === S.idx));
                    b.addEventListener('click', function () { S.idx = i; render(); });
                    chips.appendChild(b);
                });
                body.appendChild(chips);

                var v = view(photo, ar, S.crop);
                var ppiEff = photo && photo.width ? Math.floor(photo.width * v.fw / art.w) : null;
                var warns = [];
                if (cropped && S.crop.zoom <= 1.001) warns.push('This size has a different shape than your photo, so the edges are cropped.');
                if (ppiEff !== null && ppiEff < MIN_PPI) warns.push('Low resolution: only ' + ppiEff + ' dpi at this size and crop; the print may look soft. Try a smaller size.');
                else if (p.warning && S.crop.zoom <= 1.001) warns.push(p.warning);
                warns.forEach(function (w) { body.appendChild(txt('p', 'sp-warn', w)); });

                var cropBtn = txt('button', 'btn ghost', 'Crop'); cropBtn.type = 'button';
                cropBtn.addEventListener('click', function () { openCrop(ar, S.crop, function (c) { S.crop = c; render(); }, art.w); });
                var add = txt('button', 'btn', 'Add to cart'); add.type = 'button';
                add.addEventListener('click', function () {
                    add.disabled = true;
                    ctx.add(p, { x: Math.round(v.x * 10000) / 10000, y: Math.round(v.y * 10000) / 10000, zoom: S.crop.zoom }, kind === 'framed' ? S.color : null)
                        .then(function () { add.disabled = false; }, function () { add.disabled = false; });
                });
                var buy = el('div', 'sp-buy');
                buy.appendChild(txt('div', 'sp-price', ctx.money(p.price_cents)));
                buy.appendChild(cropBtn); buy.appendChild(add);
                body.appendChild(buy);
            }
            render();
        }

        /* Crop modal: drag the window, slide to zoom. */
        var modal = null;
        function openCrop(ar, start, done, artW) {
            if (modal) modal.remove();
            modal = el('div', 'sp-crop on'); modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-label', 'Crop');
            var head = el('header'); head.appendChild(txt('h2', null, 'Crop'));
            var close = txt('button', 'btn ghost', 'Cancel'); close.type = 'button'; head.appendChild(close);
            modal.appendChild(head);
            var cb = el('div', 'sp-cbody'); modal.appendChild(cb);
            var pa = photo && photo.width && photo.height ? photo.width / photo.height : ar;
            var maxW = Math.min(window.innerWidth - 32, 560), maxH = Math.max(160, Math.min(window.innerHeight - 260, 460));
            var sw = Math.min(maxW, maxH * pa), sh = sw / pa;
            var stage = el('div', 'sp-cstage'); stage.style.width = px(sw); stage.style.height = px(sh);
            var img = el('img'); img.src = ctx.photoUrl; img.alt = ''; img.draggable = false; stage.appendChild(img);
            var win = el('div', 'sp-cwin'); stage.appendChild(win);
            cb.appendChild(stage);
            var warn = el('p', 'sp-warn'); cb.appendChild(warn);
            var ctl = el('div', 'sp-ctl');
            var slider = el('input'); slider.type = 'range'; slider.min = '1'; slider.max = '4'; slider.step = '0.01'; slider.value = String(start.zoom); slider.setAttribute('aria-label', 'Zoom');
            var reset = txt('button', 'btn ghost', 'Reset'); reset.type = 'button';
            var ok = txt('button', 'btn', 'Done'); ok.type = 'button';
            ctl.appendChild(slider); ctl.appendChild(reset); ctl.appendChild(ok);
            cb.appendChild(ctl);
            document.body.appendChild(modal);

            var c = { x: start.x, y: start.y, zoom: start.zoom };
            function paint() {
                var v = view(photo, ar, c); c.x = v.x; c.y = v.y;
                win.style.left = px((v.x - v.fw / 2) * sw); win.style.top = px((v.y - v.fh / 2) * sh);
                win.style.width = px(v.fw * sw); win.style.height = px(v.fh * sh);
                var shapeDiff = Math.abs(pa - ar) > 0.02;
                var ppiEff = photo && photo.width ? Math.floor(photo.width * v.fw / artW) : null;
                var msgs = [];
                if (shapeDiff || c.zoom > 1.001) msgs.push('Cropped: the faded area will not be printed.');
                if (ppiEff !== null && ppiEff < MIN_PPI) msgs.push('Low resolution: ' + ppiEff + ' dpi at this crop; the print may look soft.');
                warn.textContent = msgs.join(' ');
                warn.style.display = msgs.length ? '' : 'none';
            }
            slider.addEventListener('input', function () { c.zoom = parseFloat(slider.value); paint(); });
            var drag = null;
            win.addEventListener('pointerdown', function (e) { drag = { x: e.clientX, y: e.clientY, cx: c.x, cy: c.y }; win.setPointerCapture(e.pointerId); e.preventDefault(); });
            win.addEventListener('pointermove', function (e) { if (!drag) return; c.x = drag.cx + (e.clientX - drag.x) / sw; c.y = drag.cy + (e.clientY - drag.y) / sh; paint(); });
            ['pointerup', 'pointercancel'].forEach(function (n) { win.addEventListener(n, function () { drag = null; }); });
            reset.addEventListener('click', function () { c = { x: 0.5, y: 0.5, zoom: 1 }; slider.value = '1'; paint(); });
            function dismiss() { modal.remove(); modal = null; }
            close.addEventListener('click', dismiss);
            ok.addEventListener('click', function () { var out = { x: c.x, y: c.y, zoom: c.zoom }; dismiss(); done(out); });
            paint();
        }

        showList();
    }

    return { open: open, view: view, artSize: artSize, layout: layout };
})();
</script>
