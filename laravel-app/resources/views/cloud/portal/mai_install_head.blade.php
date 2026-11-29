<link rel="manifest" href="{{ route('whatsapp.mai.manifest') }}">
<meta name="theme-color" content="#072f6b">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Whats MAI">
<link rel="icon" type="image/png" href="/public/branding/mai-icon-192.png">
<link rel="apple-touch-icon" href="/public/branding/mai-icon-192.png">
<script>
if (!window.__maiInstallEarly) {
    window.__maiInstallEarly = true;
    window.__maiInstall = window.__maiInstall || { event: null, installed: false };
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        window.__maiInstall.event = event;
    });
    window.addEventListener('appinstalled', function () {
        window.__maiInstall.installed = true;
        window.__maiInstall.event = null;
    });
}
</script>
<script>
window.maiApp = window.maiApp || @json(\App\Support\AppVersion::label());
(function () {
    if (window.__maiRelease) return;
    window.__maiRelease = true;
    var target = '';
    function busy() {
        if (window.__maiInstall && window.__maiInstall.busy) return true;
        var box = document.getElementById('chatBody') || document.querySelector('.chats-compose textarea');
        if (box && String(box.value || '').trim() !== '') return true;
        var code = document.getElementById('pair-code');
        if (code && String(code.textContent || '').replace(/\s+/g, '') !== '') return true;
        var file = document.querySelector('.chats-compose input[type="file"]');
        if (file && file.files && file.files.length) return true;
        return false;
    }
    function banner() {
        var bar = document.getElementById('mai-update-ready');
        if (bar) { bar.hidden = false; return; }
        bar = document.createElement('div');
        bar.id = 'mai-update-ready';
        bar.setAttribute('role', 'status');
        bar.style.cssText = 'position:fixed;z-index:85;left:12px;right:12px;top:max(12px, env(safe-area-inset-top));background:#072f6b;color:#fff;border-radius:14px;padding:12px 14px;display:flex;gap:8px;align-items:center;justify-content:space-between;font:15px/1.3 system-ui,sans-serif';
        var text = document.createElement('span');
        text.textContent = 'Update ready';
        var button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Update now';
        button.style.cssText = 'border:0;border-radius:999px;background:#c6ab47;color:#10213d;font-weight:800;padding:8px 12px';
        button.addEventListener('click', function () { apply(true); });
        bar.appendChild(text);
        bar.appendChild(button);
        document.body.appendChild(bar);
    }
    function apply(force) {
        if (!target) return;
        if (!force && busy()) { banner(); return; }
        var already = '';
        try { already = new URL(window.location.href).searchParams.get('_app') || ''; } catch (e) {}
        if (!force && already === target) { banner(); return; }
        var seen = '';
        try { seen = sessionStorage.getItem('mai-release-try') || ''; } catch (e) {}
        if (seen === target && !force) { banner(); return; }
        try { sessionStorage.setItem('mai-release-try', target); } catch (e) {}
        var fresh = new URL(window.location.href);
        fresh.searchParams.set('_app', target);
        window.location.replace(fresh.toString());
    }
    function consider(app) {
        app = String(app || '');
        if (!app) return;
        if (app === String(window.maiApp || '')) {
            target = '';
            try { sessionStorage.removeItem('mai-release-try'); } catch (e) {}
            var bar = document.getElementById('mai-update-ready');
            if (bar) bar.hidden = true;
            return;
        }
        target = app;
        apply(false);
    }
    window.maiOfferUpdate = consider;
    function check() {
        fetch('/whatsapp-mai/release', { headers: { 'Accept': 'application/json' }, cache: 'no-store', credentials: 'same-origin' })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) { if (data && data.app) consider(data.app); })
            .catch(function () {});
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) check(); });
    window.addEventListener('pageshow', check);
    setInterval(function () {
        if (document.hidden) return;
        if (target && !busy()) apply(false);
        else check();
    }, 45000);
    check();
})();
</script>
<script src="/public/js/mai-install.js?v={{ \App\Support\AppVersion::erp() }}" defer></script>
