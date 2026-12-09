<div id="menu-search" class="menu-search">
    <input type="search" placeholder="Search the menu" autocomplete="off" aria-label="Search the menu">
    <div class="menu-search-results" data-menu-results hidden></div>
</div>
<style>
    .menu-search { position: relative; padding: 8px 14px 2px; }
    .menu-search input {
        width: 100%; height: 38px; border: 1px solid rgba(225, 179, 104, .7); border-radius: 999px;
        background: #fff; color: #0c1830; padding: 0 14px; font-size: 13px; font-weight: 650;
    }
    .menu-search input:focus { outline: 2px solid #e1b368; outline-offset: 1px; }
    .menu-search-results {
        position: absolute; z-index: 40; left: 14px; right: 14px; top: 48px; max-height: 280px; overflow: auto;
        background: #fff; border-radius: 14px; box-shadow: 0 16px 40px rgba(12, 24, 48, .22);
    }
    .menu-search-results[hidden] { display: none; }
    .menu-search-results a { display: block; padding: 8px 12px; color: #0c1830; text-decoration: none; font-weight: 700; font-size: 13px; }
    .menu-search-results a small { display: block; color: #5c6b80; font-weight: 600; font-size: 11px; }
    .menu-search-results a.is-on, .menu-search-results a:hover { background: #f7f4ee; }
    .menu-search-empty { margin: 0; padding: 10px 12px; color: #5c6b80; font-size: 13px; }
</style>
<script>
(function () {
    var box = document.getElementById('menu-search');
    if (!box) return;
    var input = box.querySelector('input');
    var list = box.querySelector('[data-menu-results]');
    var nav = box.closest('.side-navbar') || document.querySelector('.side-navbar');
    var active = 0;
    if (!input || !list || !nav) return;

    function clean(value) {
        return (value || '').replace(/\s+/g, ' ').trim();
    }
    function hidden(el) {
        var node = el;
        while (node && node !== nav) {
            if (node.classList && (node.classList.contains('d-none') || node.classList.contains('hidden'))) return true;
            node = node.parentElement;
        }
        return false;
    }
    function items() {
        var links = nav.querySelectorAll('a[href]');
        var out = [];
        var seen = {};
        for (var i = 0; i < links.length; i++) {
            var link = links[i];
            if (box.contains(link) || hidden(link)) continue;
            var href = link.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) continue;
            if (link.getAttribute('data-toggle') === 'collapse') continue;
            var text = clean(link.textContent);
            if (!text) continue;
            var key = href + '|' + text.toLowerCase();
            if (seen[key]) continue;
            seen[key] = true;
            var parent = '';
            var group = link.parentElement ? link.parentElement.parentElement : null;
            if (group && group.id) {
                var opener = nav.querySelector('a[data-target="#' + group.id + '"], a[href="#' + group.id + '"]');
                if (opener) parent = clean(opener.textContent);
            }
            out.push({ text: text, parent: parent, href: href });
        }
        return out;
    }
    function paint(matches) {
        list.innerHTML = '';
        if (!input.value.trim()) {
            list.hidden = true;
            return;
        }
        list.hidden = false;
        if (!matches.length) {
            var empty = document.createElement('p');
            empty.className = 'menu-search-empty';
            empty.textContent = 'No menu matches.';
            list.appendChild(empty);
            return;
        }
        matches.slice(0, 12).forEach(function (item, index) {
            var row = document.createElement('a');
            row.href = item.href;
            if (index === active) row.className = 'is-on';
            row.textContent = item.text;
            if (item.parent && item.parent.toLowerCase() !== item.text.toLowerCase()) {
                var small = document.createElement('small');
                small.textContent = item.parent;
                row.appendChild(small);
            }
            list.appendChild(row);
        });
    }
    function matches() {
        var query = input.value.trim().toLowerCase();
        if (!query) return [];
        return items().filter(function (item) {
            var text = (item.text + ' ' + item.parent).toLowerCase();
            if (text.indexOf(query) !== -1) return true;
            if (query.slice(-1) === 's' && text.indexOf(query.slice(0, -1)) !== -1) return true;
            return false;
        });
    }
    function go(found) {
        var rows = list.querySelectorAll('a');
        var row = rows[active] || rows[0];
        if (row) window.location.href = row.href;
        else if (found && found[0]) window.location.href = found[0].href;
    }
    input.addEventListener('input', function () {
        active = 0;
        paint(matches());
    });
    input.addEventListener('keydown', function (event) {
        var found = matches();
        var rows = list.querySelectorAll('a');
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            active = Math.min(active + 1, Math.max(rows.length - 1, 0));
            paint(found);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            active = Math.max(active - 1, 0);
            paint(found);
        } else if (event.key === 'Enter') {
            if (!found.length) return;
            event.preventDefault();
            go(found);
        } else if (event.key === 'Escape') {
            input.value = '';
            paint([]);
        }
    });
    document.addEventListener('click', function (event) {
        if (!box.contains(event.target)) list.hidden = true;
    });
})();
</script>
