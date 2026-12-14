<div class="pay-code-modal" id="payCodeModal" hidden>
    <div class="pay-code-card" role="dialog" aria-modal="true" aria-labelledby="payCodeTitle">
        <h2 id="payCodeTitle">WhatsApp approval</h2>
        <p id="payCodeStatus">Wait for the code on your WhatsApp, then enter it here. Nothing is paid until you approve.</p>
        <input id="payCodeInput" type="text" inputmode="numeric" maxlength="8" autocomplete="one-time-code" placeholder="Code from WhatsApp">
        <div class="pay-code-actions">
            <button type="button" id="payCodeCancel">Cancel</button>
            <button type="button" id="payCodeSend">Send again</button>
            <button type="button" id="payCodeGo" disabled>Approve</button>
        </div>
    </div>
</div>
<style>
    .pay-code-modal { position: fixed; z-index: 6000; top: 0; right: 0; bottom: 0; left: 0; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: rgba(12, 24, 48, .55); }
    .pay-code-modal[hidden] { display: none; }
    .pay-code-card { width: min(420px, 100%); background: #fff; border-radius: 16px; padding: 22px; box-shadow: 0 18px 40px rgba(12, 24, 48, .25); }
    .pay-code-card h2 { margin: 0 0 8px; color: #0c1830; font-size: 20px; }
    .pay-code-card p { margin: 0 0 14px; color: #5c6b80; }
    .pay-code-card input { width: 100%; height: 44px; border: 1px solid #d0d5dd; border-radius: 10px; padding: 0 12px; font-size: 18px; letter-spacing: .12em; }
    .pay-code-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; flex-wrap: wrap; }
    .pay-code-actions button { border-radius: 999px; border: 1px solid #d0d5dd; background: #fff; color: #0c1830; font-weight: 700; padding: 8px 14px; cursor: pointer; }
    #payCodeGo { background: #0c1830; color: #e1b368; border-color: #e1b368; }
    #payCodeGo:disabled { opacity: .45; cursor: default; }
</style>
<script>
(function () {
    var modal = document.getElementById('payCodeModal');
    var status = document.getElementById('payCodeStatus');
    var input = document.getElementById('payCodeInput');
    var go = document.getElementById('payCodeGo');
    var again = document.getElementById('payCodeSend');
    var cancel = document.getElementById('payCodeCancel');
    if (!modal || !input || !go) return;
    var url = @json($codeUrl);
    var fieldName = @json($codeField);
    var token = '';
    var tokenInput = document.querySelector('input[name="_token"]');
    if (tokenInput) token = tokenInput.value;
    var pendingForm = null;
    var pendingButton = null;
    var pendingKey = '';

    function digits() {
        return (input.value || '').replace(/\D/g, '');
    }
    function transactionKey(form, button) {
        var parts = ['action=' + (form.getAttribute('action') || '')];
        if (button && button.name) {
            parts.push('button=' + button.name + '=' + (button.value || ''));
        }
        var nodes = form.querySelectorAll('input[name], select[name], textarea[name]');
        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var name = node.getAttribute('name');
            if (!name || name === '_token' || name === 'payout_otp' || name === 'payout_code') continue;
            if ((node.type === 'checkbox' || node.type === 'radio') && !node.checked) continue;
            parts.push(name + '=' + (node.value || ''));
        }
        return parts.join('\n');
    }
    function paint() {
        go.disabled = digits().length < 4;
    }
    function send() {
        status.textContent = 'Sending a code to your WhatsApp…';
        fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ transaction: pendingKey })
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (result) {
            if (!result.ok || !result.data || !result.data.ok) {
                status.textContent = (result.data && result.data.message) ? result.data.message : 'The code could not be sent. Nothing was paid.';
                return;
            }
            status.textContent = result.data.message;
            input.focus();
        }).catch(function () {
            status.textContent = 'The code could not be sent. Nothing was paid.';
        });
    }
    function close() {
        modal.hidden = true;
        pendingForm = null;
        pendingButton = null;
        input.value = '';
        paint();
    }
    window.payoutAskCode = function (form, button) {
        pendingForm = form;
        pendingButton = button || null;
        pendingKey = transactionKey(form, button || null);
        input.value = '';
        paint();
        modal.hidden = false;
        send();
    };
    input.addEventListener('input', paint);
    cancel.addEventListener('click', close);
    again.addEventListener('click', send);
    go.addEventListener('click', function () {
        if (!pendingForm || digits().length < 4) return;
        var form = pendingForm;
        var button = pendingButton;
        var code = digits();
        var field = form.querySelector('input[data-pay-code-field]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.setAttribute('data-pay-code-field', '1');
            form.appendChild(field);
        }
        field.name = fieldName;
        field.value = code;
        if (button && button.name) {
            var carry = form.querySelector('input[data-pay-carry]');
            if (!carry) {
                carry = document.createElement('input');
                carry.type = 'hidden';
                carry.setAttribute('data-pay-carry', '1');
                form.appendChild(carry);
            }
            carry.name = button.name;
            carry.value = button.value;
        }
        close();
        form.setAttribute('data-code-ok', '1');
        form.submit();
    });
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.getAttribute('data-code-ok') === '1') return;
        var button = event.submitter;
        if (!button || !button.classList || !button.classList.contains('js-pay-code')) return;
        event.preventDefault();
        event.stopPropagation();
        window.payoutAskCode(form, button);
    }, true);
})();
</script>
