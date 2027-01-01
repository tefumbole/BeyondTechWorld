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
    document.querySelectorAll('.an-contact-delete').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!confirm('Delete this contact from this list?')) return;
            document.getElementById('an-contact-one-phone').value = button.getAttribute('data-phone');
            document.getElementById('an-contact-one-delete').submit();
        });
    });
})();
</script>
