// تلفن نرم‌افزاری WebRTC با sip.js (UMD: window.SIP). untested with real PBX.
(function () {
    'use strict';
    var root = document.querySelector('[data-softphone]');
    if (!root || root.getAttribute('data-ready') !== '1' || !window.SIP) { return; }
    var $ = function (s) { return root.querySelector(s); };
    var stateEl = $('[data-sp-state]'), num = $('[data-sp-num]'), btnCall = $('[data-sp-call]'), btnHang = $('[data-sp-hang]'), btnMute = $('[data-sp-mute]');
    var inc = $('[data-sp-incoming]'), incFrom = $('[data-sp-from]'), audio = $('[data-sp-audio]'), logEl = $('[data-sp-log]');
    var ua = null, cfg = null, session = null, pending = null, muted = false;
    function log(t) { var li = document.createElement('li'); li.textContent = new Date().toLocaleTimeString('fa-IR-u-nu-latn') + ' — ' + t; logEl.insertBefore(li, logEl.firstChild); }
    function setState(t, ok) { stateEl.textContent = t; stateEl.classList.toggle('is-ok', !!ok); }
    function busy(b) { btnCall.disabled = b || !ua; btnHang.disabled = !b; btnMute.disabled = !b; }
    function attach(s) {
        var sdh = s.sessionDescriptionHandler;
        if (!sdh || !sdh.peerConnection) { return; }
        var ms = new MediaStream();
        sdh.peerConnection.getReceivers().forEach(function (r) { if (r.track) { ms.addTrack(r.track); } });
        audio.srcObject = ms;
        audio.play().catch(function () { /* نیاز به تعامل کاربر */ });
    }
    function watch(s, label) {
        session = s;
        s.stateChange.addListener(function (st) {
            if (st === SIP.SessionState.Established) { attach(s); setState('در مکالمه', true); log(label + ': برقرار شد'); busy(true); }
            if (st === SIP.SessionState.Terminated) { session = null; muted = false; btnMute.setAttribute('aria-pressed', 'false'); audio.srcObject = null; setState('آماده', true); log(label + ': پایان یافت'); busy(false); inc.hidden = true; }
        });
        busy(true);
    }
    function start(c) {
        cfg = c;
        var uri = SIP.UserAgent.makeURI('sip:' + c.ext + '@' + c.domain);
        var ice = c.stun ? [{ urls: c.stun }] : [];
        ua = new SIP.UserAgent({
            uri: uri, transportOptions: { server: c.wss }, authorizationUsername: c.ext, authorizationPassword: c.pass,
            sessionDescriptionHandlerFactoryOptions: { peerConnectionConfiguration: { iceServers: ice } },
            delegate: {
                onInvite: function (inv) {
                    if (session) { inv.reject(); return; }
                    pending = inv; incFrom.textContent = (inv.remoteIdentity && inv.remoteIdentity.uri && inv.remoteIdentity.uri.user) || '';
                    inc.hidden = false; log('تماس ورودی');
                    inv.stateChange.addListener(function (st) { if (st === SIP.SessionState.Terminated && pending === inv) { pending = null; inc.hidden = true; } });
                }
            }
        });
        ua.start().then(function () {
            var reg = new SIP.Registerer(ua);
            reg.stateChange.addListener(function (st) {
                if (st === SIP.RegistererState.Registered) { setState('آماده', true); log('ثبت‌نام روی مرکز تلفن موفق'); busy(false); }
                if (st === SIP.RegistererState.Unregistered) { setState('ثبت‌نام نشده', false); }
            });
            return reg.register();
        }).catch(function () { setState('اتصال ناموفق', false); log('اتصال به مرکز تلفن برقرار نشد (آدرس WSS، گواهی TLS و فایروال را بررسی کنید)'); });
    }
    btnCall.addEventListener('click', function () {
        var n = num.value.replace(/[^0-9+*#]/g, '');
        if (!ua || !n || session) { return; }
        var target = SIP.UserAgent.makeURI('sip:' + n + '@' + cfg.domain);
        var inv = new SIP.Inviter(ua, target, { sessionDescriptionHandlerOptions: { constraints: { audio: true, video: false } } });
        watch(inv, 'تماس با ' + n); setState('در حال برقراری…', false);
        inv.invite().catch(function () { log('برقراری تماس ناموفق (دسترسی میکروفون یا مسیر تماس را بررسی کنید)'); });
    });
    btnHang.addEventListener('click', function () {
        if (!session) { return; }
        var st = session.state;
        if (st === SIP.SessionState.Established) { session.bye(); } else if (session.cancel) { session.cancel(); } else if (session.reject) { session.reject(); }
    });
    btnMute.addEventListener('click', function () {
        if (!session || !session.sessionDescriptionHandler) { return; }
        muted = !muted;
        session.sessionDescriptionHandler.peerConnection.getSenders().forEach(function (s) { if (s.track) { s.track.enabled = !muted; } });
        btnMute.setAttribute('aria-pressed', muted ? 'true' : 'false'); log(muted ? 'میکروفون بی‌صدا شد' : 'میکروفون فعال شد');
    });
    root.querySelectorAll('[data-sp-key]').forEach(function (k) {
        k.addEventListener('click', function () {
            var d = k.getAttribute('data-sp-key');
            if (session && session.state === SIP.SessionState.Established && session.sessionDescriptionHandler && session.sessionDescriptionHandler.sendDtmf) { session.sessionDescriptionHandler.sendDtmf(d); } else { num.value += d; }
        });
    });
    $('[data-sp-accept]').addEventListener('click', function () {
        if (!pending) { return; }
        var inv = pending; pending = null; inc.hidden = true; watch(inv, 'تماس ورودی');
        inv.accept({ sessionDescriptionHandlerOptions: { constraints: { audio: true, video: false } } }).catch(function () { log('پاسخ به تماس ناموفق'); });
    });
    $('[data-sp-reject]').addEventListener('click', function () { if (pending) { pending.reject(); pending = null; inc.hidden = true; } });
    window.addEventListener('beforeunload', function () { if (ua) { ua.stop(); } });
    setState('در حال اتصال…', false);
    fetch('/softphone/config', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { if (!r.ok) { throw new Error('cfg'); } return r.json(); }).then(start)
        .catch(function () { setState('تنظیمات ناقص', false); log('دریافت تنظیمات ناموفق بود'); });
})();
