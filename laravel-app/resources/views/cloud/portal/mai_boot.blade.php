<div id="mai-boot" role="status" aria-label="Whats MAI is opening">
    <style>
        #mai-boot { position: fixed; inset: 0; z-index: 10000; display: flex; align-items: center; justify-content: center; background: #000; }
        #mai-boot.is-done { opacity: 0; transition: opacity .28s ease; }
        .mai-boot-mark { position: relative; width: 168px; height: 168px; }
        .mai-boot-mark img { position: absolute; left: 50%; top: 50%; width: 72px; height: 72px; margin: -36px 0 0 -36px; object-fit: contain; }
        .mai-boot-mark svg { width: 168px; height: 168px; display: block; }
        .mai-boot-track { fill: none; stroke: #2c2c2e; stroke-width: 5; }
        .mai-boot-arc { fill: none; stroke: #30d158; stroke-width: 5; stroke-linecap: round; stroke-dasharray: 78 210; }
        .mai-boot-dot { fill: #30d158; }
        .mai-boot-spin { transform-origin: 60px 60px; animation: mai-boot-spin 1.35s linear infinite; }
        @keyframes mai-boot-spin { to { transform: rotate(360deg); } }
    </style>
    <div class="mai-boot-mark">
        <svg viewBox="0 0 120 120" aria-hidden="true">
            <circle class="mai-boot-track" cx="60" cy="60" r="46"></circle>
            <g class="mai-boot-spin">
                <circle class="mai-boot-arc" cx="60" cy="60" r="46"></circle>
                <circle class="mai-boot-dot" cx="60" cy="14" r="4.5"></circle>
            </g>
        </svg>
        <img src="/public/branding/mai-icon-192.png" alt="Whats MAI" width="72" height="72">
    </div>
</div>
<script>
(function () {
    var boot = document.getElementById('mai-boot');
    if (!boot) return;
    var started = Date.now();
    function hide() {
        var wait = 700 - (Date.now() - started);
        setTimeout(function () {
            boot.classList.add('is-done');
            document.documentElement.style.backgroundImage = 'none';
            setTimeout(function () {
                if (boot.parentNode) boot.parentNode.removeChild(boot);
            }, 300);
        }, wait > 0 ? wait : 0);
    }
    function ready() {
        var app = document.getElementById('chatsApp');
        if (app) return app.offsetHeight > 40;
        return document.readyState === 'complete';
    }
    function wait() {
        if (Date.now() - started > 8000 || ready()) hide();
        else setTimeout(wait, 80);
    }
    if (document.readyState === 'complete') wait();
    else window.addEventListener('load', wait);
})();
</script>
