@extends('layout.main') @section('content')
    {{-- Loaded here (not in @section('scripts')) so $.fn.keyboard exists for the
         inline POS script further down this section. --}}
    <link rel="stylesheet" href="<?php echo asset('public/vendor/keyboard/css/keyboard.css') ?>" type="text/css">
    <style>
        .pos-page .totals { display: none !important; }
        #add-payment .modal-body { -webkit-overflow-scrolling: touch; }
        #add-payment .form-control { min-height: 46px; border-radius: 12px; font-size: 16px; }
        #add-payment .qc { display: none; }
    </style>
    @include('payout.partials.style')
    <script type="text/javascript" src="<?php echo asset('public/vendor/keyboard/js/jquery.keyboard.js') ?>"></script>
    <script type="text/javascript" src="<?php echo asset('public/vendor/keyboard/js/jquery.keyboard.extension-autocomplete.js') ?>"></script>
    @if($errors->has('phone_number'))
        <div class="alert alert-danger alert-dismissible text-center">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ $errors->first('phone_number') }}</div>
    @endif
    @if(session()->has('message'))
        <script>
            localStorage.clear();
        </script>
        <div class="alert alert-success alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{!! session()->get('message') !!}</div>
    @endif
    @if(session()->has('not_permitted'))
        <div class="alert alert-danger alert-dismissible text-center"><button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>{{ session()->get('not_permitted') }}</div>
    @endif
    <style>
        input.product_price_change.form-control {
            padding: 5px 0px;
        }
        body.beyond-pos-active .main-footer { display: none; }
        body.beyond-pos-active #beyond-module-tabs { display: none !important; }
        body.beyond-pos-active .pos-section .container-fluid { max-width: 100%; padding-left: 8px; padding-right: 8px; }
        body.beyond-pos-active .pos-section .card { border-radius: 12px; border-color: #e3e9f4; box-shadow: 0 8px 24px rgba(15,35,80,.05); }
        body.beyond-pos-active .pos-section .btn-primary,
        body.beyond-pos-active .pos-section .btn-info,
        body.beyond-pos-active .pos-section .btn-success { border-radius: 8px; }
        body.beyond-pos-active .pos-section .menu-btn { border-color: #0b3f90; color: #0b3f90; border-radius: 8px; }
        body.beyond-pos-active .pos-section .grand-total,
        body.beyond-pos-active .pos-section .total-section { background: linear-gradient(135deg, #0b3f90, #072f6b) !important; color: #fff !important; border-radius: 10px; }
        body.beyond-pos-active .pos-section .payment-buttons .btn { border-radius: 10px; font-weight: 700; }
        body.beyond-pos-active .pos-section .product-img img {
            width: 100%;
            max-height: 90px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
            background: #f5f7fb;
        }
        body.beyond-pos-active .pos-section .product-img p {
            font-size: 12px;
            line-height: 1.25;
            max-height: 2.5em;
            overflow: hidden;
            margin: 4px 0 0;
        }
        body.beyond-pos-active .pos-section .table-container [class*="dripicons-"]:before,
        body.beyond-pos-active .pos-section .payment-buttons [class*="dripicons-"]:before,
        body.beyond-pos-active .pos-section .btn [class*="dripicons-"]:before {
            font-family: "dripicons-v2" !important;
            font-style: normal;
            font-weight: normal;
            speak: none;
            display: inline-block;
            text-decoration: inherit;
            width: 1em;
            margin-right: .2em;
            text-align: center;
            font-variant: normal;
            text-transform: none;
            line-height: 1em;
        }
        body.beyond-pos-active .pos-section .btn-default .dripicons-plus:before { font-size: 16px; }
        body.beyond-pos-active .payment-options {
            left: 230px;
            right: 0;
            width: auto;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 8px 12px 10px;
            box-sizing: border-box;
        }
        body.beyond-pos-active .payment-options .column-5 {
            float: none;
            min-width: 0;
            flex: 1 1 140px;
            margin: 0;
            padding: 0;
        }
        body.beyond-pos-active .payment-options .btn-custom { width: 100%; }
        @media (max-width: 1199.98px) {
            body.beyond-pos-active .payment-options { left: 0; }
        }
    </style>
    <script>document.body.classList.add('beyond-pos-active');</script>
    @if(false)
    <!-- Legacy POS sidebar removed — use Beyond sidebar from layout.main -->
    <nav class="side-navbar shrink">
        <div class="side-navbar-wrapper">
            <!-- Sidebar Header    -->
            <!-- Sidebar Navigation Menus-->
            <div class="main-menu">
                <ul id="side-main-menu" class="side-menu list-unstyled">
                    @if(Auth::user()->role_id != 7)
                        <li><a href="{{url('/')}}"> <i class="dripicons-meter"></i><span>{{ __('file.dashboard') }}</span></a></li>
                    @endif
                    <?php
                    $role = \Spatie\Permission\Models\Role::find(Auth::user()->role_id);
                    if(!isset($all_permission)) {
                        $permissions = $role->permissions;
                        foreach ($permissions as $permission) {
                            $all_permission[] = $permission->name;
                        }
                    }
                    $category_permission_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'category'],
                            ['role_id', $role->id] ])->first();
                    $index_permission = DB::table('permissions')->where('name', 'products-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $print_barcode = DB::table('permissions')->where('name', 'print_barcode')->first();
                    $print_barcode_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $print_barcode->id],
                        ['role_id', $role->id]
                    ])->first();

                    $stock_count = DB::table('permissions')->where('name', 'stock_count')->first();
                    $stock_count_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $stock_count->id],
                        ['role_id', $role->id]
                    ])->first();

                    $adjustment = DB::table('permissions')->where('name', 'adjustment')->first();
                    $adjustment_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $adjustment->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($category_permission_active || $index_permission_active || $print_barcode_active || $stock_count_active || $adjustment_active)
                        <li><a href="#product" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-list"></i><span>{{__('file.product')}}</span><span></a>
                            <ul id="product" class="collapse list-unstyled ">
                                @if($category_permission_active)
                                    <li id="category-menu"><a href="{{route('category.index')}}">{{__('file.category')}}</a></li>
                                @endif
                                @if($index_permission_active)
                                    <li id="product-list-menu"><a href="{{route('products.index')}}">{{__('file.product_list')}}</a></li>
                                        <?php
                                        $add_permission = DB::table('permissions')->where('name', 'products-add')->first();
                                        $add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($add_permission_active)
                                        <li id="product-create-menu"><a href="{{route('products.create')}}">{{__('file.add_product')}}</a></li>
                                    @endif
                                @endif
                                @if($print_barcode_active)
                                    <li id="printBarcode-menu"><a href="{{route('product.printBarcode')}}">{{__('file.print_barcode')}}</a></li>
                                @endif
                                @if($adjustment_active)
                                    <li id="adjustment-list-menu"><a href="{{route('qty_adjustment.index')}}">{{trans('file.Adjustment List')}}</a></li>
                                    <li id="adjustment-create-menu"><a href="{{route('qty_adjustment.create')}}">{{trans('file.Add Adjustment')}}</a></li>
                                @endif
                                @if($stock_count_active)
                                    <li id="stock-count-menu"><a href="{{route('stock-count.index')}}">{{trans('file.Stock Count')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_permission = DB::table('permissions')->where('name', 'purchases-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_active)
                        <li><a href="#purchase" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-card"></i><span>{{trans('file.Purchase')}}</span></a>
                            <ul id="purchase" class="collapse list-unstyled ">
                                <li id="purchase-list-menu"><a href="{{route('purchases.index')}}">{{trans('file.Purchase List')}}</a></li>
                                    <?php
                                    $add_permission = DB::table('permissions')->where('name', 'purchases-add')->first();
                                    $add_permission_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $add_permission->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($add_permission_active)
                                    <li id="purchase-create-menu"><a href="{{route('purchases.create')}}">{{trans('file.Add Purchase')}}</a></li>
                                    <li id="purchase-import-menu"><a href="{{url('purchases/purchase_by_csv')}}">{{trans('file.Import Purchase By CSV')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $sale_index_permission = DB::table('permissions')->where('name', 'sales-index')->first();
                    $sale_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $sale_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $gift_card_permission = DB::table('permissions')->where('name', 'gift_card')->first();
                    $gift_card_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $gift_card_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $coupon_permission = DB::table('permissions')->where('name', 'coupon')->first();
                    $coupon_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $coupon_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $delivery_permission_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'delivery'],
                            ['role_id', $role->id] ])->first();

                    $sale_add_permission = DB::table('permissions')->where('name', 'sales-add')->first();
                    $sale_add_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $sale_add_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($sale_index_permission_active || $gift_card_permission_active || $coupon_permission_active || $delivery_permission_active)
                        <li><a href="#sale" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-cart"></i><span>{{trans('file.Sale')}}</span></a>
                            <ul id="sale" class="collapse list-unstyled ">
                                @if($sale_index_permission_active)
                                    <li id="sale-list-menu"><a href="{{route('sales.index')}}">{{trans('file.Sale List')}}</a></li>
                                    @if($sale_add_permission_active)
                                        <li><a href="{{route('sale.pos')}}">POS</a></li>
                                        <li id="sale-import-menu"><a href="{{url('sales/sale_by_csv')}}">{{trans('file.Import Sale By CSV')}}</a></li>
                                    @endif
                                @endif

                                @if($gift_card_permission_active)
                                    <li id="gift-card-menu"><a href="{{route('gift_cards.index')}}">{{trans('file.Gift Card List')}}</a> </li>
                                @endif
                                @if($coupon_permission_active)
                                    <li id="coupon-menu"><a href="{{route('coupons.index')}}">{{trans('file.Coupon List')}}</a> </li>
                                @endif
                                @if($delivery_permission_active)
                                    <li id="delivery-menu"><a href="{{route('delivery.index')}}">{{trans('file.Delivery List')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_permission_booking = DB::table('permissions')->where('name', 'booking_module')->first();
                    $index_permission_booking_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission_booking->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_booking_active)
                        <li><a href="#booking" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-exchange"></i><span>{{trans('file.Booking Module')}}</span></a>
                            <ul id="booking" class="collapse list-unstyled ">
                                    <?php
                                    $create_permission_booking = DB::table('permissions')->where('name', 'booking_create')->first();
                                    $create_permission_booking_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $create_permission_booking->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    $booking_report = DB::table('permissions')->where('name', 'booking_report')->first();
                                    $booking_report_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $booking_report->id],
                                        ['role_id', $role->id]
                                    ])->first();

                                    ?>
                                @if($create_permission_booking_active)
                                    <li id="booking-create-menu"><a href="{{route('booking.create')}}">Booking Create</a></li>
                                @endif
                                    <?php
                                    $create_permission_booking = DB::table('permissions')->where('name', 'booking_index')->first();
                                    $create_permission_booking_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $create_permission_booking->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($create_permission_booking_active)
                                    <li id="booking-index-menu"><a href="{{route('booking.index')}}">Booking List</a></li>
                                    <li id="booking-product-menu"><a href="{{route('booking.product')}}">Booked Products</a></li>
                                @endif
                                @if($booking_report_active)
                                    <li id="booking-report-menu">
                                        <a href="{{url('report/daily_booking/'.date('Y').'/'.date('m'))}}">Booking Calender</a>
                                    </li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_module')->first();
                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission_letter->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_letter_active)
                        <li><a href="#letter" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-newspaper-o"></i><span>{{trans('file.Letters')}}</span></a>
                            <ul id="letter" class="collapse list-unstyled ">
                                    <?php
                                    $create_permission_letter = DB::table('permissions')->where('name', 'letter_create')->first();
                                    $create_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $create_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    $category_permission_letter = DB::table('permissions')->where('name', 'letter_category')->first();
                                    $category_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $category_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($category_permission_letter_active)
                                    <li id="letter-category-menu"><a href="{{route('letter.category')}}">Letter Categories</a></li>
                                @endif

                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_index')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();

                                    $letter_model = new \App\Letter();
                                    $total_letters = $letter_model->where('is_active', true)->count();
                                    $rejected_letters = $letter_model->where('is_active', true)->where('is_rejected', 1)->count();
                                    $awaiting_editing_letters = $letter_model->where('is_active', true)->where('is_edit', 0)->where('is_approve', 0)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                                    $awaiting_approve_letters = $letter_model->where('is_active', true)->where('is_edit', 1)->where('is_approve', 0)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                                    $awaiting_sign_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                                    $ready_to_send_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 1)->where('is_sent', 0)->where('is_rejected', 0)->count();
                                    $sent_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 1)->where('is_sent', 1)->where('is_rejected', 0)->count();

                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-index-menu">
                                        <a href="{{route('letter.all')}}">Letter Listing</a>
                                        <span class="badge badge-info badge-count">{{ $total_letters }}</span>
                                    </li>
                                @endif

                                @if($create_permission_letter_active)
                                    <li id="letter-create-menu"><a href="{{route('letter.create')}}">Create Letter</a></li>
                                @endif
                                    <?php
                                    $index_permission_letter_rejected = DB::table('permissions')->where('name', 'letter_rejected')->first();
                                    $index_permission_letter_rejected_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter_rejected->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_rejected_active)
                                    <li id="letter-rejected-menu"><a href="{{route('letter.index.rejected')}}">Rejected Letters</a>
                                        <span class="badge badge-danger badge-count">{{ $rejected_letters }}</span></li>
                                @endif
                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_awaiting_edit')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-awaiting-menu"><a href="{{route('letter.index')}}">Awaiting Editing</a>
                                        <span class="badge badge-primary badge-count">{{ $awaiting_editing_letters }}</span></li>
                                @endif
                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_edited_index')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-edited-menu">
                                        <a href="{{route('letter.index.edited')}}">
                                            Awaiting Approval
                                            @if((int) $awaiting_approve_letters > 0)
                                                <span class="beyond-attention-badge" title="{{ (int) $awaiting_approve_letters }} awaiting approval">{{ (int) $awaiting_approve_letters }}</span>
                                            @else
                                                <span class="badge badge-primary badge-count">0</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif
                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_approve_index')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-approved-menu">
                                        <a href="{{route('letter.index.approved')}}">
                                            Awaiting Signature
                                            @if((int) $awaiting_sign_letters > 0)
                                                <span class="beyond-attention-badge" title="{{ (int) $awaiting_sign_letters }} awaiting signature">{{ (int) $awaiting_sign_letters }}</span>
                                            @else
                                                <span class="badge badge-primary badge-count">0</span>
                                            @endif
                                        </a>
                                    </li>
                                @endif

                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_sign_index')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-signed-menu"><a href="{{route('letter.index.signed')}}">Ready To Send</a>
                                        <span class="badge badge-primary badge-count">{{ $ready_to_send_letters }}</span></li>
                                @endif

                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_send_index')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-sent-menu"><a href="{{route('letter.index.sent')}}">Sent Letters</a>
                                        <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                    <li id="letter-sent-print-menu"><a href="{{route('letter.index.sent.print')}}">Print Letters</a>
                                        <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                    <li id="letter-sent-download-menu"><a href="{{route('letter.index.sent.download')}}">Download Letters</a>
                                        <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                @endif
                                    <?php
                                    $index_permission_letter = DB::table('permissions')->where('name', 'letter_template')->first();
                                    $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $index_permission_letter->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($index_permission_letter_active)
                                    <li id="letter-template-menu"><a href="{{route('letter.template.index')}}">Templates Letter</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_permission = DB::table('permissions')->where('name', 'expenses-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_active)
                        <li><a href="#expense" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-wallet"></i><span>{{trans('file.Expense')}}</span></a>
                            <ul id="expense" class="collapse list-unstyled ">
                                <li id="exp-cat-menu"><a href="{{route('expense_categories.index')}}">{{trans('file.Expense Category')}}</a></li>
                                @if(Auth::user()->role_id != 7)
                                    <li id="exp-list-menu"><a href="{{route('expenses.index')}}">{{trans('file.Expense List')}}</a></li>
                                @endif
                                    <?php
                                    $add_permission = DB::table('permissions')->where('name', 'expenses-add')->first();
                                    $add_permission_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $add_permission->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($add_permission_active)
                                    <li><a id="add-expense" href=""> {{trans('file.Add Expense')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_permission = DB::table('permissions')->where('name', 'quotes-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_active)
                        <li><a href="#quotation" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document"></i><span>{{trans('file.Quotation')}}</span><span></a>
                            <ul id="quotation" class="collapse list-unstyled ">
                                <li id="quotation-list-menu"><a href="{{route('quotations.index')}}">{{trans('file.Quotation List')}}</a></li>
                                    <?php
                                    $add_permission = DB::table('permissions')->where('name', 'quotes-add')->first();
                                    $add_permission_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $add_permission->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($add_permission_active)
                                    <li id="quotation-create-menu"><a href="{{route('quotations.create')}}">{{trans('file.Add Quotation')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    {{--                    fixed assets--}}
                    <?php
                    $index_permission = DB::table('permissions')->where('name', 'fixed_assets')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    $index_permission_report = DB::table('permissions')->where('name', 'fixed_assets_report')->first();
                    $index_permission_report_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission_report->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_index = DB::table('permissions')->where('name', 'asset-index')->first();
                    $asset_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_add = DB::table('permissions')->where('name', 'asset-add')->first();
                    $asset_add_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_add->id],
                        ['role_id', $role->id]
                    ])->first();

                    $donor_index = DB::table('permissions')->where('name', 'donor-index')->first();
                    $donor_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $donor_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $station_index = DB::table('permissions')->where('name', 'station-index')->first();
                    $station_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $station_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $region_index = DB::table('permissions')->where('name', 'region-index')->first();
                    $region_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $region_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_type_index = DB::table('permissions')->where('name', 'asset-type-index')->first();
                    $asset_type_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_type_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $activity_index = DB::table('permissions')->where('name', 'activity-index')->first();
                    $activity_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $activity_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_expense_index = DB::table('permissions')->where('name', 'asset-expense-index')->first();
                    $asset_expense_index_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_expense_index->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_sale = DB::table('permissions')->where('name', 'asset-sale')->first();
                    $asset_sale_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_sale->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_transfer = DB::table('permissions')->where('name', 'asset-transfer')->first();
                    $asset_transfer_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_transfer->id],
                        ['role_id', $role->id]
                    ])->first();

                    $asset_disppose = DB::table('permissions')->where('name', 'asset-disppose')->first();
                    $asset_disppose_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $asset_disppose->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_active || in_array((int) Auth::user()->role_id, [1, 2, 7], true))
                        <li><a href="{{ route('asset.dashboard') }}"> <i class="dripicons-home"></i><span>{{trans('file.Fixed Assets')}}</span></a>
                            <ul id="assets" class="collapse list-unstyled ">
                                @if($asset_index_active)<li id="assets-dashboard-menu"><a href="{{route('asset.dashboard')}}">{{trans('file.Assets Dashboard')}}</a></li>@endif
                                @if($region_index_active)<li id="region-menu"><a href="{{route('region.index')}}">{{trans('file.Assets Region')}}</a></li>@endif
                                @if($station_index_active)<li id="station-menu"><a href="{{route('station.index')}}">{{trans('file.Assets Station')}}</a></li>@endif
                                @if($donor_index_active)<li id="donor-menu"><a href="{{route('donor.index')}}">{{trans('file.Assets Donor')}}</a></li>@endif
                                @if($asset_type_index_active)<li id="assets-category-menu"><a href="{{route('assetCategory.index')}}">{{trans('file.Assets Type')}}</a></li>@endif
                                @if($asset_add_active)<li id="assets-add-menu"><a href="{{route('asset.create')}}">{{trans('file.Add Assets')}}</a></li>@endif
                                @if($asset_index_active)<li id="assets-list-menu"><a href="{{route('asset.index')}}">{{trans('file.Assets List')}}</a></li>@endif
                                @if($activity_index_active)<li id="assets-activity-menu-repair"><a href="{{ route('asset.activity.repair') }}"> Repair Activity</a></li>@endif
                                @if($activity_index_active)<li id="assets-activity-menu"><a href="{{ route('asset.activity') }}"> Asset Activity</a></li>@endif
                                @if($asset_expense_index_active)<li id="assets-expense-menu"><a href="{{ route('asset.expense') }}"> Asset Expense</a></li>@endif
                                @if($asset_disppose_active)<li id="assets-dispose-menu"><a href="{{ route('asset.dispose.list') }}"> Dispose Assets</a></li>@endif
                                @if($asset_transfer_active)<li id="assets-transfer-menu"><a href="{{ route('asset.transfer.list') }}"> Transfer Assets</a></li>@endif
                                @if($asset_sale_active)<li id="assets-sale-menu"><a href="{{ route('asset.sale.list') }}"> Asset Sales</a></li>@endif
                                @if($index_permission_report_active)<li id="assets-report-menu"><a href="{{route('asset.report.dashboard')}}">{{trans('file.Assets Report')}}</a></li>@endif
                            </ul>
                        </li>
                    @endif
                    {{--                    end fixed assets--}}
                    <?php
                    $index_permission = DB::table('permissions')->where('name', 'transfers-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($index_permission_active)
                        <li><a href="#transfer" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-export"></i><span>{{trans('file.Transfer')}}</span></a>
                            <ul id="transfer" class="collapse list-unstyled ">
                                <li id="transfer-list-menu"><a href="{{route('transfers.index')}}">{{trans('file.Transfer List')}}</a></li>
                                    <?php
                                    $add_permission = DB::table('permissions')->where('name', 'transfers-add')->first();
                                    $add_permission_active = DB::table('role_has_permissions')->where([
                                        ['permission_id', $add_permission->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                @if($add_permission_active)
                                    <li id="transfer-create-menu"><a href="{{route('transfers.create')}}">{{trans('file.Add Transfer')}}</a></li>
                                    <li id="transfer-import-menu"><a href="{{url('transfers/transfer_by_csv')}}">{{trans('file.Import Transfer By CSV')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif

                    <?php
                    $sale_return_index_permission = DB::table('permissions')->where('name', 'returns-index')->first();

                    $sale_return_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $sale_return_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $purchase_return_index_permission = DB::table('permissions')->where('name', 'purchase-return-index')->first();

                    $purchase_return_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $purchase_return_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($sale_return_index_permission_active || $purchase_return_index_permission_active)
                        <li><a href="#return" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-return"></i><span>{{trans('file.return')}}</span></a>
                            <ul id="return" class="collapse list-unstyled ">
                                @if($sale_return_index_permission_active)
                                    <li id="sale-return-menu"><a href="{{route('return-sale.index')}}">{{trans('file.Sale')}}</a></li>
                                @endif
                                @if($purchase_return_index_permission_active)
                                    <li id="purchase-return-menu"><a href="{{route('return-purchase.index')}}">{{trans('file.Purchase')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $department = DB::table('permissions')->where('name', 'department')->first();
                    $department_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $department->id],
                        ['role_id', $role->id]
                    ])->first();
                    $index_permission = DB::table('permissions')->where('name', 'account-index')->first();
                    $index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $money_transfer_permission = DB::table('permissions')->where('name', 'money-transfer')->first();
                    $money_transfer_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $money_transfer_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $balance_sheet_permission = DB::table('permissions')->where('name', 'balance-sheet')->first();
                    $balance_sheet_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $balance_sheet_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $account_statement_permission = DB::table('permissions')->where('name', 'account-statement')->first();
                    $account_statement_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $account_statement_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    $JE_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'JE-method'],
                            ['role_id', $role->id]])->first();

                    ?>
                    @if($index_permission_active || $balance_sheet_permission_active || $account_statement_permission_active || $money_transfer_permission_active)
                        <li class=""><a href="#account" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-briefcase"></i><span>{{trans('file.Accounting')}}</span></a>
                            <ul id="account" class="collapse list-unstyled ">
                                @if($index_permission_active)
                                    <li id="account-list-menu"><a href="{{route('accounts.index')}}">{{trans('file.Account List')}}</a></li>
                                    @if($department_active)
                                        <li id="dept-menu"><a href="{{route('departments.index')}}">{{trans('file.Department')}}</a></li>
                                    @endif
                                    @if($JE_active)
                                        <li id="JE-menu">
                                            <a href="{{url('report/JE')}}">{{trans('file.JE Report')}}</a>
                                        </li>
                                    @endif
                                    <li><a id="add-account" href="">{{trans('file.Add Account')}}</a></li>
                                @endif
                                @if($money_transfer_permission_active)
                                    <li id="money-transfer-menu"><a href="{{route('money-transfers.index')}}">{{trans('file.Money Transfer')}}</a></li>
                                @endif
                                @if($balance_sheet_permission_active)
                                    <li id="balance-sheet-menu"><a href="{{route('accounts.balancesheet')}}">{{trans('file.Balance Sheet')}}</a></li>
                                @endif
                                @if($account_statement_permission_active)
                                    <li id="account-statement-menu"><a id="account-statement" href="">{{trans('file.Account Statement')}}</a></li>
                                @endif
                            </ul>
                        </li>
                    @endif
                    <?php
                    $index_employee = DB::table('permissions')->where('name', 'employees-index')->first();
                    $index_employee_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $index_employee->id],
                        ['role_id', $role->id]
                    ])->first();
                    $attendance = DB::table('permissions')->where('name', 'attendance')->first();
                    $attendance_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $attendance->id],
                        ['role_id', $role->id]
                    ])->first();
                    $payroll = DB::table('permissions')->where('name', 'payroll')->first();
                    $payroll_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $payroll->id],
                        ['role_id', $role->id]
                    ])->first();
                    $hrm = DB::table('permissions')->where('name', 'hrm')->first();
                    $hrm_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $hrm->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($hrm_active)
                        @if(Auth::user()->role_id != 5)
                            <li class=""><a href="#hrm" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user-group"></i><span>HRM</span></a>
                                <ul id="hrm" class="collapse list-unstyled ">
                                    @if($department_active)
                                        <li id="dept-menu"><a href="{{route('departments.index')}}">{{trans('file.Department')}}</a></li>
                                    @endif
                                    @if($index_employee_active)
                                        <li id="employee-menu"><a href="{{route('employees.index')}}">{{trans('file.Employee')}}</a></li>
                                    @endif
                                    @if($attendance_active)
                                        <li id="attendance-menu"><a href="{{route('attendance.index')}}">{{trans('file.Attendance')}}</a></li>
                                    @endif
                                    @if($payroll_active)
                                        <li id="payroll-menu"><a href="{{route('payroll.index')}}">{{trans('file.Payroll')}}</a></li>
                                    @endif
                                    <li id="holiday-menu"><a href="{{route('holidays.index')}}">{{trans('file.Holiday')}}</a></li>
                                </ul>
                            </li>
                        @endif
                    @endif
                    <?php
                    $user_index_permission_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'users-index'],
                            ['role_id', $role->id] ])->first();

                    $customer_index_permission = DB::table('permissions')->where('name', 'customers-index')->first();

                    $customer_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $customer_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $biller_index_permission = DB::table('permissions')->where('name', 'billers-index')->first();

                    $biller_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $biller_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();

                    $supplier_index_permission = DB::table('permissions')->where('name', 'suppliers-index')->first();

                    $supplier_index_permission_active = DB::table('role_has_permissions')->where([
                        ['permission_id', $supplier_index_permission->id],
                        ['role_id', $role->id]
                    ])->first();
                    ?>
                    @if($user_index_permission_active || $customer_index_permission_active || $biller_index_permission_active || $supplier_index_permission_active)
                        <li><a href="#people" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user"></i><span>{{trans('file.People')}}</span></a>
                            <ul id="people" class="collapse list-unstyled ">

                                @if($user_index_permission_active)
                                    <li id="user-list-menu"><a href="{{route('user.index')}}">{{trans('file.User List')}}</a></li>
                                        <?php $user_add_permission_active = DB::table('permissions')
                                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                                        ->where([
                                            ['permissions.name', 'users-add'],
                                            ['role_id', $role->id] ])->first();
                                        ?>
                                    @if($user_add_permission_active)
                                        <li id="user-create-menu"><a href="{{route('user.create')}}">{{trans('file.Add User')}}</a></li>
                                    @endif
                                @endif

                                @if($customer_index_permission_active)
                                    <li id="customer-list-menu"><a href="{{route('customer.index')}}">{{trans('file.Customer List')}}</a></li>
                                        <?php
                                        $customer_add_permission = DB::table('permissions')->where('name', 'customers-add')->first();
                                        $customer_add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $customer_add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($customer_add_permission_active)
                                        <li id="customer-create-menu"><a href="{{route('customer.create')}}">{{trans('file.Add Customer')}}</a></li>
                                    @endif
                                @endif

                                @if($biller_index_permission_active)
                                    <li id="biller-list-menu"><a href="{{route('biller.index')}}">{{trans('file.Biller List')}}</a></li>
                                        <?php
                                        $biller_add_permission = DB::table('permissions')->where('name', 'billers-add')->first();
                                        $biller_add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $biller_add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($biller_add_permission_active)
                                        <li id="biller-create-menu"><a href="{{route('biller.create')}}">{{trans('file.Add Biller')}}</a></li>
                                    @endif
                                @endif

                                @if($supplier_index_permission_active)
                                    <li id="supplier-list-menu"><a href="{{route('supplier.index')}}">{{trans('file.Supplier List')}}</a></li>
                                        <?php
                                        $supplier_add_permission = DB::table('permissions')->where('name', 'suppliers-add')->first();
                                        $supplier_add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $supplier_add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($supplier_add_permission_active)
                                        <li id="supplier-create-menu"><a href="{{route('supplier.create')}}">{{trans('file.Add Supplier')}}</a></li>
                                    @endif
                                @endif
                            </ul>
                        </li>
                    @endif

                    <?php
                    $profit_loss_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'profit-loss'],
                            ['role_id', $role->id] ])->first();
                    $best_seller_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'best-seller'],
                            ['role_id', $role->id] ])->first();
                    $warehouse_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'warehouse-report'],
                            ['role_id', $role->id] ])->first();
                    $warehouse_stock_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'warehouse-stock-report'],
                            ['role_id', $role->id] ])->first();
                    $product_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'product-report'],
                            ['role_id', $role->id] ])->first();
                    $daily_sale_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'daily-sale'],
                            ['role_id', $role->id] ])->first();
                    $monthly_sale_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'monthly-sale'],
                            ['role_id', $role->id]])->first();
                    $average_sale_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'average-report'],
                            ['role_id', $role->id]])->first();
                    $daily_purchase_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'daily-purchase'],
                            ['role_id', $role->id] ])->first();
                    $monthly_purchase_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'monthly-purchase'],
                            ['role_id', $role->id] ])->first();
                    $purchase_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'purchase-report'],
                            ['role_id', $role->id] ])->first();
                    $sale_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'sale-report'],
                            ['role_id', $role->id] ])->first();
                    $payment_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'payment-report'],
                            ['role_id', $role->id] ])->first();
                    $product_qty_alert_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'product-qty-alert'],
                            ['role_id', $role->id] ])->first();
                    $user_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'user-report'],
                            ['role_id', $role->id] ])->first();

                    $customer_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'customer-report'],
                            ['role_id', $role->id] ])->first();
                    $supplier_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'supplier-report'],
                            ['role_id', $role->id] ])->first();
                    $due_report_active = DB::table('permissions')
                        ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                        ->where([
                            ['permissions.name', 'due-report'],
                            ['role_id', $role->id] ])->first();
                    ?>
                    @if($JE_active ||$average_sale_active || $profit_loss_active || $best_seller_active || $warehouse_report_active || $warehouse_stock_report_active || $product_report_active || $daily_sale_active || $monthly_sale_active || $daily_purchase_active || $monthly_purchase_active || $purchase_report_active || $sale_report_active || $payment_report_active || $product_qty_alert_active || $user_report_active || $customer_report_active || $supplier_report_active || $due_report_active)
                        <li><a href="#report" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document-remove"></i><span>{{trans('file.Reports')}}</span></a>
                            <ul id="report" class="collapse list-unstyled ">
                                @if($profit_loss_active)
                                    <li id="profit-loss-report-menu">
                                        {!! Form::open(['route' => 'report.profitLoss', 'method' => 'post', 'id' => 'profitLoss-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <a id="profitLoss-link" href="">{{trans('file.Summary Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
                                @if($best_seller_active)
                                    <li id="best-seller-report-menu">
                                        <a href="{{url('report/best_seller')}}">{{trans('file.Best Seller')}}</a>
                                    </li>
                                @endif
                                @if($product_report_active)
                                    <li id="product-report-menu">
                                        {!! Form::open(['route' => 'report.product', 'method' => 'get', 'id' => 'product-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <input type="hidden" name="warehouse_id" value="0" />
                                        <a id="report-link" href="">{{trans('file.Product Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
                                @if($product_report_active)
                                    <li id="category_active">
                                        <a href="{{route('report.category')}}">Category Report</a>
                                    </li>
                                @endif
                                @if($daily_sale_active)
                                    <li id="daily-sale-report-menu">
                                        <a href="{{url('report/daily_sale/'.date('Y').'/'.date('m'))}}">{{trans('file.Daily Sale')}}</a>
                                    </li>
                                @endif
                                @if($monthly_sale_active)
                                    <li id="monthly-sale-report-menu">
                                        <a href="{{url('report/monthly_sale/'.date('Y'))}}">{{trans('file.Monthly Sale')}}</a>
                                    </li>
                                @endif
                                @if($average_sale_active)
                                    <li id="average_sale_active-menu">
                                        <a href="{{url('report/average_sale')}}">{{trans('file.AMC Report')}}</a>
                                    </li>
                                @endif
                                @if($JE_active)
                                    <li id="JE-menu">
                                        <a href="{{url('report/JE')}}">{{trans('file.JE Report')}}</a>
                                    </li>
                                @endif
                                @if($daily_purchase_active)
                                    <li id="daily-purchase-report-menu">
                                        <a href="{{url('report/daily_purchase/'.date('Y').'/'.date('m'))}}">{{trans('file.Daily Purchase')}}</a>
                                    </li>
                                @endif
                                @if($monthly_purchase_active)
                                    <li id="monthly-purchase-report-menu">
                                        <a href="{{url('report/monthly_purchase/'.date('Y'))}}">{{trans('file.Monthly Purchase')}}</a>
                                    </li>
                                @endif
                                @if($sale_report_active)
                                    <li id="sale-report-menu">
                                        {!! Form::open(['route' => 'report.sale', 'method' => 'post', 'id' => 'sale-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <input type="hidden" name="warehouse_id" value="0" />
                                        <a id="sale-report-link" href="">{{trans('file.Sale Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
                                @if($payment_report_active)
                                    <li id="payment-report-menu">
                                        {!! Form::open(['route' => 'report.paymentByDate', 'method' => 'post', 'id' => 'payment-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <a id="payment-report-link" href="">{{trans('file.Payment Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
                                @if($purchase_report_active)
                                    <li id="purchase-report-menu">
                                        {!! Form::open(['route' => 'report.purchase', 'method' => 'post', 'id' => 'purchase-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <input type="hidden" name="warehouse_id" value="0" />
                                        <a id="purchase-report-link" href="">{{trans('file.Purchase Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
                                @if($warehouse_report_active)
                                    <li id="warehouse-report-menu">
                                        <a id="warehouse-report-link" href="">{{trans('file.Warehouse Report')}}</a>
                                    </li>
                                @endif
                                @if($warehouse_stock_report_active)
                                    <li id="warehouse-stock-report-menu">
                                        <a href="{{route('report.warehouseStock')}}">{{trans('file.Warehouse Stock Chart')}}</a>
                                    </li>
                                @endif
                                @if($product_qty_alert_active)
                                    <li id="qtyAlert-report-menu">
                                        <a href="{{route('report.qtyAlert')}}">{{trans('file.Product Quantity Alert')}}</a>
                                    </li>
                                @endif
                                @if($user_report_active)
                                    <li id="user-report-menu">
                                        <a id="user-report-link" href="">{{trans('file.User Report')}}</a>
                                    </li>
                                @endif
                                @if($customer_report_active)
                                    <li id="customer-report-menu">
                                        <a id="customer-report-link" href="">{{trans('file.Customer Report')}}</a>
                                    </li>
                                @endif
                                @if($supplier_report_active)
                                    <li id="supplier-report-menu">
                                        <a id="supplier-report-link" href="">{{trans('file.Supplier Report')}}</a>
                                    </li>
                                @endif
                                @if($due_report_active)
                                    <li id="due-report-menu">
                                        {!! Form::open(['route' => 'report.dueByDate', 'method' => 'post', 'id' => 'due-report-form']) !!}
                                        <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                        <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                        <a id="due-report-link" href="">{{trans('file.Due Report')}}</a>
                                        {!! Form::close() !!}
                                    </li>
                                @endif
{{--                                @if(in_array('due-customer-report', $all_permission))--}}
{{--                                    <li id="due-customer-report-menu">--}}
{{--                                        <a href="{{route('due-patient-report')}}">Creditor's Report</a>--}}
{{--                                    </li>--}}
{{--                                @endif--}}
                            </ul>
                        </li>
                    @endif

                    <li><a href="#setting" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-gear"></i><span>{{trans('file.settings')}}</span></a>
                        <ul id="setting" class="collapse list-unstyled ">
                            <?php
                            $send_notification_permission = DB::table('permissions')->where('name', 'send_notification')->first();
                            $send_notification_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $send_notification_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $warehouse_permission = DB::table('permissions')->where('name', 'warehouse')->first();
                            $warehouse_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $warehouse_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $customer_group_permission = DB::table('permissions')->where('name', 'customer_group')->first();
                            $customer_group_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $customer_group_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $brand_permission = DB::table('permissions')->where('name', 'brand')->first();
                            $brand_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $brand_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $unit_permission = DB::table('permissions')->where('name', 'unit')->first();
                            $unit_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $unit_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $currency_permission = DB::table('permissions')->where('name', 'currency')->first();
                            $currency_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $currency_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $tax_permission = DB::table('permissions')->where('name', 'tax')->first();
                            $tax_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $tax_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $general_setting_permission = DB::table('permissions')->where('name', 'general_setting')->first();
                            $general_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $general_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $backup_database_permission = DB::table('permissions')->where('name', 'backup_database')->first();
                            $backup_database_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $backup_database_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $mail_setting_permission = DB::table('permissions')->where('name', 'mail_setting')->first();
                            $mail_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $mail_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $sms_setting_permission = DB::table('permissions')->where('name', 'sms_setting')->first();
                            $sms_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $sms_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $create_sms_permission = DB::table('permissions')->where('name', 'create_sms')->first();
                            $create_sms_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $create_sms_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $pos_setting_permission = DB::table('permissions')->where('name', 'pos_setting')->first();
                            $pos_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $pos_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $hrm_setting_permission = DB::table('permissions')->where('name', 'hrm_setting')->first();
                            $hrm_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $hrm_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();

                            $reward_point_setting_permission = DB::table('permissions')->where('name', 'reward_point_setting')->first();
                            $reward_point_setting_permission_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $reward_point_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first();
                            ?>
                            @if($role->name == 'Admin')
                                <li id="role-menu"><a href="{{route('role.index')}}">{{trans('file.Role Permission')}}</a></li>
                            @endif
                            @if($send_notification_permission_active)
                                <li id="notification-menu">
                                    <a href="" id="send-notification">{{trans('file.Send Notification')}}</a>
                                </li>
                            @endif
                            @if($warehouse_permission_active)
                                <li id="warehouse-menu"><a href="{{route('warehouse.index')}}">{{trans('file.Warehouse')}}</a></li>
                            @endif
                            @if($biller_index_permission_active)
                                <li id="biller-list-menu"><a href="{{route('biller.index')}}">{{trans('file.Biller List')}}</a></li>
                            @endif
                            @if($customer_group_permission_active)
                                <li id="customer-group-menu"><a href="{{route('customer_group.index')}}">{{trans('file.Customer Group')}}</a></li>
                            @endif
                            @if($brand_permission_active)
                                <li id="brand-menu"><a href="{{route('brand.index')}}">{{trans('file.Brand')}}</a></li>
                            @endif
                            @if($unit_permission_active)
                                <li id="unit-menu"><a href="{{route('unit.index')}}">{{trans('file.Unit')}}</a></li>
                            @endif
                            @if($currency_permission_active)
                                <li id="currency-menu"><a href="{{route('currency.index')}}">{{trans('file.Currency')}}</a></li>
                            @endif
                            @if($tax_permission_active)
                                <li id="tax-menu"><a href="{{route('tax.index')}}">{{trans('file.Tax')}}</a></li>
                            @endif
                            <li id="user-menu"><a href="{{route('user.profile', ['id' => Auth::id()])}}">{{trans('file.User Profile')}}</a></li>
                            @if($create_sms_permission_active)
                                <li id="create-sms-menu"><a href="{{route('setting.createSms')}}">{{trans('file.Create SMS')}}</a></li>
                            @endif
                            @if($backup_database_permission_active)
                                <li><a href="{{route('setting.backup')}}">{{trans('file.Backup Database')}}</a></li>
                            @endif
                            @if($general_setting_permission_active)
                                <li id="general-setting-menu"><a href="{{route('setting.general')}}">{{trans('file.General Setting')}}</a></li>
                            @endif
                            @if($mail_setting_permission_active)
                                <li id="mail-setting-menu"><a href="{{route('setting.mail')}}">{{trans('file.Mail Setting')}}</a></li>
                            @endif
                            @if($reward_point_setting_permission_active)
                                <li id="reward-point-setting-menu"><a href="{{route('setting.rewardPoint')}}">{{trans('file.Reward Point Setting')}}</a></li>
                            @endif
                            @if($sms_setting_permission_active)
                                <li id="sms-setting-menu"><a href="{{route('setting.sms')}}">{{trans('file.SMS Setting')}}</a></li>
                            @endif
                            @if($pos_setting_permission_active)
                                <li id="pos-setting-menu"><a href="{{route('setting.pos')}}">POS {{trans('file.settings')}}</a></li>
                            @endif
                            @if($hrm_setting_permission_active)
                                <li id="hrm-setting-menu"><a href="{{route('setting.hrm')}}"> {{trans('file.HRM Setting')}}</a></li>
                            @endif
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    @endif
    <!-- End legacy sidebar -->
    <section class="forms pos-section">
        <div class="container-fluid">
            <div class="row">
                <audio id="mysoundclip1" preload="auto">
                    <source src="{{url('public/beep/beep-timber.mp3')}}"></source>
                </audio>
                <audio id="mysoundclip2" preload="auto">
                    <source src="{{url('public/beep/beep-07.mp3')}}"></source>
                </audio>
                <div class="col-md-6 pos-side">
                    <div class="card">
                        <div class="card-body" style="padding-bottom: 0">
                            {!! Form::open(['route' => 'sales.store', 'method' => 'post', 'files' => true, 'class' => 'payment-form']) !!}
                            @php
                                if($lims_pos_setting_data)
                                $keybord_active = $lims_pos_setting_data->keybord_active;
                            else
                                $keybord_active = 0;

                            $customer_active = DB::table('permissions')
                              ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                              ->where([
                                ['permissions.name', 'customers-add'],
                                ['role_id', \Auth::user()->role_id] ])->first();
                            @endphp
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <input type="text" id="reference-no" name="reference_no" class="form-control" placeholder="Type reference number" onkeyup='saveValue(this);'/>
                                            </div>
                                            @if($errors->has('reference_no'))
                                                <span>
                                           <strong>{{ $errors->first('reference_no') }}</strong>
                                        </span>
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <input type="hidden" name="warehouse_id_hidden" value="{{ optional($lims_pos_setting_data)->warehouse_id }}">
                                                <select required id="warehouse_id" name="warehouse_id" class="selectpicker form-control" data-live-search="true"   title="Select warehouse...">
                                                    @foreach($lims_warehouse_list as $warehouse)
                                                        <option value="{{$warehouse->id}}" @if(optional($lims_pos_setting_data)->warehouse_id == $warehouse->id) selected @endif>{{$warehouse->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <input type="hidden" name="biller_id_hidden" value="{{ optional($lims_pos_setting_data)->biller_id }}">
                                                <select required id="biller_id" name="biller_id" class="selectpicker form-control" data-live-search="true"   title="Select Biller...">
                                                    @foreach($lims_biller_list as $biller)
                                                        <option value="{{$biller->id}}" @if(optional($lims_pos_setting_data)->biller_id == $biller->id) selected @endif>{{$biller->name . ' (' . $biller->company_name . ')'}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                @if($lims_pos_setting_data)
                                                    <input type="hidden" name="customer_id_hidden" value="{{$lims_pos_setting_data->customer_id}}">
                                                @endif
                                                <div class="input-group pos">
                                                    @if($customer_active)
                                                        <select required name="customer_id" id="customer_id" class="selectpicker form-control" data-live-search="true" title="Select customer..." style="width: 100px">
                                                                <?php
                                                                $deposit = [];
                                                                $points = [];
                                                                ?>
                                                            @foreach($lims_customer_list as $customer)
                                                                @php
                                                                    $deposit[$customer->id] = $customer->deposit - $customer->expense;

                                                      $points[$customer->id] = $customer->points;
                                                                @endphp
                                                                <option value="{{$customer->id}}" data-phone="{{ $customer->phone_number }}" data-name="{{ $customer->name }}">{{$customer->name . ' (' . $customer->phone_number . ')'}}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#addCustomer"><i class="dripicons-plus"></i></button>
                                                    @else
                                                            <?php
                                                            $deposit = [];
                                                            $points = [];
                                                            ?>
                                                        <select required name="customer_id" id="customer_id" class="selectpicker form-control" data-live-search="true"   title="Select customer...">
                                                            @foreach($lims_customer_list as $customer)
                                                                @php
                                                                    $deposit[$customer->id] = $customer->deposit - $customer->expense;

                                                      $points[$customer->id] = $customer->points;
                                                                @endphp
                                                                <option value="{{$customer->id}}" data-phone="{{ $customer->phone_number }}" data-name="{{ $customer->name }}">{{$customer->name . ' (' . $customer->phone_number . ')'}}</option>
                                                            @endforeach
                                                        </select>
                                                    @endif
                                                </div>
                                                <div id="customer-balance-panel" class="mt-1" style="display:none;font-size:12px;color:#0b3f90;">
                                                    <span>Deposit balance: <strong id="customer-deposit-balance">0</strong></span>
                                                    <span class="mx-2">|</span>
                                                    <span>Amount owing: <strong id="customer-amount-owing">0</strong></span>
                                                </div>
                                            </div>
                                        </div>
                                        @if(in_array("star_product", $all_permission))
                                            <div class="col-md-2">
                                                <button class="btn btn-default" data-toggle="modal" data-target="#addProduct"> <i class="fa fa-star"></i> Star Sale</button>
                                            </div>
                                        @endif
                                        @if(in_array("zero_stock", $all_permission))
                                            @if(!in_array("search_all_products", $all_permission))
                                                <div class="col-md-3">
                                                    <a class="btn btn-default" href="{{ route('sale.search.all.products') }}"> <i class="fa fa-search"></i> Search All Product</a>
                                                </div>
                                            @else
                                                <div class="col-md-3">
                                                    <a class="btn btn-default" href="{{ route('sale.search.quick.products') }}"> <i class="fa fa-search"></i> Quick Search</a>
                                                </div>
                                            @endif
                                        @endif
                                        <div class="col-md-2">
                                            <button id="toggle-btn-product" href="#" class="menu-btn btn btn-default"><i class="fa fa-bars"> </i> <span id="expend">Expend</span> </button>
                                        </div>
                                        <div class="col-md-1">
                                            <button type="button" id="pos-menu-toggle" class="menu-btn btn btn-default" title="Toggle menu"><i class="fa fa-bars"></i></button>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="search-box form-group input-group">
                                                @if(in_array("search_on_click", $all_permission))
                                                    <input type="text" name="product_code_name" id="click_productcodeSearch" placeholder="Please type product code and select..." class="form-control" />
                                                    <button class="btn btn-secondary" id="search_btn" href="javascript.void(0)"><i class="fa fa-search"></i></button>
                                                @else
                                                    <input type="text" name="product_code_name" id="lims_productcodeSearch" placeholder="Scan/Search product by name/code" class="form-control"  />
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="table-responsive transaction-list">
                                            <table id="myTable" class="table table-hover table-striped order-list table-fixed">
                                                <thead>
                                                <tr>
                                                    <th class="col-sm-3">{{trans('file.product')}}</th>
                                                    <th class="col-sm-2">{{trans('file.Batch No')}}</th>
                                                    <th class="col-sm-2">{{trans('file.Price')}}</th>
                                                    <th class="col-sm-2">{{trans('file.Quantity')}}</th>
                                                    <th class="col-sm-3">{{trans('file.Subtotal')}}</th>
                                                </tr>
                                                </thead>
                                                <tbody id="tbody-id">
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="row" style="display: none;">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="total_qty" />
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="total_discount" value="0.00" />
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="total_tax" value="0.00"/>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="total_price" />
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="item" />
                                                <input type="hidden" name="order_tax" />
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <input type="hidden" name="grand_total" />
                                                <input type="hidden" name="used_points" />
                                                <input type="hidden" name="coupon_discount" />
                                                <input type="hidden" name="sale_status" value="1" />
                                                <input type="hidden" name="coupon_active">
                                                <input type="hidden" name="coupon_id">
                                                <input type="hidden" name="coupon_discount" />

                                                            <input type="hidden" name="pos" value="1" />
                                                            <input type="hidden" name="draft" value="0" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12 totals" hidden style="display:none !important;border-top: 2px solid #e4e6fc; padding-top: 10px;">
                                                    <div class="row">
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Items')}}</span><span id="item">0</span>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Total')}}</span><span id="subtotal">0</span>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Discount')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#order-discount-modal"> <i class="dripicons-document-edit"></i></button></span><span id="discount">0</span>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Coupon')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#coupon-modal"><i class="dripicons-document-edit"></i></button></span><span id="coupon-text">0</span>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Tax')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#order-tax"><i class="dripicons-document-edit"></i></button></span><span id="tax">0</span>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <span class="totals-title">{{trans('file.Shipping')}} <button type="button" class="btn btn-link btn-sm" data-toggle="modal" data-target="#shipping-cost-modal"><i class="dripicons-document-edit"></i></button></span><span id="shipping-cost">0</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="payment-amount">
                                        <h2>{{trans('file.grand total')}} <span id="grand-total">0</span></h2>
                                    </div>
                                    <div class="payment-options">
                                        {{--                        <div class="column-5">--}}
                                        {{--                            <button style="background: #0984e3" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="credit-card-btn"><i class="fa fa-credit-card"></i> Card</button>--}}
                                        {{--                        </div>--}}
                                        <div class="column-5">
                                            <button style="background-color: #213170" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="pay-later-btn"><i class="fa fa-paper-plane"></i> Send to payment</button>
                                        </div>
                                            <div class="column-5">
                                                <button style="background-color: #00cec9" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="cash-btn"><i class="fa fa-money"></i> Cash</button>
                                            </div>
                                            <div class="column-5">
                                                <button style="background-color: #da7828" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="momo-btn"><i class="fa fa-money"></i> MOMO/OM</button>
                                            </div>
                                            {{--                            <div class="column-5">--}}
                                            {{--                                <button style="background-color: #5f27cd" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="gift-card-btn"><i class="fa fa-credit-card-alt"></i> GiftCard</button>--}}
                                            {{--                            </div>--}}
                                            <div class="column-5">
                                                <button style="background-color: #b33771" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="deposit-btn"><i class="fa fa-university"></i> Deposit</button>
                                            </div>
                                            {{--                            @if($lims_reward_point_setting_data->is_active)--}}
                                            {{--                                <div class="column-5">--}}
                                            {{--                                    <button style="background-color: #319398" type="button" class="btn btn-custom payment-btn" data-toggle="modal" data-target="#add-payment" id="point-btn"><i class="dripicons-rocket"></i> Points</button>--}}
                                            {{--                                </div>--}}
                                            {{--                            @endif--}}
                                            <div class="column-5">
                                                <button style="background-color: #d63031;" type="button" class="btn btn-custom" id="cancel-btn" onclick="return confirmCancel()"><i class="fa fa-close"></i> Cancel</button>
                                            </div>
                                            <div class="column-5">
                                                <button style="background-color: #ffc107;" type="button" class="btn btn-custom" data-toggle="modal" data-target="#recentTransaction"><i class="dripicons-clock"></i> Recent transaction</button>
                                            </div>
                                    </div>
                                </div>
                            </div>
                            <!-- payment modal -->
                            <div id="add-payment" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left pay-sheet-modal">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">Add payment</h5>
                                            <strong class="pay-sheet-who" id="pos-sheet-who"></strong>
                                            <div class="pay-sheet-ref" id="pos-sheet-ref"></div>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="pay-sheet-due">
                                                <span>Still due</span>
                                                <strong id="pos-sheet-due">0</strong>
                                            </div>
                                            <label class="pay-sheet-label" for="momo_phone">Phone number</label>
                                            <input type="tel" name="momo_phone" id="momo_phone" class="form-control momo-payer" autocomplete="off" placeholder="6xxxxxxxx">
                                            <p id="momo_holder" class="pay-sheet-holder"></p>
                                            <div class="pay-sheet-grid">
                                                <button type="button" class="pay-choice" data-paid-by="9"><strong>Send to payment</strong><small>Leave the bill due</small></button>
                                                <button type="button" class="pay-choice" data-paid-by="1"><strong>Cash</strong><small>Submit</small></button>
                                                <button type="button" class="pay-choice" data-paid-by="8"><strong>MoMo / OM</strong><small>Wait for the phone</small></button>
                                                <button type="button" class="pay-choice" data-paid-by="6"><strong>Deposit</strong><small>Pay from their balance</small></button>
                                                <button type="button" class="pay-choice" data-fill="full"><strong>Full amount</strong><small>Pay everything due</small></button>
                                                <button type="button" class="pay-choice" data-fill="part"><strong>Partial</strong><small>Pay part now</small></button>
                                                <button type="button" class="pay-choice is-wide" data-fill="split"><strong>Split</strong><small>Several numbers pay this bill</small></button>
                                            </div>
                                            <div class="pay-split" id="pos-split" hidden>
                                                <table>
                                                    <thead><tr><th>Number</th><th>Amount (XAF)</th><th></th></tr></thead>
                                                    <tbody id="pos-split-body"></tbody>
                                                </table>
                                                <button type="button" class="pay-plus" id="pos-split-add" title="Add a number">+</button>
                                            </div>
                                            <div id="pos-single-amount">
                                                <label class="pay-sheet-label" for="pos-paid-amount">Amount (XAF)</label>
                                                <input type="text" id="pos-paid-amount" name="paid_amount" class="form-control numkey" step="any">
                                            </div>
                                            <p class="pay-sheet-left" id="pos-sheet-left">Left after this payment: 0 XAF</p>
                                            <label class="pay-sheet-label" for="pos-payment-note">Note</label>
                                            <textarea id="pos-payment-note" name="payment_note" class="form-control" rows="2" placeholder="Add a note for this payment"></textarea>
                                            <input type="hidden" name="pay_mode" id="pos-pay-mode" value="">
                                            <div class="pay-legacy"><div class="row">
                                                <div class="col-md-10">
                                                    <div class="row">
                                                        <div class="col-md-6 mt-1">
                                                            <label>{{trans('file.Total Amount')}} *</label>
                                                            <input type="text" name="paying_amount" class="form-control numkey" required step="any">
                                                        </div>
                                                        <div class="col-md-6 mt-1">
                                                            <label>{{trans('file.Paying Amount')}} *</label>
                                                        </div>
                                                        <div class="col-md-6 mt-1">
                                                            <label>{{trans('file.Change')}} : </label>
                                                            <p id="change" class="ml-2">0</p>
                                                        </div>
                                                        <div class="col-md-6 mt-1">
                                                            <input type="hidden" name="paid_by_id">
                                                            <input type="hidden" name="checkout_key" value="">
                                                            <label>{{trans('file.Paid By')}}</label>
                                                            <select name="paid_by_id_select" class="form-control selectpicker">
                                                                <option value="1">Cash</option>
                                                                <option value="8">MOMO/OM</option>
                                                                <option value="9">Send to payment</option>
                                                                <option value="6">Deposit</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mt-1 debit">
                                                            <input type="hidden" name="debit" value="">
                                                            <label>{{trans('file.Debit')}}</label>
                                                            <select name="debit_select" class="form-control selectpicker" data-live-search="true">
                                                                <option value="">{{trans('file.Choose Account')}}</option>
                                                                @foreach($lims_account_list as $item)
                                                                    <option value="{{$item->id}}" {{$item->id == $lims_account_default_debit->id ? 'selected' : '' }}>{{@$item->name}} / {{@$item->account_no}} - {{@$item->departments->code }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6 mt-1 credit">
                                                            <input type="hidden" name="credit" value="">
                                                            <label>{{trans('file.Credit')}}</label>
                                                            <select name="credit_select"  class="form-control selectpicker" data-live-search="true">
                                                                <option value="">{{trans('file.Choose Account')}}</option>
                                                                @foreach($lims_account_list as $item)
                                                                    <option value="{{$item->id}}" {{$item->id == $lims_account_default->id ? 'selected' : '' }}>{{$item->name}} / {{@$item->account_no}} - {{@$item->departments->code }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="form-group col-md-12 mt-3">
                                                            <div class="card-element form-control">
                                                            </div>
                                                            <div class="card-errors" role="alert"></div>
                                                        </div>
                                                        <div class="form-group col-md-12 gift-card">
                                                            <label> {{trans('file.Gift Card')}} *</label>
                                                            <input type="hidden" name="gift_card_id">
                                                            <select id="gift_card_id_select" name="gift_card_id_select" class="selectpicker form-control" data-live-search="true"   title="Select Gift Card..."></select>
                                                        </div>
                                                        <div class="form-group col-md-12 cheque">
                                                            <label>{{trans('file.Cheque Number')}} *</label>
                                                            <input type="text" name="cheque_no" class="form-control">
                                                        </div>
                                                        <div class="form-group col-md-12">
                                                            <label>{{trans('file.Description')}}</label>
                                                            <textarea id="payment_note" rows="2" class="form-control"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-6 form-group">
                                                            <label>{{trans('file.Sale Note')}}</label>
                                                            <textarea rows="3" class="form-control" name="sale_note"></textarea>
                                                        </div>
                                                        <div class="col-md-6 form-group">
                                                            <label>{{trans('file.Staff Note')}}</label>
                                                            <textarea rows="3" class="form-control" name="staff_note"></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-2 qc" data-initial="1">
                                                    <h4><strong>{{trans('file.Quick Cash')}}</strong></h4>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="100" type="button">100</button>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="500" type="button">500</button>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="1000" type="button">1,000</button>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="2000" type="button">2,000</button>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="5000" type="button">5,000</button>
                                                    <button class="btn btn-block btn-primary qc-btn sound-btn" data-amount="10000" type="button">10,000</button>
                                                    <button class="btn btn-block btn-danger qc-btn sound-btn" data-amount="0" type="button">{{trans('file.Clear')}}</button>
                                                </div>
                                            </div></div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" id="submit-btn" class="pay-sheet-submit">{{trans('file.submit')}}</button>
                                            <p class="pay-sheet-hint" id="pos-sheet-hint">This records the cash payment.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- order_discount modal -->
                            <div id="order-discount-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{trans('file.Order Discount')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <input type="text" name="order_discount" class="form-control numkey" id="order-discount" onkeyup='saveValue(this);'>
                                            </div>
                                            <button type="button" name="order_discount_btn" class="btn btn-primary" data-dismiss="modal">{{trans('file.submit')}}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- coupon modal -->
                            <div id="coupon-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{trans('file.Coupon Code')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <input type="text" id="coupon-code" class="form-control" placeholder="Type Coupon Code...">
                                            </div>
                                            <button type="button" class="btn btn-primary coupon-check" data-dismiss="modal">{{trans('file.submit')}}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- order_tax modal -->
                            <div id="order-tax" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{trans('file.Order Tax')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <input type="hidden" name="order_tax_rate" id="order-tax-rate-value">
                                                <p class="text-muted small">Select one or more taxes from General Settings.</p>
                                                @foreach($lims_tax_list as $tax)
                                                    <div class="checkbox mb-2">
                                                        <input type="checkbox" class="order-tax-checkbox" value="{{$tax->rate}}" id="order-tax-{{$tax->id}}" data-name="{{$tax->name}}">
                                                        <label for="order-tax-{{$tax->id}}">{{$tax->name}} ({{$tax->rate}}%)</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <button type="button" name="order_tax_btn" class="btn btn-primary" data-dismiss="modal">{{trans('file.submit')}}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- shipping_cost modal -->
                            <div id="shipping-cost-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">{{trans('file.Shipping Cost')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <input type="text" name="shipping_cost" class="form-control numkey" id="shipping-cost-val" step="any" onkeyup='saveValue(this);'>
                                            </div>
                                            <button type="button" name="shipping_cost_btn" class="btn btn-primary" data-dismiss="modal">{{trans('file.submit')}}</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {!! Form::close() !!}
                                <!-- product list -->
                                <div class="col-md-6 products-side">
                                    <!-- navbar-->
                                    <header class="header">
                                        <nav class="navbar">
                                            <div class="container-fluid">
                                                <div class="navbar-holder d-flex align-items-center justify-content-between">
                                                    <a></a>
                                                    <div class="navbar-header">

                                                        <ul class="nav-menu list-unstyled d-flex flex-md-row align-items-md-center">
                                                            <li class="nav-item"><a id="btnFullscreen" data-toggle="tooltip" title="Full Screen"><i class="dripicons-expand"></i></a></li>
                                                                <?php
                                                                $general_setting_permission = DB::table('permissions')->where('name', 'general_setting')->first();
                                                                $general_setting_permission_active = DB::table('role_has_permissions')->where([
                                                                    ['permission_id', $general_setting_permission->id],
                                                                    ['role_id', Auth::user()->role_id]
                                                                ])->first();

                                                                $pos_setting_permission = DB::table('permissions')->where('name', 'pos_setting')->first();

                                                                $pos_setting_permission_active = DB::table('role_has_permissions')->where([
                                                                    ['permission_id', $pos_setting_permission->id],
                                                                    ['role_id', Auth::user()->role_id]
                                                                ])->first();
                                                                ?>
                                                            @if($pos_setting_permission_active)
                                                                <li class="nav-item"><a class="dropdown-item" data-toggle="tooltip" href="{{route('setting.pos')}}" title="{{trans('file.POS Setting')}}"><i class="dripicons-gear"></i></a> </li>
                                                            @endif
                                                            <li class="nav-item">
                                                                <a href="{{route('sales.printLastReciept')}}" data-toggle="tooltip" title="{{trans('file.Print Last Reciept')}}"><i class="dripicons-print"></i></a>
                                                            </li>
                                                            <li class="nav-item">
                                                                <a href="" id="register-details-btn" data-toggle="tooltip" title="{{trans('file.Cash Register Details')}}"><i class="dripicons-briefcase"></i></a>
                                                            </li>
                                                                <?php
                                                                $today_sale_permission = DB::table('permissions')->where('name', 'today_sale')->first();
                                                                $today_sale_permission_active = DB::table('role_has_permissions')->where([
                                                                    ['permission_id', $today_sale_permission->id],
                                                                    ['role_id', Auth::user()->role_id]
                                                                ])->first();

                                                                $today_profit_permission = DB::table('permissions')->where('name', 'today_profit')->first();
                                                                $today_profit_permission_active = DB::table('role_has_permissions')->where([
                                                                    ['permission_id', $today_profit_permission->id],
                                                                    ['role_id', Auth::user()->role_id]
                                                                ])->first();
                                                                ?>

                                                            @if($today_sale_permission_active)
                                                                <li class="nav-item">
                                                                    <a href="" id="today-sale-btn" data-toggle="tooltip" title="{{trans('file.Today Sale')}}"><i class="dripicons-shopping-bag"></i></a>
                                                                </li>
                                                            @endif
                                                            @if($today_profit_permission_active)
                                                                <li class="nav-item">
                                                                    <a href="" id="today-profit-btn" data-toggle="tooltip" title="{{trans('file.Today Profit')}}"><i class="dripicons-graph-line"></i></a>
                                                                </li>
                                                            @endif
                                                            @if(($alert_product + count(\Auth::user()->unreadNotifications)) > 0)
                                                                <li class="nav-item" id="notification-icon">
                                                                    <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{$alert_product + count(\Auth::user()->unreadNotifications)}}</span>
                                                                        <span class="caret"></span>
                                                                        <span class="sr-only">Toggle Dropdown</span>
                                                                    </a>
                                                                    <ul class="right-sidebar" user="menu">
                                                                        <li class="notifications">
                                                                            <a href="{{route('report.qtyAlert')}}" class="btn btn-link">{{$alert_product}} product exceeds alert quantity</a>
                                                                        </li>
                                                                        @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                                                            <li class="notifications">
                                                                                <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                </li>
                                                            @endif
                                                            <li class="nav-item">
                                                                <a class="dropdown-item" data-toggle="tooltip" title="{{trans('file.Help')}}" href="{{ url('read_me') }}" target="_blank"><i class="dripicons-information"></i></a>
                                                            </li>&nbsp;
                                                            <li class="nav-item">
                                                                <a rel="nofollow" data-target="#" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" class="nav-link dropdown-item"><i class="dripicons-user"></i> <span>{{ucfirst(Auth::user()->name)}}</span> <i class="fa fa-angle-down"></i>
                                                                </a>
                                                                <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu">
                                                                    <li>
                                                                        <a href="{{route('user.profile', ['id' => Auth::id()])}}"><i class="dripicons-user"></i> {{trans('file.profile')}}</a>
                                                                    </li>
                                                                    @if($general_setting_permission_active)
                                                                        <li>
                                                                            <a href="{{route('setting.general')}}"><i class="dripicons-gear"></i> {{trans('file.settings')}}</a>
                                                                        </li>
                                                                    @endif
                                                                    <li>
                                                                        <a href="{{url('my-transactions/'.date('Y').'/'.date('m'))}}"><i class="dripicons-swap"></i> {{trans('file.My Transaction')}}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="{{url('holidays/my-holiday/'.date('Y').'/'.date('m'))}}"><i class="dripicons-vibrate"></i> {{trans('file.My Holiday')}}</a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="{{ route('logout') }}"
                                                                           onclick="event.preventDefault();
                                                         document.getElementById('logout-form').submit();"><i class="dripicons-power"></i>
                                                                            {{trans('file.logout')}}
                                                                        </a>
                                                                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                                                            @csrf
                                                                        </form>
                                                                    </li>
                                                                </ul>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                        </nav>
                                    </header>
                                    <div class="filter-window">
                                        <div class="category mt-3">
                                            <div class="row ml-2 mr-2 px-2">
                                                <div class="col-7">Choose category</div>
                                                <div class="col-5 text-right">
                                <span class="btn btn-default btn-sm">
                                    <i class="dripicons-cross"></i>
                                </span>
                                                </div>
                                            </div>
                                            <div class="row ml-2 mt-3">
                                                @foreach($lims_category_list as $category)
                                                    <div class="col-md-3 category-img text-center" data-category="{{$category->id}}">
                                                        @if($category->image)
                                                            <img  src="{{ asset('public/images/category/'.$category->image) }}" />
                                                        @else
                                                            <img  src="{{ asset('public/images/product/zummXD2dvAtI.png') }}" />
                                                        @endif
                                                        <p class="text-center">{{$category->name}}</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="brand mt-3">
                                            <div class="row ml-2 mr-2 px-2">
                                                <div class="col-7">Choose brand</div>
                                                <div class="col-5 text-right">
                                <span class="btn btn-default btn-sm">
                                    <i class="dripicons-cross"></i>
                                </span>
                                </div>
                            </div>
                            <div class="row ml-2 mt-3">
                                @foreach($lims_brand_list as $brand)
                                    @if($brand->image)
                                        <div class="col-md-3 brand-img text-center" data-brand="{{$brand->id}}">
                                            <img  src="{{asset('public/images/brand/'.$brand->image)}}" />
                                            <p class="text-center">{{$brand->title}}</p>
                                        </div>
                                    @else
                                        <div class="col-md-3 brand-img" data-brand="{{$brand->id}}">
                                            <img  src="{{asset('public/images/product/zummXD2dvAtI.png')}}" />
                                            <p class="text-center">{{$brand->title}}</p>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <button class="btn btn-block btn-primary" id="category-filter">{{trans('file.category')}}</button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-block btn-info" id="brand-filter">{{trans('file.Brand')}}</button>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-block btn-danger" id="featured-filter">{{trans('file.Featured')}}</button>
                        </div>
                        <div class="col-md-12 mt-1 table-container">
                            <table id="product-table" class="table no-shadow product-list">
                                <thead class="d-none">
                                <tr>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                @for ($i=0; $i < ceil($product_number/5); $i++)
                                    <tr>
                                        <td class="product-img sound-btn" title="{{$lims_product_list[0+$i*5]->name}}" data-product ="{{$lims_product_list[0+$i*5]->code . ' (' . $lims_product_list[0+$i*5]->name . ')'}}"><img  src="{{ $lims_product_list[0+$i*5]->base_image ? asset('public/images/product/'.$lims_product_list[0+$i*5]->base_image) : asset('public/images/product/zummXD2dvAtI.png') }}" width="100%" onerror="this.onerror=null;this.src='{{ asset('public/images/product/zummXD2dvAtI.png') }}';" />
                                            <p>{{$lims_product_list[0+$i*5]->name}}</p>
                                            <span>{{$lims_product_list[0+$i*5]->code}}</span>
                                        </td>
                                        @if(!empty($lims_product_list[1+$i*5]))
                                            <td class="product-img sound-btn" title="{{$lims_product_list[1+$i*5]->name}}" data-product ="{{$lims_product_list[1+$i*5]->code . ' (' . $lims_product_list[1+$i*5]->name . ')'}}"><img  src="{{ $lims_product_list[1+$i*5]->base_image ? asset('public/images/product/'.$lims_product_list[1+$i*5]->base_image) : asset('public/images/product/zummXD2dvAtI.png') }}" width="100%" onerror="this.onerror=null;this.src='{{ asset('public/images/product/zummXD2dvAtI.png') }}';" />
                                                <p>{{$lims_product_list[1+$i*5]->name}}</p>
                                                <span>{{$lims_product_list[1+$i*5]->code}}</span>
                                            </td>
                                        @else
                                            <td style="border:none;"></td>
                                        @endif
                                        @if(!empty($lims_product_list[2+$i*5]))
                                            <td class="product-img sound-btn" title="{{$lims_product_list[2+$i*5]->name}}" data-product ="{{$lims_product_list[2+$i*5]->code . ' (' . $lims_product_list[2+$i*5]->name . ')'}}"><img  src="{{ $lims_product_list[2+$i*5]->base_image ? asset('public/images/product/'.$lims_product_list[2+$i*5]->base_image) : asset('public/images/product/zummXD2dvAtI.png') }}" width="100%" onerror="this.onerror=null;this.src='{{ asset('public/images/product/zummXD2dvAtI.png') }}';" />
                                                <p>{{$lims_product_list[2+$i*5]->name}}</p>
                                                <span>{{$lims_product_list[2+$i*5]->code}}</span>
                                            </td>
                                        @else
                                            <td style="border:none;"></td>
                                        @endif
                                        @if(!empty($lims_product_list[3+$i*5]))
                                            <td class="product-img sound-btn" title="{{$lims_product_list[3+$i*5]->name}}" data-product ="{{$lims_product_list[3+$i*5]->code . ' (' . $lims_product_list[3+$i*5]->name . ')'}}"><img  src="{{ $lims_product_list[3+$i*5]->base_image ? asset('public/images/product/'.$lims_product_list[3+$i*5]->base_image) : asset('public/images/product/zummXD2dvAtI.png') }}" width="100%" onerror="this.onerror=null;this.src='{{ asset('public/images/product/zummXD2dvAtI.png') }}';" />
                                                <p>{{$lims_product_list[3+$i*5]->name}}</p>
                                                <span>{{$lims_product_list[3+$i*5]->code}}</span>
                                            </td>
                                        @else
                                            <td style="border:none;"></td>
                                        @endif
                                        @if(!empty($lims_product_list[4+$i*5]))
                                            <td class="product-img sound-btn" title="{{$lims_product_list[4+$i*5]->name}}" data-product ="{{$lims_product_list[4+$i*5]->code . ' (' . $lims_product_list[4+$i*5]->name . ')'}}"><img  src="{{ $lims_product_list[4+$i*5]->base_image ? asset('public/images/product/'.$lims_product_list[4+$i*5]->base_image) : asset('public/images/product/zummXD2dvAtI.png') }}" width="100%" onerror="this.onerror=null;this.src='{{ asset('public/images/product/zummXD2dvAtI.png') }}';" />
                                                <p>{{$lims_product_list[4+$i*5]->name}}</p>
                                                <span>{{$lims_product_list[4+$i*5]->code}}</span>
                                            </td>
                                        @else
                                            <td style="border:none;"></td>
                                        @endif
                                    </tr>
                                @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <!-- product edit modal -->
                <div id="editModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 id="modal_header" class="modal-title"></h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <form>
                                    <div class="form-group">
                                        <label>{{trans('file.Quantity')}}</label>
                                        <input type="text" name="edit_qty" class="form-control numkey">
                                    </div>
                                    <div class="form-group">
                                        <label>{{trans('file.Unit Discount')}}</label>
                                        <input type="text" name="edit_discount" class="form-control numkey">
                                    </div>
                                    <div class="form-group">
                                        <label>{{trans('file.Unit Price')}}</label>
                                        <input type="text" name="edit_unit_price" class="form-control numkey" step="any">
                                    </div>
                                    <?php
                                    $tax_name_all[] = 'No Tax';
                                    $tax_rate_all[] = 0;
                                    foreach($lims_tax_list as $tax) {
                                        $tax_name_all[] = $tax->name;
                                        $tax_rate_all[] = $tax->rate;
                                    }
                                    ?>
                                    <div class="form-group">
                                        <label>{{trans('file.Tax Rate')}}</label>
                                        <select name="edit_tax_rate" class="form-control selectpicker">
                                            @foreach($tax_name_all as $key => $name)
                                                <option value="{{$key}}">{{$name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div id="edit_unit" class="form-group">
                                        <label>{{trans('file.Product Unit')}}</label>
                                        <select name="edit_unit" class="form-control selectpicker">
                                        </select>
                                    </div>
                                    <hr>
                                    <div class="col-md-12 mt-2"  id="product-warehouse-table">
                                        <h5>Warehouse Quantity</h5>
                                        <table class="table table-bordered table-hover product-warehouse-list">
                                            <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Batch No</th>
                                                <th>Expired Date</th>
                                                <th>Quantity</th>
                                            </tr>
                                            </thead>
                                            <tbody id="product-warehouse-section">
                                            </tbody>
                                        </table>
                                    </div>
                                    <button type="button" name="update_btn" class="btn btn-primary">{{trans('file.update')}}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- add customer modal -->
                <div id="addCustomer" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                    <div role="document" class="modal-dialog">
                        <div class="modal-content">
                            {!! Form::open(['route' => 'customer.store', 'method' => 'post', 'files' => true]) !!}
                            <div class="modal-header">
                                <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Customer')}}</h5>
                                <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                            </div>
                            <div class="modal-body">
                                <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                                <div class="form-group">
                                    <label>{{trans('file.Phone Number')}} *</label>
                                    <input type="text" name="phone_number" required class="form-control js-phone-holder" value="237" autofocus>
                                </div>
                                <div class="form-group">
                                    <label>{{trans('file.name')}} *</strong> </label>
                                    <input type="text" name="customer_name" required class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{trans('file.Customer Group')}} *</strong> </label>
                                    <select required class="form-control selectpicker" name="customer_group_id">
                                        @foreach($lims_customer_group_all as $customer_group)
                                            <option value="{{$customer_group->id}}">{{$customer_group->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>{{trans('file.Email')}}</label>
                                    <input type="text" name="email" placeholder="example@example.com" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{trans('file.Address')}}</label>
                                    <input type="text" name="address" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>{{trans('file.City')}}</label>
                                    <input type="text" name="city" class="form-control">
                                </div>
                                <div class="form-group">
                                    <input type="hidden" name="pos" value="1">
                                    <input type="submit" value="{{trans('file.submit')}}" class="btn btn-primary">
                                </div>
                            </div>
                            {{ Form::close() }}
                        </div>
                    </div>
                </div>

                            <!-- add product modal -->
                            <div id="addProduct" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.add_product')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                                            <div class="form-group">
                                                <label>{{trans('file.name')}} <strong>*</strong> </label>
                                                <input type="text" name="product_name" required class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>{{trans('file.price')}} <strong>*</strong> </label>
                                                <input type="number" name="product_price" required class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>{{trans('file.category')}} <strong>*</strong> </label>
                                                <select required  id="product-category"  class="form-control selectpicker" name="category">
                                                    @foreach($lims_category_list as $list)
                                                        <option value="{{$list->id}}" {{ $general_setting->category == $list->id ? 'selected' : ''}}>{{$list->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>{{trans('file.unit')}} <strong>*</strong> </label>
                                                <select required id="product-unit" class="form-control selectpicker" name="unit">
                                                    @foreach($lims_unit_list as $list)
                                                        <option value="{{$list->id}}" {{ $general_setting->unit == $list->id ? 'selected' : ''}}>{{$list->unit_name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>{{trans('file.profit percentage')}} *</label>
                                                <input type="text" name="profit" required class="form-control" value="{{ $general_setting->profit_percentage }}">
                                            </div>
                                            <div class="form-group">
                                                <button id="star-product" class="btn btn-primary">{{trans('file.submit')}}</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- recent transaction modal -->
                            <div id="recentTransaction" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Recent Transaction')}} <div class="badge badge-primary">{{trans('file.latest')}} 10</div></h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <ul class="nav nav-tabs" role="tablist">
                                                <li class="nav-item">
                                                    <a class="nav-link active" href="#sale-latest" role="tab" data-toggle="tab">{{trans('file.Sale')}}</a>
                                                </li>
                                                <li class="nav-item">
                                                    <a class="nav-link" href="#draft-latest" role="tab" data-toggle="tab">{{trans('file.Draft')}}</a>
                                                </li>
                                            </ul>
                                            <div class="tab-content">
                                                <div role="tabpanel" class="tab-pane show active" id="sale-latest">
                                                    <div class="table-responsive">
                                                        <table class="table">
                                                            <thead>
                                                            <tr>
                                                                <th>{{trans('file.date')}}</th>
                                                                <th>{{trans('file.reference')}}</th>
                                                                <th>{{trans('file.customer')}}</th>
                                                                <th>{{trans('file.grand total')}}</th>
                                                                <th>{{trans('file.action')}}</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @foreach($recent_sale as $sale)
                                                                    <?php $customer = DB::table('customers')->find($sale->customer_id); ?>
                                                                <tr>
                                                                    <td>{{date('d-m-Y', strtotime($sale->created_at))}}</td>
                                                                    <td>{{$sale->reference_no}}</td>
                                                                    <td>{{$customer->name}}</td>
                                                                    <td>{{$sale->grand_total}}</td>
                                                                    <td>
                                                                        <div class="btn-group">
                                                                            @if(in_array("sales-edit", $all_permission))
                                                                                <a href="{{ route('sales.edit', $sale->id) }}" class="btn btn-success btn-sm" title="Edit"><i class="dripicons-document-edit"></i></a>&nbsp;
                                                                            @endif
                                                                            @if(in_array("sales-delete", $all_permission))
                                                                                {{ Form::open(['route' => ['sales.destroy', $sale->id], 'method' => 'DELETE'] ) }}
                                                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirmDelete()" title="Delete"><i class="dripicons-trash"></i></button>
                                                                                {{ Form::close() }}
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div role="tabpanel" class="tab-pane fade" id="draft-latest">
                                                    <div class="table-responsive">
                                                        <table class="table">
                                                            <thead>
                                                            <tr>
                                                                <th>{{trans('file.date')}}</th>
                                                                <th>{{trans('file.reference')}}</th>
                                                                <th>{{trans('file.customer')}}</th>
                                                                <th>{{trans('file.grand total')}}</th>
                                                                <th>{{trans('file.action')}}</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody>
                                                            @foreach($recent_draft as $draft)
                                                                    <?php $customer = DB::table('customers')->find($draft->customer_id); ?>
                                                                <tr>
                                                                    <td>{{date('d-m-Y', strtotime($draft->created_at))}}</td>
                                                                    <td>{{$draft->reference_no}}</td>
                                                                    <td>{{$customer->name}}</td>
                                                                    <td>{{$draft->grand_total}}</td>
                                                                    <td>
                                                                        <div class="btn-group">
                                                                            @if(in_array("sales-edit", $all_permission))
                                                                                <a href="{{url('sales/'.$draft->id.'/create') }}" class="btn btn-success btn-sm" title="Edit"><i class="dripicons-document-edit"></i></a>&nbsp;
                                                                            @endif
                                                                            @if(in_array("sales-delete", $all_permission))
                                                                                {{ Form::open(['route' => ['sales.destroy', $draft->id], 'method' => 'DELETE'] ) }}
                                                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirmDelete()" title="Delete"><i class="dripicons-trash"></i></button>
                                                                                {{ Form::close() }}
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- add cash register modal -->
                            <div id="cash-register-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        {!! Form::open(['route' => 'cashRegister.store', 'method' => 'post']) !!}
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Cash Register')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                                            <div class="row">
                                                <div class="col-md-6 form-group warehouse-section">
                                                    <label>{{trans('file.Warehouse')}} *</strong> </label>
                                                    <select required name="warehouse_id" class="selectpicker form-control" data-live-search="true"   title="Select warehouse...">
                                                        @foreach($lims_warehouse_list as $warehouse)
                                                            <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6 form-group">
                                                    <label>{{trans('file.Cash in Hand')}} *</strong> </label>
                                                    <input type="number" name="cash_in_hand" required class="form-control">
                                                </div>
                                                <div class="col-md-12 form-group">
                                                    <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                                                </div>
                                            </div>
                                        </div>
                                        {{ Form::close() }}
                                    </div>
                                </div>
                            </div>
                            <!-- cash register details modal -->
                            <div id="register-details-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Cash Register Details')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>{{trans('file.Please review the transaction and payments.')}}</p>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <table class="table table-hover">
                                                        <tbody>
                                                        <tr>
                                                            <td>{{trans('file.Cash in Hand')}}:</td>
                                                            <td id="cash_in_hand" class="text-right">0</td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Sale Amount')}}:</td>
                                                            <td id="total_sale_amount" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Payment')}}:</td>
                                                            <td id="total_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Cash Payment')}}:</td>
                                                            <td id="cash_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Credit Card Payment')}}:</td>
                                                            <td id="credit_card_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Cheque Payment')}}:</td>
                                                            <td id="cheque_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Gift Card Payment')}}:</td>
                                                            <td id="gift_card_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Deposit Payment')}}:</td>
                                                            <td id="deposit_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Paypal Payment')}}:</td>
                                                            <td id="paypal_payment" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Sale Return')}}:</td>
                                                            <td id="total_sale_return" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Expense')}}:</td>
                                                            <td id="total_expense" class="text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>{{trans('file.Total Cash')}}:</strong></td>
                                                            <td id="total_cash" class="text-right"></td>
                                                        </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <div class="col-md-6" id="closing-section">
                                                    <form action="{{route('cashRegister.close')}}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="cash_register_id">
                                                        <button type="submit" class="btn btn-primary">{{trans('file.Close Register')}}</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- today sale modal -->
                            <div id="today-sale-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Today Sale')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>{{trans('file.Please review the transaction and payments.')}}</p>
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <table class="table table-hover">
                                                        <tbody>
                                                        <tr>
                                                            <td>{{trans('file.Total Sale Amount')}}:</td>
                                                            <td class="total_sale_amount text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Cash Payment')}}:</td>
                                                            <td class="cash_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Credit Card Payment')}}:</td>
                                                            <td class="credit_card_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Cheque Payment')}}:</td>
                                                            <td class="cheque_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Gift Card Payment')}}:</td>
                                                            <td class="gift_card_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Deposit Payment')}}:</td>
                                                            <td class="deposit_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Paypal Payment')}}:</td>
                                                            <td class="paypal_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Payment')}}:</td>
                                                            <td class="total_payment text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Sale Return')}}:</td>
                                                            <td class="total_sale_return text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Total Expense')}}:</td>
                                                            <td class="total_expense text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>{{trans('file.Total Cash')}}:</strong></td>
                                                            <td class="total_cash text-right"></td>
                                                        </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- today profit modal -->
                            <div id="today-profit-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Today Profit')}}</h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <select required name="warehouseId" class="form-control">
                                                        <option value="0">{{trans('file.All Warehouse')}}</option>
                                                        @foreach($lims_warehouse_list as $warehouse)
                                                            <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-12 mt-2">
                                                    <table class="table table-hover">
                                                        <tbody>
                                                        <tr>
                                                            <td>{{trans('file.Product Revenue')}}:</td>
                                                            <td class="product_revenue text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Product Cost')}}:</td>
                                                            <td class="product_cost text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td>{{trans('file.Expense')}}:</td>
                                                            <td class="expense_amount text-right"></td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>{{trans('file.Profit')}}:</strong></td>
                                                            <td class="profit text-right"></td>
                                                        </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    </div>
            </div>
    </section>

    <script type="text/javascript">

        if(localStorage.getItem('pos-expend') != 1) {
            localStorage.setItem("pos-expend", 0);
        } else {
            $("#expend").html('Collapse');
            if ($(window).outerWidth() > 1199) {
                $('.products-side').hide(300);
                $('.pos-side').removeClass('col-md-6');
                $('.pos-side').addClass('col-md-12');
            } else {
                $('.products-side').hide(300);
                $('.pos-side').removeClass('col-md-6');
                $('.pos-side').addClass('col-md-12');
            }
        }

        $('#toggle-btn-product').on('click', function (e) {
            e.preventDefault();
            if(localStorage.getItem('pos-expend') == 1) {
                $("#expend").html('Expand');
                localStorage.setItem('pos-expend', 0);
            } else {
                $("#expend").html('Collapse');
                localStorage.setItem('pos-expend', 1);
            }

            if (localStorage.getItem('pos-expend') == 1) {
                if ($(window).outerWidth() > 1199) {
                    $('.products-side').hide(300);
                    $('.pos-side').removeClass('col-md-6');
                    $('.pos-side').addClass('col-md-12');
                } else {
                    $('.products-side').hide(300);
                    $('.pos-side').removeClass('col-md-6');
                    $('.pos-side').addClass('col-md-12');
                }
            } else {
                if ($(window).outerWidth() > 1199) {
                    $('.products-side').show(300);
                    $('.pos-side').addClass('col-md-6');
                    $('.pos-side').removeClass('col-md-12');
                } else {
                    $('.products-side').show(300);
                    $('.pos-side').addClass('col-md-6');
                    $('.pos-side').removeClass('col-md-12');
                }
            }

        });

        $("ul#sale").siblings('a').attr('aria-expanded','true');
        $("ul#sale").addClass("show");
        $("ul#sale #sale-pos-menu").addClass("active");

        var public_key = <?php echo json_encode(optional($lims_pos_setting_data)->stripe_public_key) ?>;
        var alert_product = <?php echo json_encode($alert_product) ?>;
        var currency = <?php echo json_encode($currency) ?>;
        var valid;

        // array data depend on warehouse
        var lims_product_array = [];
        var product_code = [];
        var product_name = [];
        var product_qty = [];
        var product_type = [];
        var product_id = [];
        var product_list = [];
        var qty_list = [];
        var product_warehouse_price = [];
        var batch_no = [];
        var product_batch_id = [];
        var product_expired_date = [];

        // array data with selection
        var product_price = [];
        var product_discount = [];
        var tax_rate = [];
        var tax_name = [];
        var tax_method = [];
        var unit_name = [];
        var unit_operator = [];
        var unit_operation_value = [];
        var gift_card_amount = [];
        var gift_card_expense = [];

        // temporary array
        var temp_unit_name = [];
        var temp_unit_operator = [];
        var temp_unit_operation_value = [];

        var deposit = <?php echo json_encode($deposit) ?>;
        var customer_owing = <?php echo json_encode($customer_owing ?? []) ?>;
        var points = <?php echo json_encode($points) ?>;
        var reward_point_setting = <?php echo json_encode($lims_reward_point_setting_data) ?>;

        var product_row_number = <?php echo json_encode(optional($lims_pos_setting_data)->product_number ?? 0) ?>;
        var rowindex;
        var customer_group_rate;
        var row_product_price;
        var pos;
        var keyboard_active = <?php echo json_encode($keybord_active); ?>;
        var role_id = <?php echo json_encode(\Auth::user()->role_id) ?>;
        var warehouse_id = <?php echo json_encode(\Auth::user()->warehouse_id) ?>;
        var biller_id = <?php echo json_encode(\Auth::user()->biller_id) ?>;
        var coupon_list = <?php echo json_encode($lims_coupon_list) ?>;
        var currency = <?php echo json_encode($currency) ?>;
        window.POS_PRODUCT_IMAGE_BASE = @json(rtrim(asset('public/images/product'), '/') . '/');
        var newCustomerId = @json(session('new_customer_id'));
        var posMinSearchChars = {{ (int) (env('MINIMUM_SEARCH_CHAR') ?: 1) }};

        var localStorageQty = [];
        var localStorageProductId = [];
        var localStorageProductDiscount = [];
        var localStorageTaxRate = [];
        var localStorageNetUnitPrice = [];
        var localStorageTaxValue = [];
        var localStorageTaxName = [];
        var localStorageTaxMethod = [];
        var localStorageSubTotalUnit = [];
        var localStorageSubTotal = [];
        var localStorageProductCode = [];
        var localStorageSaleUnit = [];
        var localStorageTempUnitName = [];
        var localStorageSaleUnitOperator = [];
        var localStorageSaleUnitOperationValue = [];

        $("#reference-no").val(getSavedValue("reference-no"));
        $("#order-discount").val(getSavedValue("order-discount"));
        $('#order-tax-rate-value').val(getSavedValue("order-tax-rate-select") || '0');


        $("#shipping-cost-val").val(getSavedValue("shipping-cost-val"));

        function saveValue(e) {
            var id = e.id;  // get the sender's id to save it.
            var val = e.value; // get the value.
            localStorage.setItem(id, val);// Every time user writing something, the localStorage's value will override.
        }
        //get the saved value function - return the value of "v" from localStorage.
        function getSavedValue  (v) {
            if (!localStorage.getItem(v)) {
                return "";// You can change this to your defualt value.
            }
            return localStorage.getItem(v);
        }

        function clearPosCartStorage() {
            [
                'tbody-id', 'localStorageQty', 'localStorageProductDiscount', 'localStorageTaxRate',
                'localStorageNetUnitPrice', 'localStorageTaxValue', 'localStorageTaxName',
                'localStorageTaxMethod', 'localStorageSubTotalUnit', 'localStorageSubTotal',
                'localStorageProductId', 'localStorageProductCode', 'localStorageSaleUnit',
                'localStorageTempUnitName', 'localStorageSaleUnitOperator', 'localStorageSaleUnitOperationValue'
            ].forEach(function (k) { localStorage.removeItem(k); });
        }

        // Restoring a corrupt cart from localStorage previously threw and killed all POS JS
        // (product click/search handlers never bound). Guard and discard bad state.
        try {
            if (localStorage.getItem("tbody-id")) {
                $("#tbody-id").html(localStorage.getItem("tbody-id"));
            }

            if (getSavedValue("localStorageQty")) {
                localStorageQty = getSavedValue("localStorageQty").split(",");
                localStorageProductDiscount = getSavedValue("localStorageProductDiscount").split(",");
                localStorageTaxRate = getSavedValue("localStorageTaxRate").split(",");
                localStorageNetUnitPrice = getSavedValue("localStorageNetUnitPrice").split(",");
                localStorageTaxValue = getSavedValue("localStorageTaxValue").split(",");
                localStorageTaxName = getSavedValue("localStorageTaxName").split(",");
                localStorageTaxMethod = getSavedValue("localStorageTaxMethod").split(",");
                localStorageSubTotalUnit = getSavedValue("localStorageSubTotalUnit").split(",");
                localStorageSubTotal = getSavedValue("localStorageSubTotal").split(",");
                localStorageProductId = getSavedValue("localStorageProductId").split(",");
                localStorageProductCode = getSavedValue("localStorageProductCode").split(",");
                localStorageSaleUnit = getSavedValue("localStorageSaleUnit").split(",");
                localStorageTempUnitName = getSavedValue("localStorageTempUnitName").split(",,");
                localStorageSaleUnitOperator = getSavedValue("localStorageSaleUnitOperator").split(",,");
                localStorageSaleUnitOperationValue = getSavedValue("localStorageSaleUnitOperationValue").split(",,");

                var restoredRows = $("#tbody-id tr").length;
                if (!restoredRows || restoredRows !== localStorageQty.length) {
                    clearPosCartStorage();
                    $("#tbody-id").empty();
                    localStorageQty = [];
                } else {
                    for (var i = 0; i < localStorageQty.length; i++) {
                        var $row = $('table.order-list tbody tr:nth-child(' + (i + 1) + ')');
                        if (!$row.length) { throw new Error('missing cart row'); }
                        var saleUnitVal = $row.find('.sale-unit').val();
                        if (saleUnitVal == null || saleUnitVal === '') { throw new Error('missing sale unit'); }
                        $row.find('.qty').val(localStorageQty[i]);
                        $row.find('.discount-value').val(localStorageProductDiscount[i]);
                        $row.find('.tax-rate').val(localStorageTaxRate[i]);
                        $row.find('.net_unit_price').val(localStorageNetUnitPrice[i]);
                        $row.find('.product_price_change').attr("value", localStorageNetUnitPrice[i]);
                        $row.find('.tax-value').val(localStorageTaxValue[i]);
                        $row.find('.tax-name').val(localStorageTaxName[i]);
                        $row.find('.tax-method').val(localStorageTaxMethod[i]);
                        $row.find('.product-price').text(localStorageSubTotalUnit[i]);
                        $row.find('.sub-total').text(localStorageSubTotal[i]);
                        $row.find('.subtotal-value').val(localStorageSubTotal[i]);
                        $row.find('.product-id').val(localStorageProductId[i]);
                        $row.find('.product-code').val(localStorageProductCode[i]);
                        $row.find('.sale-unit').val(localStorageSaleUnit[i]);
                        if (i == 0) {
                            localStorageTempUnitName[i] += ',';
                            localStorageSaleUnitOperator[i] += ',';
                            localStorageSaleUnitOperationValue[i] += ',';
                        }
                        $row.find('.sale-unit-operator').val(localStorageSaleUnitOperator[i]);
                        $row.find('.sale-unit-operation-value').val(localStorageSaleUnitOperationValue[i]);

                        product_price.push(parseFloat($row.find('.product_price').val()));
                        product_discount.push(parseFloat(localStorageProductDiscount[i] / localStorageQty[i]).toFixed(0));
                        tax_rate.push(parseFloat($row.find('.tax-rate').val()));
                        tax_name.push($row.find('.tax-name').val());
                        tax_method.push($row.find('.tax-method').val());
                        temp_unit_name = String(saleUnitVal).split(',');
                        unit_name.push(localStorageTempUnitName[i]);
                        unit_operator.push($row.find('.sale-unit-operator').val());
                        unit_operation_value.push($row.find('.sale-unit-operation-value').val());
                        $row.find('.sale-unit').val(temp_unit_name[0]);
                        calculateTotal();
                    }
                }
            }
        } catch (e) {
            console.warn('POS cart restore skipped:', e);
            clearPosCartStorage();
            $("#tbody-id").empty();
            localStorageQty = [];
            product_price = [];
            product_discount = [];
            tax_rate = [];
            tax_name = [];
            tax_method = [];
            unit_name = [];
            unit_operator = [];
            unit_operation_value = [];
        }


        $('.selectpicker').selectpicker({
            style: 'btn-link',
        });

        if(keyboard_active==1){

            $("input.numkey:text").keyboard({
                usePreview: false,
                layout: 'custom',
                display: {
                    'accept'  : '&#10004;',
                    'cancel'  : '&#10006;'
                },
                customLayout : {
                    'normal' : ['1 2 3', '4 5 6', '7 8 9','0 {dec} {bksp}','{clear} {cancel} {accept}']
                },
                restrictInput : true, // Prevent keys not in the displayed keyboard from being typed in
                preventPaste : true,  // prevent ctrl-v and right click
                autoAccept : true,
                css: {
                    // input & preview
                    // keyboard container
                    container: 'center-block dropdown-menu', // jumbotron
                    // default state
                    buttonDefault: 'btn btn-default',
                    // hovered button
                    buttonHover: 'btn-primary',
                    // Action keys (e.g. Accept, Cancel, Tab, etc);
                    // this replaces "actionClass" option
                    buttonAction: 'active'
                },
            });

            $('input[type="text"]').keyboard({
                usePreview: false,
                autoAccept: true,
                autoAcceptOnEsc: true,
                css: {
                    // input & preview
                    // keyboard container
                    container: 'center-block dropdown-menu', // jumbotron
                    // default state
                    buttonDefault: 'btn btn-default',
                    // hovered button
                    buttonHover: 'btn-primary',
                    // Action keys (e.g. Accept, Cancel, Tab, etc);
                    // this replaces "actionClass" option
                    buttonAction: 'active',
                    // used when disabling the decimal button {dec}
                    // when a decimal exists in the input area
                    buttonDisabled: 'disabled'
                },
                change: function(e, keyboard) {
                    keyboard.$el.val(keyboard.$preview.val())
                    keyboard.$el.trigger('propertychange')
                }
            });

            $('textarea').keyboard({
                usePreview: false,
                autoAccept: true,
                autoAcceptOnEsc: true,
                css: {
                    // input & preview
                    // keyboard container
                    container: 'center-block dropdown-menu', // jumbotron
                    // default state
                    buttonDefault: 'btn btn-default',
                    // hovered button
                    buttonHover: 'btn-primary',
                    // Action keys (e.g. Accept, Cancel, Tab, etc);
                    // this replaces "actionClass" option
                    buttonAction: 'active',
                    // used when disabling the decimal button {dec}
                    // when a decimal exists in the input area
                    buttonDisabled: 'disabled'
                },
                change: function(e, keyboard) {
                    keyboard.$el.val(keyboard.$preview.val())
                    keyboard.$el.trigger('propertychange')
                }
            });

            $('#lims_productcodeSearch').keyboard().autocomplete().addAutocomplete({
                // add autocomplete window positioning
                // options here (using position utility)
                position: {
                    of: '#lims_productcodeSearch',
                    my: 'top+18px',
                    at: 'center',
                    collision: 'flip'
                }
            });
        }

        $("li#notification-icon").on("click", function (argument) {
            $.get('/notifications/mark-as-read', function(data) {
                $("span.notification-number").text(alert_product);
            });
        });

        $("#register-details-btn").on("click", function (e) {
            e.preventDefault();
            $.ajax({
                url: '/cash-register/showDetails/'+warehouse_id,
                type: "GET",
                success:function(data) {
                    $('#register-details-modal #cash_in_hand').text(data['cash_in_hand']);
                    $('#register-details-modal #total_sale_amount').text(data['total_sale_amount']);
                    $('#register-details-modal #total_payment').text(data['total_payment']);
                    $('#register-details-modal #cash_payment').text(data['cash_payment']);
                    $('#register-details-modal #credit_card_payment').text(data['credit_card_payment']);
                    $('#register-details-modal #cheque_payment').text(data['cheque_payment']);
                    $('#register-details-modal #gift_card_payment').text(data['gift_card_payment']);
                    $('#register-details-modal #deposit_payment').text(data['deposit_payment']);
                    $('#register-details-modal #paypal_payment').text(data['paypal_payment']);
                    $('#register-details-modal #total_sale_return').text(data['total_sale_return']);
                    $('#register-details-modal #total_expense').text(data['total_expense']);
                    $('#register-details-modal #total_cash').text(data['total_cash']);
                    $('#register-details-modal input[name=cash_register_id]').val(data['id']);
                }
            });
            $('#register-details-modal').modal('show');
        });

        $("#today-sale-btn").on("click", function (e) {
            e.preventDefault();
            $.ajax({
                url: '/sales/today-sale/',
                type: "GET",
                success:function(data) {
                    $('#today-sale-modal .total_sale_amount').text(data['total_sale_amount']);
                    $('#today-sale-modal .total_payment').text(data['total_payment']);
                    $('#today-sale-modal .cash_payment').text(data['cash_payment']);
                    $('#today-sale-modal .credit_card_payment').text(data['credit_card_payment']);
                    $('#today-sale-modal .cheque_payment').text(data['cheque_payment']);
                    $('#today-sale-modal .gift_card_payment').text(data['gift_card_payment']);
                    $('#today-sale-modal .deposit_payment').text(data['deposit_payment']);
                    $('#today-sale-modal .paypal_payment').text(data['paypal_payment']);
                    $('#today-sale-modal .total_sale_return').text(data['total_sale_return']);
                    $('#today-sale-modal .total_expense').text(data['total_expense']);
                    $('#today-sale-modal .total_cash').text(data['total_cash']);
                }
            });
            $('#today-sale-modal').modal('show');
        });

        $("#today-profit-btn").on("click", function (e) {
            e.preventDefault();
            calculateTodayProfit(0);
        });

        $("#today-profit-modal select[name=warehouseId]").on("change", function() {
            calculateTodayProfit($(this).val());
        });

        function calculateTodayProfit(warehouse_id) {
            $.ajax({
                url: '/sales/today-profit/' + warehouse_id,
                type: "GET",
                success:function(data) {
                    $('#today-profit-modal .product_revenue').text(data['product_revenue']);
                    $('#today-profit-modal .product_cost').text(data['product_cost']);
                    $('#today-profit-modal .expense_amount').text(data['expense_amount']);
                    $('#today-profit-modal .profit').text(data['profit']);
                }
            });
            $('#today-profit-modal').modal('show');
        }

        if(role_id > 2){
            $('#biller_id').addClass('d-none');
            $('#warehouse_id').addClass('d-none');
            $('select[name=warehouse_id]').val(warehouse_id);
            $('select[name=biller_id]').val(biller_id);
            isCashRegisterAvailable(warehouse_id);
        }
        else {
            // Server POS default (richest/configured warehouse) must win over stale localStorage.
            // localStorage had been forcing "Beyond" (1 SKU) while stock lives in E-COMMERCE.
            var serverWh = $("input[name='warehouse_id_hidden']").val();
            var serverBiller = $("input[name='biller_id_hidden']").val();
            warehouse_id = serverWh || getSavedValue("warehouse_id") || warehouse_id;
            biller_id = serverBiller || getSavedValue("biller_id") || biller_id;
            if (serverWh) {
                localStorage.setItem("warehouse_id", String(serverWh));
            }
            if (serverBiller) {
                localStorage.setItem("biller_id", String(serverBiller));
            }
            $('select[name=warehouse_id]').val(warehouse_id);
            $('select[name=biller_id]').val(biller_id);
        }

        var savedCustomer = getSavedValue("customer_id");
        var serverCustomer = $("input[name='customer_id_hidden']").val();
        function customerOptionExists(id) {
            return id && $('#customer_id option[value="' + id + '"]').length > 0;
        }
        if (newCustomerId && customerOptionExists(newCustomerId)) {
            savedCustomer = String(newCustomerId);
        }
        if (!customerOptionExists(savedCustomer) && customerOptionExists(serverCustomer)) {
            savedCustomer = String(serverCustomer);
            localStorage.setItem('customer_id', savedCustomer);
        }
        if (customerOptionExists(savedCustomer)) {
            $('select[name=customer_id]').val(savedCustomer);
            $("#customer_id").val(savedCustomer);
        }
        if (newCustomerId && customerOptionExists(newCustomerId)) {
            $("#customer_id").val(String(newCustomerId));
            localStorage.setItem('customer_id', String(newCustomerId));
        }
        $('#customer_id').on('change', function(){
            var selected_customer_id = $(this).val();
            localStorage.setItem('customer_id', selected_customer_id);
        });

        // Ensure warehouse/biller are set before product lookup (defaults from richest stock).
        if (!posWarehouseId()) {
            var fallbackWh = $("input[name='warehouse_id_hidden']").val();
            if (fallbackWh) {
                $('#warehouse_id').val(fallbackWh);
                warehouse_id = fallbackWh;
            }
        }
        if (!$('#biller_id').val()) {
            var fallbackBiller = $("input[name='biller_id_hidden']").val();
            if (fallbackBiller) {
                $('#biller_id').val(fallbackBiller);
                biller_id = fallbackBiller;
            }
        }

        $('.selectpicker').selectpicker('refresh');

        var id = posCustomerId();
        if (id) {
            $('#customer-deposit-balance').text(parseFloat(deposit[id] || 0).toFixed(0));
            $('#customer-amount-owing').text(parseFloat(customer_owing[id] || 0).toFixed(0));
            $('#customer-balance-panel').show();
        }
        if (id) {
            $.get('/sales/getcustomergroup/' + id, function(data) {
                customer_group_rate = (data / 100);
            });
        } else {
            customer_group_rate = 0;
        }

        var id = posWarehouseId();
        if (!id) {
            lims_product_array = [];
        } else
        $.get('/sales/getproduct/' + id, function(data) {
            lims_product_array = [];
            product_code = data[0];
            product_name = data[1];
            product_qty = data[2];
            product_type = data[3];
            product_id = data[4];
            product_list = data[5];
            qty_list = data[6];
            product_warehouse_price = data[7];
            batch_no = data[8];
            product_batch_id = data[9];
            product_expired_date = data[10];
            $.each(product_code, function(index) {
                lims_product_array.push(product_code[index] + ' (' + product_name[index] + ')');
            });
        });

        if (id) {
            isCashRegisterAvailable(id);
        }

        function isCashRegisterAvailable(warehouse_id) {
            $.ajax({
                url: '/cash-register/check-availability/'+warehouse_id,
                type: "GET",
                success:function(data) {
                    if(data == 'false') {
                        $("#register-details-btn").addClass('d-none');
                        $('#cash-register-modal select[name=warehouse_id]').val(warehouse_id);

                        if(role_id <= 2)
                            $("#cash-register-modal .warehouse-section").removeClass('d-none');
                        else
                            $("#cash-register-modal .warehouse-section").addClass('d-none');

                        $('.selectpicker').selectpicker('refresh');
                        $("#cash-register-modal").modal('show');
                    }
                    else
                        $("#register-details-btn").removeClass('d-none');
                }
            });
        }

        if(keyboard_active==1){
            $('#lims_productcodeSearch').bind('keyboardChange', function (e, keyboard, el) {
                var customer_id = $('#customer_id').val();
                var warehouse_id = $('select[name="warehouse_id"]').val();
                temp_data = $('#lims_productcodeSearch').val();
                if(!customer_id){
                    $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
                    alert('Please select Customer!');
                }
                else if(!warehouse_id){
                    $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
                    alert('Please select Warehouse!');
                }
            });
        }
        else{
            $('#lims_productcodeSearch').on('input', function(){
                var customer_id = $('#customer_id').val();
                var warehouse_id = $('#warehouse_id').val();
                temp_data = $('#lims_productcodeSearch').val();
                if(!customer_id){
                    $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
                    alert('Please select Customer!');
                }
                else if(!warehouse_id){
                    $('#lims_productcodeSearch').val(temp_data.substring(0, temp_data.length - 1));
                    alert('Please select Warehouse!');
                }

            });
        }

        $("#print-btn").on("click", function(){
            var divToPrint=document.getElementById('sale-details');
            var newWin=window.open('','Print-Window');
            newWin.document.open();
            newWin.document.write('<link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap.min.css') ?>" type="text/css"><style type="text/css">@media print {.modal-dialog { max-width: 1000px;} }</style><body onload="window.print()">'+divToPrint.innerHTML+'</body>');
            newWin.document.close();
            setTimeout(function(){newWin.close();},10);
        });

        $('body').on('click', function(e){
            $('.filter-window').hide('slide', {direction: 'right'}, 'fast');
        });

        $('#category-filter').on('click', function(e){
            e.stopPropagation();
            $('.filter-window').show('slide', {direction: 'right'}, 'fast');
            $('.category').show();
            $('.brand').hide();
        });

        $('.category-img').on('click', function(){
            var category_id = $(this).data('category');
            var brand_id = 0;

            $(".table-container").children().remove();
            $.get('/sales/getproduct/' + category_id + '/' + brand_id, function(data) {
                populateProduct(data);
            });
        });

        $('#brand-filter').on('click', function(e){
            e.stopPropagation();
            $('.filter-window').show('slide', {direction: 'right'}, 'fast');
            $('.brand').show();
            $('.category').hide();
        });

        $('.brand-img').on('click', function(){
            var brand_id = $(this).data('brand');
            var category_id = 0;

            $(".table-container").children().remove();
            $.get('/sales/getproduct/' + category_id + '/' + brand_id, function(data) {
                populateProduct(data);
            });
        });

        $('#featured-filter').on('click', function(){
            $(".table-container").children().remove();
            $.get('/sales/getfeatured', function(data) {
                populateProduct(data);
            });
        });

        function populateProduct(data) {
            var tableData = '<table id="product-table" class="table no-shadow product-list"> <thead class="d-none"> <tr> <th></th> <th></th> <th></th> <th></th> <th></th> </tr></thead> <tbody><tr>';

            if (Object.keys(data).length != 0) {
                $.each(data['name'], function(index) {
                    var product_info = data['code'][index]+' (' + data['name'][index] + ')';
                    if(index % 5 == 0 && index != 0)
                        tableData += '</tr><tr><td class="product-img sound-btn" title="'+data['name'][index]+'" data-product = "'+product_info+'"><img  src="'+window.POS_PRODUCT_IMAGE_BASE+data['image'][index]+'" width="100%" onerror="this.onerror=null;this.src=\''+window.POS_PRODUCT_IMAGE_BASE+'zummXD2dvAtI.png\';" /><p>'+data['name'][index]+'</p><span>'+data['code'][index]+'</span></td>';
                    else
                        tableData += '<td class="product-img sound-btn" title="'+data['name'][index]+'" data-product = "'+product_info+'"><img  src="'+window.POS_PRODUCT_IMAGE_BASE+data['image'][index]+'" width="100%" onerror="this.onerror=null;this.src=\''+window.POS_PRODUCT_IMAGE_BASE+'zummXD2dvAtI.png\';" /><p>'+data['name'][index]+'</p><span>'+data['code'][index]+'</span></td>';
                });

                if(data['name'].length % 5){
                    var number = 5 - (data['name'].length % 5);
                    while(number > 0)
                    {
                        tableData += '<td style="border:none;"></td>';
                        number--;
                    }
                }

                tableData += '</tr></tbody></table>';
                $(".table-container").html(tableData);
                $('#product-table').DataTable( {
                    "order": [],
                    'pageLength': product_row_number,
                    'language': {
                        'paginate': {
                            'previous': '<i class="fa fa-angle-left"></i>',
                            'next': '<i class="fa fa-angle-right"></i>'
                        }
                    },
                    dom: 'tp'
                });
                $('table.product-list').hide();
                $('table.product-list').show(500);
            }
            else{
                tableData += '<td class="text-center">No data avaialable</td></tr></tbody></table>'
                $(".table-container").html(tableData);
            }
        }

        $('select[name="customer_id"]').on('change', function() {
            saveValue(this);
            var id = $(this).val();
            $.get('/sales/getcustomergroup/' + id, function(data) {
                customer_group_rate = (data / 100);
            });
            if (id) {
                $('#customer-deposit-balance').text(parseFloat(deposit[id] || 0).toFixed(0));
                $('#customer-amount-owing').text(parseFloat(customer_owing[id] || 0).toFixed(0));
                $('#customer-balance-panel').show();
            } else {
                $('#customer-balance-panel').hide();
            }
        });

        $('select[name="biller_id"]').on('change', function() {
            saveValue(this);
        });

        $('select[name="warehouse_id"]').on('change', function() {
            saveValue(this);
            warehouse_id = $(this).val();
            $.get('/sales/getproduct/' + warehouse_id, function(data) {
                lims_product_array = [];
                product_code = data[0];
                product_name = data[1];
                product_qty = data[2];
                product_type = data[3];
                product_id = data[4];
                product_list = data[5];
                qty_list = data[6];
                product_warehouse_price = data[7];
                batch_no = data[8];
                product_batch_id = data[9];
                product_expired_date = data[10];
                $.each(product_code, function(index) {
                    lims_product_array.push(product_code[index] + ' (' + product_name[index] + ')');
                });
            });

            isCashRegisterAvailable(warehouse_id);
        });

        // Labels look like "CODE (Product name)"; the code may be alphanumeric.
        function posCodeFromLabel(label) {
            var raw = String(label == null ? '' : label).trim();
            if (!raw) return '';
            var idx = raw.indexOf(' (');
            return idx >= 0 ? raw.slice(0, idx).trim() : raw.split(/\s+/)[0];
        }

        function posEscapeRegex(term) {
            if ($.ui && $.ui.autocomplete && $.ui.autocomplete.escapeRegex) {
                return $.ui.autocomplete.escapeRegex(term);
            }
            return String(term).replace(/[\-\[\]{}()*+?.,\\\^$|#\s]/g, '\\$&');
        }

        // Search the warehouse cache first, then fall back to the server so
        // products outside the current warehouse cache are still findable.
        function posSuggest(term, done) {
            term = $.trim(String(term == null ? '' : term));
            var matcher = new RegExp('.?' + posEscapeRegex(term), 'i');
            var local = $.grep(lims_product_array || [], function (item) {
                return matcher.test(item);
            });
            if (!term || term.length < 2 || local.length >= 10) {
                done(local.slice(0, 25));
                return;
            }
            $.getJSON('/sales/pos_product_suggest', {
                q: term,
                warehouse_id: posWarehouseId()
            }).done(function (rows) {
                var merged = local.slice();
                $.each(rows || [], function (_, label) {
                    if (merged.indexOf(label) === -1) merged.push(label);
                });
                done(merged.slice(0, 25));
            }).fail(function () {
                done(local.slice(0, 25));
            });
        }

        // Exact code match wins over a partial name match.
        function posBestMatch(results, term) {
            if (!results || !results.length) return '';
            var wanted = $.trim(String(term || '')).toLowerCase();
            for (var i = 0; i < results.length; i++) {
                if (posCodeFromLabel(results[i]).toLowerCase() === wanted) {
                    return results[i];
                }
            }
            return results[0];
        }

        // Both variants of the search box must behave the same: the
        // search_on_click permission renders #click_productcodeSearch instead.
        $('#lims_productcodeSearch, #click_productcodeSearch').autocomplete({
            source: function(request, response) {
                posSuggest(request.term, response);
            },
            response: function(event, ui) {
                if (ui.content.length == 1) {
                    var data = ui.content[0].value;
                    $(this).autocomplete( "close" );
                    productSearch(posCodeFromLabel(data));
                };
            },
            select: function(event, ui) {
                event.preventDefault();
                $(this).val('');
                productSearch(posCodeFromLabel(ui.item.value));
            },
            minLength: posMinSearchChars
        });

        @if(in_array("search_on_click", $all_permission))
        $("#search_btn").on("click", function (e){
            e.preventDefault();
            var term = $.trim($('#click_productcodeSearch').val());
            if (!term) {
                return;
            }
            posSuggest(term, function (results) {
                var match = posBestMatch(results, term);
                if (!match) {
                    alert('Product not found');
                    return;
                }
                productSearch(posCodeFromLabel(match));
            });
        });

        $('#click_productcodeSearch').on('keydown', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                $('#search_btn').trigger('click');
            }
        });
        @endif

        // Calling .keyboard() unguarded threw when the plugin was missing, which
        // stopped every handler below from binding (tile click, row delete, +/- qty).
        if (keyboard_active == 1 && $.fn.keyboard) {
            $('#myTable').keyboard({
                accepted : function(event, keyboard, el) {
                    checkQuantity(el.value, true);
                }
            });
        }

        $("#myTable").on('click', '.plus', function() {
            rowindex = $(this).closest('tr').index();
            var qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val();

            if(!qty)
                qty = 1;
            else
                qty = parseFloat(qty) + 1;

            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
            checkQuantity(String(qty), true);
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
        });

        $("#myTable").on('click', '.minus', function() {
            rowindex = $(this).closest('tr').index();
            var qty = parseFloat($('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val()) - 1;
            if (qty > 0) {
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
            } else {
                qty = 1;
            }
            checkQuantity(String(qty), true);
        });

        $("#myTable").on("change", ".batch-no", function () {
            rowindex = $(this).closest('tr').index();
            var product_id = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-id').val();
            var warehouse_id = $('#warehouse_id').val();
            $.get('/check-batch-availability/' + product_id + '/' + $(this).val() + '/' + warehouse_id, function(data) {

                if(data['message'] != 'ok') {
                    alert(data['message']);
                    $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.batch-no').val('');
                    $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-batch-id').val('');
                }
                else {
                    $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-batch-id').val(data['product_batch_id']);
                    code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
                    pos = product_code.indexOf(code);
                    product_qty[pos] = data['qty'];
                }
            });
        });

        //Change quantity
        $("#myTable").on('input', '.qty', function() {
            rowindex = $(this).closest('tr').index();
            if($(this).val() < 0 && $(this).val() != '') {
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(1);
                alert("Quantity can't be less than 0");
            }
            checkQuantity($(this).val(), true);
        });

        $("#myTable").on('click', '.qty', function() {
            rowindex = $(this).closest('tr').index();
        });

        function posWarehouseId() {
            var v = $('#warehouse_id').val();
            if (Array.isArray(v)) v = v[0];
            return v || $("input[name='warehouse_id_hidden']").val() || '';
        }
        function posCustomerId() {
            var v = $('#customer_id').val();
            if (Array.isArray(v)) v = v[0];
            return v || '';
        }
        function posCurrencyRate() {
            if (currency && typeof currency === 'object' && currency.exchange_rate != null) {
                return parseFloat(currency.exchange_rate) || 1;
            }
            return 1;
        }

        $(document).on('click', '.sound-btn', function() {
            try {
                var audio = $("#mysoundclip1")[0];
                if (audio && audio.play) {
                    var p = audio.play();
                    if (p && p.catch) p.catch(function () {});
                }
            } catch (e) {}
        });

        $(document).on('click', '.product-img', function(e) {
            e.preventDefault();
            var customer_id = posCustomerId();
            var warehouse_id = posWarehouseId();
            if(!customer_id) {
                alert('Please select Customer!');
                return;
            }
            if(!warehouse_id) {
                alert('Please select Warehouse!');
                return;
            }
            var raw = String($(this).attr('data-product') || $(this).data('product') || '');
            var code = raw.indexOf(' (') >= 0 ? raw.split(' (')[0].trim() : raw.split(/\s+/)[0];
            if (!code) {
                alert('Product code missing');
                return;
            }
            productSearch(code);
        });
        //Delete product
        $("table.order-list tbody").on("click", ".ibtnDel", function(event) {
            var audio = $("#mysoundclip2")[0];
            audio.play();
            rowindex = $(this).closest('tr').index();
            product_price.splice(rowindex, 1);
            product_discount.splice(rowindex, 1);
            tax_rate.splice(rowindex, 1);
            tax_name.splice(rowindex, 1);
            tax_method.splice(rowindex, 1);
            unit_name.splice(rowindex, 1);
            unit_operator.splice(rowindex, 1);
            unit_operation_value.splice(rowindex, 1);

            localStorageProductId.splice(rowindex, 1);
            localStorageQty.splice(rowindex, 1);
            localStorageSaleUnit.splice(rowindex, 1);
            localStorageProductDiscount.splice(rowindex, 1);
            localStorageTaxRate.splice(rowindex, 1);
            localStorageNetUnitPrice.splice(rowindex, 1);
            localStorageTaxValue.splice(rowindex, 1);
            localStorageSubTotalUnit.splice(rowindex, 1);
            localStorageSubTotal.splice(rowindex, 1);
            localStorageProductCode.splice(rowindex, 1);

            localStorageTaxName.splice(rowindex, 1);
            localStorageTaxMethod.splice(rowindex, 1);
            localStorageTempUnitName.splice(rowindex, 1);
            localStorageSaleUnitOperator.splice(rowindex, 1);
            localStorageSaleUnitOperationValue.splice(rowindex, 1);

            localStorage.setItem("localStorageProductId", localStorageProductId);
            localStorage.setItem("localStorageQty", localStorageQty);
            localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
            localStorage.setItem("localStorageProductCode", localStorageProductCode);
            localStorage.setItem("localStorageProductDiscount", localStorageProductDiscount);
            localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
            localStorage.setItem("localStorageTaxName", localStorageTaxName);
            localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
            localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
            localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
            localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
            localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
            localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
            localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
            localStorage.setItem("localStorageSubTotal", localStorageSubTotal);

            $(this).closest("tr").remove();
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
            calculateTotal();
        });

        //Edit product
        $("table.order-list").on("click", ".edit-product", function() {
            rowindex = $(this).closest('tr').index();
            edit();
        });

        //Update product

        function changePrice(selectObject){
            rowindex = selectObject.parentNode.closest('tr').rowIndex - 1;
            product_price[rowindex] = selectObject.value;
            var edit_qty = localStorageQty[rowindex];

            checkQuantity(edit_qty, false);
        }

        $('button[name="update_btn"]').on("click", function() {
            var edit_discount = $('input[name="edit_discount"]').val();
            var edit_qty = $('input[name="edit_qty"]').val();
            var edit_unit_price = $('input[name="edit_unit_price"]').val();

            if (parseFloat(edit_discount) > parseFloat(edit_unit_price)) {
                alert('Invalid Discount Input!');
                return;
            }

            if(edit_qty < 1) {
                $('input[name="edit_qty"]').val(1);
                edit_qty = 1;
                alert("Quantity can't be less than 1");
            }

            var tax_rate_all = <?php echo json_encode($tax_rate_all) ?>;

            tax_rate[rowindex] = localStorageTaxRate[rowindex] = parseFloat(tax_rate_all[$('select[name="edit_tax_rate"]').val()]);
            tax_name[rowindex] = localStorageTaxName[rowindex] = $('select[name="edit_tax_rate"] option:selected').text();

            product_discount[rowindex] = $('input[name="edit_discount"]').val();
            if(product_type[pos] == 'standard'){
                var row_unit_operator = unit_operator[rowindex].slice(0, unit_operator[rowindex].indexOf(","));
                var row_unit_operation_value = unit_operation_value[rowindex].slice(0, unit_operation_value[rowindex].indexOf(","));
                if (row_unit_operator == '*') {
                    product_price[rowindex] = $('input[name="edit_unit_price"]').val() / row_unit_operation_value;
                } else {
                    product_price[rowindex] = $('input[name="edit_unit_price"]').val() * row_unit_operation_value;
                }
                var position = $('select[name="edit_unit"]').val();
                var temp_operator = temp_unit_operator[position];
                var temp_operation_value = temp_unit_operation_value[position];
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.sale-unit').val(temp_unit_name[position]);
                temp_unit_name.splice(position, 1);
                temp_unit_operator.splice(position, 1);
                temp_unit_operation_value.splice(position, 1);

                temp_unit_name.unshift($('select[name="edit_unit"] option:selected').text());
                temp_unit_operator.unshift(temp_operator);
                temp_unit_operation_value.unshift(temp_operation_value);

                unit_name[rowindex] = localStorageTempUnitName[rowindex] = temp_unit_name.toString() + ',';
                unit_operator[rowindex] = localStorageSaleUnitOperator[rowindex] = temp_unit_operator.toString() + ',';
                unit_operation_value[rowindex] = localStorageSaleUnitOperationValue[rowindex] = temp_unit_operation_value.toString() + ',';

                localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
                localStorage.setItem("localStorageTaxName", localStorageTaxName);
                localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
                localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
                localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
            }
            else {
                product_price[rowindex] = $('input[name="edit_unit_price"]').val();
            }
            checkQuantity(edit_qty, false);
        });

        $('button[name="order_discount_btn"]').on("click", function() {
            calculateGrandTotal();
        });

        $('button[name="shipping_cost_btn"]').on("click", function() {
            calculateGrandTotal();
        });

        $('button[name="order_tax_btn"]').on("click", function() {
            calculateGrandTotal();
        });

        $(".coupon-check").on("click",function() {
            couponDiscount();
        });

        $(".payment-btn").on("click", function() {
            var audio = $("#mysoundclip2")[0];
            if (audio) {
                try { audio.play(); } catch (e) {}
            }
            $('input[name="paid_amount"]').val($("#grand-total").text());
            $('input[name="paying_amount"]').val($("#grand-total").text());
            $('.qc').data('initial', 1);
            paintPosDue();
        });

        $("#draft-btn").on("click",function(){
            var audio = $("#mysoundclip2")[0];
            audio.play();
            $('input[name="sale_status"]').val(3);
            $('input[name="paying_amount"]').prop('required',false);
            $('input[name="paid_amount"]').prop('required',false);
            var rownumber = $('table.order-list tbody tr:last').index();
            if (rownumber < 0) {
                alert("Please insert product to order table!")
            }
            else
                $('.payment-form').submit();
        });

        function posMoney(value) {
            var number = parseFloat(String(value || '').replace(/,/g, ''));
            return isNaN(number) ? 0 : number;
        }
        function posSplitSum() {
            var sum = 0;
            $('#pos-split-body .pos-split-amount').each(function () { sum += posMoney($(this).val()); });
            return sum;
        }
        function paintPosDue() {
            var due = posMoney($('input[name="paying_amount"]').val() || $('#grand-total').text());
            var paid = $('#pos-pay-mode').val() === 'split' ? posSplitSum() : posMoney($('input[name="paid_amount"]').val());
            if ($('#pos-pay-mode').val() === 'split') {
                $('input[name="paid_amount"]').val(paid ? paid.toFixed(0) : '');
            }
            var who = $.trim($('#customer_id option:selected').text() || '');
            $('#pos-sheet-who').text(who);
            $('#pos-sheet-ref').text($('input[name="reference_no"]').val() || '');
            $('#pos-sheet-due').text(due.toLocaleString() + ' XAF');
            $('#pos-sheet-left').text('Left after this payment: ' + Math.max(0, due - paid).toLocaleString() + ' XAF');
            var paidBy = String($('#add-payment input[name="paid_by_id"]').val() || $('select[name="paid_by_id_select"]').val() || '');
            $('#add-payment .pay-choice[data-paid-by]').removeClass('is-on');
            if (paidBy) {
                $('#add-payment .pay-choice[data-paid-by="' + paidBy + '"]').addClass('is-on');
            }
            $('#pos-sheet-hint').text($('#pos-pay-mode').val() === 'split'
                ? 'Each number pays its own amount.'
                : (paidBy === '8' ? 'This waits for the phone to approve.' : (paidBy === '9' ? 'This sends the bill to payment and leaves it due.' : (paidBy === '6' ? 'This pays from the client deposit. Cash is not collected.' : 'This records the cash payment.'))));
        }
        function posSplitRow(phone, amount) {
            var row = $('<tr>');
            row.append($('<td>').append($('<input>', {type: 'tel', name: 'split_phone[]', class: 'form-control pos-split-phone', value: phone || '', placeholder: '6xxxxxxxx'})));
            row.append($('<td>').append($('<input>', {type: 'number', name: 'split_amount[]', class: 'form-control pos-split-amount', min: '1', step: '1', value: amount || ''})));
            row.append($('<td>').append($('<button>', {type: 'button', class: 'btn btn-link pos-split-remove', text: 'Remove'})));
            $('#pos-split-body').append(row);
        }
        function showPosSplit(on) {
            $('#pos-pay-mode').val(on ? 'split' : '');
            $('#pos-split').prop('hidden', !on);
            $('#pos-single-amount').toggle(!on);
            $('#pos-split-body input').prop('disabled', !on);
            if (on && !$('#pos-split-body tr').length) {
                posSplitRow($('#momo_phone').val(), '');
                posSplitRow('', '');
            }
            $('#add-payment .pay-choice[data-fill]').removeClass('is-on');
            if (on) $('#add-payment .pay-choice[data-fill="split"]').addClass('is-on');
            paintPosDue();
        }
        $('#add-payment').on('show.bs.modal', function () {
            if (!$('#momo_phone').val()) $('#momo_phone').val(selectedCustomerPhone());
            lookupMomoName($('#momo_phone').val());
            paintPosDue();
        });
        $('#pos-split-add').on('click', function () { posSplitRow('', ''); });
        $('#pos-split-body').on('click', '.pos-split-remove', function () {
            $(this).closest('tr').remove();
            paintPosDue();
        });
        $('#pos-split-body').on('input', '.pos-split-amount', paintPosDue);
        $('input[name="paid_amount"]').on('input', paintPosDue);
        $(document).on('click', '#add-payment .pay-choice', function () {
            var by = $(this).attr('data-paid-by');
            if (by) {
                var picker = $('select[name="paid_by_id_select"]');
                picker.prop('disabled', false).val(by);
                if (picker.parent().hasClass('bootstrap-select')) {
                    picker.selectpicker('refresh');
                }
                picker.trigger('change');
                if (by === '9') {
                    $('input[name="paid_amount"]').val(0).prop('readonly', true);
                } else {
                    $('input[name="paid_amount"]').prop('readonly', false);
                }
                $('#add-payment .pay-choice[data-paid-by]').removeClass('is-on');
                $(this).addClass('is-on');
                paintPosDue();
            }
            if ($(this).attr('data-fill') === 'full') {
                showPosSplit(false);
                var due = $('input[name="paying_amount"]').val();
                $('input[name="paid_amount"]').prop('readonly', false).val(due);
                $('#add-payment .pay-choice[data-fill]').removeClass('is-on');
                $(this).addClass('is-on');
                paintPosDue();
            }
            if ($(this).attr('data-fill') === 'part') {
                showPosSplit(false);
                $('input[name="paid_amount"]').prop('readonly', false).val('').focus();
                $('#add-payment .pay-choice[data-fill]').removeClass('is-on');
                $(this).addClass('is-on');
                paintPosDue();
            }
            if ($(this).attr('data-fill') === 'split') {
                showPosSplit(true);
            }
        });

        $("#submit-btn").on("click", function(e) {
            e.preventDefault();
            var form = $('.payment-form')[0];
            if (form && typeof form.checkValidity === 'function' && !form.checkValidity()) {
                if (form.reportValidity) form.reportValidity();
                return;
            }
            $(this).prop('disabled', true);
            $('.payment-form').submit();
        });

        $("#gift-card-btn").on("click",function() {
            $('select[name="paid_by_id_select"]').val(2);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('.selectpicker').selectpicker('refresh');
            $('div.qc').hide();
            $('div.debit').hide();
            $('div.credit').show();
            giftCard();
        });

        $("#credit-card-btn").on("click",function() {
            $('select[name="paid_by_id_select"]').val(3);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('input[name="paying_amount"]').prop('readonly', false);
            $('.selectpicker').selectpicker('refresh');
            $('div.qc').hide();
            $('div.debit').show();
            $('div.credit').show();
            creditCard();
        });

        var momoLookupUrl = @json(route('deposit.phone'));
        var momoLookupTimer = null;
        function selectedCustomerPhone() {
            var opt = $('#customer_id option:selected');
            return String(opt.attr('data-phone') || '').trim();
        }
        function lookupMomoName(phone) {
            var label = $('#momo_holder');
            var digits = String(phone || '').replace(/\D/g, '');
            if (digits.length < 9) {
                label.text('Enter an MTN or Orange number.');
                return;
            }
            label.text('Looking up the name…');
            fetch(momoLookupUrl + '?phone=' + encodeURIComponent(phone), {headers: {Accept: 'application/json'}, credentials: 'same-origin'})
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (!data || !data.ok) {
                        label.text(data && data.error ? data.error : 'Not an MTN or Orange number.');
                        return;
                    }
                    var name = data.name ? data.name : 'Name not found on MoMo';
                    label.text(data.operator ? name + ' · ' + data.operator : name);
                })
                .catch(function () { label.text('Could not look up that number.'); });
        }
        function showMomoPayer() {
            $('.momo-payer').show();
            var phone = selectedCustomerPhone();
            $('#momo_phone').val(phone);
            lookupMomoName(phone);
        }
        $('#momo_phone').on('input', function () {
            clearTimeout(momoLookupTimer);
            var value = this.value;
            momoLookupTimer = setTimeout(function () { lookupMomoName(value); }, 400);
        });

        function choosePaidBy(id) {
            var picker = $('select[name="paid_by_id_select"]');
            picker.val(String(id));
            if (picker.selectpicker) {
                picker.selectpicker('val', String(id));
            }
            $('input[name="paid_by_id"]').val(String(id));
        }

        $("#momo-btn").on("click",function() {
            choosePaidBy(8);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('input[name="paying_amount"]').prop('readonly', false);
            $('div.qc').show();
            $('div.debit').hide();
            $('div.credit').show();
            hide();
            showMomoPayer();
        });

        $("#cash-btn").on("click",function() {
            choosePaidBy(1);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('div.qc').show();
            $('div.debit').hide();
            $('div.credit').show();
            hide();
        });

        $("#pay-later-btn").on("click",function() {
            choosePaidBy(9);
            $('input[name="paid_amount"]').val(0);
            $('input[name="paid_amount"]').prop('readonly', true);
            $('div.qc').hide();
            $('div.debit').hide();
            $('div.credit').show();
            hide();
        });

        $("#credit-btn").on("click",function() {
            choosePaidBy(10);
            $('select[name="paid_by_id_select"]').prop('disabled', true);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('input[name="paid_amount"]').prop('readonly', true);
            $('.selectpicker').selectpicker('refresh');
            $('div.qc').show();
            $('div.debit').hide();
            $('div.credit').show();
            hide();
        });

        $("#group-credit-btn").on("click",function() {
            choosePaidBy(11);
            $('select[name="paid_by_id_select"]').prop('disabled', true);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('input[name="paid_amount"]').prop('readonly', true);
            $('.selectpicker').selectpicker('refresh');
            $('div.qc').show();
            $('div.debit').hide();
            $('div.credit').show();
            hide();
        });

        $("#deposit-btn").on("click",function() {
            choosePaidBy(6);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('div.debit').hide();
            // $('div.credit').hide();
            $('div.qc').hide();
            hide();
            deposits();
        });

        $("#point-btn").on("click",function() {
            choosePaidBy(7);
            $('input[name="paid_amount"]').prop('readonly', false);
            $('div.qc').hide();
            $('div.debit').hide();
            // $('div.credit').hide();
            hide();
            pointCalculation();
        });

        $('select[name="paid_by_id_select"]').on("change", function() {
            var id = $(this).val();
            $('input[name="paid_by_id"]').val(id);
            $(".payment-form").off("submit");
            $('input[name="paid_amount"]').prop('readonly', false);

            if($('input[name="paid_amount"]').val() == 0) {
                $('input[name="paid_amount"]').val($('input[name="paying_amount"]').val());
            }

            if(id == 2) {
                $('div.qc').hide();
                $('div.debit').hide();
                giftCard();
            }
            else if (id == 3) {
                $('div.qc').hide();
                $('div.debit').show();
                creditCard();
            }
            else if (id == 9) {
                $('input[name="paid_amount"]').val(0);
                $('input[name="paid_amount"]').prop('readonly', true);
                $('div.qc').hide();
                $('div.debit').hide();
                hide();
            } else if (id == 4) {
                $('div.debit').hide();
                $('div.qc').hide();
                cheque();
            } else {
                hide();
                if(id == 8)
                    showMomoPayer();
                else if(id == 1)
                    $('div.qc').show();
                else if(id == 6) {
                    $('div.qc').hide();
                    $('div.debit').hide();
                    deposits();
                }
                else if(id == 7) {
                    $('div.qc').hide();
                    pointCalculation();
                }
            }
        });

        $('#add-payment select[name="gift_card_id_select"]').on("change", function() {
            var balance = gift_card_amount[$(this).val()] - gift_card_expense[$(this).val()];
            $('#add-payment input[name="gift_card_id"]').val($(this).val());
            if($('input[name="paid_amount"]').val() > balance){
                alert('Amount exceeds card balance! Gift Card balance: '+ balance);
            }
        });

        $('#add-payment input[name="paying_amount"]').on("input", function() {
            change($(this).val(), $('input[name="paid_amount"]').val());
        });

        $('input[name="paid_amount"]').on("input", function() {
            if( $(this).val() > parseFloat($('input[name="paying_amount"]').val()) ) {
                alert('Paying amount cannot be bigger than recieved amount');
                $(this).val('');
            }
            else if( $(this).val() > parseFloat($('#grand-total').text()) ){
                alert('Paying amount cannot be bigger than grand total');
                $(this).val('');
            }

            change( $('input[name="paying_amount"]').val(), $(this).val() );
            var id = $('select[name="paid_by_id_select"]').val();
            if(id == 2){
                var balance = gift_card_amount[$("#gift_card_id_select").val()] - gift_card_expense[$("#gift_card_id_select").val()];
                if($(this).val() > balance)
                    alert('Amount exceeds card balance! Gift Card balance: '+ balance);
            }
            else if(id == 6){
                if( $('input[name="paid_amount"]').val() > deposit[$('#customer_id').val()] )
                    alert('Amount exceeds customer deposit! Customer deposit : '+ deposit[$('#customer_id').val()]);
            }
        });

        $('.transaction-btn-plus').on("click", function() {
            $(this).addClass('d-none');
            $('.transaction-btn-close').removeClass('d-none');
        });

        $('.transaction-btn-close').on("click", function() {
            $(this).addClass('d-none');
            $('.transaction-btn-plus').removeClass('d-none');
        });

        $('.coupon-btn-plus').on("click", function() {
            $(this).addClass('d-none');
            $('.coupon-btn-close').removeClass('d-none');
        });

        $('.coupon-btn-close').on("click", function() {
            $(this).addClass('d-none');
            $('.coupon-btn-plus').removeClass('d-none');
        });

        $(document).on('click', '.qc-btn', function(e) {
            if($(this).data('amount')) {
                if($('.qc').data('initial')) {
                    $('input[name="paying_amount"]').val( $(this).data('amount').toFixed(0) );
                    $('.qc').data('initial', 0);
                }
                else {
                    $('input[name="paying_amount"]').val( (parseFloat($('input[name="paying_amount"]').val()) + $(this).data('amount')).toFixed(0) );
                }
            }
            else
                $('input[name="paying_amount"]').val('0.00');
            change( $('input[name="paying_amount"]').val(), $('input[name="paid_amount"]').val() );
        });

        function change(paying_amount, paid_amount) {
            $("#change").text( parseFloat(paying_amount - paid_amount).toFixed(0) );
        }

        function confirmDelete() {
            if (confirm("Are you sure want to delete?")) {
                return true;
            }
            return false;
        }

        $("#star-product").click(function(e){
            e.preventDefault();
            $.ajax({
                url: '/products/store/model',
                type: "get",
                data:{
                    product_name: $('input[name="product_name"]').val(),
                    product_price: $('input[name="product_price"]').val(),
                    category: $('#product-category').val(),
                    unit: $('#product-unit').val(),
                    profit: $('input[name="profit"]').val(),
                },
                success: function(data){
                    $("#addProduct").modal('hide');
                    addNewProduct(data);
                }
            });
        });

        function ensureProductStockCache(data) {
            if (!Array.isArray(product_warehouse_price)) product_warehouse_price = [];
            if (!Array.isArray(batch_no)) batch_no = [];
            if (!Array.isArray(product_batch_id)) product_batch_id = [];
            if (!Array.isArray(product_expired_date)) product_expired_date = [];
            var code = data[1];
            var idx = product_code.indexOf(code);
            if (idx >= 0) {
                if (typeof data[14] !== 'undefined' && data[14] !== null) {
                    product_qty[idx] = data[14];
                }
                return idx;
            }
            product_code.push(code);
            product_name.push(data[0]);
            product_qty.push(typeof data[14] !== 'undefined' && data[14] !== null ? data[14] : 0);
            product_type.push(data[13] || 'standard');
            product_id.push(data[9]);
            product_list.push(null);
            qty_list.push(null);
            product_warehouse_price.push(null);
            batch_no.push(null);
            product_batch_id.push(null);
            product_expired_date.push(null);
            lims_product_array.push(code + ' (' + data[0] + ')');
            return product_code.length - 1;
        }

        function productSearch(data) {
            var customer_id = posCustomerId();
            var warehouse_id = posWarehouseId();
            if (!customer_id) {
                alert('Please select Customer!');
                return;
            }
            if (!warehouse_id) {
                alert('Please select Warehouse!');
                return;
            }
            if (typeof customer_group_rate === 'undefined' || customer_group_rate === null || isNaN(customer_group_rate)) {
                customer_group_rate = 0;
            }
            var payload = data;
            $.ajax({
                type: 'GET',
                url: '/sales/lims_product_search',
                data: {
                    data: payload,
                    warehouse_id: warehouse_id
                },
                success: function(data) {
                    try {
                        if (!data || data.error || !data[1]) {
                            alert(data && data.error ? data.error : 'Product not found');
                            return;
                        }
                        ensureProductStockCache(data);
                        var flag = 1;
                        $(".product-code").each(function(i) {
                            if ($(this).val() == data[1]) {
                                rowindex = i;
                                var pre_qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val();
                                if(pre_qty)
                                    var qty = parseFloat(pre_qty) + 1;
                                else
                                    var qty = 1;
                                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ') .qty').val(qty);
                                flag = 0;
                                checkQuantity(String(qty), true);
                                flag = 0;
                                localStorage.setItem("tbody-id", $("table.order-list tbody").html());
                            }
                        });
                        $("input[name='product_code_name']").val('');
                        if(flag){
                            addNewProduct(data);
                        }
                    } catch (err) {
                        console.error('POS add product failed:', err);
                        alert('Could not add product: ' + (err && err.message ? err.message : 'unknown error'));
                    }
                },
                error: function(xhr) {
                    var msg = 'Product not found or not available.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.error) {
                        msg = xhr.responseJSON.error;
                    }
                    alert(msg);
                }
            });
        }

        function addNewProduct(data){
            var newRow = $("<tr>");
            var cols = '';
            temp_unit_name = (data[6]).split(',');
            pos = product_code.indexOf(data[1]);
            @if(in_array("price-change", $all_permission))
                cols += '<td class="col-sm-3 product-title"><strong>' + data[0] + '</strong><br>' + data[1] + '<a class="edit-product btn btn-link" data-toggle="modal" data-target="#editModal"><i class="fa fa-pencil-square"></i></a><p>In Stock: <span class="in-stock"></span></p></td>';
            @else
                cols += '<td class="col-sm-3 product-title"><button type="button" class="edit-product btn btn-link"><strong>' + data[0] + '</strong></button><br>' + data[1] + '<p>In Stock: <span class="in-stock"></span></p></td>';
            @endif
            if(data[12]) {
                cols += '<td class="col-sm-2"><input type="text" title="'+product_expired_date[pos]+'" class="form-control batch-no product_expired_date" value="'+batch_no[pos]+'" required/> <input type="hidden" class="product-batch-id" name="product_batch_id[]" value="'+product_batch_id[pos]+'"/> </td>';
            }
            else {
                cols += '<td class="col-sm-2"><input type="text" class="form-control batch-no" disabled/> <input type="hidden" class="product-batch-id" name="product_batch_id[]"/> </td>';
            }
            @if(in_array("price-change", $all_permission))
                cols += '<td class="col-sm-2"><input onchange="changePrice(this)" onkeyup="changePrice(this)" type="number" class="product_price_change form-control" /></td>';
            @else
                cols += '<td class="col-sm-2 product-price"></td>';
            @endif
                cols += '<td class="col-sm-2"><div class="input-group"><span class="input-group-btn"><button type="button" class="btn btn-default minus"><span class="dripicons-minus"></span></button></span><input type="text" name="qty[]" class="form-control qty numkey input-number" step="any" required><span class="input-group-btn"><button type="button" class="btn btn-default plus"><span class="dripicons-plus"></span></button></span></div></td>';
            cols += '<td class="col-sm-2 sub-total"></td>';
            cols += '<td class="col-sm-1"><button type="button" class="ibtnDel btn btn-danger btn-sm"><i class="dripicons-cross"></i></button></td>';
            cols += '<input type="hidden" class="product-code" name="product_code[]" value="' + data[1] + '"/>';
            cols += '<input type="hidden" class="product-id" name="product_id[]" value="' + data[9] + '"/>';
            cols += '<input type="hidden" class="product_price" />';
            cols += '<input type="hidden" class="sale-unit" name="sale_unit[]" value="' + temp_unit_name[0] + '"/>';
            cols += '<input type="hidden" class="net_unit_price" name="net_unit_price[]" />';
            cols += '<input type="hidden" class="discount-value" name="discount[]" />';
            cols += '<input type="hidden" class="tax-rate" name="tax_rate[]" value="' + data[3] + '"/>';
            cols += '<input type="hidden" class="tax-value" name="tax[]" />';
            cols += '<input type="hidden" class="tax-name" value="'+data[4]+'" />';
            cols += '<input type="hidden" class="tax-method" value="'+data[5]+'" />';
            cols += '<input type="hidden" class="sale-unit-operator" value="'+data[7]+'" />';
            cols += '<input type="hidden" class="sale-unit-operation-value" value="'+data[8]+'" />';
            cols += '<input type="hidden" class="subtotal-value" name="subtotal[]" />';

            newRow.append(cols);
            if(keyboard_active==1) {
                $("table.order-list tbody").prepend(newRow).find('.qty').keyboard({usePreview: false, layout: 'custom', display: { 'accept'  : '&#10004;', 'cancel'  : '&#10006;' }, customLayout : {
                        'normal' : ['1 2 3', '4 5 6', '7 8 9','0 {dec} {bksp}','{clear} {cancel} {accept}']}, restrictInput : true, preventPaste : true, autoAccept : true, css: { container: 'center-block dropdown-menu', buttonDefault: 'btn btn-default', buttonHover: 'btn-primary',buttonAction: 'active', buttonDisabled: 'disabled'},});
            }
            else
                $("table.order-list tbody").prepend(newRow);

            rowindex = newRow.index();

            if(!data[11] && product_warehouse_price[pos]) {
                product_price.splice(rowindex, 0, parseFloat(product_warehouse_price[pos] * posCurrencyRate()) + parseFloat(product_warehouse_price[pos] * posCurrencyRate() * customer_group_rate));
            }
            else {
                product_price.splice(rowindex, 0, parseFloat(data[2] * posCurrencyRate()) + parseFloat(data[2] * posCurrencyRate() * customer_group_rate));
            }
            product_discount.splice(rowindex, 0, '0.00');
            tax_rate.splice(rowindex, 0, parseFloat(data[3]));
            tax_name.splice(rowindex, 0, data[4]);
            tax_method.splice(rowindex, 0, data[5]);
            unit_name.splice(rowindex, 0, data[6]);
            unit_operator.splice(rowindex, 0, data[7]);
            unit_operation_value.splice(rowindex, 0, data[8]);
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(1);
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product_price').val(product_price[rowindex]);
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product_price_change').attr("value", product_price[rowindex]);
            localStorageQty.splice(rowindex, 0, 1);
            localStorageProductId.splice(rowindex, 0, data[9]);
            localStorageProductCode.splice(rowindex, 0, data[1]);
            localStorageSaleUnit.splice(rowindex, 0, temp_unit_name[0]);
            localStorageProductDiscount.splice(rowindex, 0, product_discount[rowindex]);
            localStorageTaxRate.splice(rowindex, 0, tax_rate[rowindex].toFixed(2));
            localStorageTaxName.splice(rowindex, 0, data[4]);
            localStorageTaxMethod.splice(rowindex, 0, data[5]);
            localStorageTempUnitName.splice(rowindex, 0, data[6]);
            localStorageSaleUnitOperator.splice(rowindex, 0, data[7]);
            localStorageSaleUnitOperationValue.splice(rowindex, 0, data[8]);
            //put some dummy value
            localStorageNetUnitPrice.splice(rowindex, 0, '0.00');
            localStorageTaxValue.splice(rowindex, 0, '0.00');
            localStorageSubTotalUnit.splice(rowindex, 0, '0.00');
            localStorageSubTotal.splice(rowindex, 0, '0.00');

            localStorage.setItem("localStorageProductId", localStorageProductId);
            localStorage.setItem("localStorageSaleUnit", localStorageSaleUnit);
            localStorage.setItem("localStorageProductCode", localStorageProductCode);
            localStorage.setItem("localStorageTaxName", localStorageTaxName);
            localStorage.setItem("localStorageTaxMethod", localStorageTaxMethod);
            localStorage.setItem("localStorageTempUnitName", localStorageTempUnitName);
            localStorage.setItem("localStorageSaleUnitOperator", localStorageSaleUnitOperator);
            localStorage.setItem("localStorageSaleUnitOperationValue", localStorageSaleUnitOperationValue);
            checkQuantity(1, true);
            localStorage.setItem("tbody-id", $("table.order-list tbody").html());
        }

        function edit(){
            var row_product_name_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('td:nth-child(1)').text();
            $('#modal_header').text(row_product_name_code);
            var product_id = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-id').val();
            $('#product-warehouse-section').html('');
            $('#product-warehouse-table').hide();
            $.ajax({
                url: '/sales/get-batch-products/' + product_id,
                type: "GET",
                success:function(data) {
                    $.each(data, function(key, value) {
                        $('#product-warehouse-table').show();
                        $('#product-warehouse-section').append("<tr> <td>"+ key + 1 +"</td> <td>"+ value.batch_no +"</td> <td>"+ value.expired_date +"</td> <td>"+ value.qty +"</td> </tr>");
                    });
                }
            });

            var qty = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val();
            $('input[name="edit_qty"]').val(qty);

            $('input[name="edit_discount"]').val(parseFloat(product_discount[rowindex]).toFixed(0));

            var tax_name_all = <?php echo json_encode($tax_name_all) ?>;
            pos = tax_name_all.indexOf(tax_name[rowindex]);
            $('select[name="edit_tax_rate"]').val(pos);

            var row_product_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
            pos = product_code.indexOf(row_product_code);
            if(product_type[pos] == 'standard'){
                unitConversion();
                temp_unit_name = (unit_name[rowindex]).split(',');
                temp_unit_name.pop();
                temp_unit_operator = (unit_operator[rowindex]).split(',');
                temp_unit_operator.pop();
                temp_unit_operation_value = (unit_operation_value[rowindex]).split(',');
                temp_unit_operation_value.pop();
                $('select[name="edit_unit"]').empty();
                $.each(temp_unit_name, function(key, value) {
                    $('select[name="edit_unit"]').append('<option value="' + key + '">' + value + '</option>');
                });
                $("#edit_unit").show();
            }
            else{
                row_product_price = product_price[rowindex];
                $("#edit_unit").hide();
            }
            $('input[name="edit_unit_price"]').val(row_product_price.toFixed(0));
            $('.selectpicker').selectpicker('refresh');
        }

        function couponDiscount() {
            var rownumber = $('table.order-list tbody tr:last').index();
            if (rownumber < 0) {
                alert("Please insert product to order table!")
            }
            else if($("#coupon-code").val() != ''){
                valid = 0;
                $.each(coupon_list, function(key, value) {
                    if($("#coupon-code").val() == value['code']){
                        valid = 1;
                        todyDate = <?php echo json_encode(date('Y-m-d'))?>;
                        if(parseFloat(value['quantity']) <= parseFloat(value['used']))
                            alert('This Coupon is no longer available');
                        else if(todyDate > value['expired_date'])
                            alert('This Coupon has expired!');
                        else if(value['type'] == 'fixed'){
                            if(parseFloat($('input[name="grand_total"]').val()) >= value['minimum_amount']) {
                                $('input[name="grand_total"]').val($('input[name="grand_total"]').val() - value['amount']);
                                $('#grand-total').text(parseFloat($('input[name="grand_total"]').val()).toFixed(0));
                                if(!$('input[name="coupon_active"]').val())
                                    alert('Congratulation! You got '+value['amount']+' '+currency+' discount');
                                $(".coupon-check").prop("disabled",true);
                                $("#coupon-code").prop("disabled",true);
                                $('input[name="coupon_active"]').val(1);
                                $("#coupon-modal").modal('hide');
                                $('input[name="coupon_id"]').val(value['id']);
                                $('input[name="coupon_discount"]').val(value['amount']);
                                $('#coupon-text').text(parseFloat(value['amount']).toFixed(0));
                            }
                            else
                                alert('Grand Total is not sufficient for discount! Required '+value['minimum_amount']+' '+currency);
                        }
                        else{
                            var grand_total = $('input[name="grand_total"]').val();
                            var coupon_discount = grand_total * (value['amount'] / 100);
                            grand_total = grand_total - coupon_discount;
                            $('input[name="grand_total"]').val(grand_total);
                            $('#grand-total').text(parseFloat(grand_total).toFixed(0));
                            if(!$('input[name="coupon_active"]').val())
                                alert('Congratulation! You got '+value['amount']+'% discount');
                            $(".coupon-check").prop("disabled",true);
                            $("#coupon-code").prop("disabled",true);
                            $('input[name="coupon_active"]').val(1);
                            $("#coupon-modal").modal('hide');
                            $('input[name="coupon_id"]').val(value['id']);
                            $('input[name="coupon_discount"]').val(coupon_discount);
                            $('#coupon-text').text(parseFloat(coupon_discount).toFixed(0));
                        }
                    }
                });
                if(!valid)
                    alert('Invalid coupon code!');
            }
        }

        function checkQuantity(sale_qty, flag) {
            var row_product_code = $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-code').val();
            pos = product_code.indexOf(row_product_code);
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.in-stock').text(product_qty[pos]);
            localStorageQty[rowindex] = sale_qty;
            localStorage.setItem("localStorageQty", localStorageQty);
            if(product_type[pos] == 'standard') {
                var operator = unit_operator[rowindex].split(',');
                var operation_value = unit_operation_value[rowindex].split(',');
                if(operator[0] == '*')
                    total_qty = sale_qty * operation_value[0];
                else if(operator[0] == '/')
                    total_qty = sale_qty / operation_value[0];
                if (total_qty > parseFloat(product_qty[pos])) {
                    @if(!in_array("zero_stock", $all_permission))
                    alert('Quantity exceeds stock quantity!');
                    if (flag) {
                        sale_qty = sale_qty.substring(0, sale_qty.length - 1);
                        $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(sale_qty);
                        localStorageQty[rowindex] = sale_qty;
                        localStorage.setItem("localStorageQty", localStorageQty);
                        checkQuantity(sale_qty, true);
                    } else {
                        localStorageQty[rowindex] = sale_qty;
                        localStorage.setItem("localStorageQty", localStorageQty);
                        edit();
                        return;
                    }
                    @endif
                }
            }
            else if(product_type[pos] == 'combo'){
                child_id = product_list[pos].split(',');
                child_qty = qty_list[pos].split(',');
                $(child_id).each(function(index) {
                    var position = product_id.indexOf(parseInt(child_id[index]));
                    if( parseFloat(sale_qty * child_qty[index]) > product_qty[position] ) {
                        @if(!in_array("zero_stock", $all_permission))
                        alert('Quantity exceeds stock quantity!');
                        if (flag) {
                            sale_qty = sale_qty.substring(0, sale_qty.length - 1);
                            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(sale_qty);
                        }
                        else {
                            edit();
                            flag = true;
                            return false;
                        }
                        @endif
                    }
                });
            }

            if(!flag){
                $('#editModal').modal('hide');
                $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.qty').val(sale_qty);
            }
            calculateRowProductData(sale_qty);

        }

        function unitConversion() {
            var row_unit_operator = unit_operator[rowindex].slice(0, unit_operator[rowindex].indexOf(","));
            var row_unit_operation_value = unit_operation_value[rowindex].slice(0, unit_operation_value[rowindex].indexOf(","));

            if (row_unit_operator == '*') {
                row_product_price = product_price[rowindex] * row_unit_operation_value;
            } else {
                row_product_price = product_price[rowindex] / row_unit_operation_value;
            }
        }

        function calculateRowProductData(quantity) {

            if(product_type[pos] == 'standard')
                unitConversion();
            else
                row_product_price = product_price[rowindex];

            if (tax_method[rowindex] == 1) {
                var net_unit_price = row_product_price - product_discount[rowindex];
                var tax = net_unit_price * quantity * (tax_rate[rowindex] / 100);
                var sub_total = (net_unit_price * quantity) + tax;

                if(parseFloat(quantity))
                    var sub_total_unit = sub_total / quantity;
                else
                    var sub_total_unit = sub_total;
            }
            else {
                var sub_total_unit = row_product_price - product_discount[rowindex];
                var net_unit_price = (100 / (100 + tax_rate[rowindex])) * sub_total_unit;
                var tax = (sub_total_unit - net_unit_price) * quantity;
                var sub_total = sub_total_unit * quantity;
            }

            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.discount-value').val((product_discount[rowindex] * quantity).toFixed(0));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.tax-rate').val(tax_rate[rowindex].toFixed(2));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.net_unit_price').val(net_unit_price.toFixed(0));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product_price_change').attr("value", net_unit_price.toFixed(0))
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.tax-value').val(tax.toFixed(0));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.product-price').text(sub_total_unit.toFixed(0));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.sub-total').text(sub_total.toFixed(0));
            $('table.order-list tbody tr:nth-child(' + (rowindex + 1) + ')').find('.subtotal-value').val(sub_total.toFixed(0));

            localStorageProductDiscount.splice(rowindex, 1, (product_discount[rowindex] * quantity).toFixed(0));
            localStorageTaxRate.splice(rowindex, 1, tax_rate[rowindex].toFixed(2));
            localStorageNetUnitPrice.splice(rowindex, 1, net_unit_price.toFixed(0));
            localStorageTaxValue.splice(rowindex, 1, tax.toFixed(0));
            localStorageSubTotalUnit.splice(rowindex, 1, sub_total_unit.toFixed(0));
            localStorageSubTotal.splice(rowindex, 1, sub_total.toFixed(0));
            localStorage.setItem("localStorageProductDiscount", localStorageProductDiscount);
            localStorage.setItem("localStorageTaxRate", localStorageTaxRate);
            localStorage.setItem("localStorageNetUnitPrice", localStorageNetUnitPrice);
            localStorage.setItem("localStorageTaxValue", localStorageTaxValue);
            localStorage.setItem("localStorageSubTotalUnit", localStorageSubTotalUnit);
            localStorage.setItem("localStorageSubTotal", localStorageSubTotal);

            calculateTotal();
        }

        function calculateTotal() {
            //Sum of quantity
            var total_qty = 0;
            $("table.order-list tbody .qty").each(function(index) {
                if ($(this).val() == '') {
                    total_qty += 0;
                } else {
                    total_qty += parseFloat($(this).val());
                }
            });
            $('input[name="total_qty"]').val(total_qty);

            //Sum of discount
            var total_discount = 0;
            $("table.order-list tbody .discount-value").each(function() {
                total_discount += parseFloat($(this).val());
            });

            $('input[name="total_discount"]').val(total_discount.toFixed(0));

            //Sum of tax
            var total_tax = 0;
            $(".tax-value").each(function() {
                total_tax += parseFloat($(this).val());
            });

            $('input[name="total_tax"]').val(total_tax.toFixed(0));

            //Sum of subtotal
            var total = 0;
            $(".sub-total").each(function() {
                total += parseFloat($(this).text());
            });
            $('input[name="total_price"]').val(total.toFixed(0));

            calculateGrandTotal();
        }

        function getOrderTaxRateTotal() {
            var totalRate = 0;
            $('.order-tax-checkbox:checked').each(function() {
                totalRate += parseFloat($(this).val()) || 0;
            });
            return totalRate;
        }

        function calculateGrandTotal() {
            var item = $('table.order-list tbody tr:last').index();
            var total_qty = parseFloat($('input[name="total_qty"]').val());
            var subtotal = parseFloat($('input[name="total_price"]').val());
            var order_tax_rate_total = getOrderTaxRateTotal();
            localStorage.setItem("order-tax-rate-select", order_tax_rate_total);
            $('#order-tax-rate-value').val(order_tax_rate_total.toFixed(2));
            var order_discount = parseFloat($('input[name="order_discount"]').val());
            if (!order_discount)
                order_discount = 0.00;
            $("#discount").text(order_discount.toFixed(0));

            var shipping_cost = parseFloat($('input[name="shipping_cost"]').val());
            if (!shipping_cost)
                shipping_cost = 0.00;

            item = ++item + '(' + total_qty + ')';
            var order_tax = (subtotal - order_discount) * (order_tax_rate_total / 100);
            var grand_total = (subtotal + order_tax + shipping_cost) - order_discount;
            $('input[name="grand_total"]').val(grand_total.toFixed(0));

            couponDiscount();
            var coupon_discount = parseFloat($('input[name="coupon_discount"]').val());
            if (!coupon_discount)
                coupon_discount = 0.00;
            grand_total -= coupon_discount;

            $('#item').text(item);
            $('input[name="item"]').val($('table.order-list tbody tr:last').index() + 1);
            $('#subtotal').text(subtotal.toFixed(0));
            $('#tax').text(order_tax.toFixed(0));
            $('input[name="order_tax"]').val(order_tax.toFixed(0));
            $('#shipping-cost').text(shipping_cost.toFixed(0));
            $('#grand-total').text(grand_total.toFixed(0));
            $('input[name="grand_total"]').val(grand_total.toFixed(0));
        }

        function hide() {
            $(".card-element").hide();
            $(".card-errors").hide();
            $(".cheque").hide();
            $(".gift-card").hide();
            $(".momo-payer").hide();
            $('input[name="cheque_no"]').attr('required', false);
        }

        function giftCard() {
            $(".gift-card").show();
            $.ajax({
                url: '/sales/get_gift_card',
                type: "GET",
                dataType: "json",
                success:function(data) {
                    $('#add-payment select[name="gift_card_id_select"]').empty();
                    $.each(data, function(index) {
                        gift_card_amount[data[index]['id']] = data[index]['amount'];
                        gift_card_expense[data[index]['id']] = data[index]['expense'];
                        $('#add-payment select[name="gift_card_id_select"]').append('<option value="'+ data[index]['id'] +'">'+ data[index]['card_no'] +'</option>');
                    });
                    $('.selectpicker').selectpicker('refresh');
                    $('.selectpicker').selectpicker();
                }
            });
            $(".card-element").hide();
            $(".card-errors").hide();
            $(".cheque").hide();
            $('input[name="cheque_no"]').attr('required', false);
        }

        function cheque() {
            $(".cheque").show();
            $('input[name="cheque_no"]').attr('required', true);
            $(".card-element").hide();
            $(".card-errors").hide();
            $(".gift-card").hide();
        }

        function creditCard() {
            $.getScript( "public/vendor/stripe/checkout.js" );
            $(".card-element").show();
            $(".card-errors").show();
            $(".cheque").hide();
            $(".gift-card").hide();
            $('input[name="cheque_no"]').attr('required', false);
        }

        function deposits() {
            if($('input[name="paid_amount"]').val() > deposit[$('#customer_id').val()]){
                alert('Amount exceeds customer deposit! Customer deposit : '+ deposit[$('#customer_id').val()]);
            }
            $('input[name="cheque_no"]').attr('required', false);
            $('#add-payment select[name="gift_card_id_select"]').attr('required', false);
        }

        function pointCalculation() {
            paid_amount = $('input[name=paid_amount]').val();
            required_point = Math.ceil(paid_amount / reward_point_setting['per_point_amount']);
            if(required_point > points[$('#customer_id').val()]) {
                alert('Customer does not have sufficient points. Available points: '+points[$('#customer_id').val()]);
            }
            else {
                $("input[name=used_points]").val(required_point);
            }
        }

        function cancel(rownumber) {
            while(rownumber >= 0) {
                product_price.pop();
                product_discount.pop();
                tax_rate.pop();
                tax_name.pop();
                tax_method.pop();
                unit_name.pop();
                unit_operator.pop();
                unit_operation_value.pop();
                $('table.order-list tbody tr:last').remove();
                rownumber--;
            }
            $('input[name="shipping_cost"]').val('');
            $('input[name="order_discount"]').val('');
            $('select[name="order_tax_rate_select"]').val(0);
            $('.order-tax-checkbox').prop('checked', false);
            $('#order-tax-rate-value').val('0');
            calculateTotal();
        }

        function confirmCancel() {
            var audio = $("#mysoundclip2")[0];
            audio.play();
            if (confirm("Are you sure want to cancel?")) {
                cancel($('table.order-list tbody tr:last').index());
            }
            return false;
        }

        $(document).on('submit', '.payment-form', function(e) {
            var rownumber = $('table.order-list tbody tr:last').index();
            if ($('#pos-pay-mode').val() === 'split') {
                var rows = 0;
                $('#pos-split-body .pos-split-amount').each(function () { if (posMoney($(this).val()) > 0) rows++; });
                if (rows < 2) {
                    alert('Add at least two numbers and amounts.');
                    e.preventDefault();
                    $('#submit-btn').prop('disabled', false);
                    return;
                }
                if (posSplitSum() - posMoney($('input[name="paying_amount"]').val()) > 0.01) {
                    alert('The split is more than the bill.');
                    e.preventDefault();
                    $('#submit-btn').prop('disabled', false);
                    return;
                }
                $('input[name="paid_amount"]').val(posSplitSum().toFixed(0));
            }
            if (rownumber < 0) {
                alert("Please insert product to order table!")
                e.preventDefault();
            }
            else if( parseFloat( $('input[name="paying_amount"]').val() ) < parseFloat( $('input[name="paid_amount"]').val() ) ){
                alert('Paying amount cannot be bigger than recieved amount');
                e.preventDefault();
            }
            if (!$('input[name="paid_by_id"]').val()) {
                $('input[name="paid_by_id"]').val($('select[name="paid_by_id_select"]').val() || '1');
            }
            var checkoutKey = $('input[name="checkout_key"]');
            if (checkoutKey.length && !checkoutKey.val()) {
                checkoutKey.val('pos-' + Date.now().toString(16) + Math.random().toString(16).slice(2));
            }
            $('input[name="debit"]').val($('select[name="debit_select"]').val());
            $('input[name="credit"]').val($('select[name="credit_select"]').val());
            $('input[name="order_tax_rate"]').val($('#order-tax-rate-value').val());

        });

        $('#product-table').DataTable( {
            "order": [],
            'pageLength': product_row_number,
            'language': {
                'paginate': {
                    'previous': '<i class="fa fa-angle-left"></i>',
                    'next': '<i class="fa fa-angle-right"></i>'
                }
            },
            dom: 'tp'
        });
    </script>
@endsection
@section('scripts')
    <script type="text/javascript" src="https://js.stripe.com/v3/"></script>
    <script type="text/javascript">
        $(function () {
            $('#pos-menu-toggle').on('click', function (e) {
                e.preventDefault();
                $('#sidebar-toggle-btn').trigger('click');
            });
        });
    </script>
@endsection
