{{-- First-party analytics: no cookies, no IP stored, no form values. Honors Do Not Track.
     A visit only counts as human after real scroll/touch/mouse/key input. --}}
<script>
(function () {
    if (navigator.doNotTrack === '1' || window.doNotTrack === '1') { return; }
    var url = '{{ route('analytics.beacon', [], false) }}';
    function rid() {
        var a = new Uint8Array(12);
        (window.crypto || window.msCrypto).getRandomValues(a);
        return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }
    var sid;
    try { sid = sessionStorage.getItem('_a_sid'); if (!sid) { sid = rid(); sessionStorage.setItem('_a_sid', sid); } } catch (e) { sid = rid(); }
    var pv = rid(), t0 = Date.now(), human = false, maxScroll = 0, events = [], forms = new WeakMap();
    var q = new URLSearchParams(location.search);
    var w = window.innerWidth, ref = '';
    try { ref = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
    if (ref === location.hostname) { ref = ''; }

    function send(body) {
        body.pv = pv; body.sid = sid; body.path = location.pathname;
        var json = JSON.stringify(body);
        try {
            if (navigator.sendBeacon && navigator.sendBeacon(url, new Blob([json], { type: 'text/plain' }))) { return; }
        } catch (e) {}
        try { fetch(url, { method: 'POST', body: json, keepalive: true, headers: { 'Content-Type': 'text/plain' } }); } catch (e) {}
    }
    function ev(type, label) { if (events.length < 25) { events.push({ type: type, label: String(label || '').slice(0, 200) }); } }
    function flush() {
        var abandon = [];
        document.querySelectorAll('form').forEach(function (f) {
            var s = forms.get(f);
            if (s && s.started && !s.submitted && !s.reported) { s.reported = true; abandon.push(s.last || 'unknown'); }
        });
        abandon.forEach(function (l) { ev('form_abandon', l); });
        var scrollTop = window.pageYOffset || 0, docH = Math.max(document.documentElement.scrollHeight, 1);
        maxScroll = Math.max(maxScroll, Math.min(100, Math.round(((scrollTop + window.innerHeight) / docH) * 100)));
        send({ t: 'end', sec: Math.round((Date.now() - t0) / 1000), scr: maxScroll, human: human, ev: events });
        events = [];
    }
    function markHuman() { human = true; }

    send({
        t: 'pv', ref: ref, us: q.get('utm_source') || '', um: q.get('utm_medium') || '', uc: q.get('utm_campaign') || '',
        dev: w < 700 ? 'mobile' : (w < 1100 ? 'tablet' : 'desktop'), vw: w, vh: window.innerHeight
    });

    ['pointerdown', 'touchstart', 'keydown', 'wheel', 'mousemove'].forEach(function (n) {
        window.addEventListener(n, markHuman, { once: true, capture: true, passive: true });
    });
    window.addEventListener('scroll', function () {
        human = true;
        var h = Math.max(document.documentElement.scrollHeight, 1);
        maxScroll = Math.max(maxScroll, Math.min(100, Math.round((((window.pageYOffset || 0) + window.innerHeight) / h) * 100)));
    }, { passive: true });

    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        if (!a) { return; }
        var href = a.getAttribute('href') || '', label = '';
        if (/^tel:/i.test(href)) { label = 'call'; }
        else if (/^sms:/i.test(href)) { label = 'text'; }
        else if (/^mailto:/i.test(href)) { label = 'email'; }
        else if (/^\/inquire(\?|$|#)/.test(href) || a.hasAttribute('data-track-contact')) { label = 'contact'; }
        if (label) { ev('tap', label); flush(); return; }
        if (a.hostname && a.hostname !== location.hostname && /^https?:$/.test(a.protocol)) { ev('outbound', a.hostname); flush(); }
    }, true);

    function formState(f) { var s = forms.get(f); if (!s) { s = {}; forms.set(f, s); } return s; }
    document.addEventListener('focusin', function (e) {
        var el = e.target, f = el.form || (el.closest && el.closest('form'));
        if (!f || !/^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName)) { return; }
        var s = formState(f);
        if (!s.started) { s.started = true; ev('form_start', f.id || f.getAttribute('action') || 'form'); }
        s.last = (el.name || el.id || el.type || 'field').slice(0, 60);
    }, true);
    document.addEventListener('inquiry:step-complete', function (e) { ev('form_step', 'step_' + ((e.detail && e.detail.step) || '?')); });
    document.addEventListener('submit', function (e) {
        var s = formState(e.target); s.submitted = true;
        ev('form_submit', e.target.id || e.target.getAttribute('action') || 'form'); human = true; flush();
    }, true);

    window.addEventListener('error', function (e) {
        ev('js_error', (e.message || 'error') + ' @' + String(e.filename || '').split('/').pop() + ':' + (e.lineno || 0));
    });
    window.addEventListener('unhandledrejection', function () { ev('js_error', 'unhandledrejection'); });

    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { flush(); } });
    window.addEventListener('pagehide', flush);
})();
</script>
