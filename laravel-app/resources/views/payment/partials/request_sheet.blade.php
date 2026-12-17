<div id="request-payment" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left pay-sheet-modal">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request payment</h5>
                <strong class="pay-sheet-who" id="request-payment-who"></strong>
                <div class="pay-sheet-ref" id="request-payment-ref"></div>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
            </div>
            <form method="POST" id="request-payment-form" action="">
                @csrf
                <div class="modal-body">
                    <div class="pay-sheet-due" id="request-payment-due-wrap">
                        <span>Still due</span>
                        <strong id="request-payment-due" data-due="0">0 XAF</strong>
                    </div>
                    <div class="pay-sheet-grid" id="request-payment-choices">
                        <button type="button" class="pay-choice is-on" data-request-fill="full"><strong>Full amount</strong><small>Everything due</small></button>
                        <button type="button" class="pay-choice" data-request-fill="part"><strong>Partial</strong><small>Ask for part</small></button>
                    </div>
                    <div id="request-payment-amount-wrap">
                        <label class="pay-sheet-label" for="request-payment-amount">Amount to request (XAF)</label>
                        <input type="text" inputmode="numeric" name="amount" id="request-payment-amount" class="form-control" required autocomplete="off">
                        <p class="pay-sheet-left" id="request-payment-left">Left after this request: 0 XAF</p>
                    </div>
                    <p class="pay-sheet-hint" id="request-payment-bulk-hint" hidden>Each selected contact gets their own WhatsApp. Keep <code>@{{NAME}}</code>, <code>@{{AMOUNT}}</code>, <code>@{{REF}}</code>, and <code>@{{PAY_LINK}}</code> — they are filled in per person.</p>
                    <label class="pay-sheet-label" for="request-payment-note">Message that will be sent</label>
                    <textarea name="note" id="request-payment-note" class="form-control pay-sheet-message" rows="8" maxlength="900" required placeholder="Edit the WhatsApp message"></textarea>
                    <p class="pay-sheet-hint" id="request-payment-single-hint">Leave <code>@{{PAY_LINK}}</code> in the message. It is replaced with the real pay link when sending.</p>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="pay-sheet-submit">Send request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<style>
    #request-payment.pay-sheet-modal .modal-dialog { margin: 8px auto; }
    #request-payment.pay-sheet-modal .modal-content { max-height: calc(100vh - 16px); max-height: calc(100dvh - 16px); }
    #request-payment.pay-sheet-modal #request-payment-form { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; }
    #request-payment.pay-sheet-modal .modal-header { padding: 12px 44px 10px 14px; flex: 0 0 auto; }
    #request-payment.pay-sheet-modal .pay-sheet-who { font-size: 18px; }
    #request-payment.pay-sheet-modal .modal-body { flex: 1 1 auto; min-height: 0; padding: 12px 14px; }
    #request-payment.pay-sheet-modal .modal-footer { flex: 0 0 auto; padding: 10px 14px 12px; box-shadow: 0 -6px 16px rgba(7, 47, 107, .06); }
    #request-payment .pay-sheet-due { padding: 10px 12px; margin-bottom: 8px; border-radius: 12px; }
    #request-payment .pay-sheet-due strong { font-size: 24px; }
    #request-payment .pay-sheet-grid { gap: 8px; margin: 8px 0; }
    #request-payment .pay-choice { min-height: 56px; border-radius: 12px; padding: 8px; }
    #request-payment .form-control { min-height: 44px; font-size: 18px; border-radius: 12px; }
    #request-payment .pay-sheet-message {
        min-height: 140px;
        max-height: 28vh;
        font-size: 13px;
        font-weight: 500;
        line-height: 1.4;
        color: #1f2a44;
        resize: vertical;
    }
    #request-payment .pay-sheet-hint { margin: 6px 0 0; font-size: 12px; }
    #request-payment .pay-sheet-left { margin: 4px 0 0; font-size: 12px; }
    #request-payment .pay-sheet-label { margin: 6px 0 4px; }
</style>
<script>
(function () {
    var company = @json(\App\Support\WhatsAppMessage::companyName());
    var requester = @json(Auth::user() ? Auth::user()->name : '');
    var payLinkToken = '@{{PAY_LINK}}';

    function money(value) {
        var number = parseFloat(String(value || '').replace(/[^\d.]/g, ''));
        return isNaN(number) ? 0 : number;
    }
    function moneyLabel(value) {
        return Math.max(0, Math.round(money(value))).toLocaleString();
    }
    function isBulk() {
        return $('#request-payment-form').attr('data-mode') === 'bulk';
    }
    function buildMessage() {
        var name = isBulk() ? '@{{NAME}}' : (($('#request-payment-who').text() || 'Client').trim() || 'Client');
        var ref = isBulk() ? '@{{REF}}' : (($('#request-payment-ref').text() || '').trim() || 'invoice');
        var amount = isBulk() ? '@{{AMOUNT}}' : (moneyLabel($('#request-payment-amount').val()) + ' XAF');
        var lines = [];
        lines.push('💳 *PAYMENT REQUEST*');
        lines.push('━━━━━━━━━━━━━━━━');
        lines.push('Dear *' + name + '*,');
        lines.push('');
        if (isBulk()) {
            lines.push('Please pay *' + amount + '* for Invoice ' + ref + '.');
        } else if (String(ref).indexOf(' invoices') !== -1) {
            lines.push('Please pay *' + amount + '* for the balance on ' + ref + '.');
        } else {
            lines.push('Please pay *' + amount + '* for Invoice ' + ref + '.');
        }
        lines.push('');
        lines.push('Tap this link to pay:');
        lines.push(payLinkToken);
        if (requester) {
            lines.push('');
            lines.push('◾ *Requested by:* ' + requester);
        }
        lines.push('');
        lines.push('_' + company + '_');
        return lines.join('\n');
    }
    function paintRequest(resetMessage) {
        var due = money($('#request-payment-due').attr('data-due'));
        var asked = money($('#request-payment-amount').val());
        if (asked > due) {
            asked = due;
        }
        $('#request-payment-left').text('Left after this request: ' + Math.max(0, due - asked).toLocaleString() + ' XAF');
        if (resetMessage) {
            $('#request-payment-note').val(buildMessage());
        }
    }
    $(document).on('click', '#request-payment .pay-choice', function () {
        var due = money($('#request-payment-due').attr('data-due'));
        $('#request-payment .pay-choice').removeClass('is-on');
        $(this).addClass('is-on');
        if ($(this).data('request-fill') === 'full') {
            $('#request-payment-amount').val(due ? due.toLocaleString() : '').prop('readonly', true);
        } else {
            $('#request-payment-amount').prop('readonly', false).trigger('focus');
        }
        paintRequest(true);
    });
    $(document).on('input', '#request-payment-amount', function () {
        paintRequest(true);
    });
    $('#request-payment-form').on('submit', function () {
        if (!isBulk()) {
            $('#request-payment-amount').val(String($('#request-payment-amount').val() || '').replace(/[^\d]/g, ''));
        }
        var note = String($('#request-payment-note').val() || '').trim();
        if (!note) {
            alert('Write the message that will be sent.');
            return false;
        }
        if (note.indexOf(payLinkToken) === -1) {
            if (!confirm('The message has no ' + payLinkToken + '. Send it without a pay link?')) {
                return false;
            }
        }
    });
    window.fillRequestPayment = function (due) {
        due = parseInt(due, 10) || 0;
        $('#request-payment-form').attr('data-mode', 'single');
        $('#request-payment-due-wrap, #request-payment-choices, #request-payment-amount-wrap').prop('hidden', false);
        $('#request-payment-bulk-hint').prop('hidden', true);
        $('#request-payment-single-hint').prop('hidden', false);
        $('#request-payment-amount').prop('required', true).prop('disabled', false);
        $('#request-payment-due').attr('data-due', due).text(due.toLocaleString() + ' XAF');
        $('#request-payment .pay-choice').removeClass('is-on');
        $('#request-payment .pay-choice[data-request-fill="full"]').addClass('is-on');
        $('#request-payment-amount').prop('readonly', true).val(due ? due.toLocaleString() : '');
        paintRequest(true);
    };
    window.fillBulkRequestPayment = function (count) {
        count = parseInt(count, 10) || 0;
        $('#request-payment-form').attr('data-mode', 'bulk');
        $('#request-payment-due-wrap, #request-payment-choices, #request-payment-amount-wrap').prop('hidden', true);
        $('#request-payment-bulk-hint').prop('hidden', false);
        $('#request-payment-single-hint').prop('hidden', true);
        $('#request-payment-amount').prop('required', false).prop('disabled', true).val('');
        $('#request-payment-who').text(count + (count === 1 ? ' contact' : ' contacts'));
        $('#request-payment-ref').text('each selected contact');
        paintRequest(true);
    };
})();
</script>
