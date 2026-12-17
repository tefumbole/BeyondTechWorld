@extends('layout.main')
@section('content')
@if(session()->has('message'))
    <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('message') }}</div>
@endif
@if(session()->has('not_permitted'))
    <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
@endif
@include('payout.partials.style')
<style>
    .txn-in { color: #146c43; }
    .txn-out { color: #9b1c1c; }
    .txn-phone { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .txn-check { width: 36px; }
    .txn-toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin: 0 0 12px; }
    .txn-count { color: #6f7b91; font-size: 13px; }
    .txn-msg-preview {
        margin: 0;
        padding: 12px 14px;
        border: 1px solid #d5deee;
        border-radius: 12px;
        background: #f3f6fb;
        white-space: pre-wrap;
        word-break: break-word;
        font-family: inherit;
        font-size: 13px;
        line-height: 1.45;
        max-height: 220px;
        overflow: auto;
    }
</style>
<section class="container-fluid pay-app">
    <div class="txn-toolbar">
        <button type="button" class="pay-go" id="txn-send-open" disabled>Send message</button>
        <span class="txn-count" id="txn-selected-count">0 selected</span>
    </div>
    <div class="pay-card">
        <div class="pay-card-head">
            <h2>Transactions <span class="pay-muted">All MoMo transactions</span></h2>
            <span class="pay-muted">{{ count($rows) }}</span>
        </div>
        <div class="table-responsive">
            <table class="pay-table pay-stack" id="txn-table">
                <thead>
                    <tr>
                        <th class="txn-check"><input type="checkbox" id="txn-check-all" aria-label="Select all with a phone"></th>
                        <th>When</th>
                        <th>Person</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Reason</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php $hasPhone = trim((string) ($row['phone'] ?? '')) !== ''; @endphp
                        <tr>
                            <td class="txn-check" data-label="Select">
                                @if($hasPhone)
                                    <input type="checkbox" class="txn-check-one" value="{{ $row['phone'] }}" aria-label="Select {{ $row['person'] }}">
                                @endif
                            </td>
                            <td data-label="When">{{ $row['when'] }}</td>
                            <td data-label="Person">{{ $row['person'] }}</td>
                            <td class="txn-phone" data-label="Phone">{{ $hasPhone ? $row['phone'] : '—' }}</td>
                            <td data-label="Type">{{ $row['type'] }}</td>
                            <td class="pay-amount-col {{ $row['direction'] === 'out' ? 'txn-out' : 'txn-in' }}" data-label="Amount">{{ $row['direction'] === 'out' ? '−' : '+' }}{{ number_format($row['amount'], 0, '.', ' ') }} XAF</td>
                            <td data-label="Reason">{{ $row['note'] }}</td>
                            <td data-label="Status"><span class="pay-pill pay-pill-{{ $row['tone'] }}">{{ $row['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="pay-muted">No transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<div id="txn-send-modal" tabindex="-1" role="dialog" aria-hidden="true" class="modal fade text-left pay-sheet-modal">
    <div role="document" class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send message</h5>
                <strong class="pay-sheet-who" id="txn-send-who">0 numbers</strong>
                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
            </div>
            <form method="POST" action="{{ route('payment.transactions.message') }}" id="txn-send-form">
                @csrf
                <div id="txn-send-phones"></div>
                <div class="modal-body">
                    <label class="pay-sheet-label" for="txn-send-message">Message</label>
                    <textarea name="message" id="txn-send-message" class="form-control" rows="6" maxlength="900" required placeholder="Write the WhatsApp message"></textarea>
                    <label class="pay-sheet-label" for="txn-send-preview">Preview</label>
                    <pre id="txn-send-preview" class="txn-msg-preview" aria-live="polite"></pre>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="pay-sheet-submit">Send WhatsApp</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    function selectedPhones() {
        var phones = {};
        $('#txn-table .txn-check-one:checked').each(function () {
            var phone = String($(this).val() || '').replace(/\D+/g, '');
            if (phone) phones[phone] = phone;
        });
        return Object.keys(phones);
    }
    function paintSelection() {
        var phones = selectedPhones();
        var count = phones.length;
        $('#txn-selected-count').text(count + ' selected');
        $('#txn-send-open').prop('disabled', count < 1);
        var boxes = $('#txn-table .txn-check-one');
        var checked = $('#txn-table .txn-check-one:checked');
        $('#txn-check-all').prop('checked', boxes.length > 0 && boxes.length === checked.length);
    }
    function paintPreview() {
        $('#txn-send-preview').text(String($('#txn-send-message').val() || ''));
    }
    $(document).on('change', '#txn-check-all', function () {
        var on = $(this).prop('checked');
        $('#txn-table .txn-check-one').prop('checked', on);
        paintSelection();
    });
    $(document).on('change', '#txn-table .txn-check-one', paintSelection);
    $(document).on('input', '#txn-send-message', paintPreview);
    $('#txn-send-open').on('click', function () {
        var phones = selectedPhones();
        if (!phones.length) {
            alert('Select at least one transaction with a phone number.');
            return;
        }
        var box = document.getElementById('txn-send-phones');
        box.innerHTML = '';
        phones.forEach(function (phone) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'phones[]';
            input.value = phone;
            box.appendChild(input);
        });
        $('#txn-send-who').text(phones.length + (phones.length === 1 ? ' number' : ' numbers'));
        paintPreview();
        $('#txn-send-modal').modal('show');
    });
    paintSelection();
})();
</script>
@endsection
