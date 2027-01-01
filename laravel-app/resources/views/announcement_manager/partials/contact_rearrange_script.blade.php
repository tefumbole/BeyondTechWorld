@php
    $contactSearchUrl = $contactSearchUrl ?? '';
    $contactSearchView = $contactSearchView ?? 'named';
    $contactSearchGroup = $contactSearchGroup ?? '';
    $contactSearchEditable = !empty($contactSearchEditable);
    $contactSearchHub = !empty($contactSearchHub);
@endphp
<script>
(function () {
    document.querySelectorAll('[data-search-select]').forEach(function (box) {
        var toggle = box.querySelector('[data-search-toggle]');
        var menu = box.querySelector('[data-search-menu]');
        var filter = box.querySelector('[data-search-filter]');
        var value = box.querySelector('[data-search-value]');
        if (!toggle || !menu) return;
        toggle.addEventListener('click', function () {
            menu.hidden = !menu.hidden;
            if (!menu.hidden && filter) filter.focus();
        });
        if (filter) {
            filter.addEventListener('input', function () {
                var term = filter.value.toLowerCase();
                box.querySelectorAll('.an-search-select-option').forEach(function (option) {
                    var name = (option.getAttribute('data-name') || option.textContent || '').toLowerCase();
                    option.style.display = !term || name.indexOf(term) !== -1 ? '' : 'none';
                });
            });
        }
        box.querySelectorAll('button.an-search-select-option').forEach(function (option) {
            option.addEventListener('click', function () {
                if (value) value.value = option.getAttribute('data-jid') || '';
                toggle.textContent = option.getAttribute('data-name') || option.textContent;
                menu.hidden = true;
                var form = box.closest('form');
                if (form && String(form.getAttribute('method') || '').toLowerCase() === 'get') {
                    form.submit();
                }
            });
        });
        document.addEventListener('click', function (event) {
            if (!box.contains(event.target)) menu.hidden = true;
        });
    });
    var all = document.getElementById('an-contact-all') || document.getElementById('mai-contact-all');
    if (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('.an-contact-pick, .mai-contact-pick').forEach(function (box) { box.checked = all.checked; });
        });
    }
    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('.an-contact-delete') : null;
        if (!button) return;
        event.preventDefault();
        if (!confirm('Delete this contact from this list?')) return;
        var phone = document.getElementById('an-contact-one-phone') || document.getElementById('mai-contact-one-phone');
        var form = document.getElementById('an-contact-one-delete') || document.getElementById('mai-contact-one-delete');
        if (!phone || !form) return;
        phone.value = button.getAttribute('data-phone') || '';
        form.submit();
    });

    var searchUrl = @json($contactSearchUrl);
    var searchView = @json($contactSearchView);
    var searchGroup = @json($contactSearchGroup);
    var editable = @json($contactSearchEditable);
    var hub = @json($contactSearchHub);
    var selected = {};
    var edited = {};
    var searchTimer = null;
    var searchSeq = 0;

    function picks() {
        return document.querySelectorAll('.an-contact-pick, .mai-contact-pick');
    }
    function remember() {
        picks().forEach(function (box) {
            if (box.checked) selected[box.value] = true;
            else delete selected[box.value];
        });
        document.querySelectorAll('input[name^="names["]').forEach(function (input) {
            var match = input.name.match(/^names\[(.+)\]$/);
            if (match) edited[match[1]] = input.value;
        });
    }
    function keepSelected() {
        var form = document.querySelector('form[method="POST"] input.an-contact-pick, form[method="POST"] input.mai-contact-pick');
        form = form ? form.form : null;
        if (!form) return;
        form.querySelectorAll('.an-contact-kept').forEach(function (node) { node.parentNode.removeChild(node); });
        Object.keys(selected).forEach(function (phone) {
            if (form.querySelector('input[name="phones[]"][value="' + phone + '"]')) return;
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'phones[]';
            hidden.value = phone;
            hidden.className = 'an-contact-kept';
            form.appendChild(hidden);
            if (editable && edited[phone]) {
                var name = document.createElement('input');
                name.type = 'hidden';
                name.name = 'names[' + phone + ']';
                name.value = edited[phone];
                name.className = 'an-contact-kept';
                form.appendChild(name);
            }
        });
    }
    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
    function rowHtml(row) {
        var checked = selected[row.phone] ? ' checked' : '';
        var name = edited[row.phone] || row.name || ('+' + row.phone);
        if (hub) {
            if (editable) {
                return '<div class="letter-card" style="margin-top:10px;">'
                    + '<label><input type="checkbox" name="phones[]" value="' + row.phone + '" class="mai-contact-pick"' + checked + '> +' + row.phone + '</label>'
                    + '<p class="mai-hint">Campay: ' + (row.campay_name || '—') + ' · Saved: ' + (row.saved_name || '—') + ' · WhatsApp: ' + (row.wa_name || '—') + '</p>'
                    + '<input type="text" name="names[' + esc(row.phone) + ']" value="' + esc(name) + '" maxlength="191">'
                    + '<button class="an-contact-delete" type="button" data-phone="' + esc(row.phone) + '">Delete</button>'
                    + '</div>';
            }
            return '<div class="letter-card" style="margin-top:10px;">'
                + '<label><input type="checkbox" name="phones[]" value="' + esc(row.phone) + '" class="mai-contact-pick"' + checked + '> ' + esc(name) + ' · +' + esc(row.phone) + '</label>'
                + '</div>';
        }
        var nameCell = editable
            ? '<input type="text" name="names[' + esc(row.phone) + ']" value="' + esc(name) + '" class="form-control form-control-sm" maxlength="191">'
            : esc(name);
        return '<tr>'
            + '<td><input type="checkbox" name="phones[]" value="' + row.phone + '" class="an-contact-pick"' + checked + '></td>'
            + '<td>' + nameCell + '</td>'
            + '<td>+' + row.phone + '</td>'
            + '<td>' + (row.campay_name || '—') + '</td>'
            + '<td>' + (row.saved_name || '—') + '</td>'
            + '<td>' + (row.wa_name || '—') + '</td>'
            + (editable ? '<td><button class="an-btn-outline an-contact-delete" type="button" data-phone="' + row.phone + '">Delete</button></td>' : '')
            + '</tr>';
    }
    function render(data) {
        var rows = data.rows || [];
        var host = document.getElementById(hub ? 'mai-contact-rows' : 'an-contact-rows');
        var count = document.getElementById(hub ? 'mai-contact-count' : 'an-contact-count');
        if (count) {
            count.textContent = Number(data.total || 0).toLocaleString() + ' WhatsApp contacts. Contacts with names are listed first.';
        }
        if (!host) return;
        if (!rows.length) {
            host.innerHTML = hub
                ? '<p class="mai-hint">No WhatsApp contacts in this view.</p>'
                : '<tr><td colspan="' + (editable ? 7 : 6) + '" class="text-center text-muted py-4">No WhatsApp contacts in this view.</td></tr>';
            keepSelected();
            return;
        }
        host.innerHTML = rows.map(rowHtml).join('');
        keepSelected();
    }
    function filterVisible(term) {
        term = (term || '').toLowerCase();
        var host = document.getElementById(hub ? 'mai-contact-rows' : 'an-contact-rows');
        if (!host) return;
        var nodes = hub ? host.querySelectorAll('.letter-card') : host.querySelectorAll('tr');
        nodes.forEach(function (node) {
            var text = (node.textContent || '').toLowerCase();
            node.style.display = !term || text.indexOf(term) !== -1 ? '' : 'none';
        });
    }
    function liveSearch(term) {
        remember();
        filterVisible(term);
        if (!searchUrl) return;
        var seq = ++searchSeq;
        var url = searchUrl + (searchUrl.indexOf('?') === -1 ? '?' : '&')
            + 'q=' + encodeURIComponent(term)
            + '&view=' + encodeURIComponent(searchView)
            + '&group=' + encodeURIComponent(searchGroup || '')
            + '&contact_group=' + encodeURIComponent(searchGroup || '');
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
            .then(function (data) {
                if (seq !== searchSeq) return;
                remember();
                render(data);
            })
            .catch(function () {});
    }
    document.querySelectorAll('[data-contact-live-search]').forEach(function (input) {
        input.addEventListener('input', function () {
            var term = input.value;
            clearTimeout(searchTimer);
            filterVisible(term);
            searchTimer = setTimeout(function () { liveSearch(term); }, 200);
        });
        if (input.form) {
            input.form.addEventListener('submit', function (event) {
                event.preventDefault();
                liveSearch(input.value);
            });
        }
    });
    document.querySelectorAll('form[method="POST"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            remember();
            keepSelected();
        });
    });
})();
</script>
