@extends('layout.main') @section('content')
    @if($errors->has('title'))
        <div class="alert alert-danger alert-dismissible text-center">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ $errors->first('title') }}</div>
    @endif
    @if($errors->has('image'))
        <div class="alert alert-danger alert-dismissible text-center">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ $errors->first('image') }}</div>
    @endif
    @if(session()->has('message'))
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('message') }}</div>
    @endif
    @if(session()->has('not_permitted'))
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
    @endif

    <section class="container-fluid pay-app">
        @include('payout.partials.style')
        <style>
            .pay-app .dataTables_wrapper { padding: 8px 12px 16px; }
            .pay-app .pay-toolbar { justify-content: flex-start; }
            .await-actions { display: flex; gap: 8px; flex-wrap: wrap; }
            .await-table { border-collapse: separate; border-spacing: 0; }
            .await-table thead th,
            .pay-app .dataTables_scrollHead thead th {
                position: sticky;
                top: 0;
                z-index: 2;
                background: #0b3f90 !important;
                color: #fff !important;
                white-space: nowrap;
            }
            .await-table td { vertical-align: middle; }
            .await-table .await-when { white-space: nowrap; min-width: 168px; }
            .await-table tbody tr:nth-child(odd) td { background: #fff; }
            .await-table tbody tr:nth-child(even) td { background: #f3f6fb; }
            .await-table tbody tr.clickable-row { cursor: pointer; }
            .await-table tbody tr.clickable-row:hover td { background: #e8eef8; }
            .await-pay { display: flex; flex-wrap: nowrap; gap: 6px; justify-content: flex-end; align-items: center; white-space: nowrap; }
            .await-table td:last-child { white-space: nowrap; width: 1%; }
            .dataTables_scrollBody .await-table thead { visibility: collapse; }
            @media (max-width: 700px) {
                .pay-app .sale-list { min-width: 760px; }
            }
        </style>

        <div class="pay-toolbar">
            <div class="await-actions">
                <button class="pay-go" type="button" id="awaiting-request">Request for payment</button>
                <button class="pay-danger" type="button" id="awaiting-delete">Delete selected</button>
            </div>
        </div>
        <form id="awaiting-request-form" method="POST" action="{{ route('payment.request_selection') }}" style="display:none">@csrf</form>
        <form id="awaiting-delete-form" method="POST" action="{{ route('payment.delete_selection') }}" style="display:none">@csrf</form>

        <div class="pay-card">
        <div class="pay-card-head">
            <h2>{{ isset($clientName) && $clientName !== '' ? $clientName : 'Awaiting Payment' }}</h2>
            <p class="mb-0 text-muted">{{ isset($bills) ? 'One row per client. View opens the bills that make up that balance.' : 'These are the separate bills for this client.' }}</p>
            @if(isset($clientName))
                <p class="mb-0"><a href="{{ route('payment.index') }}">Back to clients</a></p>
            @endif
        </div>
        <div class="table-responsive">
            <table id="biller-table" class="table sale-list await-table">
                <thead>
                <tr>
                    <th class="not-exported"></th>
                    <th>{{trans('file.Customer Name')}}</th>
                    <th>{{trans('file.Phone Number')}}</th>
                    <th>{{trans('file.Amount')}}</th>
                    <th>{{trans('file.Paid Amount')}}</th>
                    <th>{{trans('file.Due')}}</th>
                    <th>{{trans('file.Payment Status')}}</th>
                    <th>{{trans('file.Date')}}</th>
                    <th class="not-exported"></th>
                </tr>
                </thead>
                <tbody>
                @if(isset($bills))
                @foreach($bills as $key=>$bill)
                    @php
                        $dueNow = (int) round($bill['due']);
                        $single = (int) $bill['orders'] === 1;
                        $href = $single || ! $bill['customer_id']
                            ? route('sale.invoice', $bill['sale_id'])
                            : route('customer.awaiting.payments', $bill['customer_id']);
                        $refLabel = $single
                            ? ($bill['references'][0] ?? '')
                            : $bill['orders'].' invoices';
                    @endphp
                    <tr class="clickable-row" data-id="{{ $bill['sale_id'] }}" data-sale-ids="{{ implode(',', $bill['sale_ids']) }}" data-href="{{ $href }}">
                        <td>{{$key}}</td>
                        <td>{{ $bill['name'] }}@if(! $single) <span class="small text-muted">{{ $bill['orders'] }} invoices</span>@endif</td>
                        <td>{{ $bill['phone'] }}</td>
                        <td>{{ number_format($bill['total'], 0) }}</td>
                        <td>{{ number_format($bill['paid'], 0) }}</td>
                        <td>{{ number_format($bill['due'], 0) }}</td>
                        <td><span class="pay-pill {{ $bill['status'] === 'Partial' ? 'pay-pill-wait' : 'pay-pill-no' }}">{{ $bill['status'] }}</span></td>
                        <td class="await-when" data-order="{{ $bill['latest_at'] ? $bill['latest_at']->timestamp : 0 }}">{{ $bill['latest_at'] ? $bill['latest_at']->format('d M Y H:i') : '' }}</td>
                        <td>
                            <div class="await-pay">
                                @if($dueNow >= 100)
                                    <button type="button" class="request-payment btn btn-sm btn-primary" data-id="{{ $bill['pay_id'] ?: $bill['sale_id'] }}" data-ids="{{ implode(',', $bill['sale_ids']) }}" data-due="{{ $dueNow }}" data-name="{{ $bill['name'] }}" data-ref="{{ $refLabel }}"><i class="fa fa-whatsapp"></i> Request payment</button>
                                @endif
                                <button type="button" class="add-payment btn btn-sm btn-success" data-id="{{ $bill['pay_id'] }}" data-due="{{ (int) round($bill['pay_due']) }}" data-name="{{ $bill['name'] }}" data-phone="{{ $bill['phone'] }}" data-ref="{{ $bill['pay_ref'] }}" data-toggle="modal" data-target="#add-payment"><i class="fa fa-plus"></i>{{ trans('file.Add Payment') }}</button>
                                @if(! $single)
                                    <a class="btn btn-sm btn-success" href="{{ $href }}">View</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                @else
                @foreach($sales as $key=>$sale)
                    @php $dueNow = (int) round(max(0, (float) $sale->grand_total - (float) $sale->paid_amount)); @endphp
                    <tr class="clickable-row" data-id="{{$sale->id}}" data-sale-ids="{{ $sale->id }}" data-href="{{ route('sale.invoice', $sale->id) }}">
                        <td>{{$key}}</td>
                        <td>{{ optional($sale->customer)->name }}<div class="small text-muted">{{ $sale->reference_no }}</div></td>
                        <td>{{ optional($sale->customer)->phone_number }}</td>
                        <td>{{ number_format($sale->grand_total, 0) }}</td>
                        <td>{{ number_format((float) $sale->paid_amount, 0) }}</td>
                        <td>{{ number_format($sale->grand_total - $sale->paid_amount, 0) }}</td>
                        <td><span class="pay-pill {{ (int) $sale->payment_status === 3 ? 'pay-pill-wait' : 'pay-pill-no' }}">{{ (int) $sale->payment_status === 3 ? 'Partial' : ((int) $sale->payment_status === 1 ? 'Pending' : 'Due') }}</span></td>
                        <td class="await-when" data-order="{{ $sale->created_at ? $sale->created_at->timestamp : 0 }}">{{ $sale->created_at ? $sale->created_at->format('d M Y H:i') : '' }}</td>
                        <td>
                            <div class="await-pay">
                                @if($dueNow >= 100)
                                    <button type="button" class="request-payment btn btn-sm btn-primary" data-id="{{ $sale->id }}" data-due="{{ $dueNow }}" data-name="{{ optional($sale->customer)->name }}" data-ref="{{ $sale->reference_no }}"><i class="fa fa-whatsapp"></i> Request payment</button>
                                @endif
                                <button type="button" class="add-payment btn btn-sm btn-success" data-id="{{ $sale->id }}" data-due="{{ $dueNow }}" data-name="{{ optional($sale->customer)->name }}" data-phone="{{ optional($sale->customer)->phone_number }}" data-ref="{{ $sale->reference_no }}" data-toggle="modal" data-target="#add-payment"><i class="fa fa-plus"></i>{{ trans('file.Add Payment') }}</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @endif
                </tbody>
            </table>
        </div>
        </div>
    </section>

    <div id="view-payment" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{trans('file.All')}} {{trans('file.Payment')}}</h5>
                    <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                </div>
                <div class="modal-body">
                    <table class="table table-hover payment-list">
                        <thead>
                        <tr>
                            <th>{{trans('file.date')}}</th>
                            <th>{{trans('file.reference')}}</th>
                            <th>{{trans('file.Account')}}</th>
                            <th>{{trans('file.Amount')}}</th>
                            <th>{{trans('file.Paid By')}}</th>
                        </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @include('payment.partials.collect_sheet', ['afterPayment' => 'payment'])
    @include('payment.partials.request_sheet')


    <script type="text/javascript">

        $("ul#payments").siblings('a').attr('aria-expanded','true');
        $("ul#payments").addClass("show");
        $("ul#payments #payment-index-menu").addClass("active");

        $(".debit").hide();

        var user_verified = <?php echo json_encode(env('USER_VERIFIED')) ?>;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $('select[name="paid_by_id"]').on("change", function() {
            var id = $(this).val();
            $(".debit").hide();
            if(id == 3){
                $(".debit").show(300);
            }
        });

        $( "#select_all" ).on( "change", function() {
            if ($(this).is(':checked')) {
                $("tbody input[type='checkbox']").prop('checked', true);
            }
            else {
                $("tbody input[type='checkbox']").prop('checked', false);
            }
        });

        $(document).on("click", "table.sale-list tbody .add-payment", function(event) {
            event.stopPropagation();
            $('select[name="paid_by_id"]').val(1);
            if ($.fn.selectpicker) {
                $('.selectpicker').selectpicker('refresh');
            }
            var sale_id = $(this).data('id').toString();
            var balance = parseFloat($(this).data('due')) || 0;
            $('input[name="paying_amount"]').val(balance);
            $('#add-payment input[name="balance"]').val(balance);
            $('input[name="amount"]').val(balance);
            $('input[name="sale_id"]').val(sale_id);
        });
        $(document).on('click', '#biller-table tbody .request-payment', function (event) {
            event.stopPropagation();
        });
        $(document).on('click', '#biller-table tbody tr.clickable-row td:not(:first-child):not(:last-child)', function () {
            var href = $(this).closest('tr').data('href');
            if (href) {
                window.location = href;
            }
        });

        $('input[name="paying_amount"]').on("input", function() {
            $(".change").text(parseFloat( $(this).val() - $('input[name="amount"]').val() ).toFixed(0));
        });

        $('input[name="amount"]').on("input", function() {
            if( $(this).val() > parseFloat($('input[name="paying_amount"]').val()) ) {
                alert('Paying amount cannot be bigger than recieved amount');
                $(this).val('');
            }
            else if( $(this).val() > parseFloat($('input[name="balance"]').val()) ) {
                alert('Paying amount cannot be bigger than due amount');
                $(this).val('');
            }
            $(".change").text(parseFloat($('input[name="paying_amount"]').val() - $(this).val()).toFixed(0));

        });

        $(document).on("click", "table.sale-list tbody .get-payment", function(event) {
            rowindex = $(this).closest('tr').index();
            deposit = $('table.sale-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.deposit').val();
            var id = $(this).data('id').toString();
            $.get('/sales/getpayment/' + id, function(data) {
                $(".payment-list tbody").remove();
                var newBody = $("<tbody>");
                payment_date  = data[0];
                payment_reference = data[1];
                paid_amount = data[2];
                paying_method = data[3];
                payment_id = data[4];
                payment_note = data[5];
                cheque_no = data[6];
                gift_card_id = data[7];
                change = data[8];
                paying_amount = data[9];
                account_name = data[10];
                account_id = data[11];

                $.each(payment_date, function(index){
                    var newRow = $("<tr>");
                    var cols = '';

                    cols += '<td>' + payment_date[index] + '</td>';
                    cols += '<td>' + payment_reference[index] + '</td>';
                    cols += '<td>' + account_name[index] + '</td>';
                    cols += '<td>' + paid_amount[index] + '</td>';
                    cols += '<td>' + paying_method[index] + '</td>';
                    newRow.append(cols);
                    newBody.append(newRow);
                    $("table.payment-list").append(newBody);
                });
                $('#view-payment').modal('show');
            });
        });

        $(document).ready(function() {
            $(document).on('click', '.open-EditbrandDialog', function() {
                var url = "/reason/"
                var id = $(this).data('id').toString();
                url = url.concat(id).concat("/edit");

                $.get(url, function(data) {
                    $("input[name='reason']").val(data['reason']);
                    $("input[name='reason_id']").val(data['id']);

                });
            });
        });

        var awaitingTable = $('#biller-table').DataTable( {
            "order": [],
            "deferRender": true,
            "pageLength": 25,
            scrollY: 'calc(100vh - 340px)',
            scrollCollapse: true,
            'language': {
                'lengthMenu': '_MENU_ {{trans("file.records per page")}}',
                "info":      '<small>{{trans("file.Showing")}} _START_ - _END_ (_TOTAL_)</small>',
                "search":  '{{trans("file.Search")}}',
                'paginate': {
                    'previous': '<i class="dripicons-chevron-left"></i>',
                    'next': '<i class="dripicons-chevron-right"></i>'
                }
            },
            'columnDefs': [
                {
                    "orderable": false,
                    'targets': [0, 8]
                },
                {
                    'render': function(data, type, row, meta){
                        if(type === 'display'){
                            data = '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>';
                        }

                        return data;
                    },
                    'checkboxes': {
                        'selectRow': true,
                        'selectAllRender': '<div class="checkbox"><input type="checkbox" class="dt-checkboxes"><label></label></div>'
                    },
                    'targets': [0]
                }
            ],
            'select': { style: 'multi',  selector: 'td:first-child'},
            'lengthMenu': [[10, 25, 50, -1], [10, 25, 50, "All"]],
            dom: '<"row"lfB>rtip',
            buttons: [
                {
                    extend: 'pdf',
                    text: '<i title="export to pdf" class="fa fa-file-pdf-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible',
                        stripHtml: false
                    },
                    customize: function(doc) {
                        for (var i = 1; i < doc.content[1].table.body.length; i++) {
                            if (doc.content[1].table.body[i][0].text.indexOf('<img src=') !== -1) {
                                var imagehtml = doc.content[1].table.body[i][0].text;
                                var regex = /<img.*?src=['"](.*?)['"]/;
                                var src = regex.exec(imagehtml)[1];
                                var tempImage = new Image();
                                tempImage.src = src;
                                var canvas = document.createElement("canvas");
                                canvas.width = tempImage.width;
                                canvas.height = tempImage.height;
                                var ctx = canvas.getContext("2d");
                                ctx.drawImage(tempImage, 0, 0);
                                var imagedata = canvas.toDataURL("image/png");
                                delete doc.content[1].table.body[i][0].text;
                                doc.content[1].table.body[i][0].image = imagedata;
                                doc.content[1].table.body[i][0].fit = [30, 30];
                            }
                        }
                    },
                },
                {
                    extend: 'csv',
                    text: '<i title="export to csv" class="fa fa-file-text-o"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible',
                        format: {
                            body: function ( data, row, column, node ) {
                                if (column === 0 && (data.indexOf('<img src=') !== -1)) {
                                    var regex = /<img.*?src=['"](.*?)['"]/;
                                    data = regex.exec(data)[1];
                                }
                                return data;
                            }
                        }
                    },
                },
                {
                    extend: 'print',
                    text: '<i title="print" class="fa fa-print"></i>',
                    exportOptions: {
                        columns: ':visible:Not(.not-exported)',
                        rows: ':visible',
                        stripHtml: false
                    },
                },
                {
                    extend: 'colvis',
                    text: '<i title="column visibility" class="fa fa-eye"></i>',
                    columns: ':gt(0)'
                },
            ],
        } );

        function awaitingIds() {
            var ids = [];
            var seen = {};
            $('#biller-table tbody input.dt-checkboxes:checked').each(function () {
                var row = $(this).closest('tr');
                var raw = String(row.attr('data-sale-ids') || row.data('id') || '');
                raw.split(',').forEach(function (part) {
                    part = $.trim(part);
                    if (!part || seen[part]) return;
                    seen[part] = true;
                    ids.push(part);
                });
            });
            return ids;
        }
        function awaitingContactCount() {
            return $('#biller-table tbody input.dt-checkboxes:checked').closest('tr').length;
        }
        function postAwaiting(formId, ids) {
            var form = document.getElementById(formId);
            ids.forEach(function (id) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            });
            form.submit();
        }
        $('#awaiting-delete').on('click', function () {
            var ids = awaitingIds();
            if (!ids.length) { alert('Select the payments you want to delete.'); return; }
            if (!confirm('Delete ' + ids.length + (ids.length === 1 ? ' payment?' : ' payments?'))) return;
            postAwaiting('awaiting-delete-form', ids);
        });
        function clearRequestExtras(form) {
            Array.prototype.slice.call(form.querySelectorAll('input[name="ids[]"]')).forEach(function (node) {
                node.parentNode.removeChild(node);
            });
            var cover = document.getElementById('request-payment-covers');
            if (cover) cover.value = '';
        }
        function openRequest(button) {
            var due = parseInt(button.getAttribute('data-due'), 10) || 0;
            var name = button.getAttribute('data-name') || '';
            var ref = button.getAttribute('data-ref') || '';
            var id = button.getAttribute('data-id');
            var ids = button.getAttribute('data-ids') || '';
            var form = document.getElementById('request-payment-form');
            clearRequestExtras(form);
            form.action = @json(url('sales')) + '/' + id + '/request-payment';
            var cover = document.getElementById('request-payment-covers');
            if (!cover) {
                cover = document.createElement('input');
                cover.type = 'hidden';
                cover.name = 'sale_ids';
                cover.id = 'request-payment-covers';
                form.appendChild(cover);
            }
            cover.value = ids.indexOf(',') === -1 ? '' : ids;
            document.getElementById('request-payment-who').textContent = name || 'Client';
            document.getElementById('request-payment-ref').textContent = ref;
            fillRequestPayment(due);
            $('#request-payment').modal('show');
        }
        function openBulkRequest(ids, contactCount) {
            var form = document.getElementById('request-payment-form');
            clearRequestExtras(form);
            form.action = @json(route('payment.request_selection'));
            ids.forEach(function (id) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            });
            fillBulkRequestPayment(contactCount || ids.length);
            $('#request-payment').modal('show');
        }
        $(document).on('click', '.request-payment', function () {
            openRequest(this);
        });
        $('#awaiting-request').on('click', function () {
            var ids = awaitingIds();
            var contacts = awaitingContactCount();
            if (!ids.length) { alert('Select at least one contact to request payment.'); return; }
            if (contacts > 1) {
                openBulkRequest(ids, contacts);
                return;
            }
            var button = document.querySelector('#biller-table tbody tr[data-id="' + ids[0] + '"] .request-payment');
            if (!button) {
                button = $('#biller-table tbody input.dt-checkboxes:checked').first().closest('tr').find('.request-payment').get(0) || null;
            }
            if (!button) { alert('That sale has no whole amount of at least 100 XAF left to request.'); return; }
            openRequest(button);
        });

    </script>
@endsection
