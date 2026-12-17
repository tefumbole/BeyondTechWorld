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
    .txn-when { min-width: 96px; width: 96px; white-space: normal; line-height: 1.25; vertical-align: top; }
    .txn-when .txn-day { display: block; font-weight: 700; }
    .txn-when .txn-clock { display: block; margin-top: 2px; color: #6f7b91; font-size: 12px; font-variant-numeric: tabular-nums; }
    .txn-toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin: 0 0 12px; }
    .txn-search { flex: 1 1 220px; max-width: 360px; }
    .txn-search input { width: 100%; min-height: 44px; border: 1px solid #d5deee; border-radius: 999px; padding: 0 16px; }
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
    #txn-send-modal .form-control { font-size: 14px; font-weight: 500; }
</style>
<section class="container-fluid pay-app">
    <div class="txn-toolbar">
        <button type="button" class="pay-go" id="txn-send-open" disabled>Send message</button>
        <label class="txn-search">
            <span class="sr-only">Search by name</span>
            <input type="search" id="txn-search" placeholder="Search names…" autocomplete="off">
        </label>
        <span class="txn-count" id="txn-selected-count">0 selected</span>
        <span class="txn-count" id="txn-visible-count"></span>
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
                        <th class="txn-check"><input type="checkbox" id="txn-check-all" aria-label="Select all visible with a phone"></th>
                        <th class="txn-when">When</th>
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
                        <tr class="txn-row" data-person="{{ strtolower($row['person']) }}">
                            <td class="txn-check" data-label="Select">
                                @if($hasPhone)
                                    <input
                                        type="checkbox"
                                        class="txn-check-one"
                                        value="{{ $row['phone'] }}"
                                        data-name="{{ $row['person'] }}"
                                        data-amount="{{ (int) $row['amount'] }}"
                                        data-type="{{ $row['type'] }}"
                                        data-note="{{ $row['note'] }}"
                                        aria-label="Select {{ $row['person'] }}"
                                    >
                                @endif
                            </td>
                            <td class="txn-when" data-label="When">
                                @if(($row['when_day'] ?? '') !== '')
                                    <span class="txn-day">{{ $row['when_day'] }}</span>
                                    <span class="txn-clock">{{ $row['when_time'] }}</span>
                                @else
                                    {{ $row['when'] }}
                                @endif
                            </td>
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
                <div id="txn-send-recipients"></div>
                <div class="modal-body">
                    <label class="pay-sheet-label" for="txn-send-message">Message</label>
                    <textarea name="message" id="txn-send-message" class="form-control" rows="7" maxlength="900" required placeholder="Write the WhatsApp message"></textarea>
                    <p class="pay-sheet-hint">Use <code>@{{NAME}}</code>, <code>@{{AMOUNT}}</code>, <code>@{{TYPE}}</code>, <code>@{{REASON}}</code>, or <code>@{{PHONE}}</code>. Each selected person gets their own copy.</p>
                    <label class="pay-sheet-label" for="txn-send-preview">Preview for first selected</label>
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
    var defaultMessage = 'Hello *@{{NAME}}*,\n\n';

    function selectedPeople() {
        var people = {};
        $('#txn-table .txn-row:visible .txn-check-one:checked').each(function () {
            var phone = String($(this).val() || '').replace(/\D+/g, '');
            if (!phone) return;
            people[phone] = {
                phone: phone,
                name: String($(this).attr('data-name') || 'Client'),
                amount: String($(this).attr('data-amount') || '0'),
                type: String($(this).attr('data-type') || 'Transaction'),
                note: String($(this).attr('data-note') || '')
            };
        });
        return Object.keys(people).map(function (key) { return people[key]; });
    }
    function personalize(template, person) {
        var amount = Number(person.amount || 0);
        var amountLabel = (isNaN(amount) ? 0 : Math.round(amount)).toLocaleString() + ' XAF';
        return String(template || '')
            .split('@{{NAME}}').join(person.name || 'Client')
            .split('@{{PHONE}}').join(person.phone || '')
            .split('@{{AMOUNT}}').join(amountLabel)
            .split('@{{TYPE}}').join(person.type || 'Transaction')
            .split('@{{REASON}}').join(person.note || '');
    }
    function paintSelection() {
        var people = selectedPeople();
        var count = people.length;
        $('#txn-selected-count').text(count + ' selected');
        $('#txn-send-open').prop('disabled', count < 1);
        var boxes = $('#txn-table .txn-row:visible .txn-check-one');
        var checked = $('#txn-table .txn-row:visible .txn-check-one:checked');
        $('#txn-check-all').prop('checked', boxes.length > 0 && boxes.length === checked.length);
    }
    function paintVisible() {
        var total = $('#txn-table .txn-row').length;
        var shown = $('#txn-table .txn-row:visible').length;
        $('#txn-visible-count').text(shown === total ? '' : ('Showing ' + shown + ' of ' + total));
    }
    function paintPreview() {
        var people = selectedPeople();
        var template = String($('#txn-send-message').val() || '');
        if (!people.length) {
            $('#txn-send-preview').text(template);
            return;
        }
        $('#txn-send-preview').text(personalize(template, people[0]));
    }
    function filterRows() {
        var q = String($('#txn-search').val() || '').toLowerCase().replace(/\s+/g, ' ').trim();
        $('#txn-table .txn-row').each(function () {
            var name = String($(this).attr('data-person') || '');
            var show = !q || name.indexOf(q) !== -1;
            $(this).toggle(show);
            if (!show) {
                $(this).find('.txn-check-one').prop('checked', false);
            }
        });
        paintVisible();
        paintSelection();
    }
    $(document).on('input', '#txn-search', filterRows);
    $(document).on('change', '#txn-check-all', function () {
        var on = $(this).prop('checked');
        $('#txn-table .txn-row:visible .txn-check-one').prop('checked', on);
        paintSelection();
    });
    $(document).on('change', '#txn-table .txn-check-one', paintSelection);
    $(document).on('input', '#txn-send-message', paintPreview);
    $('#txn-send-open').on('click', function () {
        var people = selectedPeople();
        if (!people.length) {
            alert('Select at least one transaction with a phone number.');
            return;
        }
        var box = document.getElementById('txn-send-recipients');
        box.innerHTML = '';
        people.forEach(function (person, index) {
            ['phone', 'name', 'amount', 'type', 'note'].forEach(function (key) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'recipients[' + index + '][' + key + ']';
                input.value = person[key];
                box.appendChild(input);
            });
        });
        $('#txn-send-who').text(people.length + (people.length === 1 ? ' person' : ' people'));
        if (!String($('#txn-send-message').val() || '').trim()) {
            $('#txn-send-message').val(defaultMessage);
        }
        paintPreview();
        $('#txn-send-modal').modal('show');
    });
    paintVisible();
    paintSelection();
})();
</script>
@endsection
