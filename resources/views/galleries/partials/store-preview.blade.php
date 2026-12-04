{{-- Product previews for the share page print store: drawn in CSS/SVG, no images needed. Styles live in resources/css/gallery.css. --}}
<script>
window.StoreUI = (function () {
    var MIN_PPI = 150;
    var COLORS = { black: { name: 'Black', c: '#1d1b1a' }, white: { name: 'White', c: '#f3f0ea' }, walnut: { name: 'Walnut', c: '#5b3a26' } };
    var KINDS = { small_prints: 'print', large_prints: 'print', framed: 'framed', canvas: 'canvas', metal: 'metal', acrylic: 'acrylic' };
    var PRINT_GROUPS = { small_prints: 1, large_prints: 1 };
    /* Wall scene, in inches, cropped tight around the sofa (x from ROOM_X0, y from ROOM_Y0). The sofa is 84in wide, so everything on screen is to scale. */
    var ROOM_X0 = 22, ROOM_Y0 = 14, ROOM_W = 88, ROOM_H = 86, FLOOR_Y = 98, SOFA_W = 84, SOFA_H = 36, SOFA_CX = 66, HANG_CENTER = 57, SOFA_CLEAR = 8;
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
    /* Room with the product hung at true scale. Redraws on resize. */
    function wallScene(host, opt) {
        var room = el('div', 'sp-room');
        host.appendChild(room);
        function draw() {
            var W = host.clientWidth; if (!W) return;
            var P = W / ROOM_W;
            room.textContent = '';
            var made = product({ kind: opt.kind, art: opt.art, ppi: P, url: opt.url, photo: opt.photo, crop: opt.crop, color: opt.color });
            var maxBottom = FLOOR_Y - SOFA_TOP_ABOVE_FLOOR - SOFA_CLEAR;
            var cy = Math.min(FLOOR_Y - HANG_CENTER, maxBottom - made.h / 2);
            var top = Math.max(2, cy - made.h / 2);
            /* Start the view just above the artwork, and cap its height so the print stays large. */
            var y0 = clamp(top - 6, 0, 40);
            var visH = Math.min((ROOM_Y0 + ROOM_H - y0) * P, Math.max(260, window.innerHeight * 0.56));
            room.style.height = px(visH);
            var X = function (v) { return px((v - ROOM_X0) * P); }, Y = function (v) { return px((v - y0) * P); };
            var floor = el('div', 'floor'); floor.style.height = px((ROOM_Y0 + ROOM_H - FLOOR_Y) * P); floor.style.top = Y(FLOOR_Y); floor.style.bottom = 'auto'; floor.style.setProperty('--plank', px(14 * P)); room.appendChild(floor);
            var base = el('div', 'base'); base.style.top = Y(FLOOR_Y - 5); base.style.height = px(5 * P); room.appendChild(base);
            var s = sofa(); s.style.width = px(SOFA_W * P); s.style.height = px(SOFA_H * P); s.style.left = X(SOFA_CX - SOFA_W / 2); s.style.top = Y(FLOOR_Y + 3 - SOFA_H);
            room.appendChild(s);
            made.el.style.position = 'absolute';
            made.el.style.left = X(SOFA_CX - made.w / 2); made.el.style.top = Y(top);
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

        /* Effective dpi if the photo fills the print with no extra zoom. */
        function dpiAt(p) {
            if (!photo || !photo.width || !photo.height) return null;
            var art = artSize(p, photo), v = view(photo, art.w / art.h, { x: 0.5, y: 0.5, zoom: 1 });
            return Math.floor(photo.width * v.fw / art.w);
        }
        /* One clear message for shape-crop and low-resolution cases. */
        function fitMessage(shapeCropped, dpi, tip) {
            var low = dpi !== null && dpi < MIN_PPI;
            if (shapeCropped && low) return 'This size crops the edges of your photo and is only ' + dpi + ' dpi, so the print may look soft. ' + tip;
            if (low) return 'Low resolution: only ' + dpi + ' dpi at this size, so the print may look soft. ' + tip;
            if (shapeCropped) return 'This size has a different shape than your photo, so the edges are cropped.';
            return '';
        }
        /* Largest size that does not trigger a low-resolution warning; smallest size if none qualifies. */
        function bestFit(list) {
            var best = -1;
            list.forEach(function (q, i) { var d = dpiAt(q); if (d === null || d >= MIN_PPI) best = i; });
            return best < 0 ? 0 : best;
        }

        function showProduct(g) {
            var list = byGroup[g];
            var S = { idx: bestFit(list), color: 'black', tab: 'preview', crop: { x: 0.5, y: 0.5, zoom: 1 }, ar: null };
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
                    var L = layout(kind, art), sw = stage.clientWidth - 24, sh = stage.clientHeight - 24;
                    var ppi = Math.min(sw / L.w, sh / L.h);
                    stage.appendChild(product({ kind: kind, art: art, ppi: ppi, url: ctx.photoUrl, photo: photo, crop: S.crop, color: S.color }).el);
                }
                if (cropped) stage.appendChild(txt('span', 'sp-badge', 'Cropped'));
                var warnHost = el('div'); body.appendChild(warnHost);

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
                var msg = fitMessage(cropped && S.crop.zoom <= 1.001, ppiEff, 'Try a smaller size or adjust the crop.');
                if (!msg && p.warning && S.crop.zoom <= 1.001) msg = p.warning;
                if (msg) warnHost.appendChild(txt('p', 'sp-warn', msg));

                var cropBtn = txt('button', 'cta-secondary gallery-btn', 'Crop'); cropBtn.type = 'button';
                cropBtn.addEventListener('click', function () { openCrop(ar, S.crop, function (c) { S.crop = c; render(); }, art.w); });
                var add = txt('button', 'cta gallery-btn', 'Add to cart'); add.type = 'button';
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
            modal = el('div', 'sp-crop is-open'); modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-label', 'Crop');
            var head = el('header'); head.appendChild(txt('h2', null, 'Crop'));
            var close = txt('button', 'cta-secondary gallery-btn', 'Cancel'); close.type = 'button'; head.appendChild(close);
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
            var reset = txt('button', 'cta-secondary gallery-btn', 'Reset'); reset.type = 'button';
            var ok = txt('button', 'cta gallery-btn', 'Done'); ok.type = 'button';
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
                var m = fitMessage(shapeDiff || c.zoom > 1.001, ppiEff, 'Zoom out for a sharper print.');
                warn.textContent = m;
                var msgs = m ? [m] : [];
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
