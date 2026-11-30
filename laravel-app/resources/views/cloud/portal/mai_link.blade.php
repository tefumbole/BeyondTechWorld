@extends('beyond.layout')

@section('title', 'Whats MAI')
@section('meta_description', 'Link WhatsApp to Whats MAI by scanning a QR code.')

@push('head')
@include('cloud.portal.mai_install_head')
<style>
    .mai-link { max-width: 460px; margin: 0 auto; background: linear-gradient(165deg, rgba(8,32,78,.96), rgba(4,16,42,.94)); color: #fff; border: 1px solid rgba(212,175,55,.65); border-radius: 28px; padding: 1.2rem 1.2rem 1.6rem; }
    .mai-link h1 { margin: 0.2rem 0 0.35rem; font-size: 2rem; color: #fff; }
    .mai-link p, .mai-link label { color: rgba(255,255,255,.92); }
    .mai-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
    .mai-brand { display: inline-flex; align-items: center; gap: 8px; font-weight: 800; color: #fff; text-decoration: none; }
    .mai-signin { border: 1px solid rgba(255,255,255,.45); color: #fff; border-radius: 999px; padding: 0.35rem 0.85rem; font-weight: 700; text-decoration: none; }
    .qr-card { display: flex; flex-direction: column; align-items: center; gap: 12px; background: rgba(255,255,255,.06); border: 1px solid rgba(212,175,55,.35); border-radius: 18px; padding: 1rem; text-align: center; }
    .qr-card img, .qr-wait { width: 220px; height: 220px; background: #fff; border-radius: 12px; object-fit: contain; }
    .qr-wait { color: #072f6b; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 0.9rem; font-weight: 700; padding: 12px; }
    .qr-card strong { display: block; color: #fff; margin-bottom: 0.25rem; }
    .gold { display: block; width: 100%; background: #D4AF37; color: #072f6b; border: 0; border-radius: 999px; font-weight: 800; padding: 0.8rem 1.2rem; margin-top: 1rem; cursor: pointer; text-align: center; text-decoration: none; box-sizing: border-box; }
    .pair-form, .pair-help { width: 100%; text-align: left; }
    .pair-form label { display: block; font-weight: 700; margin: 0.7rem 0 0.25rem; }
    .pair-form input, .pair-form select { width: 100%; box-sizing: border-box; border-radius: 12px; border: 0; padding: 0.75rem 0.8rem; font-size: 18px; background: #fff; color: #10233f; caret-color: #072f6b; }
    .phone-row { display: flex; gap: 0; align-items: stretch; background: #fff; border-radius: 14px; overflow: hidden; }
    .phone-row input { flex: 1; min-width: 0; border-radius: 0; }
    .dial-open { border: 0; border-right: 1px solid #e2e8f0; background: #fff; color: #10233f; font-weight: 800; font-size: 16px; padding: 0 10px; white-space: nowrap; cursor: pointer; }
    .dial-sheet { margin-top: 8px; background: #fff; border-radius: 14px; overflow: hidden; }
    .dial-sheet input { width: 100%; border: 0; border-bottom: 1px solid #e2e8f0; border-radius: 0; color: #10233f; background: #fff; font-size: 16px; }
    .dial-list { max-height: 220px; overflow: auto; }
    .dial-list button { display: block; width: 100%; text-align: left; background: #fff; color: #10233f; border: 0; border-bottom: 1px solid #eef2f6; padding: 12px; font-size: 16px; font-weight: 700; cursor: pointer; }
    .install-mini { display: inline-block; width: auto; margin: 0.35rem 0 0; padding: 0; background: transparent; color: #F5D76E; border: 0; font-size: 0.85rem; font-weight: 700; text-decoration: underline; cursor: pointer; }
    .pair-code { font-size: 2rem; letter-spacing: 0.12em; font-weight: 800; color: #072f6b; background: #fff; border-radius: 12px; padding: 0.7rem 0.4rem; margin: 0.4rem 0; }
    .pair-bar { height: 8px; border-radius: 999px; background: rgba(11, 63, 144, .14); overflow: hidden; margin: 0.4rem 0 0.2rem; }
    .pair-bar i { display: block; height: 100%; width: 35%; background: #0b3f90; border-radius: 999px; animation: pair-slide 1.1s ease-in-out infinite; }
    .pair-bar.is-off { display: none; }
    @keyframes pair-slide { 0% { transform: translateX(-130%); } 100% { transform: translateX(320%); } }
    .pair-help li { margin: 0.35rem 0; }
    @media (max-width: 480px) {
        .mai-link { padding: 1rem 0.8rem 1.2rem; border-radius: 18px; }
        .mai-link h1 { font-size: 1.6rem; }
        .pair-code { font-size: 1.5rem; letter-spacing: 0.08em; }
        .qr-card img, .qr-wait { width: min(220px, 70vw); height: min(220px, 70vw); }
    }
    .ghost { display: block; width: 100%; background: transparent; color: #F5D76E; border: 1px solid rgba(212,175,55,.75); border-radius: 999px; font-weight: 800; padding: 0.75rem 1.2rem; margin-top: 0.7rem; cursor: pointer; text-align: center; }
    .ghost[disabled] { opacity: .45; cursor: default; }
    .link-choices { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 0.8rem; }
    .link-choices .gold, .link-choices .ghost { margin-top: 0; }
    .link-choices .is-idle { background: transparent; color: #F5D76E; border: 1px solid rgba(212,175,55,.75); }
    .note { background: rgba(212,175,55,.16); border-radius: 12px; padding: 0.65rem 0.75rem; }
    .bad { background: #fdecec; color: #7f1d1d; border-radius: 12px; padding: 0.65rem 0.75rem; }
    .is-off { display: none !important; }
    #qr-timer { color: #F5D76E; font-weight: 700; min-height: 1.2rem; }
</style>
@endpush

@section('content')
<section class="py-10" style="background:#041833;">
    <div class="max-w-5xl mx-auto px-4">
        <div class="mai-link">
            @php
                $pairCode = isset($session['pairing_code']) ? (string) $session['pairing_code'] : '';
                $pairAge = isset($session['pairing_age_ms']) ? (int) $session['pairing_age_ms'] : 0;
                $pairExpired = $pairCode !== '' && $pairAge >= 90000;
                $pairWaiting = $pairCode !== '' && ! $pairExpired;
                $pairFailed = ($session['status'] ?? '') === 'ERROR';
                $showForm = $pairCode !== '';
            @endphp
            <div id="link-panel">
            @if(session('message'))<p class="note">{{ session('message') }}</p>@endif
            @if(session('not_permitted'))<p class="bad">{{ session('not_permitted') }}</p>@endif
            <p class="bad is-off" id="link-error">@if(!empty($session['error'])){{ $session['error'] }}@endif</p>
            <div class="pair-form" id="pair-form">
                @php
                    $enteredPhone = preg_replace('/\D/', '', (string) $phone);
                    $selectedDial = '237';
                    $countries = \App\Support\CountryDialCodes::picker();
                    $selectedFlag = '';
                    $national = $enteredPhone;
                    if (strlen($enteredPhone) >= 8) {
                        $parts = \App\Support\CountryDialCodes::split('+'.$enteredPhone);
                        $selectedDial = preg_replace('/\D/', '', $parts[0]);
                        $national = $parts[1];
                    }
                    foreach ($countries as $country) {
                        if (preg_replace('/\D/', '', $country['code']) === $selectedDial && $country['flag'] !== '') {
                            $selectedFlag = $country['flag'];
                            break;
                        }
                    }
                @endphp
                <label for="link-phone">WhatsApp number</label>
                <div class="phone-row">
                    <button type="button" class="dial-open" id="dial-open" aria-label="Country">{{ trim($selectedFlag.' +'.$selectedDial) }}</button>
                    <input id="link-phone" inputmode="tel" autocomplete="tel" value="{{ $national }}" placeholder="6 75 32 17 39">
                </div>
                <input type="hidden" id="link-dial" value="{{ $selectedDial }}">
                <div id="dial-sheet" class="dial-sheet is-off">
                    <input id="dial-search" type="search" placeholder="Search a country" autocomplete="off" aria-label="Search a country">
                    <div class="dial-list" id="dial-list">
                        @foreach($countries as $country)
                            <button type="button" class="dial-item" data-dial="{{ preg_replace('/\D+/', '', $country['code']) }}" data-flag="{{ $country['flag'] }}">{{ $country['flag'] }} {{ $country['name'] }} ({{ $country['code'] }})</button>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="gold" id="pair-go">Get the code</button>
                <a class="ghost" href="{{ route('whatsapp.mai.open') }}?signup=1">Signup</a>
            </div>
            <div class="qr-card {{ ($pairWaiting || $pairExpired || $pairFailed) ? '' : 'is-off' }}" id="pair-card">
                <div id="pair-code" class="pair-code">{{ $pairCode }}</div>
                <button type="button" class="ghost" id="pair-copy">Copy code</button>
                <p id="pair-status">{{ $pairExpired ? 'Code expired.' : ($pairFailed ? ($session['error'] ?: 'The link failed.') : '') }}</p>
                <div id="pair-bar" class="pair-bar {{ ($pairExpired || $pairFailed) ? 'is-off' : '' }}"><i></i></div>
                <p id="qr-timer"></p>
                <button type="button" class="ghost {{ $pairExpired ? '' : 'is-off' }}" id="pair-fresh">Create a new code</button>
            </div>
            <p id="link-ready" class="note {{ ($session['status'] ?? '') === 'CONNECTED' ? '' : 'is-off' }}">WhatsApp is linked for this phone.</p>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var QR_LIFE = 60000;
    var CODE_LIFE = 90000;
    var shownAt = 0;
    @if($pairCode !== '')
    shownAt = Date.now() - {{ (int) $pairAge }};
    @endif
    var mode = 'phone';
    var pollTimer = null;
    var tickTimer = null;
    var refreshing = false;
    var statusBusy = false;
    var statusAgain = false;
    var dialOpen = document.getElementById('dial-open');
    var dialSheet = document.getElementById('dial-sheet');
    var dialSearch = document.getElementById('dial-search');
    var dialItems = document.querySelectorAll('.dial-item');
    if (dialOpen && dialSheet) {
        dialOpen.onclick = function () {
            var open = dialSheet.classList.contains('is-off');
            dialSheet.classList.toggle('is-off', !open);
            if (open && dialSearch) dialSearch.focus();
        };
    }
    if (dialSearch) {
        dialSearch.oninput = function () {
            var query = dialSearch.value.toLowerCase();
            for (var i = 0; i < dialItems.length; i++) {
                dialItems[i].classList.toggle('is-off', dialItems[i].textContent.toLowerCase().indexOf(query) === -1);
            }
        };
    }
    for (var d = 0; d < dialItems.length; d++) {
        dialItems[d].onclick = function () {
            var code = this.getAttribute('data-dial');
            var flag = this.getAttribute('data-flag') || '';
            document.getElementById('link-dial').value = code;
            if (dialOpen) dialOpen.textContent = (flag ? flag + ' ' : '') + '+' + code;
            if (dialSheet) dialSheet.classList.add('is-off');
            if (dialSearch) dialSearch.value = '';
            for (var i = 0; i < dialItems.length; i++) dialItems[i].classList.remove('is-off');
            applyNational();
            var phone = document.getElementById('link-phone');
            if (phone) phone.focus();
        };
    }
    function nationalDigits(value, dialCode) {
        var digits = String(value || '').replace(/\D+/g, '');
        if (digits.indexOf('00') === 0) digits = digits.slice(2);
        if (dialCode && digits.indexOf(dialCode) === 0 && digits.length >= dialCode.length + 6) {
            digits = digits.slice(dialCode.length);
        }
        if (dialCode !== '237' && digits.indexOf('237') === 0 && digits.length - 3 >= 7 && digits.length - 3 <= 10) {
            digits = digits.slice(3);
        }
        return digits;
    }
    function applyNational() {
        var phone = document.getElementById('link-phone');
        var dial = document.getElementById('link-dial');
        if (!phone || !dial) return;
        phone.value = nationalDigits(phone.value, String(dial.value || ''));
    }
    var phoneInput = document.getElementById('link-phone');
    if (phoneInput) {
        phoneInput.addEventListener('focus', function () {
            setTimeout(function () { phoneInput.scrollIntoView({block: 'center'}); }, 280);
        });
    }
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () {
            var gap = Math.max(0, window.innerHeight - window.visualViewport.height);
            document.body.style.paddingBottom = gap ? (gap + 16) + 'px' : '';
            if (document.activeElement && document.activeElement.id === 'link-phone') {
                document.activeElement.scrollIntoView({block: 'center'});
            }
        });
    }
    var csrf = @json(csrf_token());
    var useCookie = true;
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
    var pairUrl = @json(route('whatsapp.mai.link.pair'));
    var statusUrl = @json(route('whatsapp.mai.link.status'));
    var qrUrl = @json(route('whatsapp.mai.link.qr'));

    function showQr(src, ageMs) {
        var qr = document.getElementById('link-qr');
        var wait = document.getElementById('qr-wait');
        var refresh = document.getElementById('qr-refresh');
        if (!src) return;
        if (qr) {
            qr.src = src;
            qr.classList.remove('is-off');
        }
        if (wait) wait.classList.add('is-off');
        shownAt = Date.now() - (ageMs || 0);
        if (refresh) {
            refresh.classList.add('is-off');
            refresh.disabled = false;
            refresh.textContent = 'Refresh QR code';
        }
        paintTimer();
    }

    function showWait(text) {
        var qr = document.getElementById('link-qr');
        var wait = document.getElementById('qr-wait');
        if (qr) qr.classList.add('is-off');
        if (wait) {
            wait.classList.remove('is-off');
            wait.textContent = text || 'Preparing the QR code';
        }
    }

    function paintTimer() {
        var node = document.getElementById('qr-timer');
        var refresh = document.getElementById('qr-refresh');
        if (!shownAt) {
            if (node) node.textContent = '';
            return;
        }
        var left = Math.max(0, (mode === 'qr' ? QR_LIFE : CODE_LIFE) - (Date.now() - shownAt));
        if (node) {
            node.textContent = left > 0
                ? ('This code is valid for ' + Math.ceil(left / 1000) + 's')
                : 'Code expired.';
        }
        if (refresh && left <= 0) {
            refresh.classList.remove('is-off');
        }
    }

    function fields() {
        var dial = document.getElementById('link-dial');
        var selected = dial ? String(dial.value || '') : '';
        applyNational();
        var phone = document.getElementById('link-phone');
        return {
            phone: phone ? nationalDigits(phone.value, selected) : '',
            dial: selected
        };
    }

    function showError(text) {
        var err = document.getElementById('link-error');
        if (!err) return;
        if (!text) {
            err.classList.add('is-off');
            err.textContent = '';
            return;
        }
        err.classList.remove('is-off');
        err.textContent = text;
    }

    function rememberAttempt(data) {
        if (!data || !data.pairing_code) return;
        try {
            sessionStorage.setItem('mai-link-attempt', JSON.stringify({
                code: data.pairing_code,
                at: Date.now() - (data.pairing_age_ms || 0)
            }));
        } catch (e) {}
    }

    function paintCode(data) {
        var card = document.getElementById('pair-card');
        var code = document.getElementById('pair-code');
        var status = document.getElementById('pair-status');
        var fresh = document.getElementById('pair-fresh');
        if (card) card.classList.remove('is-off');
        if (code && data && data.pairing_code) {
            code.textContent = data.pairing_code;
            shownAt = Date.now() - (data.pairing_age_ms || 0);
            rememberAttempt(data);
        } else if (code && data && !data.pairing_code && (data.status === 'ERROR' || data.status === 'CONNECTING' || data.status === 'UNLINKED')) {
            code.textContent = '';
            shownAt = 0;
            try { sessionStorage.removeItem('mai-link-attempt'); } catch (e) {}
        }
        var left = shownAt ? Math.max(0, CODE_LIFE - (Date.now() - shownAt)) : 0;
        var expired = !!(data && data.pairing_code && left <= 0);
        var failed = !!(data && data.status === 'ERROR');
        if (status) {
            if (failed) status.textContent = (data && data.error) || 'The link failed.';
            else if (expired) status.textContent = 'Code expired.';
            else if (data && data.status === 'CONNECTING' && !(data && data.pairing_code)) status.textContent = 'Creating the link code.';
            else if (data && (data.pairing_code || data.status === 'CONNECTING')) status.textContent = '';
            else status.textContent = 'Creating the link code.';
        }
        var timer = document.getElementById('qr-timer');
        if (timer) {
            timer.textContent = left > 0
                ? ('This code is valid for ' + Math.ceil(left / 1000) + 's')
                : (shownAt ? 'Code expired.' : '');
        }
        if (fresh) fresh.classList.toggle('is-off', left > 0 && !failed);
        var bar = document.getElementById('pair-bar');
        if (bar) bar.classList.toggle('is-off', failed || expired);
        if (data && data.error && !(data.pairing_code)) showError(data.error);
        else showError('');
    }

    function finish(data) {
        if (data && data.signup) {
            window.location = data.signup;
            return true;
        }
        if (data && data.signin) {
            window.location = data.signin;
            return true;
        }
        if (data && data.redirect) {
            try { sessionStorage.removeItem('mai-link-attempt'); } catch (e) {}
            if (pollTimer) clearInterval(pollTimer);
            window.location = data.redirect;
            return true;
        }
        return false;
    }

    function paint(data) {
        var ready = document.getElementById('link-ready');
        if (finish(data)) return;
        if (data && data.status === 'CONNECTED') {
            if (ready) ready.classList.remove('is-off');
            return;
        }
        if (mode === 'phone') {
            if (data && (data.pairing_code || data.error || data.status === 'ERROR' || data.status === 'CONNECTING')) paintCode(data);
            return;
        }
        if (data && data.status === 'CONNECTING' && !data.qr) {
            showWait('Opening Whats MAI…');
            return;
        }
        if (data && data.qr) {
            var current = document.getElementById('link-qr');
            var stillGood = shownAt && (Date.now() - shownAt) < QR_LIFE && current && current.src && current.src.indexOf('data:image') === 0 && !current.classList.contains('is-off');
            if (stillGood) return;
            showQr(data.qr, data.qr_age_ms || 0);
            showError('');
            return;
        }
        if (data && data.error) {
            showWait(data.error);
            showError(data.error);
            var refresh = document.getElementById('qr-refresh');
            if (refresh) refresh.classList.remove('is-off');
        } else if (!document.getElementById('link-qr') || document.getElementById('link-qr').classList.contains('is-off')) {
            showWait(data && data.status === 'CONNECTING' ? 'Connecting your WhatsApp…' : 'Preparing the QR code');
        }
    }

    function readCookie(name) {
        var parts = document.cookie ? document.cookie.split(';') : [];
        var prefix = name + '=';
        for (var i = 0; i < parts.length; i++) {
            var part = parts[i].replace(/^\s+/, '');
            if (part.indexOf(prefix) === 0) return decodeURIComponent(part.substring(prefix.length));
        }
        return '';
    }
    function postJson(url, body, tried) {
        var headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        };
        var cookie = useCookie ? readCookie('XSRF-TOKEN') : '';
        if (cookie) headers['X-XSRF-TOKEN'] = cookie;
        else headers['X-CSRF-TOKEN'] = csrf;
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: headers,
            body: JSON.stringify(body || {})
        }).then(function (response) {
            if (response.status === 419 && !tried) {
                useCookie = false;
                return fetch(@json(route('whatsapp.mai.csrf')), {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
                    .then(function (fresh) { return fresh.json(); })
                    .then(function (fresh) {
                        if (fresh && fresh.csrf) csrf = fresh.csrf;
                        return postJson(url, body, true);
                    });
            }
            return response.json();
        });
    }

    function markChoice(which) {
        var code = document.getElementById('choose-code');
        var qr = document.getElementById('choose-qr');
        if (code) {
            code.classList.toggle('is-idle', which !== 'code');
            code.setAttribute('aria-pressed', which === 'code' ? 'true' : 'false');
        }
        if (qr) {
            qr.classList.toggle('is-idle', which !== 'qr');
            qr.setAttribute('aria-pressed', which === 'qr' ? 'true' : 'false');
        }
    }

    function showCodeForm() {
        mode = 'phone';
        markChoice('code');
        var form = document.getElementById('pair-form');
        var card = document.getElementById('qr-card');
        var refresh = document.getElementById('qr-refresh');
        if (form) form.classList.remove('is-off');
        if (card) card.classList.add('is-off');
        if (refresh) refresh.classList.add('is-off');
    }

    function refreshQr() {
        if (refreshing) return;
        refreshing = true;
        mode = 'qr';
        markChoice('qr');
        var refresh = document.getElementById('qr-refresh');
        var card = document.getElementById('qr-card');
        var pairCard = document.getElementById('pair-card');
        var form = document.getElementById('pair-form');
        if (card) card.classList.remove('is-off');
        if (pairCard) pairCard.classList.add('is-off');
        if (form) form.classList.add('is-off');
        if (refresh) {
            refresh.disabled = true;
            refresh.textContent = 'Refreshing…';
        }
        showWait('Preparing a new QR code…');
        shownAt = 0;
        var entered = fields();
        postJson(qrUrl, { phone: entered.phone, dial: entered.dial }).then(function (data) {
            refreshing = false;
            paint(data);
            if (refresh) {
                refresh.disabled = false;
                refresh.textContent = 'Refresh QR code';
                if (!(data && data.qr)) refresh.classList.remove('is-off');
            }
        }).catch(function () {
            refreshing = false;
            showWait('The QR code could not be created. Try again.');
            if (refresh) {
                refresh.disabled = false;
                refresh.classList.remove('is-off');
                refresh.textContent = 'Refresh QR code';
            }
        });
    }

    function requestCode(fresh) {
        if (refreshing) return;
        refreshing = true;
        mode = 'phone';
        var qrCard = document.getElementById('qr-card');
        if (qrCard) qrCard.classList.add('is-off');
        if (fresh) {
            shownAt = 0;
            var oldCode = document.getElementById('pair-code');
            if (oldCode) oldCode.textContent = '';
            try { sessionStorage.removeItem('mai-link-attempt'); } catch (e) {}
        }
        paintCode({ status: 'CONNECTING' });
        var entered = fields();
        postJson(pairUrl, { phone: entered.phone, dial: entered.dial, fresh: fresh ? 1 : 0 }).then(function (data) {
            refreshing = false;
            paint(data);
        }).catch(function () {
            refreshing = false;
            showError('The link code could not be created.');
        });
    }

    function restoreAttempt() {
        var existing = document.getElementById('pair-code');
        if (existing && existing.textContent.replace(/\s+/g, '') !== '') return;
        var saved = null;
        try { saved = JSON.parse(sessionStorage.getItem('mai-link-attempt') || 'null'); } catch (e) { saved = null; }
        if (!saved || !saved.code) return;
        paintCode({ pairing_code: saved.code, pairing_age_ms: Date.now() - (saved.at || Date.now()), status: 'AWAITING_QR' });
    }

    function tickStatus() {
        if (statusBusy) { statusAgain = true; return; }
        statusBusy = true;
        var url = statusUrl + (mode === 'qr' ? '?qr=1' : '');
        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) {
                return response.json().then(function (data) {
                    data = data || {};
                    if (response.status === 401 && !data.signin) data.signin = @json(route('whatsapp.mai.open'));
                    return data;
                });
            })
            .then(function (data) {
                paint(data);
                if (mode === 'qr' && shownAt && Date.now() - shownAt >= QR_LIFE && !(data && (data.status === 'CONNECTED' || data.status === 'CONNECTING' || data.redirect || data.signin))) {
                    refreshQr();
                }
            })
            .catch(function () {})
            .then(function () {
                statusBusy = false;
                if (statusAgain) { statusAgain = false; tickStatus(); }
            });
    }

    var refreshBtn = document.getElementById('qr-refresh');
    if (refreshBtn) refreshBtn.onclick = refreshQr;
    var chooseQr = document.getElementById('choose-qr');
    if (chooseQr) chooseQr.onclick = refreshQr;
    var chooseCode = document.getElementById('choose-code');
    if (chooseCode) chooseCode.onclick = showCodeForm;
    markChoice('code');
    var pairBtn = document.getElementById('pair-go');
    if (pairBtn) pairBtn.onclick = function () { requestCode(false); };
    var freshBtn = document.getElementById('pair-fresh');
    if (freshBtn) freshBtn.onclick = function () { requestCode(true); };
    var copyBtn = document.getElementById('pair-copy');
    if (copyBtn) copyBtn.onclick = function () {
        var code = (document.getElementById('pair-code').textContent || '').replace(/\s+/g, '');
        if (!code) return;
        var done = function () { copyBtn.textContent = 'Copied'; };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(code).then(done).catch(done);
        else done();
    };
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) tickStatus();
    });
    window.addEventListener('focus', function () { tickStatus(); });
    window.addEventListener('pageshow', function () { tickStatus(); });
    restoreAttempt();
    pollTimer = setInterval(tickStatus, 400);
    tickTimer = setInterval(paintTimer, 1000);
})();
</script>
@endpush
