<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign up — Whats MAI</title>
    @include('cloud.portal.mai_install_head')
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #eef3fb; color: #10233f; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body { min-height: 100vh; padding: 20px 16px calc(28px + env(safe-area-inset-bottom)); background: radial-gradient(1200px 480px at 50% -80px, #fff 0%, #e7eef8 55%, #f6f3ea 100%); }
        main { max-width: 440px; margin: 0 auto; }
        .top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
        .brand { display: inline-flex; align-items: center; gap: 8px; font-weight: 800; color: #072f6b; text-decoration: none; letter-spacing: -0.02em; }
        .text-btn { background: transparent; border: 0; color: #0b3f90; font-weight: 800; font-size: 16px; padding: 8px; cursor: pointer; }
        h1 { margin: 0 0 8px; font-size: 2rem; letter-spacing: -0.04em; color: #072f6b; }
        p.hint { margin: 0 0 16px; color: #4b5c73; line-height: 1.45; }
        .card { background: #fff; border: 0; border-radius: 24px; padding: 18px; box-shadow: 0 16px 40px rgba(7, 47, 107, .08); }
        .phone-row { display: flex; align-items: stretch; gap: 8px; background: #fff; border: 1px solid #c5d0de; border-radius: 14px; padding: 4px; }
        .dial-btn, .phone-row input, .field input {
            color: #10233f; background: #fff; caret-color: #0b3f90; font-size: 18px;
        }
        .dial-btn {
            border: 0; border-radius: 10px; padding: 0 10px; font-weight: 800; white-space: nowrap; cursor: pointer;
        }
        .phone-row input { flex: 1; min-width: 0; border: 0; padding: 12px 8px; outline: none; }
        .dial-list { max-height: 220px; overflow: auto; margin-top: 8px; border: 1px solid #e2e8f0; border-radius: 12px; }
        .dial-list button { display: block; width: 100%; text-align: left; background: #fff; color: #10233f; border: 0; border-bottom: 1px solid #eef2f6; padding: 12px; font-size: 16px; cursor: pointer; }
        .gold, .line {
            display: block; width: 100%; border-radius: 999px; font-weight: 800; font-size: 16px; padding: 14px 16px; margin-top: 14px; cursor: pointer;
        }
        .gold { background: #D4AF37; color: #072f6b; border: 0; }
        .line { background: #fff; color: #072f6b; border: 1px solid #D4AF37; }
        .gold[disabled] { opacity: .55; }
        .install-mini { display: block; width: auto; margin: 18px auto 0; padding: 0; background: transparent; border: 0; color: #0b3f90; font-size: 14px; font-weight: 700; text-decoration: underline; cursor: pointer; }
        #dial-search { width: 100%; border: 0; border-bottom: 1px solid #e2e8f0; border-radius: 0; padding: 12px; color: #10233f; background: #fff; font-size: 16px; }
        .field { margin-top: 12px; }
        .field label { display: block; font-weight: 700; margin-bottom: 6px; }
        .field input { width: 100%; border: 1px solid #c5d0de; border-radius: 12px; padding: 14px; }
        .otp { display: flex; gap: 10px; justify-content: space-between; margin-top: 8px; }
        .otp input { width: 64px; height: 64px; text-align: center; font-size: 28px; font-weight: 800; color: #10233f; background: #fff; border: 1px solid #c5d0de; border-radius: 12px; caret-color: #0b3f90; }
        .bad { background: #fdecec; color: #7f1d1d; border-radius: 12px; padding: 10px 12px; margin-top: 12px; }
        .choices { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .choices .gold, .choices .line { margin-top: 0; }
        .pair { font-size: 2rem; letter-spacing: .18em; font-weight: 800; text-align: center; color: #072f6b; background: #fff; border-radius: 18px; padding: 18px 8px; margin-top: 16px; box-shadow: 0 10px 28px rgba(7, 47, 107, .08); }
        .copy, .quiet { display: block; width: auto; margin: 10px auto 0; padding: 8px 14px; background: transparent; border: 0; color: #0b3f90; font-weight: 800; font-size: 16px; cursor: pointer; }
        .qr { display: block; width: 240px; height: 240px; margin: 16px auto; background: #fff; border-radius: 18px; padding: 10px; box-shadow: 0 10px 28px rgba(7, 47, 107, .08); }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
@include('cloud.portal.mai_boot')
<main>
    <div class="top">
        <a class="brand" href="{{ route('whatsapp.mai') }}">
            <img src="{{ asset('branding/mbole-ai.png') }}" alt="" width="28" height="32">
            Whats MAI
        </a>
        <button type="button" class="text-btn" id="show-signin">Sign in</button>
    </div>

    <section id="step-choose" @if(($start ?? 'choose') !== 'choose') hidden @endif>
        <h1>Whats MAI</h1>
        <p class="hint">Sign in with your phone number, or sign up.</p>
        <button type="button" class="gold" id="choose-signin">Sign in</button>
        <button type="button" class="line" id="choose-signup">Sign up</button>
    </section>

    <section id="step-phone" @if(($start ?? 'choose') !== 'phone') hidden @endif>
        <h1>Verify phone number</h1>
        <p class="hint">Enter the WhatsApp number. We send a code there, then you type it below.</p>
        <div class="card">
            <div class="phone-row">
                <button type="button" class="dial-btn" id="dial-btn" aria-label="Country">🇨🇲 +237</button>
                <input id="phone" inputmode="tel" autocomplete="tel" placeholder="6 75 32 17 39" aria-label="Phone number">
            </div>
            <input type="hidden" id="dial" value="237">
            <button type="button" class="gold" id="phone-next">Get OTP</button>
            <div id="otp-entry" hidden>
                <p class="hint" id="code-note">A code has been sent by WhatsApp. It expires in 10 minutes.</p>
                <div class="otp" id="otp">
                    <input class="otp-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Code digit 1">
                    <input class="otp-box" inputmode="numeric" maxlength="1" aria-label="Code digit 2">
                    <input class="otp-box" inputmode="numeric" maxlength="1" aria-label="Code digit 3">
                    <input class="otp-box" inputmode="numeric" maxlength="1" aria-label="Code digit 4">
                </div>
                <button type="button" class="gold" id="check-code">Confirm code</button>
                <button type="button" class="line" id="resend-code">Resend code</button>
            </div>
            <p class="bad" id="phone-error" hidden></p>
            <p class="bad" id="code-error" hidden></p>
        </div>
    </section>

    <section id="step-password" hidden>
        <h1>Create a password</h1>
        <p class="hint">Use any password you can remember. There are no extra rules.</p>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" type="text" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password-2">Confirm password</label>
            <input id="password-2" type="text" autocomplete="new-password">
        </div>
        <button type="button" class="gold" id="password-next">Continue</button>
        <p class="bad" id="password-error" hidden></p>
    </section>

    <section id="step-name" hidden>
        <h1>Your name</h1>
        <p class="hint">This is the name shown on Whats MAI.</p>
        <div class="field">
            <label for="full-name">Full name</label>
            <input id="full-name" autocomplete="name">
        </div>
        <button type="button" class="gold" id="name-next">Continue</button>
        <p class="bad" id="name-error" hidden></p>
    </section>

    <section id="step-link" hidden>
        <h1>Link a device</h1>
        <p class="hint" id="link-kept" hidden>Your Beyond role stays. This links your personal WhatsApp.</p>
        <div class="choices" id="link-choices">
            <button type="button" class="gold" id="link-code">Link with code</button>
            <button type="button" class="line" id="link-qr">Scan QR</button>
        </div>
        <p class="hint" id="link-help" hidden></p>
        <p class="pair" id="pair-code" hidden></p>
        <button type="button" class="copy" id="copy-code" hidden>Copy code</button>
        <p class="hint" id="link-timer" hidden></p>
        <button type="button" class="line" id="link-fresh" hidden>New code</button>
        <img id="link-qr-img" class="qr" alt="WhatsApp QR code" hidden>
        <p class="hint" id="link-wait" hidden></p>
        <p class="bad" id="link-error" hidden></p>
    </section>

    <section id="step-signin" @if(($start ?? 'choose') !== 'signin') hidden @endif>
        <h1>Sign in</h1>
        <p class="hint">Enter your phone number and password.</p>
        <div class="card">
            <label for="signin-phone">Phone number</label>
            <div class="phone-row">
                <button type="button" class="dial-btn" id="signin-dial-btn">🇨🇲 +237</button>
                <input id="signin-phone" inputmode="tel" autocomplete="tel" placeholder="6 75 32 17 39" aria-label="Phone number">
            </div>
            <div class="field">
                <label for="signin-password">Password</label>
                <input id="signin-password" type="password" autocomplete="current-password">
            </div>
            <button type="button" class="gold" id="signin-go">Sign in</button>
            <button type="button" class="quiet" id="show-reset">Forgot password</button>
            <button type="button" class="line" id="show-signup">Sign up</button>
            <p class="bad" id="signin-error" hidden></p>
        </div>
    </section>

    <section id="step-reset" hidden>
        <h1>Reset password</h1>
        <p class="hint">We send a 4-digit code to this WhatsApp number. Then you choose a new password.</p>
        <div class="card">
            <label for="reset-phone">Phone number</label>
            <div class="phone-row">
                <button type="button" class="dial-btn" id="reset-dial-btn">🇨🇲 +237</button>
                <input id="reset-phone" inputmode="tel" autocomplete="tel" placeholder="6 75 32 17 39" aria-label="Phone number">
            </div>
            <button type="button" class="gold" id="reset-send">Get OTP</button>
            <div id="reset-otp-entry" hidden>
                <p class="hint" id="reset-note">A code has been sent by WhatsApp. It expires in 10 minutes.</p>
                <div class="otp" id="reset-otp">
                    <input class="reset-box" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Reset digit 1">
                    <input class="reset-box" inputmode="numeric" maxlength="1" aria-label="Reset digit 2">
                    <input class="reset-box" inputmode="numeric" maxlength="1" aria-label="Reset digit 3">
                    <input class="reset-box" inputmode="numeric" maxlength="1" aria-label="Reset digit 4">
                </div>
                <button type="button" class="gold" id="reset-check">Confirm code</button>
            </div>
            <button type="button" class="line" id="reset-to-signup" hidden>Sign up</button>
            <p class="bad" id="reset-error" hidden></p>
        </div>
    </section>

    <section id="step-reset-password" hidden>
        <h1>New password</h1>
        <p class="hint">Use any password you can remember.</p>
        <div class="field">
            <label for="reset-password">Password</label>
            <input id="reset-password" type="text" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="reset-password-2">Confirm password</label>
            <input id="reset-password-2" type="text" autocomplete="new-password">
        </div>
        <button type="button" class="gold" id="reset-save">Save password</button>
        <p class="bad" id="reset-password-error" hidden></p>
    </section>

    <div id="dial-list" class="dial-list" hidden>
        <input id="dial-search" type="search" placeholder="Search a country" autocomplete="off" aria-label="Search a country">
        @foreach($countries as $country)
            <button type="button" class="dial-item" data-dial="{{ preg_replace('/\D+/', '', $country['code']) }}" data-flag="{{ $country['flag'] }}" data-code="{{ $country['code'] }}">{{ $country['flag'] }} {{ $country['name'] }} ({{ $country['code'] }})</button>
        @endforeach
    </div>
    <button type="button" class="install-mini" data-mai-install>Install on Android</button>
</main>
<script>
(function () {
    var dial = '237';
    var lengths = @json($lengths ?? []);
    var channel = 'whatsapp';
    var csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var useCookie = true;
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
    var linkTimer = null;
    var pairShownAt = 0;
    var sending = false;
    var checking = false;
    var beyondAccount = false;
    var CODE_LIFE = 90000;
    function show(id) {
        var nodes = document.querySelectorAll('main > section');
        for (var i = 0; i < nodes.length; i++) nodes[i].hidden = nodes[i].id !== id;
        var list = document.getElementById('dial-list');
        if (list) list.hidden = true;
        var next = document.getElementById(id);
        if (next) next.scrollIntoView({block: 'start'});
    }
    function lift(input) {
        if (!input) return;
        input.addEventListener('focus', function () {
            setTimeout(function () { input.scrollIntoView({block: 'center'}); }, 280);
        });
    }
    var inputs = document.querySelectorAll('input');
    for (var n = 0; n < inputs.length; n++) lift(inputs[n]);
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function () {
            var gap = Math.max(0, window.innerHeight - window.visualViewport.height);
            document.body.style.paddingBottom = gap ? (gap + 16) + 'px' : '';
            if (document.activeElement && document.activeElement.tagName === 'INPUT') {
                document.activeElement.scrollIntoView({block: 'center'});
            }
        });
    }
    function fail(id, message) {
        var node = document.getElementById(id);
        if (!node) return;
        node.hidden = !message;
        node.textContent = message || '';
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
    function post(url, body, done, tried) {
        var data = new FormData();
        var headers = {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'};
        var cookie = useCookie ? readCookie('XSRF-TOKEN') : '';
        if (cookie) headers['X-XSRF-TOKEN'] = cookie;
        else {
            data.append('_token', csrf);
            headers['X-CSRF-TOKEN'] = csrf;
        }
        Object.keys(body).forEach(function (key) { data.append(key, body[key] == null ? '' : body[key]); });
        fetch(url, {method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store', headers: headers})
            .then(function (response) {
                return response.text().then(function (text) {
                    var json = {};
                    try { json = JSON.parse(text); } catch (e) {
                        json = {message: response.status === 419 ? 'Sign in again. The page had an old security token.' : 'Try again.'};
                    }
                    if (response.status === 419 && !tried) {
                        useCookie = false;
                        fetch('{{ route('whatsapp.mai.csrf') }}', {credentials: 'same-origin', cache: 'no-store', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
                            .then(function (fresh) { return fresh.json(); })
                            .then(function (fresh) {
                                if (fresh && fresh.csrf) {
                                    csrf = fresh.csrf;
                                    var meta = document.querySelector('meta[name="csrf-token"]');
                                    if (meta) meta.setAttribute('content', fresh.csrf);
                                }
                                post(url, body, done, true);
                            })
                            .catch(function () { window.location.reload(); });
                        return;
                    }
                    done(response.ok, json);
                });
            })
            .catch(function () { done(false, {message: 'Try again.'}); });
    }
    function localPhone(id) {
        var node = document.getElementById(id);
        return ((node && node.value) || '').replace(/\D+/g, '');
    }
    function nationalOk(code, length) {
        var pair = lengths[code];
        if (pair) return length >= pair[0] && length <= pair[1];
        return length >= 7 && length <= 11;
    }
    function detectDial(digits) {
        var codes = Object.keys(lengths).sort(function (a, b) { return b.length - a.length; });
        for (var i = 0; i < codes.length; i++) {
            if (digits.indexOf(codes[i]) === 0 && nationalOk(codes[i], digits.length - codes[i].length)) return codes[i];
        }
        return '';
    }
    function paintDial(button, code, flag) {
        if (!button) return;
        button.textContent = (flag || '') + ' +' + code;
    }
    function dialFlag(code) {
        var item = document.querySelector('.dial-item[data-dial="' + code + '"]');
        return item ? item.getAttribute('data-flag') : '';
    }
    function applyDial(code) {
        dial = code;
        document.getElementById('dial').value = dial;
        var flag = dialFlag(code);
        paintDial(document.getElementById('dial-btn'), dial, flag);
        paintDial(document.getElementById('signin-dial-btn'), dial, flag);
        paintDial(document.getElementById('reset-dial-btn'), dial, flag);
    }
    function shapePhone(input) {
        if (!input) return;
        var raw = String(input.value || '');
        var digits = raw.replace(/\D+/g, '');
        var explicit = raw.trim().charAt(0) === '+' || digits.indexOf('00') === 0;
        if (digits.indexOf('00') === 0) digits = digits.slice(2);
        if (explicit) {
            var found = detectDial(digits);
            if (found) applyDial(found);
        }
        if (dial && digits.indexOf(dial) === 0 && nationalOk(dial, digits.length - dial.length)) digits = digits.slice(dial.length);
        if (dial !== '237' && digits.indexOf('237') === 0 && nationalOk(dial, digits.length - 3)) digits = digits.slice(3);
        if (input.value !== digits) input.value = digits;
    }
    function toggleDial() {
        var list = document.getElementById('dial-list');
        list.hidden = !list.hidden;
        var search = document.getElementById('dial-search');
        if (!list.hidden && search) {
            search.focus();
            list.scrollIntoView({block: 'nearest'});
        }
    }
    var dialSearch = document.getElementById('dial-search');
    if (dialSearch) {
        dialSearch.oninput = function () {
            var query = dialSearch.value.toLowerCase();
            var items = document.querySelectorAll('.dial-item');
            for (var i = 0; i < items.length; i++) {
                items[i].hidden = items[i].textContent.toLowerCase().indexOf(query) === -1;
            }
        };
    }
    document.getElementById('dial-btn').onclick = toggleDial;
    document.getElementById('signin-dial-btn').onclick = toggleDial;
    document.getElementById('reset-dial-btn').onclick = toggleDial;
    ['phone', 'signin-phone', 'reset-phone'].forEach(function (id) {
        var input = document.getElementById(id);
        if (!input) return;
        input.addEventListener('input', function () { shapePhone(input); });
        input.addEventListener('change', function () { shapePhone(input); });
    });
    var items = document.querySelectorAll('.dial-item');
    for (var i = 0; i < items.length; i++) {
        items[i].onclick = function () {
            applyDial(this.getAttribute('data-dial'));
            ['phone', 'signin-phone', 'reset-phone'].forEach(function (id) { shapePhone(document.getElementById(id)); });
            document.getElementById('dial-list').hidden = true;
            if (dialSearch) {
                dialSearch.value = '';
                dialSearch.oninput();
            }
            var visiblePhone = document.getElementById('phone');
            if (!document.getElementById('step-signin').hidden) visiblePhone = document.getElementById('signin-phone');
            else if (!document.getElementById('step-reset').hidden) visiblePhone = document.getElementById('reset-phone');
            if (visiblePhone) visiblePhone.focus();
        };
    }
    document.getElementById('phone-next').onclick = function () {
        shapePhone(document.getElementById('phone'));
        if (localPhone('phone').length < 6) {
            fail('phone-error', 'Enter the phone number.');
            return;
        }
        fail('phone-error', '');
        sendCode();
    };
    function sendCode() {
        if (sending) return;
        sending = true;
        channel = 'whatsapp';
        fail('phone-error', '');
        fail('code-error', '');
        post('{{ route('whatsapp.mai.signup.code') }}', {phone: localPhone('phone'), dial: dial, channel: 'whatsapp'}, function (ok, json) {
            sending = false;
            if (!ok) {
                fail('phone-error', (json && json.message) || 'The code could not be sent.');
                return;
            }
            document.getElementById('code-note').textContent = json && json.beyond
                ? 'A code has been sent by WhatsApp. Your Beyond role stays.'
                : 'A code has been sent by WhatsApp. It expires in 10 minutes.';
            beyondAccount = !!(json && json.beyond);
            var title = document.querySelector('#step-password h1');
            if (title) title.textContent = json && json.exists && !json.beyond ? 'Set a new password' : 'Create a password';
            document.getElementById('otp-entry').hidden = false;
            document.querySelector('.otp-box').focus();
        });
    }
    document.getElementById('resend-code').onclick = sendCode;
    var boxes = document.querySelectorAll('#otp .otp-box');
    function otpValue() {
        var value = '';
        for (var b = 0; b < boxes.length; b++) value += (boxes[b].value || '').replace(/\D+/g, '');
        return value;
    }
    function fillOtp(digits) {
        for (var i = 0; i < boxes.length; i++) boxes[i].value = digits.charAt(i) || '';
        if (digits.length >= 4) document.getElementById('check-code').click();
        else if (boxes[digits.length]) boxes[digits.length].focus();
    }
    for (var b = 0; b < boxes.length; b++) {
        boxes[b].addEventListener('paste', function (event) {
            var clip = event.clipboardData || window.clipboardData;
            var text = clip ? clip.getData('text') : '';
            var digits = String(text || '').replace(/\D+/g, '').slice(0, 4);
            if (!digits) return;
            event.preventDefault();
            fillOtp(digits);
        });
        boxes[b].addEventListener('input', function () {
            var digits = (this.value || '').replace(/\D+/g, '');
            if (digits.length > 1) {
                fillOtp(digits.slice(0, 4));
                return;
            }
            this.value = digits;
            if (this.value && this.nextElementSibling && this.nextElementSibling.className.indexOf('otp-box') !== -1) this.nextElementSibling.focus();
            if (otpValue().length === 4) document.getElementById('check-code').click();
        });
        boxes[b].addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !this.value && this.previousElementSibling && this.previousElementSibling.className.indexOf('otp-box') !== -1) this.previousElementSibling.focus();
        });
    }
    document.getElementById('check-code').onclick = function () {
        var button = this;
        if (checking) return;
        if (otpValue().length !== 4) {
            fail('code-error', 'Enter the 4-digit code.');
            return;
        }
        checking = true;
        button.disabled = true;
        post('{{ route('whatsapp.mai.signup.verify') }}', {phone: localPhone('phone'), dial: dial, code: otpValue()}, function (ok, json) {
            checking = false;
            button.disabled = false;
            if (!ok) {
                fail('code-error', (json && json.message) || 'That code does not match.');
                return;
            }
            if (json && json.redirect) {
                window.location = json.redirect;
                return;
            }
            fail('code-error', '');
            if (beyondAccount) {
                post('{{ route('whatsapp.mai.signup.keep') }}', {phone: localPhone('phone'), dial: dial}, function (keptOk, kept) {
                    if (!keptOk) {
                        fail('code-error', (kept && kept.message) || 'This Beyond account could not be opened.');
                        return;
                    }
                    applySession(kept);
                    var note = document.getElementById('link-kept');
                    if (note) note.hidden = false;
                    show('step-link');
                });
                return;
            }
            show('step-password');
            document.getElementById('password').focus();
        });
    };
    function applySession(json) {
        if (json && json.csrf) csrf = json.csrf;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && json && json.csrf) meta.setAttribute('content', json.csrf);
    }
    document.getElementById('password-next').onclick = function () {
        var first = document.getElementById('password').value;
        var second = document.getElementById('password-2').value;
        if (first === '') {
            fail('password-error', 'Enter a password.');
            return;
        }
        if (first !== second) {
            fail('password-error', 'Type the same password again.');
            return;
        }
        fail('password-error', '');
        show('step-name');
        document.getElementById('full-name').focus();
    };
    document.getElementById('name-next').onclick = function () {
        var name = document.getElementById('full-name').value.replace(/^\s+|\s+$/g, '');
        if (!name) {
            fail('name-error', 'Enter your full name.');
            return;
        }
        var button = this;
        button.disabled = true;
        post('{{ route('whatsapp.mai.signup.account') }}', {
            phone: localPhone('phone'),
            dial: dial,
            password: document.getElementById('password').value,
            password_confirmation: document.getElementById('password-2').value,
            full_name: name
        }, function (ok, json) {
            button.disabled = false;
            if (!ok) {
                fail('name-error', (json && (json.message || (json.errors && json.errors.full_name && json.errors.full_name[0]))) || 'The account could not be created.');
                return;
            }
            applySession(json);
            show('step-link');
        });
    };
    function watchLink() {
        if (linkTimer) clearInterval(linkTimer);
        linkTimer = setInterval(function () {
            paintTimer();
            fetch('{{ route('whatsapp.mai.begin.status') }}', {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
                .then(function (response) { return response.json(); })
                .then(paintLink)
                .catch(function () {});
        }, 1000);
    }
    function paintTimer() {
        var timer = document.getElementById('link-timer');
        var fresh = document.getElementById('link-fresh');
        if (!pairShownAt || !timer) return;
        var left = Math.max(0, CODE_LIFE - (Date.now() - pairShownAt));
        var copy = document.getElementById('copy-code');
        timer.hidden = false;
        timer.textContent = left > 0
            ? (Math.ceil(left / 1000) + 's')
            : 'Code expired.';
        if (fresh) fresh.hidden = left > 0;
        if (copy) copy.hidden = left <= 0;
    }
    function paintLink(json) {
        if (json && json.redirect) {
            window.location = json.redirect;
            return;
        }
        if (json && json.status === 'CONNECTED') {
            window.location = '{{ route('whatsapp.mai.inbox') }}';
            return;
        }
        var code = document.getElementById('pair-code');
        var image = document.getElementById('link-qr-img');
        var wait = document.getElementById('link-wait');
        var help = document.getElementById('link-help');
        var copy = document.getElementById('copy-code');
        if (json && json.pairing_code) {
            code.hidden = false;
            code.textContent = json.pairing_code;
            if (copy) {
                copy.hidden = false;
                copy.textContent = 'Copy code';
            }
            if (help) help.hidden = true;
            image.hidden = true;
            if (!pairShownAt || (json.pairing_age_ms || 0) < 1500) pairShownAt = Date.now() - (json.pairing_age_ms || 0);
            paintTimer();
        } else if (copy) {
            copy.hidden = true;
        }
        if (json && json.qr) {
            image.hidden = false;
            image.src = json.qr;
            code.hidden = true;
            if (help) help.hidden = true;
        }
        if (!(json && json.pairing_code) && !(json && json.qr) && !(json && json.error)) {
            if (wait) {
                wait.hidden = false;
                wait.textContent = 'Opening WhatsApp…';
            }
            return;
        }
        if (json && json.error && !(json.pairing_code) && !(json.qr)) fail('link-error', json.error);
        else if (!(json && json.error)) fail('link-error', '');
        if (wait && !(json && json.status === 'CONNECTING' && !(json.qr))) wait.hidden = true;
    }
    function askCode(fresh) {
        document.getElementById('link-qr-img').hidden = true;
        document.getElementById('link-wait').hidden = false;
        document.getElementById('link-wait').textContent = 'Preparing the code.';
        if (fresh) pairShownAt = 0;
        post('{{ route('whatsapp.mai.begin.pair') }}', {phone: localPhone('phone'), dial: dial, fresh: fresh ? 1 : 0}, function (ok, json) {
            if (!ok) {
                fail('link-error', (json && (json.message || json.error)) || 'The code could not be created.');
                return;
            }
            paintLink(json);
            watchLink();
        });
    }
    document.getElementById('copy-code').onclick = function () {
        var button = this;
        var raw = (document.getElementById('pair-code').textContent || '').replace(/\s+/g, '');
        if (!raw) return;
        var done = function () { button.textContent = 'Copied'; };
        var fallback = function () {
            var area = document.createElement('textarea');
            area.value = raw;
            document.body.appendChild(area);
            area.select();
            try { document.execCommand('copy'); } catch (e) {}
            document.body.removeChild(area);
            done();
        };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(raw).then(done).catch(fallback);
        else fallback();
    };
    document.getElementById('link-code').onclick = function () { askCode(false); }
    document.getElementById('link-fresh').onclick = function () { askCode(true); };
    document.getElementById('link-qr').onclick = function () {
        document.getElementById('pair-code').hidden = true;
        document.getElementById('copy-code').hidden = true;
        document.getElementById('link-wait').hidden = false;
        document.getElementById('link-wait').textContent = 'Preparing the QR code.';
        post('{{ route('whatsapp.mai.begin') }}', {mai_plan: 'trial', phone: localPhone('phone'), dial: dial}, function (ok, json) {
            if (!ok) {
                fail('link-error', (json && json.message) || 'The QR code could not be created.');
                return;
            }
            paintLink(json);
            watchLink();
        });
    };
    document.getElementById('show-signin').onclick = function () { show('step-signin'); };
    document.getElementById('choose-signin').onclick = function () { show('step-signin'); document.getElementById('signin-phone').focus(); };
    document.getElementById('choose-signup').onclick = function () { show('step-phone'); document.getElementById('phone').focus(); };
    var openSignup = document.getElementById('show-signup');
    if (openSignup) openSignup.onclick = function () { show('step-phone'); };
    var backs = document.querySelectorAll('[data-back]');
    for (var k = 0; k < backs.length; k++) {
        backs[k].onclick = function () { show(this.getAttribute('data-back')); };
    }
    document.getElementById('signin-go').onclick = function () {
        shapePhone(document.getElementById('signin-phone'));
        post('{{ route('whatsapp.mai.password') }}', {
            phone: localPhone('signin-phone'),
            dial: dial,
            password: document.getElementById('signin-password').value
        }, function (ok, json) {
            if (!ok) {
                fail('signin-error', (json && json.signup) ? (json.message || 'This number is not signed up yet.') : ((json && json.message) || 'That phone and password do not match.'));
                return;
            }
            window.location = json.redirect || '{{ route('whatsapp.mai.home') }}';
        });
    };
    document.getElementById('show-reset').onclick = function () {
        document.getElementById('reset-phone').value = document.getElementById('signin-phone').value;
        shapePhone(document.getElementById('reset-phone'));
        document.getElementById('reset-otp-entry').hidden = true;
        document.getElementById('reset-to-signup').hidden = true;
        fail('reset-error', '');
        show('step-reset');
    };
    var resetBoxes = document.querySelectorAll('.reset-box');
    function resetCode() {
        var value = '';
        for (var b = 0; b < resetBoxes.length; b++) value += (resetBoxes[b].value || '').replace(/\D+/g, '');
        return value;
    }
    function fillReset(digits) {
        for (var i = 0; i < resetBoxes.length; i++) resetBoxes[i].value = digits.charAt(i) || '';
        if (digits.length >= 4) document.getElementById('reset-check').click();
        else if (resetBoxes[digits.length]) resetBoxes[digits.length].focus();
    }
    for (var r = 0; r < resetBoxes.length; r++) {
        resetBoxes[r].addEventListener('paste', function (event) {
            var clip = event.clipboardData || window.clipboardData;
            var text = clip ? clip.getData('text') : '';
            var digits = String(text || '').replace(/\D+/g, '').slice(0, 4);
            if (!digits) return;
            event.preventDefault();
            fillReset(digits);
        });
        resetBoxes[r].addEventListener('input', function () {
            var digits = (this.value || '').replace(/\D+/g, '');
            if (digits.length > 1) {
                fillReset(digits.slice(0, 4));
                return;
            }
            this.value = digits;
            if (this.value && this.nextElementSibling && this.nextElementSibling.className.indexOf('reset-box') !== -1) this.nextElementSibling.focus();
            if (resetCode().length === 4) document.getElementById('reset-check').click();
        });
        resetBoxes[r].addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !this.value && this.previousElementSibling && this.previousElementSibling.className.indexOf('reset-box') !== -1) this.previousElementSibling.focus();
        });
    }
    document.getElementById('reset-send').onclick = function () {
        shapePhone(document.getElementById('reset-phone'));
        if (localPhone('reset-phone').length < 6) {
            fail('reset-error', 'Enter the phone number.');
            return;
        }
        fail('reset-error', '');
        document.getElementById('reset-to-signup').hidden = true;
        post('{{ route('whatsapp.mai.signup.code') }}', {phone: localPhone('reset-phone'), dial: dial, channel: 'whatsapp', purpose: 'reset'}, function (ok, json) {
            if (!ok) {
                fail('reset-error', (json && json.message) || 'The code could not be sent.');
                if (json && json.signup) document.getElementById('reset-to-signup').hidden = false;
                return;
            }
            document.getElementById('reset-otp-entry').hidden = false;
            document.querySelector('.reset-box').focus();
        });
    };
    document.getElementById('reset-to-signup').onclick = function () {
        document.getElementById('phone').value = document.getElementById('reset-phone').value;
        shapePhone(document.getElementById('phone'));
        show('step-phone');
    };
    document.getElementById('reset-check').onclick = function () {
        if (resetCode().length !== 4) {
            fail('reset-error', 'Enter the 4-digit code.');
            return;
        }
        post('{{ route('whatsapp.mai.signup.verify') }}', {phone: localPhone('reset-phone'), dial: dial, code: resetCode()}, function (ok, json) {
            if (!ok) {
                fail('reset-error', (json && json.message) || 'That code does not match.');
                return;
            }
            fail('reset-error', '');
            show('step-reset-password');
            document.getElementById('reset-password').focus();
        });
    };
    document.getElementById('reset-save').onclick = function () {
        var first = document.getElementById('reset-password').value;
        var second = document.getElementById('reset-password-2').value;
        if (first === '') {
            fail('reset-password-error', 'Enter a password.');
            return;
        }
        if (first !== second) {
            fail('reset-password-error', 'Type the same password again.');
            return;
        }
        fail('reset-password-error', '');
        post('{{ route('whatsapp.mai.password.reset') }}', {
            phone: localPhone('reset-phone'),
            dial: dial,
            password: first,
            password_confirmation: second
        }, function (ok, json) {
            if (!ok) {
                fail('reset-password-error', (json && json.message) || 'The password could not be saved.');
                if (json && json.signup) document.getElementById('reset-to-signup').hidden = false;
                return;
            }
            window.location = json.redirect || '{{ route('whatsapp.mai.home') }}';
        });
    };
})();
</script>
</body>
</html>
