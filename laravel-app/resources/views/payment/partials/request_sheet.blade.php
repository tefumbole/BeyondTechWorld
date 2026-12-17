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
                        <button type="button" class="pay-choice is-on" data-request-fill="full"><strong>Full amount</strong><small>Request everything due</small></button>
                        <button type="button" class="pay-choice" data-request-fill="part"><strong>Partial</strong><small>Ask for part now</small></button>
                    </div>
                    <div id="request-payment-amount-wrap">
                        <label class="pay-sheet-label" for="request-payment-amount">Amount to request (XAF)</label>
                        <input type="text" inputmode="numeric" name="amount" id="request-payment-amount" class="form-control" required autocomplete="off">
                        <p class="pay-sheet-left" id="request-payment-left">Left after this request: 0 XAF</p>
                    </div>
                    <p class="pay-sheet-hint" id="request-payment-bulk-hint" hidden>Each selected sale gets its own WhatsApp with the full amount still due.</p>
                    <label class="pay-sheet-label" for="request-payment-note">Note (optional)</label>
                    <textarea name="note" id="request-payment-note" class="form-control" rows="3" maxlength="400" placeholder="Add a short note the client will see"></textarea>
                    <label class="pay-sheet-label" for="request-payment-preview">Message that will be sent</label>
                    <pre id="request-payment-preview" class="pay-sheet-preview" aria-live="polite"></pre>
                    <p class="pay-sheet-hint">The client gets a WhatsApp link. They open it and pay with MTN, Orange, or VISA.</p>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="pay-sheet-submit">Send request</button>
                </div>
            </form>
        </div>
    </div>
</div>
<style>
    .pay-sheet-preview {
        margin: 0 0 12px;
        padding: 12px 14px;
        border: 1px solid #d5deee;
        border-radius: 12px;
        background: #f3f6fb;
        color: #1f2a44;
        white-space: pre-wrap;
        word-break: break-word;
        font-family: inherit;
        font-size: 13px;
        line-height: 1.45;
        max-height: 260px;
        overflow: auto;
    }
</style>
<script>
(function () {
    var company = @json(\App\Support\WhatsAppMessage::companyName());
    var requester = @json(Auth::user() ? Auth::user()->name : '');
    var payBase = @json(rtrim(url('/pay'), '/').'/');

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
    function paintRequest() {
        var due = money($('#request-payment-due').attr('data-due'));
        var asked = money($('#request-payment-amount').val());
        if (asked > due) {
            asked = due;
        }
        $('#request-payment-left').text('Left after this request: ' + Math.max(0, due - asked).toLocaleString() + ' XAF');
        paintPreview();
    }
    function paintPreview() {
        var name = ($('#request-payment-who').text() || 'Client').trim() || 'Client';
        var ref = ($('#request-payment-ref').text() || '').trim() || 'invoice';
        var note = String($('#request-payment-note').val() || '').trim();
        var amount = isBulk()
            ? 'the amount still due'
            : (moneyLabel($('#request-payment-amount').val()) + ' XAF');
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
        lines.push(payBase + '…');
        if (note) {
            lines.push('');
            lines.push('*Note:*');
            lines.push(note);
        }
        if (requester) {
            lines.push('');
            lines.push('◾ *Requested by:* ' + requester);
        }
        lines.push('');
        lines.push('_' + company + '_');
        $('#request-payment-preview').text(lines.join('\n'));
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
        paintRequest();
    });
    $(document).on('input', '#request-payment-amount, #request-payment-note', paintRequest);
    $('#request-payment-form').on('submit', function () {
        if (!isBulk()) {
            $('#request-payment-amount').val(String($('#request-payment-amount').val() || '').replace(/[^\d]/g, ''));
        }
    });
    window.fillRequestPayment = function (due) {
        due = parseInt(due, 10) || 0;
        $('#request-payment-form').attr('data-mode', 'single');
        $('#request-payment-due-wrap, #request-payment-choices, #request-payment-amount-wrap').prop('hidden', false);
        $('#request-payment-bulk-hint').prop('hidden', true);
        $('#request-payment-amount').prop('required', true).prop('disabled', false);
        $('#request-payment-due').attr('data-due', due).text(due.toLocaleString() + ' XAF');
        $('#request-payment .pay-choice').removeClass('is-on');
        $('#request-payment .pay-choice[data-request-fill="full"]').addClass('is-on');
        $('#request-payment-amount').prop('readonly', true).val(due ? due.toLocaleString() : '');
        $('#request-payment-note').val('');
        paintRequest();
    };
    window.fillBulkRequestPayment = function (count) {
        count = parseInt(count, 10) || 0;
        $('#request-payment-form').attr('data-mode', 'bulk');
        $('#request-payment-due-wrap, #request-payment-choices, #request-payment-amount-wrap').prop('hidden', true);
        $('#request-payment-bulk-hint').prop('hidden', false);
        $('#request-payment-amount').prop('required', false).prop('disabled', true).val('');
        $('#request-payment-who').text(count + (count === 1 ? ' sale' : ' sales'));
        $('#request-payment-ref').text('each selected invoice');
        $('#request-payment-note').val('');
        paintPreview();
    };
})();
</script>
