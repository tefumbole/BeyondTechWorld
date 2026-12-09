    <!DOCTYPE html>
    <html>
      <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        @if(!Route::is('whatsapp.chats'))
        <link rel="icon" type="image/png" href="{{url('public/logo', $general_setting->site_logo)}}" />
        @endif
          @if(\App\Support\MaiHost::is() && Route::is('whatsapp.chats', 'whatsapp.mai.inbox'))
            <title>Whats MAI</title>
          @elseif(!Route::is('report.customer'))
            <title>{{$general_setting->site_title}}</title>
          @else
              <title>Customer Name: {{ $customer_name }}</title>
          @endif
        <meta name="description" content="">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        <meta name="robots" content="all,follow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @if(\App\Support\MaiHost::is() && Route::is('whatsapp.chats', 'whatsapp.mai.inbox'))
        <meta name="theme-color" content="#0b3d91">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Whats MAI">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta property="og:title" content="Whats MAI">
        <meta property="og:image" content="{{ url('public/whatsapp-hub/mai-512.png') }}">
        <link rel="icon" type="image/png" href="{{ url('public/whatsapp-hub/mai-192.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ url('public/whatsapp-hub/mai-180.png') }}">
        <link rel="manifest" href="{{ url('public/whatsapp-hub.webmanifest') }}">
        @else
        <link rel="manifest" href="{{url('manifest.json')}}">
        @endif
        <!-- Bootstrap CSS-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap-toggle/css/bootstrap-toggle.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap-datepicker.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/jquery-timepicker/jquery.timepicker.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/awesome-bootstrap-checkbox.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap-select.min.css') ?>" type="text/css">
        <!-- Font Awesome CSS-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/font-awesome/css/font-awesome.min.css') ?>" type="text/css">
        <!-- Drip icon font-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/dripicons/webfont.css') ?>" type="text/css">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:400,500,700&display=swap" media="print" onload="this.media='all'">
        <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:400,500,700&display=swap"></noscript>
        <!-- jQuery Circle-->
        <link rel="stylesheet" href="<?php echo asset('public/css/grasp_mobile_progress_circle-1.0.0.min.css') ?>" type="text/css">
        <!-- Custom Scrollbar-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css') ?>" type="text/css">

        @if(optional(Route::current())->getName() != '/')
        <!-- date range stylesheet-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/daterange/css/daterangepicker.min.css') ?>" type="text/css">
        <!-- table sorter stylesheet-->
        <link rel="stylesheet" type="text/css" href="<?php echo asset('public/vendor/datatable/dataTables.bootstrap4.min.css') ?>">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/fixedheader/3.1.6/css/fixedHeader.bootstrap.min.css">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.min.css">
        @endif

        <link rel="stylesheet" href="<?php echo asset('public/css/style.default.css') ?>" id="theme-stylesheet" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/css/dropzone.css') ?>">
        <link rel="stylesheet" href="<?php echo asset('public/css/custom.css') ?>">


        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery-ui.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/bootstrap-datepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery.timepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/popper.js/umd/popper.min.js') ?>">
        </script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap/js/bootstrap.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap-toggle/js/bootstrap-toggle.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap/js/bootstrap-select.min.js') ?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/js/grasp_mobile_progress_circle-1.0.0.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery.cookie/jquery.cookie.js') ?>">
        </script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/chart.js/Chart.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/js/charts-custom.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery-validation/jquery.validate.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js')?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/js/front.js') ?>?v={{ \App\Support\AppVersion::erp() }}-{{ @filemtime(public_path('js/front.js')) }}"></script>

        @if(optional(Route::current())->getName() != '/')
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/moment.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/knockout-3.4.2.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/daterangepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/tinymce/js/tinymce/tinymce.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/js/dropzone.js') ?>"></script>

        <!-- table sorter js-->
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/pdfmake.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/vfs_fonts.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/jquery.dataTables.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.bootstrap4.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.buttons.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.bootstrap4.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.colVis.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.html5.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.print.min.js') ?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/sum().js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.checkboxes.min.js') ?>"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/fixedheader/3.1.6/js/dataTables.fixedHeader.min.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.min.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/responsive.bootstrap.min.js"></script>
        @endif

        <!-- Custom stylesheet - for your changes-->
        <link rel="stylesheet" href="<?php echo asset('public/css/custom-'.$general_setting->theme) ?>" type="text/css" id="custom-style">
        <link rel="stylesheet" href="<?php echo asset('public/css/beyond-shell.css') ?>?v={{ \App\Support\AppVersion::erp() }}" type="text/css">
        @if(Route::is('asset.*', 'assetCategory.*', 'region.*', 'station.*', 'donor.*', 'expense_asset.*', 'activity_asset.*'))
        <link rel="stylesheet" href="<?php echo asset('public/css/fixed-assets.css') ?>?v={{ \App\Support\AppVersion::erp() }}" type="text/css">
        @endif
      </head>

      <body onload="myFunction()" class="{{ trim(((Route::is('whatsapp.chats', 'whatsapp.mai.inbox') || \App\Support\MaiHost::is()) ? 'whatsapp-hub-app' : '').' '.(Route::is('asset.*', 'assetCategory.*', 'region.*', 'station.*', 'donor.*', 'expense_asset.*', 'activity_asset.*') ? 'fixed-assets-app' : '')) }}">
        <div id="loader" style="display:none"></div>
          <!-- Side Navbar -->
          <nav class="side-navbar">
            <div class="side-navbar-wrapper">
              @php
                  $brandTitle = $general_setting->site_title ?? config('app.name', 'Application');
                  $cloudTenant = app(\App\Services\Cloud\CloudTenantContext::class)->tenant();
                  if ($cloudTenant && $cloudTenant->type === \App\Cloud\CloudTenantType::CUSTOMER) {
                      $brandTitle = $cloudTenant->system_name ?: $cloudTenant->name;
                  }
                  $userInitial = strtoupper(substr(Auth::user()->name, 0, 1));
              @endphp
              <div class="sidebar-brand-block">
                  <div class="sidebar-brand-header">
                      <div class="sidebar-brand-text">
                          <a href="{{ \App\Support\MaiHost::is() ? url('/whatsapp-mai/inbox') : url('/admin') }}" class="sidebar-brand-title" style="text-decoration:none; display:block;">{{ $brandTitle }}</a>
                      </div>
                      <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Close menu">&times;</button>
                  </div>
              </div>
                @include('layout.partials.menu_search')
                <div class="main-menu">
                    @php $__sideMenuOrder = \App\Support\SiteMenu::sideOrder(); @endphp
                    <style>
                        #side-main-menu { display: flex; flex-direction: column; align-items: stretch; }
                        #side-main-menu > li { order: 800; flex-shrink: 0; width: 100%; }
                        @foreach($__sideMenuOrder as $__sideIndex => $__sideKey)
                        #side-main-menu > li[data-nav-key="{{ $__sideKey }}"] { order: {{ (int) $__sideIndex }}; }
                        @endforeach
                        #side-main-menu > li[data-nav-key="travel"] { order: 9999; }
                    </style>
                    <ul id="side-main-menu" class="side-menu list-unstyled">
                        @if(\App\Support\MaiHost::is())
                            @include('layout.mai_services')
                        @else
                        @php
                            $beyHeld = isset($all_permission) && is_array($all_permission) ? $all_permission : [];
                            $beyFull = in_array((int) Auth::user()->role_id, [1, 2], true);
                            $beyCan = function ($name) use ($beyHeld, $beyFull) {
                                return $beyFull || in_array($name, $beyHeld, true);
                            };
                        @endphp
                        @if($beyCan('dashboard'))
                            <li id="sidebar-dashboard" data-nav-key="dashboard"><a href="{{ \App\Support\InternCompliance::dashboardUrl(Auth::user()) }}" data-nav-key="dashboard"> <i class="dripicons-meter"></i><span>{{ __('file.dashboard') }}</span></a></li>
                        @endif
                        @if($beyCan('site-content'))
                            <li data-nav-key="site-content"><a href="{{ url('/admin/site-content') }}" data-nav-key="site-content"> <i class="dripicons-web"></i><span>Site Content</span></a></li>
                        @endif
                        @if($beyCan('subscriptions'))
                            <li data-nav-key="subscriptions"><a href="{{ route('cloud.admin') }}" data-nav-key="subscriptions"> <i class="dripicons-card"></i><span>Subscriptions</span></a></li>
                        @endif
                        @if($beyCan('leaders'))
                            <li data-nav-key="leaders"><a href="{{ url('/admin/leaders') }}" data-nav-key="leaders"> <i class="dripicons-user-group"></i><span>About Us Leaders</span></a></li>
                        @endif
                        @if($beyCan('reviews'))
                            <li data-nav-key="reviews"><a href="{{ url('/admin/reviews') }}" data-nav-key="reviews"> <i class="dripicons-star"></i><span>Reviews</span></a></li>
                        @endif
                        @if($beyCan('antivirus'))
                            <li data-nav-key="antivirus" class="{{ request()->is('admin/antivirus*') ? 'active' : '' }}"><a href="{{ url('/admin/antivirus') }}" data-nav-key="antivirus"> <i class="dripicons-document"></i><span>Antivirus</span></a></li>
                        @endif
                        <?php
                        $role = \Spatie\Permission\Models\Role::find(Auth::user()->role_id);
                        if (! $role) {
                            $role = (object) ['id' => Auth::user()->role_id, 'name' => '', 'permissions' => collect()];
                        }
                        if (!isset($all_permission) || !is_array($all_permission)) {
                            $all_permission = [];
                        }
                        if (empty($all_permission) && $role) {
                            foreach ($role->permissions as $permission) {
                                $all_permission[] = $permission->name;
                            }
                        }
                        $category_permission_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'category'],
                                ['role_id', $role->id] ])->first();
                        $index_permission = DB::table('permissions')->where('name', 'products-index')->first();
                        $index_permission_active = $index_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $print_barcode = DB::table('permissions')->where('name', 'print_barcode')->first();
                        $print_barcode_active = $print_barcode ? DB::table('role_has_permissions')->where([
                            ['permission_id', $print_barcode->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $stock_count = DB::table('permissions')->where('name', 'stock_count')->first();
                        $stock_count_active = $stock_count ? DB::table('role_has_permissions')->where([
                            ['permission_id', $stock_count->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $adjustment = DB::table('permissions')->where('name', 'adjustment')->first();
                        $adjustment_active = $adjustment ? DB::table('role_has_permissions')->where([
                            ['permission_id', $adjustment->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($category_permission_active || $index_permission_active || $print_barcode_active || $stock_count_active || $adjustment_active)
                            <li class="has-product-nav" data-nav-key="product">
                                <a href="{{ $index_permission_active ? route('products.index') : '#product' }}" data-nav-key="product"> <i class="dripicons-list"></i><span>{{__('file.product')}}</span></a>
                                <a href="#product" class="product-submenu-toggle" data-toggle="collapse" aria-expanded="false" aria-label="Open product menu"><i class="dripicons-chevron-down"></i></a>
                                <ul id="product" class="collapse list-unstyled ">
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
                                    @if($category_permission_active)
                                        <li id="category-menu"><a href="{{route('category.index')}}">{{__('file.category')}}</a></li>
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
                            <li data-nav-key="purchase"><a href="#purchase" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-card"></i><span>{{trans('file.Purchase')}}</span></a>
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
                            <li data-nav-key="sale"><a href="#sale" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-cart"></i><span>{{trans('file.Sale')}}</span></a>
                                <ul id="sale" class="collapse list-unstyled ">
                                    @if($sale_index_permission_active)
                                        <li id="sale-list-menu"><a href="{{route('sales.index')}}">{{trans('file.Sale List')}}</a></li>
                                        @if($sale_add_permission_active)
                                            <li><a href="{{route('sale.pos')}}">POS</a></li>
                                            <li id="sale-create-menu"><a href="{{route('sales.create')}}">{{trans('file.Add Sale')}}</a></li>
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
                                        <li id="delivery-pending-menu"><a href="{{route('delivery.index', ['filter' => 'pending'])}}">Delivery Sign.. Pending</a></li>
                                        <li id="delivery-signed-menu"><a href="{{route('delivery.index', ['filter' => 'signed'])}}">Signed Delivery</a></li>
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
                            <?php
                                $booking_list_count = \App\Booking::query()->count();
                                $booking_request_count = \App\Booking::where('is_frontend', 1)->where('booking_status', 2)->count();
                                $booking_awaiting_count = \App\BookingContract::where('review_status', \App\BookingContract::STATUS_PENDING_CLIENT)->count();
                                $booking_pending_review_count = \App\BookingContract::where('review_status', \App\BookingContract::STATUS_PENDING_REVIEW)->count();
                                $booking_reminder_count = 0;
                                try {
                                    if (\Illuminate\Support\Facades\Schema::hasTable('booking_reminders')) {
                                        $booking_reminder_count = \App\BookingReminder::whereDate('remind_at', '>=', now()->toDateString())
                                            ->whereDate('remind_at', '<=', now()->addDays(3)->toDateString())
                                            ->count();
                                    }
                                } catch (\Throwable $e) {
                                    $booking_reminder_count = 0;
                                }
                            ?>
                            <li data-nav-key="booking"><a href="#booking" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-exchange"></i><span>{{trans('file.Booking Module')}}</span></a>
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
                                        <li id="booking-index-menu"><a href="{{route('booking.index')}}">Booking List
                                                @if($booking_list_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_list_count }}">{{ $booking_list_count > 99 ? '99+' : $booking_list_count }}</span>@endif
                                            </a></li>
                                        <li id="booking-requests-menu">
                                            <a href="{{route('booking.requests')}}">Booking Request
                                                @if($booking_request_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_request_count }}">{{ $booking_request_count > 99 ? '99+' : $booking_request_count }}</span>@endif
                                            </a>
                                        </li>
                                        <li id="booking-product-menu"><a href="{{route('booking.product')}}">Booked Products</a></li>
                                        <li id="booking-reminders-menu">
                                            <a href="{{route('booking.reminders')}}">Booking Reminder
                                                @if($booking_reminder_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_reminder_count }}">{{ $booking_reminder_count > 99 ? '99+' : $booking_reminder_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_awaiting_signature', $all_permission))
                                        <li id="booking-awaiting-menu">
                                            <a href="{{route('booking.awaiting-signature')}}">Awaiting Signature
                                                @if($booking_awaiting_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_awaiting_count }}">{{ $booking_awaiting_count > 99 ? '99+' : $booking_awaiting_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_pending_review', $all_permission))
                                        <li id="booking-pending-menu">
                                            <a href="{{route('booking.pending-review')}}">Pending Review
                                                @if($booking_pending_review_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_pending_review_count }}">{{ $booking_pending_review_count > 99 ? '99+' : $booking_pending_review_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_signed_contracts', $all_permission))
                                        <li id="booking-signed-menu"><a href="{{route('booking.signed-contracts')}}">Signed Contracts</a></li>
                                    @endif
                                    @if(in_array('booking_index', $all_permission) || in_array('booking_goods_received', $all_permission))
                                        <li id="booking-goods-received-menu"><a href="{{route('booking.goods-received')}}">Goods Received</a></li>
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
                        $events_module_permission = DB::table('permissions')->where('name', 'events_module')->first();
                        $events_module_active = $events_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $events_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        <?php
                        $permissions_module = DB::table('permissions')->where('name', 'permissions_module')->first();
                        $permissions_module_active = $permissions_module ? DB::table('role_has_permissions')->where([
                            ['permission_id', $permissions_module->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        $perm_pending_count = 0;
                        try {
                            if (\Illuminate\Support\Facades\Schema::hasTable('staff_permissions')) {
                                $perm_pending_count = \App\StaffPermission::where('status', 'pending')->count();
                            }
                        } catch (\Throwable $e) {
                            $perm_pending_count = 0;
                        }
                        ?>
                        <?php
                        $hrm_for_perms = DB::table('permissions')->where('name', 'hrm')->first();
                        $hrm_for_perms_active = $hrm_for_perms ? DB::table('role_has_permissions')->where([
                            ['permission_id', $hrm_for_perms->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @php
                            $permissionItems = ['permissions_module','permissions-awaiting','permissions-approved','permissions-denied','permissions-list'];
                            if (! $permissions_module_active) {
                                $permissions_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], $permissionItems);
                            }
                        @endphp
                        @if($permissions_module_active || $hrm_for_perms_active)
                            <li data-nav-key="permissions"><a href="#staff-permissions" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-checkmark"></i><span>Permissions</span></a>
                                <ul id="staff-permissions" class="collapse list-unstyled ">
                                    @if($hrm_for_perms_active || \App\Support\RolePermissionMenu::visible($all_permission ?? [], 'permissions-awaiting', 'permissions_module', $permissionItems))
                                    <li id="perm-requests-menu">
                                        <a href="{{ route('permissions.requests') }}">Awaiting Approval
                                            @if($perm_pending_count > 0)<span class="beyond-attention-badge" data-count="{{ $perm_pending_count }}">{{ $perm_pending_count > 99 ? '99+' : $perm_pending_count }}</span>@endif
                                        </a>
                                    </li>
                                    @endif
                                    @if($hrm_for_perms_active || \App\Support\RolePermissionMenu::visible($all_permission ?? [], 'permissions-approved', 'permissions_module', $permissionItems))
                                    <li id="perm-approved-menu"><a href="{{ route('permissions.approved') }}">Approved Permissions</a></li>
                                    @endif
                                    @if($hrm_for_perms_active || \App\Support\RolePermissionMenu::visible($all_permission ?? [], 'permissions-denied', 'permissions_module', $permissionItems))
                                    <li id="perm-denied-menu"><a href="{{ route('permissions.denied') }}">Denied Permissions</a></li>
                                    @endif
                                    @if($hrm_for_perms_active || \App\Support\RolePermissionMenu::visible($all_permission ?? [], 'permissions-list', 'permissions_module', $permissionItems))
                                    <li id="perm-list-menu"><a href="{{ route('permissions.index') }}">Permissions Listings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @if($events_module_active)
                            <li data-nav-key="events"><a href="#events-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-calendar"></i><span>Events</span></a>
                                <ul id="events-module" class="collapse list-unstyled ">
                                    @if(in_array('events.view', $all_permission))
                                        <li id="events-dashboard-menu"><a href="{{ route('events.dashboard') }}">Events Dashboard</a></li>
                                        <li id="events-calendar-menu"><a href="{{ route('events.calendar') }}">Event Calendar</a></li>
                                    @endif
                                    @if(in_array('events.view', $all_permission))
                                        <li id="events-timesheets-menu"><a href="{{ route('events.timesheets.index') }}">Event Timesheets</a></li>
                                        <li id="events-payments-menu"><a href="{{ route('events.payments.index') }}">Payment requests</a></li>
                                        <li id="events-reminders-menu"><a href="{{ route('events.reminders.index') }}">Event Reminders</a></li>
                                    @endif
                                    @if(in_array('events.settings', $all_permission))
                                        <li id="events-settings-menu"><a href="{{ route('events.settings.categories') }}">Event Settings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $invitations_module_permission = DB::table('permissions')->where('name', 'invitations_module')->first();
                        $invitations_module_active = $invitations_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $invitations_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        if (! $invitations_module_active && in_array('invitations.view', $all_permission ?? [])) {
                            $invitations_module_active = true;
                        }
                        if (! $invitations_module_active) {
                            foreach (['online_invitation_category','online_invitation_template','online_invitation_event','online_invitation_send_invitation'] as $oiPerm) {
                                if (in_array($oiPerm, $all_permission ?? [])) {
                                    $invitations_module_active = true;
                                    break;
                                }
                            }
                        }
                        if (! $invitations_module_active && in_array($role->id ?? 0, [1, 2])) {
                            $invitations_module_active = true;
                        }
                        ?>
                        @if($invitations_module_active)
                            @php
                                $oi_cat = in_array('online_invitation_category', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_tpl = in_array('online_invitation_template', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_evt = in_array('online_invitation_event', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_send = in_array('online_invitation_send_invitation', $all_permission ?? [])
                                    || in_array('invitations.view', $all_permission ?? [])
                                    || in_array($role->id ?? 0, [1, 2]);
                            @endphp
                            @if($oi_cat || $oi_tpl || $oi_evt || $oi_send)
                            <li data-nav-key="invitations"><a href="#online_invitation" data-nav-key="invitations" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-ticket"></i><span>Digital Invitations</span></a>
                                <ul id="online_invitation" class="collapse list-unstyled ">
                                    @if($oi_cat)
                                        <li id="online-invitation-category-menu"><a href="{{ route('online_invitation.categories.index') }}">Categories</a></li>
                                    @endif
                                    @if($oi_tpl)
                                        <li id="online-invitation-template-menu"><a href="{{ route('online_invitation.templates.index') }}">Templates</a></li>
                                    @endif
                                    @if($oi_evt)
                                        <li id="online-invitation-event-menu"><a href="{{ route('online_invitation.events.index') }}">Events</a></li>
                                    @endif
                                    @if($oi_send)
                                        <li id="online-invitation-invitation-menu"><a href="{{ route('online_invitation.invitations.index') }}">All Invitations</a></li>
                                        <li id="online-invitation-invitation-awaiting-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=awaiting_sending">Awaiting Sending</a></li>
                                        <li id="online-invitation-invitation-sent-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=sent">Sent</a></li>
                                        <li id="online-invitation-invitation-used-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=used">Used</a></li>
                                        <li id="online-invitation-invitation-failed-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=failed">Failed</a></li>
                                        <li id="online-invitation-attending-menu"><a href="{{ route('online_invitation.invitations.attending') }}">Attending</a></li>
                                        <li id="online-invitation-request-links-menu"><a href="{{ route('online_invitation.request_links.index') }}">Request Links</a></li>
                                        <li id="online-invitation-reminders-menu"><a href="{{ route('online_invitation.reminders.index') }}">Reminders</a></li>
                                        <li id="online-invitation-queued-menu"><a href="{{ route('online_invitation.queued') }}">Queued Messages</a></li>
                                        <li id="online-invitation-create-menu"><a href="{{ route('online_invitation.invitations.create') }}">Create Invitation</a></li>
                                    @endif
                                </ul>
                            </li>
                            @endif
                        @endif
                        <?php
                        $tasks_module_permission = DB::table('permissions')->where('name', 'tasks_module')->first();
                        $tasks_module_active = $tasks_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $tasks_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @php
                            if (! $tasks_module_active) {
                                $tasks_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], ['tasks_module','tasks.view','tasks.create','tasks.edit','tasks.delete','tasks.settings']);
                            }
                        @endphp
                        @if($tasks_module_active)
                            <li data-nav-key="tasks"><a href="#tasks-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-checklist"></i><span>Task Manager</span></a>
                                <ul id="tasks-module" class="collapse list-unstyled ">
                                    @if(in_array('tasks.view', $all_permission))
                                        <li id="tasks-dashboard-menu"><a href="{{ route('tasks.dashboard') }}">Task Dashboard</a></li>
                                        <li id="tasks-list-menu"><a href="{{ route('tasks.index') }}">All Tasks</a></li>
                                        <li id="tasks-scheduled-menu"><a href="{{ route('tasks.scheduled') }}">Scheduled</a></li>
                                        <li id="tasks-reminders-menu"><a href="{{ route('tasks.reminders') }}">Reminders</a></li>
                                        <li id="tasks-pending-menu"><a href="{{ route('tasks.pending') }}">Pending Acceptances</a></li>
                                    @endif
                                    @if(in_array('tasks.create', $all_permission))
                                        <li id="tasks-create-menu"><a href="{{ route('tasks.create') }}">Create Task</a></li>
                                    @endif
                                    @if(in_array('tasks.settings', $all_permission))
                                        <li id="tasks-settings-menu"><a href="{{ route('tasks.settings') }}">Task Settings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $jobs_module_permission = \Spatie\Permission\Models\Permission::where('name', 'jobs_module')->first();
                            $jobs_module_active = $role && $jobs_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $jobs_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @php
                            $jobItems = ['jobs_module','jobs-applicants','jobs-postings','jobs.create','jobs.edit','jobs.delete','jobs-internships','jobs-applications','jobs-awaiting','jobs-selected','jobs-rejected'];
                            if (! $jobs_module_active) {
                                $jobs_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], $jobItems);
                            }
                        @endphp
                        @if($jobs_module_active)
                            <li data-nav-key="jobs"><a href="#jobs-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-briefcase"></i><span>Job Board</span></a>
                                <ul id="jobs-module" class="collapse list-unstyled ">
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-applicants', 'jobs_module', $jobItems))
                                    <li id="jobs-applicants-menu"><a href="{{ route('jobs.applicants') }}">Interns</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-postings', 'jobs_module', $jobItems))
                                    <li id="jobs-list-menu"><a href="{{ route('jobs.index') }}">Job Postings</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs.create', 'jobs_module', $jobItems))
                                    <li id="jobs-create-menu"><a href="{{ route('jobs.create') }}">Add Job</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-internships', 'jobs_module', $jobItems))
                                    <li id="jobs-create-intern-menu"><a href="{{ route('jobs.createInternship') }}">Add Internship</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-applications', 'jobs_module', $jobItems))
                                    <li id="jobs-apps-menu"><a href="{{ route('jobs.applications') }}">All Applications</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-awaiting', 'jobs_module', $jobItems))
                                    <li id="jobs-awaiting-menu"><a href="{{ route('jobs.awaiting') }}">Awaiting Approval</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-selected', 'jobs_module', $jobItems))
                                    <li id="jobs-selected-menu"><a href="{{ route('jobs.selected') }}">Selected</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'jobs-rejected', 'jobs_module', $jobItems))
                                    <li id="jobs-rejected-menu"><a href="{{ route('jobs.rejected') }}">Rejected</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $hotspot_module_permission = \Spatie\Permission\Models\Permission::where('name', 'hotspot_module')->first();
                            $hotspot_module_active = $role && $hotspot_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $hotspot_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @php
                            $hotspotItems = ['hotspot_module','hotspot-dashboard','hotspot-locations','hotspot-packages','hotspot-routers','hotspot-sessions','hotspot-vouchers','hotspot-reports','hotspot-guide'];
                            if (! $hotspot_module_active) {
                                $hotspot_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], $hotspotItems);
                            }
                        @endphp
                        @if($hotspot_module_active)
                            <li data-nav-key="hotspot"><a href="#hotspot-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-device-mobile"></i><span>Hotspot</span></a>
                                <ul id="hotspot-module" class="collapse list-unstyled ">
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-dashboard', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-dashboard-menu"><a href="{{ route('hotspot.dashboard') }}">Dashboard</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-locations', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-locations-menu"><a href="{{ route('hotspot.locations') }}">Locations</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-packages', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-packages-menu"><a href="{{ route('hotspot.packages') }}">Packages</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-routers', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-routers-menu"><a href="{{ route('hotspot.routers') }}">Routers</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-sessions', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-sessions-menu"><a href="{{ route('hotspot.sessions') }}">Sessions</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-vouchers', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-vouchers-menu"><a href="{{ route('hotspot.vouchers') }}">Vouchers</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-reports', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-reports-menu"><a href="{{ route('hotspot.reports') }}">Reports</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'hotspot-guide', 'hotspot_module', $hotspotItems))
                                    <li id="hotspot-guide-menu"><a href="{{ route('hotspot.guide') }}">Setup guide</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $mix_module_permission = \Spatie\Permission\Models\Permission::where('name', 'mix_module')->first();
                            $mix_module_active = $role && $mix_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $mix_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @php
                            $gbhs_module_permission = \Spatie\Permission\Models\Permission::where('name', 'gbhs_module')->first();
                            $gbhs_module_active = $role && $gbhs_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $gbhs_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($gbhs_module_active)
                            <li data-nav-key="gbhs"><a href="#gbhs-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-graduation"></i><span>GBHS Kumbo</span></a>
                                <ul id="gbhs-module" class="collapse list-unstyled ">
                                    <li id="gbhs-dashboard-menu"><a href="{{ route('gbhs.dashboard') }}">Dashboard</a></li>
                                    <li id="gbhs-website-menu"><a href="{{ route('gbhs.website') }}">Website Manager</a></li>
                                    <li id="gbhs-applications-menu"><a href="{{ route('gbhs.applications') }}">Membership Applications</a></li>
                                    <li id="gbhs-members-menu"><a href="{{ route('gbhs.members') }}">Alumni Members</a></li>
                                    <li id="gbhs-batches-menu"><a href="{{ route('gbhs.batches') }}">Batches & Representatives</a></li>
                                    <li id="gbhs-contributions-menu"><a href="{{ route('gbhs.contributions') }}">Contributions & Donations</a></li>
                                    <li id="gbhs-projects-menu"><a href="{{ route('gbhs.projects') }}">Projects & Fundraising</a></li>
                                    <li id="gbhs-letters-menu"><a href="{{ route('gbhs.letters') }}">Letters & Documents</a></li>
                                    <li id="gbhs-whatsapp-menu"><a href="{{ route('gbhs.letters') }}">WhatsApp & Announcements</a></li>
                                    <li id="gbhs-events-menu"><a href="{{ route('gbhs.events') }}">Events & Golden Jubilee</a></li>
                                    <li id="gbhs-reports-menu"><a href="{{ route('gbhs.reports') }}">Reports & Analytics</a></li>
                                    <li id="gbhs-settings-menu"><a href="{{ route('gbhs.settings') }}">Association Settings</a></li>
                                </ul>
                            </li>
                        @endif
                        @if($mix_module_active)
                            <li data-nav-key="mix"><a href="#mix-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-media-shuffle"></i><span>Mix & Master</span></a>
                                <ul id="mix-module" class="collapse list-unstyled ">
                                    <li id="mix-dashboard-menu"><a href="{{ route('mix.dashboard') }}">Dashboard</a></li>
                                    <li id="mix-presets-menu"><a href="{{ route('mix.presets') }}">Instrument Presets</a></li>
                                    <li id="mix-templates-menu"><a href="{{ route('mix.templates') }}">Complete Mix Templates</a></li>
                                    <li id="mix-shows-menu"><a href="{{ route('mix.shows') }}">Show Templates</a></li>
                                    <li id="mix-eq-menu"><a href="{{ route('mix.presets.create') }}">EQ Designer</a></li>
                                    <li id="mix-dynamics-menu"><a href="{{ route('mix.presets.create') }}">Compression & Dynamics</a></li>
                                    <li id="mix-routing-menu"><a href="{{ route('mix.routing') }}">Bus & Routing Manager</a></li>
                                    <li id="mix-effects-menu"><a href="{{ route('mix.effects') }}">Effects Presets</a></li>
                                    <li id="mix-mastering-menu"><a href="{{ route('mix.mastering') }}">Mastering Presets</a></li>
                                    <li id="mix-presonus-menu"><a href="{{ route('mix.presonus') }}">PreSonus Preset Library</a></li>
                                    <li id="mix-import-menu"><a href="{{ route('mix.imports') }}">Import Presets</a></li>
                                    <li id="mix-collections-menu"><a href="{{ route('mix.collections') }}">Preset Collections</a></li>
                                    <li id="mix-settings-menu"><a href="{{ route('mix.settings') }}">Settings</a></li>
                                </ul>
                            </li>
                        @endif
                        @php
                            $internship_module_permission = \Spatie\Permission\Models\Permission::where('name', 'internship_module')->first();
                            $internship_module_active = $role && $internship_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $internship_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            $internship_student_perm = \Spatie\Permission\Models\Permission::where('name', 'internship.student')->first();
                            $internship_student_active = $role && $internship_student_perm ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $internship_student_perm->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            $internship_supervise_perm = \Spatie\Permission\Models\Permission::where('name', 'internship.supervise')->first();
                            $internship_supervise_active = $role && $internship_supervise_perm ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $internship_supervise_perm->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($internship_module_active)
                            @php
                                $internship_is_admin = in_array($role->id, [1, 2])
                                    || in_array('internship.programs.view', $all_permission ?? [])
                                    || in_array('internship.enrolments.create', $all_permission ?? [])
                                    || in_array('internship.programs.import', $all_permission ?? []);
                                $internship_is_supervisor = $internship_supervise_active
                                    || in_array('internship.submissions.grade', $all_permission ?? []);
                                $internship_show_supervisor_menu = $internship_is_supervisor || $internship_is_admin;
                            @endphp
                            @if($internship_is_admin)
                                <li data-nav-key="internship"><a href="#internship-admin-module" data-nav-key="internship" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-graduation-cap"></i><span>Internships</span></a>
                                    <ul id="internship-admin-module" class="collapse list-unstyled ">
                                        <li id="ip-hub"><a href="{{ route('internship.dashboard') }}">Dashboard</a></li>
                                        <li id="ip-interns"><a href="{{ route('internship.interns') }}">Interns</a></li>
                                        <li id="ip-programs"><a href="{{ route('internship.programs') }}">Programs</a></li>
                                        <li id="ip-supervisors-admin"><a href="{{ route('internship.supervisors') }}">Supervisors</a></li>
                                        <li id="ip-admin-tasks"><a href="{{ route('internship.tasks') }}">Task Manager</a></li>
                                        <li id="ip-admin-queue"><a href="{{ route('internship.supervisor.index') }}">Grade Queue</a></li>
                                        <li id="ip-admin-sup-home"><a href="{{ route('internship.supervisor.dashboard') }}">Supervisor Home</a></li>
                                        <li id="ip-enrolments"><a href="{{ route('internship.enrolments') }}">Enrolments</a></li>
                                        <li id="ip-reports"><a href="{{ route('internship.reports') }}">Reports</a></li>
                                    </ul>
                                </li>
                            @endif
                            @if($internship_show_supervisor_menu)
                                <li data-nav-key="supervisor"><a href="#supervisor-module" data-nav-key="supervisor" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-users"></i><span>Supervisor</span></a>
                                    <ul id="supervisor-module" class="collapse list-unstyled ">
                                        <li id="ip-sup-home"><a href="{{ route('internship.supervisor.dashboard') }}">Home</a></li>
                                        <li id="ip-my-students"><a href="{{ route('internship.supervisor.students') }}">{{ $internship_is_admin ? 'All Interns' : 'My Interns' }}</a></li>
                                        @if($internship_is_admin)
                                            <li id="ip-sup-interns"><a href="{{ route('internship.interns') }}">Interns</a></li>
                                        @endif
                                        <li id="ip-tasks-sup"><a href="{{ route('internship.tasks') }}">Tasks</a></li>
                                        <li id="ip-grade-queue"><a href="{{ route('internship.supervisor.index') }}">Grade Queue</a></li>
                                    </ul>
                                </li>
                            @endif
                            @if($internship_student_active && ! $internship_is_admin)
                            <li data-nav-key="internship"><a href="#internship-module" data-nav-key="internship" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-graduation-cap"></i><span>Internships</span></a>
                                <ul id="internship-module" class="collapse list-unstyled ">
                                        <li id="ip-student-dash"><a href="{{ route('internship.student.dashboard') }}">My Task</a></li>
                                        <li id="ip-student-upload"><a href="{{ route('internship.student.upload') }}">Upload Task</a></li>
                                        <li id="ip-student-messages"><a href="{{ route('internship.student.messages') }}">Message Supervisor</a></li>
                                        <li id="ip-student-portfolio"><a href="{{ route('internship.student.portfolio') }}">Portfolio</a></li>
                                </ul>
                            </li>
                            @endif
                        @endif
                        @php
                            $contracts_module_permission = \Spatie\Permission\Models\Permission::where('name', 'contracts_module')->first();
                            $contracts_module_active = $role && $contracts_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $contracts_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @php
                            $contractItems = ['contracts_module','contracts-dashboard','contracts-list','contracts-client-sign','contracts-admin-sign','contracts-signed','contracts.create','contracts.edit','contracts.delete','contracts.templates','contracts.clauses','contracts.report','contracts.settings'];
                            if (! $contracts_module_active) {
                                $contracts_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], $contractItems);
                            }
                        @endphp
                        @if($contracts_module_active)
                            <li data-nav-key="contracts"><a href="#contracts-module" data-nav-key="contracts" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document-edit"></i><span>Contracts</span></a>
                                <ul id="contracts-module" class="collapse list-unstyled ">
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts-dashboard', 'contracts_module', $contractItems))
                                    <li id="contracts-dashboard-menu"><a href="{{ route('contracts.dashboard') }}">Dashboard</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts-list', 'contracts_module', $contractItems))
                                    <li id="contracts-list-menu"><a href="{{ route('contracts.index') }}">Contract List</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts-client-sign', 'contracts_module', $contractItems))
                                    <li id="contracts-awaiting-client-menu"><a href="{{ route('contracts.awaiting_client') }}">Awaiting Client Signature</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts-admin-sign', 'contracts_module', $contractItems))
                                    <li id="contracts-awaiting-admin-menu"><a href="{{ route('contracts.awaiting_admin') }}">Awaiting Admin Signature</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts-signed', 'contracts_module', $contractItems))
                                    <li id="contracts-signed-menu"><a href="{{ route('contracts.signed') }}">Signed</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts.create', 'contracts_module', $contractItems))
                                    <li id="contracts-create-menu"><a href="{{ route('contracts.create') }}">Create Contract</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts.templates', 'contracts_module', $contractItems))
                                    <li id="contracts-templates-menu"><a href="{{ route('contracts.templates') }}">Templates</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts.clauses', 'contracts_module', $contractItems))
                                    <li id="contracts-clauses-menu"><a href="{{ route('contracts.clauses') }}">Clause Library</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts.report', 'contracts_module', $contractItems))
                                    <li id="contracts-report-menu"><a href="{{ route('contracts.report') }}">Reports</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'contracts.settings', 'contracts_module', $contractItems))
                                    <li id="contracts-settings-menu"><a href="{{ route('contracts.settings') }}">Settings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $courses_module_permission = \Spatie\Permission\Models\Permission::where('name', 'courses_module')->first();
                            $courses_module_active = $role && $courses_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $courses_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @php
                            $courseItems = ['courses_module','courses-list','courses-add','courses.edit','courses.delete','courses-registrations','courses-invoices','courses-certificates','courses-progress','courses-feedback'];
                            if (! $courses_module_active) {
                                $courses_module_active = \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], $courseItems);
                            }
                        @endphp
                        @if($courses_module_active)
                            <li data-nav-key="courses"><a href="#courses-module" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-graduation-cap"></i><span>Courses</span></a>
                                <ul id="courses-module" class="collapse list-unstyled ">
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-list', 'courses_module', $courseItems))
                                    <li id="courses-list-menu"><a href="{{ route('courses.index') }}">Course List</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-add', 'courses_module', $courseItems))
                                    <li id="courses-create-menu"><a href="{{ route('courses.create') }}">Add Course</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-registrations', 'courses_module', $courseItems))
                                    <li id="courses-regs-menu"><a href="{{ route('courses.registrations') }}">Registrations</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-invoices', 'courses_module', $courseItems))
                                    <li id="courses-inv-menu"><a href="{{ route('courses.invoices') }}">Invoices</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-certificates', 'courses_module', $courseItems))
                                    <li id="courses-cert-menu"><a href="{{ route('courses.certificates') }}">Certificates</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-progress', 'courses_module', $courseItems))
                                    <li id="courses-progress-menu"><a href="{{ route('courses.progress') }}">Student Progress</a></li>
                                    @endif
                                    @if(\App\Support\RolePermissionMenu::visible($all_permission ?? [], 'courses-feedback', 'courses_module', $courseItems))
                                    <li id="courses-feedback-menu"><a href="{{ route('courses.feedback') }}">Feedback</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $timesheets_module_permission = \Spatie\Permission\Models\Permission::where('name', 'timesheets_module')->first();
                            $timesheets_module_active = $role && $timesheets_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $timesheets_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($timesheets_module_active)
                            <li data-nav-key="timesheets"><a href="#timesheets-module" data-nav-key="timesheets" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-clock"></i><span>TimeSheets (Employee)</span></a>
                                <ul id="timesheets-module" class="collapse list-unstyled ">
                                    <li id="ts-activities-menu"><a href="{{ route('timesheet.activities') }}">Create Activity</a></li>
                                    <li id="ts-fill-menu"><a href="{{ route('timesheet.fill') }}">Fill Time Sheet</a></li>
                                    <li id="ts-week-menu"><a href="{{ route('timesheet.working-week') }}">Working Week</a></li>
                                </ul>
                            </li>
                            @if(in_array($role->id, [1, 2]) || in_array('timesheets.admin', $all_permission ?? []) || in_array('timesheets.manage', $all_permission ?? []))
                            <li data-nav-key="timesheet-admin"><a href="#timesheet-admin-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-graph-bar"></i><span>TimeSheet Admin</span></a>
                                <ul id="timesheet-admin-module" class="collapse list-unstyled ">
                                    <li id="tsa-report-menu"><a href="{{ route('timesheet.admin.report') }}">Reports</a></li>
                                    <li id="tsa-ot-menu"><a href="{{ route('timesheet.admin.overtime') }}">Overtime Report</a></li>
                                    <li id="tsa-manage-menu"><a href="{{ route('timesheet.admin.manage') }}">Manage All</a></li>
                                    <li id="tsa-cat-menu"><a href="{{ route('timesheet.admin.categories') }}">Categories</a></li>
                                </ul>
                            </li>
                            @endif
                        @endif
                        @if(in_array('shops-index', $all_permission))
                            <li data-nav-key="shop">
                                <a href="#shop" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-building"></i><span>Shops</span></a>
                                <ul id="shop" class="collapse list-unstyled ">
                                    <li id="shop-list-menu"><a href="{{route('shop.index')}}">Shop Listing</a></li>
                                </ul>
                            </li>
                        @endif
                        @if(in_array('orders-index', $all_permission))
                            <li data-nav-key="order"><a href="#order" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document"></i><span>{{trans('file.order')}}</span></a>
                                <ul id="order" class="collapse list-unstyled ">
                                    <li id="order-list-menu"><a href="{{route('order.index')}}">{{trans('file.Order List')}}</a></li>
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_donation == 1)
                                        @if(in_array('donations-index', $all_permission))<li id="donation-list-menu"><a href="{{route('donation.list')}}">Donation List</a></li>@endif
                                    @endif
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_service == 1)
                                        @if(in_array('services-index', $all_permission))<li id="service-list-menu"><a href="{{route('services.list')}}">Service List</a></li>@endif
                                    @endif
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_booking == 1)
                                        @if(in_array('booking_index', $all_permission))
                                            <li id="online-booking-index-menu"><a href="{{route('online.booking.index')}}">Online Booking List</a></li>
                                        @endif
                                    @endif
                                </ul>
                            </li>
                        @endif
                        {{--                        @if(in_array('payments-index', $all_permission))--}}
                        {{--                        <li>--}}
                        {{--                            <a href="#payment_request" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-money"></i><span>Payment Request</span><span></a>--}}
                        {{--                            <ul id="payment_request" class="collapse list-unstyled ">--}}
                        {{--                                <li id="payment-list-menu"><a href="{{route('payment.list')}}">Payment Request</a></li>--}}
                        {{--                            </ul>--}}
                        {{--                        </li>--}}
                        {{--                        @endif--}}
                        @if(in_array('payments-index', $all_permission))
                            <li data-nav-key="payments">
                                <a href="#payments" data-nav-key="payments" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-dollar"></i><span>Payments</span></a>
                                <ul id="payments" class="collapse list-unstyled ">
                                    <li id="payment-index-menu"><a href="{{route('payment.index')}}">Awaiting Payments</a></li>
                                    <li id="desposit-index-menu"><a href="{{route('deposit.index')}}">Deposits: All pay ins</a></li>
                                    @if(in_array((int) Auth::user()->role_id, [1, 2], true) || in_array('payments-payout', $all_permission ?? [], true))
                                        <li id="payout-index-menu"><a href="{{ route('payout.index') }}">Withdrawal: All payout</a></li>
                                    @endif
                                    <li id="payment-transactions-menu"><a href="{{ route('payment.transactions') }}">Transactions: All MoMo transactions</a></li>
                                </ul>
                            </li>
                        @endif
                        <?php
                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_module')->first();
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
                            <li data-nav-key="letter"><a href="#letter" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-newspaper-o"></i><span>{{trans('file.Letters')}}</span></a>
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
                                        <li id="letter-queued-menu">
                                            <a href="{{ route('message.delivery.index') }}">Queued Messages</a>
                                        </li>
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
                        @php
                            $announcements_module_permission = \Spatie\Permission\Models\Permission::where('name', 'announcements_module')->first();
                            $announcements_module_active = $role && $announcements_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $announcements_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            if (! $announcements_module_active && in_array('announcement_index', $all_permission ?? [])) {
                                $announcements_module_active = true;
                            }
                        @endphp
                        @php
                            $create_sms_permission = DB::table('permissions')->where('name', 'create_sms')->first();
                            $create_sms_permission_active = $create_sms_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $create_sms_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            $sms_setting_permission = DB::table('permissions')->where('name', 'sms_setting')->first();
                            $sms_setting_permission_active = $sms_setting_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $sms_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($announcements_module_active)
                            <li data-nav-key="announcements"><a href="#announcements-module" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-bullhorn"></i><span>Announcements</span></a>
                                <ul id="announcements-module" class="collapse list-unstyled ">
                                    <li id="announcements-compose-menu"><a href="{{ route('announcements.compose') }}">Compose</a></li>
                                    <li id="announcements-list-menu"><a href="{{ route('announcements.index') }}">All Announcements</a></li>
                                    <li id="announcements-scheduled-menu"><a href="{{ route('announcements.scheduled') }}">Scheduled</a></li>
                                    <li id="announcements-reminders-menu"><a href="{{ route('announcements.reminders') }}">Reminders</a></li>
                                    <li id="announcements-templates-menu"><a href="{{ route('announcements.templates') }}">Templates</a></li>
                                    <li id="announcements-categories-menu"><a href="{{ route('announcements.categories') }}">Categories</a></li>
                                    @if($create_sms_permission_active)
                                        <li id="create-sms-menu"><a href="{{route('setting.createSms')}}">{{trans('file.Create SMS')}}</a></li>
                                    @endif
                                    @if($sms_setting_permission_active)
                                        <li id="sms-setting-menu"><a href="{{route('setting.messaging')}}">{{trans('file.SMS Setting')}}</a></li>
                                    @endif
                                    <li id="announcements-settings-menu"><a href="{{ route('announcements.settings') }}">Settings</a></li>
                                    @if(in_array('announcement_index', $all_permission ?? []))
                                        <li id="announcement-legacy-menu"><a href="{{ route('announcement.index') }}">Legacy Letters</a></li>
                                    @endif
                                </ul>
                            </li>
                        @elseif(in_array('announcement_index', $all_permission))
                            <li id="announcement-main-menu" data-nav-key="announcements">
                                <a href="{{ route('announcement.index') }}"> <i class="fa fa-bullhorn"></i><span>{{trans('file.Announcement')}}</span></a>
                            </li>
                        @endif
                        @php
                            $whatsapp_module_permission = \Spatie\Permission\Models\Permission::where('name', 'whatsapp_module')->first();
                            $whatsapp_module_active = $role && $whatsapp_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $whatsapp_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            if (! $whatsapp_module_active && $role) {
                                foreach (['whatsapp.view', 'whatsapp.manage'] as $waPermName) {
                                    $waPerm = \Spatie\Permission\Models\Permission::where('name', $waPermName)->first();
                                    if ($waPerm && \DB::table('role_has_permissions')->where([
                                        ['permission_id', $waPerm->id],
                                        ['role_id', $role->id]
                                    ])->first()) {
                                        $whatsapp_module_active = true;
                                        break;
                                    }
                                }
                            }
                        @endphp
                        @if($whatsapp_module_active || \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], ['whatsapp_module','whatsapp.view','whatsapp.manage','whatsapp.conversations','whatsapp.reply']))
                            <li id="whatsapp-dashboard-menu" data-nav-key="whatsapp-dashboard"><a href="{{ route('whatsapp.index') }}"><i class="dripicons-meter"></i><span>Dashboard</span></a></li>
                            <li class="has-product-nav" data-nav-key="whatsapp"><a href="{{ route('whatsapp.chats') }}" data-nav-key="whatsapp"> <i class="fa fa-whatsapp"></i><span>WhatsApp Hub</span></a>
                                <a href="#whatsapp-module" class="product-submenu-toggle" data-toggle="collapse" aria-expanded="false" aria-label="Open WhatsApp menu"><i class="dripicons-chevron-down"></i></a>
                                <ul id="whatsapp-module" class="collapse list-unstyled ">
                                    <li id="whatsapp-settings-menu"><a href="{{ route('whatsapp.settings') }}">Settings</a></li>
                                    <li id="whatsapp-twilio-log-menu"><a href="{{ route('whatsapp.twilio_log') }}">Twilio log</a></li>
                                    <li id="whatsapp-conversations-menu"><a href="{{ route('whatsapp.chats') }}">Conversations</a></li>
                                    <li id="whatsapp-leads-menu"><a href="{{ route('whatsapp.leads') }}">Leads</a></li>
                                    <li id="whatsapp-groups-menu"><a href="{{ route('whatsapp.groups') }}">Groups</a></li>
                                    <li id="whatsapp-attendance-menu"><a href="{{ route('whatsapp.attendance') }}">Attendance</a></li>
                                    <li id="whatsapp-documents-menu"><a href="{{ route('whatsapp.documents') }}">Documents</a></li>
                                    <li id="whatsapp-assistant-menu"><a href="{{ route('whatsapp.assistant') }}">AI Assistant</a></li>
                                    <li id="whatsapp-brief-menu"><a href="{{ route('whatsapp.brief') }}">AI brief</a></li>
                                    <li id="whatsapp-people-menu"><a href="{{ route('whatsapp.people') }}">People I know</a></li>
                                </ul>
                            </li>
                        @endif
                        @php
                            $properties_view = DB::table('permissions')->where('name', 'properties.view')->first();
                            $properties_menu_active = $role && in_array((int) $role->id, [1, 2], true);
                            if (! $properties_menu_active && $properties_view && $role) {
                                $properties_menu_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $properties_view->id],
                                    ['role_id', $role->id],
                                ])->first();
                            }
                        @endphp
                        @if($properties_menu_active)
                        <li data-nav-key="properties"><a href="{{ route('property.index') }}" data-nav-key="properties"> <i class="fa fa-building"></i><span>Properties</span></a></li>
                        @endif
                        <?php
                        $wealth_view = DB::table('permissions')->where('name', 'wealth.view')->first();
                        $expenses_index_perm = DB::table('permissions')->where('name', 'expenses-index')->first();
                        $wealth_menu_active = (int) Auth::user()->role_id <= 2;
                        if ($wealth_view) {
                            $wealth_menu_active = $wealth_menu_active || DB::table('role_has_permissions')->where([
                                ['permission_id', $wealth_view->id],
                                ['role_id', $role->id]
                            ])->first();
                        }
                        if (! $wealth_menu_active && $expenses_index_perm) {
                            $wealth_menu_active = DB::table('role_has_permissions')->where([
                                ['permission_id', $expenses_index_perm->id],
                                ['role_id', $role->id]
                            ])->first();
                        }
                        ?>
                        @if($wealth_menu_active)
                            <li data-nav-key="wealth">
                                <a href="#wealth" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-wallet"></i><span>{{trans('file.Wealth Manager')}}</span></a>
                                <ul id="wealth" class="collapse list-unstyled ">
                                    <li><a href="{{ route('wealth.overview') }}">Overview</a></li>
                                    <li><a href="{{ route('wealth.health') }}">Financial Health</a></li>
                                    <li><a href="{{ route('wealth.income') }}">Income</a></li>
                                    <li><a href="{{ route('wealth.expenses') }}">Expenses</a></li>
                                    <li><a href="{{ route('wealth.programs') }}">Programs</a></li>
                                    <li><a href="{{ route('wealth.allocations') }}">Allocations</a></li>
                                    <li><a href="{{ route('wealth.investments') }}">Investments</a></li>
                                    <li><a href="{{ route('wealth.charity') }}">Charity</a></li>
                                    <li><a href="{{ route('wealth.reports') }}">Reports</a></li>
                                    <li><a href="{{ route('wealth.settings') }}">Settings</a></li>
                                    <li id="exp-cat-menu"><a href="{{route('expense_categories.index')}}">{{trans('file.Expense Category')}}</a></li>
                                    <?php
                                    $add_permission = DB::table('permissions')->where('name', 'expenses-add')->first();
                                    $add_permission_active = $add_permission && DB::table('role_has_permissions')->where([
                                        ['permission_id', $add_permission->id],
                                        ['role_id', $role->id]
                                    ])->first();
                                    ?>
                                    @if($add_permission_active || (int) Auth::user()->role_id <= 2)
                                        <li><a id="add-expense" href=""> {{trans('file.Add Expense')}}</a></li>
                                    @endif
                                    <li><a href="{{ route('wealth.help') }}">Help</a></li>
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
                            <li data-nav-key="quotation"><a href="#quotation" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document"></i><span>{{trans('file.Quotation')}}</span></a>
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
                        $assetPerm = function ($name) use ($role) {
                            $permission = DB::table('permissions')->where('name', $name)->first();
                            if (!$permission) {
                                return null;
                            }
                            return DB::table('role_has_permissions')->where([
                                ['permission_id', $permission->id],
                                ['role_id', $role->id]
                            ])->first();
                        };
                        $index_permission_active = $assetPerm('fixed_assets');
                        $index_permission_report_active = $assetPerm('fixed_assets_report');
                        $asset_index_active = $assetPerm('asset-index');
                        $asset_add_active = $assetPerm('asset-add');
                        $donor_index_active = $assetPerm('donor-index');
                        $station_index_active = $assetPerm('station-index');
                        $region_index_active = $assetPerm('region-index');
                        $asset_type_index_active = $assetPerm('asset-type-index');
                        $activity_index_active = $assetPerm('activity-index');
                        $asset_expense_index_active = $assetPerm('asset-expense-index');
                        $asset_sale_active = $assetPerm('asset-sale');
                        $asset_transfer_active = $assetPerm('asset-transfer');
                        $asset_disppose_active = $assetPerm('asset-disppose');
                        ?>
                        @if($index_permission_active || in_array((int) Auth::user()->role_id, [1, 2, 7, 17], true))
                            <li data-nav-key="assets"><a href="#assets" data-nav-key="assets" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-archive"></i><span>{{trans('file.Fixed Assets')}}</span></a>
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
                                    @if($index_permission_report_active)<li id="assets-report-menu"><a href="{{route('asset.report.category')}}">{{trans('file.Asset Category Report')}}</a></li>@endif
                                    @if($index_permission_report_active)<li id="assets-report-menu-refined"><a href="{{route('asset.report.category.new')}}">Refined Asset Category Report</a></li>@endif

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
                            <li data-nav-key="transfer"><a href="#transfer" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-export"></i><span>{{trans('file.Transfer')}}</span></a>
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
                            <li data-nav-key="return"><a href="#return" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-return"></i><span>{{trans('file.return')}}</span></a>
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
                        @if(!\App\Support\MaiHost::is() && ($index_permission_active || $balance_sheet_permission_active || $account_statement_permission_active || $money_transfer_permission_active))
                            <li class="" data-nav-key="account"><a href="#account" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-briefcase"></i><span>{{trans('file.Accounting')}}</span></a>
                                <ul id="account" class="collapse list-unstyled ">
                                    @if($index_permission_active)
                                        <li id="account-list-menu"><a href="{{route('accounts.index')}}">{{trans('file.Account List')}}</a></li>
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
                        $hrm_setting_permission = DB::table('permissions')->where('name', 'hrm_setting')->first();
                        $hrm_setting_permission_active = $hrm_setting_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $hrm_setting_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($hrm_active)
                            @if(Auth::user()->role_id != 5)
                                <li class="" data-nav-key="hrm"><a href="#hrm" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user-group"></i><span>HRM</span></a>
                                    <ul id="hrm" class="collapse list-unstyled ">
                                        @if($department_active)
                                            <li id="hrm-dept-menu"><a href="{{route('departments.index')}}">{{trans('file.Department')}}</a></li>
                                        @endif
                                        @if($index_employee_active)
                                            <li id="employee-menu"><a href="{{route('employees.index')}}">{{trans('file.Employee')}}</a></li>
                                            <li id="hr-pay-roles-menu"><a href="{{route('hr.pay-roles.index')}}">Roles and Salaries</a></li>
                                        @endif
                                        @if($attendance_active)
                                            <li id="attendance-menu"><a href="{{route('attendance.index')}}">{{trans('file.Attendance')}}</a></li>
                                        @endif
                                        @if($payroll_active)
                                            <li id="cm-payroll-menu"><a href="{{route('hr.payroll.sign')}}">Take-home</a></li>
                                            <li id="payroll-menu"><a href="{{route('payroll.index')}}">Payroll payments</a></li>
                                        @endif
                                        <li id="holiday-menu"><a href="{{route('holidays.index')}}">{{trans('file.Holiday')}}</a></li>
                                        <li id="my-holiday-menu"><a href="{{url('holidays/my-holiday/'.date('Y').'/'.date('m'))}}">{{trans('file.My Holiday')}}</a></li>
                                        @if($hrm_setting_permission_active)
                                            <li id="hrm-setting-menu"><a href="{{route('setting.hrm')}}">{{trans('file.HRM Setting')}}</a></li>
                                        @endif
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
                            <li data-nav-key="people"><a href="#people" data-nav-key="people" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user"></i><span>{{trans('file.People')}}</span></a>
                                <ul id="people" class="collapse list-unstyled ">

                                    @if($customer_index_permission_active)
                                        <li id="customer-list-menu"><a href="{{route('customer.index')}}">{{trans('file.Customer List')}}</a>
                                            <?php
                                            $customer_add_permission = DB::table('permissions')->where('name', 'customers-add')->first();
                                            $customer_add_permission_active = $customer_add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $customer_add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                            @if($customer_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="customer-create-menu"><a href="{{route('customer.create')}}">{{trans('file.Add Customer')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif

                                    @if($user_index_permission_active)
                                        <li id="user-list-menu"><a href="{{route('user.index')}}">{{trans('file.User List')}}</a>
                                            <?php $user_add_permission_active = DB::table('permissions')
                                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                                            ->where([
                                                ['permissions.name', 'users-add'],
                                                ['role_id', $role->id] ])->first();
                                            ?>
                                            @if($user_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="user-create-menu"><a href="{{route('user.create')}}">{{trans('file.Add User')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif

                                    @if($internship_module_active || $internship_supervise_active)
                                    <li id="supervisor-list-menu"><a href="{{ route('internship.supervisors') }}">Supervisor List</a>
                                        @if(!empty($user_add_permission_active))
                                            <ul class="people-sub">
                                                <li id="supervisor-create-menu"><a href="{{ route('user.create', ['as' => 'supervisor']) }}">Add Supervisor</a></li>
                                            </ul>
                                        @endif
                                    </li>

                                    <li id="intern-list-menu"><a href="{{ route('internship.interns') }}">Intern List</a>
                                        <ul class="people-sub">
                                            <li id="intern-create-menu"><a href="{{ route('internship.enrol.create') }}">Add Intern</a></li>
                                        </ul>
                                    </li>
                                    @endif

                                    @if($biller_index_permission_active)
                                        <li id="biller-list-menu"><a href="{{route('biller.index')}}">{{trans('file.Biller List')}}</a>
                                            <?php
                                            $biller_add_permission = DB::table('permissions')->where('name', 'billers-add')->first();
                                            $biller_add_permission_active = $biller_add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $biller_add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                            @if($biller_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="biller-create-menu"><a href="{{route('biller.create')}}">{{trans('file.Add Biller')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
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
                            <li data-nav-key="report"><a href="#report" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document-remove"></i><span>{{trans('file.Reports')}}</span></a>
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
                                        <li id="due-customer-report-menu">
                                            <a href="{{route('due-customer-report')}}">Creditor's Report</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        <li data-nav-key="setting"><a href="#setting" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-gear"></i><span>{{trans('file.settings')}}</span></a>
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
                                $general_setting_permission_active = $general_setting_permission
                                    ? DB::table('role_has_permissions')->where([
                                        ['permission_id', $general_setting_permission->id],
                                        ['role_id', $role->id]
                                    ])->first()
                                    : null;
                                $can_general_setting = $general_setting_permission_active
                                    || in_array((int) Auth::user()->role_id, [1, 2], true);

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

                                $pos_setting_permission = DB::table('permissions')->where('name', 'pos_setting')->first();
                                $pos_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $pos_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $reward_point_setting_permission = DB::table('permissions')->where('name', 'reward_point_setting')->first();
                                $reward_point_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $reward_point_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $empty_database_permission = DB::table('permissions')->where('name', 'empty_database')->first();
                                $empty_database_permission_active = $empty_database_permission
                                    ? DB::table('role_has_permissions')->where([
                                        ['permission_id', $empty_database_permission->id],
                                        ['role_id', $role->id]
                                    ])->first()
                                    : null;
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
                                <li id="my-transactions-menu"><a href="{{url('my-transactions/'.date('Y').'/'.date('m'))}}">{{trans('file.My Transaction')}}</a></li>
                                @if($backup_database_permission_active)
                                    <li id="backup-database-menu"><a href="{{route('setting.backup')}}">{{trans('file.Backup Database')}}</a></li>
                                @endif
                                @if($empty_database_permission_active)
                                    <li id="empty-database-menu">
                                        <a onclick="return confirm('Are you sure want to delete? If you do this all of your data will be lost.')" href="{{route('setting.emptyDatabase')}}">{{trans('file.Empty Database')}}</a>
                                    </li>
                                @endif
                                @if($can_general_setting)
                                    <li id="general-setting-menu"><a href="{{route('setting.general')}}">{{trans('file.General Setting')}}</a></li>
                                    @if(!isset($cloudTenant) || $cloudTenant->type !== \App\Cloud\CloudTenantType::CUSTOMER)
                                    <li id="activity-logs-menu"><a href="{{route('activity-logs.index')}}">Activity Logs</a></li>
                                    <li id="env-setting-menu"><a href="{{route('setting.env')}}">.env Settings</a></li>
                                    @endif
                                @endif
                                @if($mail_setting_permission_active)
                                    <li id="mail-setting-menu"><a href="{{route('setting.mail')}}">{{trans('file.Mail Setting')}}</a></li>
                                @endif
                                @if($reward_point_setting_permission_active)
                                    <li id="reward-point-setting-menu"><a href="{{route('setting.rewardPoint')}}">{{trans('file.Reward Point Setting')}}</a></li>
                                @endif
                                @if($pos_setting_permission_active)
                                    <li id="pos-setting-menu"><a href="{{route('setting.pos')}}">POS {{trans('file.settings')}}</a></li>
                                @endif
                            </ul>
                        </li>
                        @if(config('travel.enabled') && (in_array((int) Auth::user()->role_id, [1, 2], true) || \App\Support\RolePermissionMenu::holdsAny($all_permission ?? [], ['travel_module','travel-admin','travel-dispatch','travel-counter','travel-parcels','travel-finance'])))
                            <li data-nav-key="travel"><a href="#travel-module" aria-expanded="{{ request()->is('travel*') ? 'true' : 'false' }}" data-toggle="collapse"> <i class="dripicons-location"></i><span>TRAVEL</span></a>
                                <ul id="travel-module" class="collapse list-unstyled {{ request()->is('travel*') ? 'show' : '' }}">
                                    <li id="travel-staff-menu"><a href="{{ route('travel.staff') }}">Staff</a></li>
                                    <li id="travel-parcels-menu"><a href="{{ route('travel.parcels') }}">Parcels</a></li>
                                    <li id="travel-counter-menu"><a href="{{ route('travel.counter') }}">Counter</a></li>
                                    <li id="travel-dispatch-menu"><a href="{{ route('travel.dispatch') }}">Dispatch</a></li>
                                    <li id="travel-reconcile-menu"><a href="{{ route('travel.reconcile') }}">Reconciliation</a></li>
                                    <li id="travel-book-menu"><a href="{{ route('travel.book') }}">Book a bus</a></li>
                                    <li id="travel-track-menu"><a href="{{ route('travel.track') }}">Track a parcel</a></li>
                                </ul>
                            </li>
                        @endif
                        @endif
                    </ul>
                    @php
                        $__sideMenuOrder = \App\Support\SiteMenu::sideOrder();
                        $__settingsMenuOrder = \App\Support\SiteMenu::settingsOrder();
                        $__settingsLiKeyMap = \App\Support\SiteMenu::settingsLiKeyMap();
                        $__peopleMenuOrder = \App\Support\SiteMenu::peopleOrder();
                        $__peopleLiKeyMap = \App\Support\SiteMenu::peopleLiKeyMap();
                        $__whatsappMenuOrder = \App\Support\SiteMenu::whatsappOrder();
                        $__whatsappLiKeyMap = \App\Support\SiteMenu::whatsappLiKeyMap();
                    @endphp
                    <script>
                    (function () {
                        var order = @json($__sideMenuOrder);
                        var ul = document.getElementById('side-main-menu');
                        if (!ul || !order || !order.length) return;
                        function keyOf(li) {
                            if (li.getAttribute && li.getAttribute('data-nav-key')) return li.getAttribute('data-nav-key');
                            var a = null;
                            for (var i = 0; i < li.children.length; i++) {
                                if (li.children[i].tagName === 'A') { a = li.children[i]; break; }
                            }
                            if (!a) a = li.querySelector('a');
                            if (!a) return null;
                            if (a.getAttribute('data-nav-key')) return a.getAttribute('data-nav-key');
                            var href = a.getAttribute('href') || '';
                            if (href.charAt(0) === '#') {
                                var anchor = href.slice(1);
                                // collapse target ids differ from Site Content reorder keys
                                if (anchor === 'contracts-module') return 'contracts';
                                if (anchor === 'events-module') return 'events';
                                if (anchor === 'invitations-module') return 'invitations';
                                if (anchor === 'tasks-module') return 'tasks';
                                if (anchor === 'jobs-module') return 'jobs';
                                if (anchor === 'announcements-module') return 'announcements';
                                if (anchor === 'courses-module') return 'courses';
                                if (anchor === 'timesheets-module') return 'timesheets';
                                if (anchor === 'timesheet-admin-module') return 'timesheet-admin';
                                if (anchor === 'staff-permissions') return 'permissions';
                                if (anchor === 'online_invitation') return 'invitations';
                                // Generic: #foo-module → foo (keeps future modules in sync)
                                if (/-module$/.test(anchor)) return anchor.replace(/-module$/, '');
                                return anchor;
                            }
                            if (/\/admin\/site-content/.test(href)) return 'site-content';
                            if (/\/admin\/leaders/.test(href)) return 'leaders';
                            if (/\/admin\/events/.test(href)) return 'events';
                            if (/\/admin\/contracts/.test(href)) return 'contracts';
                            if (/\/admin\/?$/.test(href) || /\/dashboard\/?$/.test(href)) return 'dashboard';
                            return null;
                        }
                        var kids = Array.prototype.slice.call(ul.children).filter(function (li) {
                            return li.tagName === 'LI';
                        });
                        var map = {};
                        kids.forEach(function (li) {
                            var k = keyOf(li);
                            if (k && !map[k]) map[k] = li;
                        });
                        var used = {};
                        // Apply saved order. Matched items move to the end in sequence.
                        order.forEach(function (k) {
                            if (map[k]) {
                                ul.appendChild(map[k]);
                                used[k] = true;
                            }
                        });
                        // Unmatched LIs must NOT stay at the top (that floated Contracts above Dashboard).
                        kids.forEach(function (li) {
                            var k = keyOf(li);
                            if (!k || !used[k]) ul.appendChild(li);
                        });
                    })();
                    (function () {
                        var order = @json($__settingsMenuOrder);
                        var liKeyMap = @json($__settingsLiKeyMap);
                        var ul = document.getElementById('setting');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    (function () {
                        var order = @json($__peopleMenuOrder);
                        var liKeyMap = @json($__peopleLiKeyMap);
                        var ul = document.getElementById('people');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    (function () {
                        var order = @json($__whatsappMenuOrder);
                        var liKeyMap = @json($__whatsappLiKeyMap);
                        var ul = document.getElementById('whatsapp-module');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    </script>
                </div>
                <div class="sidebar-user-panel">
                    <div class="sidebar-user-meta">
                        <div class="sidebar-user-avatar">{{ $userInitial }}</div>
                        <div>
                            <div class="sidebar-user-name">{{ Auth::user()->name }}</div>
                            <span class="sidebar-user-role">{{ ucfirst($role->name ?? 'User') }}</span>
                        </div>
                    </div>
                    <a href="{{route('user.profile', ['id' => Auth::id()])}}" class="sidebar-user-link">
                        <i class="dripicons-user"></i> My Profile
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="sidebar-user-link logout-link">
                            <i class="dripicons-power"></i> Sign Out
                        </button>
                    </form>
                </div>
            </div>
          </nav>
          <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
        <!-- End Side Navbar -->
          <header class="header">
            <nav class="navbar">
              <div class="container-fluid">
                <div class="navbar-holder d-flex align-items-center justify-content-between">
                  <a id="toggle-btn" href="#" class="menu-btn" aria-label="Open menu" aria-expanded="false"><i class="fa fa-bars"> </i></a>
                  <span class="brand-big">
                      <a href="{{ url('/admin') }}"><h1 class="d-inline">{{ $brandTitle }}</h1></a>
                  </span>

                  <ul class="nav-menu list-unstyled d-flex flex-md-row align-items-md-center">
                    <?php
                      $add_permission = DB::table('permissions')->where('name', 'sales-add')->first();
                      $add_permission_active = DB::table('role_has_permissions')->where([
                          ['permission_id', $add_permission->id],
                          ['role_id', $role->id]
                      ])->first();
                    ?>
                    @if($add_permission_active)
                    <li class="nav-item"><a class="dropdown-item btn-pos btn-sm" href="{{route('sale.pos')}}"><i class="dripicons-shopping-bag"></i><span> POS</span></a></li>
                    @endif
                    <li class="nav-item"><a id="btnFullscreen" data-toggle="tooltip" title="{{trans('file.Full Screen')}}"><i class="dripicons-expand"></i></a></li>
                    @if(\Auth::user()->role_id <= 2)
                      <li class="nav-item"><a href="{{route('cashRegister.index')}}" data-toggle="tooltip" title="{{trans('file.Cash Register List')}}"><i class="dripicons-archive"></i></a></li>
                    @endif
                    @if($product_qty_alert_active)
                      @if(($alert_product + count(\Auth::user()->unreadNotifications)) > 0)
                      <li class="nav-item" id="notification-icon">
                            <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{$alert_product + count(\Auth::user()->unreadNotifications)}}</span>
                            </a>
                            <ul class="right-sidebar">
                                <li class="notifications">
                                  <a href="{{route('report.qtyAlert')}}" class="btn btn-link"> {{$alert_product}} product exceeds alert quantity</a>
                                </li>
                                @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                    <li class="notifications">
                                        @if(!empty($notification->data['link']))
                                            <a href="{{ $notification->data['link'] }}" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @else
                                            <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                      </li>
                      @elseif(count(\Auth::user()->unreadNotifications) > 0)
                      <li class="nav-item" id="notification-icon">
                            <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{count(\Auth::user()->unreadNotifications)}}</span>
                            </a>
                            <ul class="right-sidebar">
                                @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                    <li class="notifications">
                                        @if(!empty($notification->data['link']))
                                            <a href="{{ $notification->data['link'] }}" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @else
                                            <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                      </li>
                      @endif
                    @endif
                    <li class="nav-item">
                          <a rel="nofollow" data-toggle="tooltip" class="nav-link dropdown-item"><i class="dripicons-web"></i></a>
                          <ul class="right-sidebar">
                              <li>
                                <a href="{{ url('language_switch/en') }}" class="btn btn-link"> English</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/es') }}" class="btn btn-link"> Español</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/ar') }}" class="btn btn-link"> عربى</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/pt_BR') }}" class="btn btn-link"> Portuguese</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/fr') }}" class="btn btn-link"> Français</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/de') }}" class="btn btn-link"> Deutsche</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/id') }}" class="btn btn-link"> Malay</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/hi') }}" class="btn btn-link"> हिंदी</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/vi') }}" class="btn btn-link"> Tiếng Việt</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/ru') }}" class="btn btn-link"> русский</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/bg') }}" class="btn btn-link"> български</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/tr') }}" class="btn btn-link"> Türk</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/it') }}" class="btn btn-link"> Italiano</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/nl') }}" class="btn btn-link"> Nederlands</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/lao') }}" class="btn btn-link"> Lao</a>
                              </li>
                          </ul>
                    </li>
                    <li class="nav-item header-signout">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" aria-label="Sign out">
                                <i class="dripicons-power"></i>
                                <span>Sign out</span>
                            </button>
                        </form>
                    </li>
                  </ul>
                </div>
              </div>
            </nav>
          </header>
        <div class="page">

          <!-- notification modal -->
          <div id="notification-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Send Notification')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'notifications.store', 'method' => 'post']) !!}
                          <div class="row">
                              <?php
                                  $lims_user_list = DB::table('users')->where([
                                    ['is_active', true],
                                    ['id', '!=', \Auth::user()->id]
                                  ])->get();
                              ?>
                              <div class="col-md-6 form-group">
                                  <label>{{trans('file.User')}} *</label>
                                  <select name="user_id" class="selectpicker form-control" required data-live-search="true"   title="Select user...">
                                      @foreach($lims_user_list as $user)
                                      <option value="{{$user->id}}">{{$user->name . ' (' . $user->email. ')'}}</option>
                                      @endforeach
                                  </select>
                              </div>
                              <div class="col-md-12 form-group">
                                  <label>{{trans('file.Message')}} *</label>
                                  <textarea rows="5" name="message" class="form-control" required></textarea>
                              </div>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end notification modal -->

          <!-- expense modal -->
          <div id="expense-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Expense')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'expenses.store', 'method' => 'post']) !!}
                        <?php
                          $lims_expense_category_list = DB::table('expense_categories')->where('is_active', true)->get();
                          $lims_products_category_list = DB::table('categories')->where('is_active', true)->get();
                          if(Auth::user()->role_id > 2)
                            $lims_warehouse_list = DB::table('warehouses')->where([
                              ['is_active', true],
                              ['id', Auth::user()->warehouse_id]
                            ])->get();
                          else
                            $lims_warehouse_list = DB::table('warehouses')->where('is_active', true)->get();
                          $lims_account_list = \App\Account::where('is_active', true)->get();
                          $lims_department_list = \App\Department::where('is_active', true)->get();

                        ?>
                          <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Expense Category')}} *</label>
                                <select name="expense_category_id" class="selectpicker form-control" required data-live-search="true"   title="Select Expense Category...">
                                    @foreach($lims_expense_category_list as $expense_category)
                                    <option value="{{$expense_category->id}}">{{$expense_category->name . ' (' . $expense_category->code. ')'}}</option>
                                    @endforeach
                                </select>
                            </div>
                          <div class="col-md-6 form-group">
                              <label>{{trans('file.Product Category')}} *</label>
                              <select name="category_id" class="selectpicker form-control" required data-live-search="true"   title="Select Products Category...">
                                  @foreach($lims_products_category_list as $expense_category)
                                      <option value="{{$expense_category->id}}">{{$expense_category->name}}</option>
                                  @endforeach
                              </select>
                          </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Warehouse')}} *</label>
                                <select name="warehouse_id" class="selectpicker form-control" required data-live-search="true"   title="Select Warehouse...">
                                    @foreach($lims_warehouse_list as $warehouse)
                                    <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Amount')}} *</label>
                                <input type="number" name="amount" step="any" required class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Account')}}</label>
                                <select class="form-control selectpicker" name="account_id">
                                @foreach($lims_account_list as $account)
                                    @if($account->is_default)
                                    <option selected value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                    @else
                                    <option value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                    @endif
                                @endforeach
                                </select>
                            </div>
                          </div>
                          <div class="form-group">
                              <label>{{trans('file.Note')}}</label>
                              <textarea name="note" rows="3" class="form-control"></textarea>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end expense modal -->

      <!-- account modal -->
      <div id="account-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Account')}}</h5>
                    <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                </div>
                <div class="modal-body">
                  <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                    {!! Form::open(['route' => 'accounts.store', 'method' => 'post']) !!}
                      <div class="form-group">
                          <label>{{trans('file.Account No')}} *</label>
                          <input type="text" name="account_no" required class="form-control">
                      </div>

                    <div class="form-group">
                        <label>{{trans('file.Department')}} *</label>
                        <select class="form-control selectpicker" name="department_id" data-live-search="true" required>
                                <option value="0">Choose department</option>
                            @foreach($lims_department_list as $account)
                                <option value="{{$account->id}}">{{$account->name}} - {{$account->code}}</option>
                            @endforeach
                        </select>
                    </div>
                      <div class="form-group">
                          <label>{{trans('file.name')}} *</label>
                          <input type="text" name="name" required class="form-control">
                      </div>
                      <div class="form-group">
                          <label>{{trans('file.Initial Balance')}}</label>
                          <input type="number" name="initial_balance" step="any" class="form-control">
                      </div>
                      <div class="form-group">
                          <label>{{trans('file.Note')}}</label>
                          <textarea name="note" rows="3" class="form-control"></textarea>
                      </div>
                      <div class="form-group">
                          <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                      </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
      </div>
      <!-- end account modal -->

          <!-- account statement modal -->
          <div id="account-statement-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Account Statement')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'accounts.statement', 'method' => 'post']) !!}
                          <div class="row">
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Account')}}</label>
                                <select class="form-control selectpicker" name="account_id">
                                @foreach($lims_account_list as $account)
                                    <option value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Type')}}</label>
                                <select class="form-control selectpicker" name="type">
                                    <option value="0">{{trans('file.All')}}</option>
                                    <option value="1">{{trans('file.Debit')}}</option>
                                    <option value="2">{{trans('file.Credit')}}</option>
                                </select>
                            </div>
                            <div class="col-md-12 form-group">
                                <label>{{trans('file.Choose Your Date')}}</label>
                                <div class="input-group">
                                    <input type="text" class="daterangepicker-field form-control" required />
                                    <input type="hidden" name="start_date" />
                                    <input type="hidden" name="end_date" />
                                </div>
                            </div>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end account statement modal -->

          <!-- warehouse modal -->
          <div id="warehouse-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Warehouse Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.warehouse', 'method' => 'post']) !!}
                        <?php
                          $lims_warehouse_list = DB::table('warehouses')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.Warehouse')}} *</label>
                              <select name="warehouse_id" class="selectpicker form-control" required data-live-search="true" id="warehouse-id"   title="Select warehouse...">
                                  @foreach($lims_warehouse_list as $warehouse)
                                  <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end warehouse modal -->

          <!-- user modal -->
          <div id="user-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.User Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.user', 'method' => 'post']) !!}
                        <?php
                          $lims_user_list = DB::table('users')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.User')}} *</label>
                              <select name="user_id" class="selectpicker form-control" required data-live-search="true" id="user-id"   title="Select user...">
                                  @foreach($lims_user_list as $user)
                                  <option value="{{$user->id}}">{{$user->name . ' (' . $user->phone. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end user modal -->

          <!-- customer modal -->
          <div id="customer-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Customer Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.customer', 'method' => 'post']) !!}
                        <?php
                          $lims_customer_list = DB::table('customers')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.customer')}} *</label>
                              <select name="customer_id" class="selectpicker form-control" required data-live-search="true" id="customer-id"   title="Select customer...">
                                  @foreach($lims_customer_list as $customer)
                                  <option value="{{$customer->id}}">{{$customer->name . ' (' . $customer->phone_number. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end customer modal -->

          <!-- supplier modal -->
          <div id="supplier-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Supplier Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.supplier', 'method' => 'post']) !!}
                        <?php
                          $lims_supplier_list = DB::table('suppliers')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.Supplier')}} *</label>
                              <select name="supplier_id" class="selectpicker form-control" required data-live-search="true" id="supplier-id"   title="Select Supplier...">
                                  @foreach($lims_supplier_list as $supplier)
                                  <option value="{{$supplier->id}}">{{$supplier->name . ' (' . $supplier->phone_number. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end supplier modal -->

          <div id="content" class="animate-bottom">
              <div class="container-fluid">
                  <div id="beyond-module-tabs" class="beyond-module-tabs">
                      <div class="beyond-module-tabs-row">
                          <div class="beyond-module-tabs-main">
                              <div id="beyond-module-tabs-label" class="beyond-module-tabs-label"></div>
                              <div id="beyond-module-tabs-nav" class="beyond-module-tabs-nav"></div>
                          </div>
                          @php
                              $momoWalletRoutes = ['payment.index', 'momo.payments', 'payout.index', 'payout.request', 'deposit.index', 'donations.index', 'payment.transactions'];
                              $showMomoWallet = in_array(optional(request()->route())->getName(), $momoWalletRoutes, true);
                              $momoWalletText = $showMomoWallet ? \Illuminate\Support\Facades\Cache::get('btw.campay.wallet_label') : null;
                          @endphp
                          @if($showMomoWallet)
                              <div class="momo-wallet-corner">
                                  <strong id="momo-wallet-total">{{ $momoWalletText ?: '…' }}</strong>
                              </div>
                              <script>
                                  (function () {
                                      var strong = document.getElementById('momo-wallet-total');
                                      if (!strong) return;
                                      var url = @json(route('deposit.live'));
                                      function tick() {
                                          fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin'})
                                              .then(function (response) { return response.json(); })
                                              .then(function (data) {
                                                  if (data.total) strong.textContent = data.total;
                                                  (data.rows || []).forEach(function (row) {
                                                      var line = document.querySelector('[data-deposit="' + row.id + '"] .pay-pill');
                                                      if (!line) return;
                                                      line.className = 'pay-pill pay-pill-' + row.tone;
                                                      line.textContent = row.status;
                                                  });
                                                  setTimeout(tick, data.pending ? 15000 : 30000);
                                              })
                                              .catch(function () { setTimeout(tick, 20000); });
                                      }
                                      setTimeout(tick, 800);
                                  })();
                              </script>
                          @endif
                      </div>
                      <div id="beyond-module-tabs-sub" class="beyond-module-tabs-sub"></div>
                  </div>
              </div>
              @yield('content')
          </div>

          <footer class="main-footer">
            <div class="container-fluid">
              <div class="row">
                <div class="col-sm-12">
                  <p>&copy; {{$general_setting->site_title}} | {{trans('file.Developed')}} {{trans('file.By')}} <span class="external">{{$general_setting->developed_by}}</span> <span class="text-muted">| {{ \App\Support\AppVersion::erp() }}</span></p>
                </div>
              </div>
            </div>
          </footer>
        </div>
        @yield('scripts')
        @include('components.image_paste_script')
        @include('components.whatsapp_phone_script')
        @include('components.activity_click_logger')
        <script>
            if ('serviceWorker' in navigator ) {
                window.addEventListener('load', function() {
                    @if(Route::is('whatsapp.chats'))
                    navigator.serviceWorker.register('{{ url('whatsapp-hub-sw.js') }}', { scope: '/admin/whatsapp/' });
                    @else
                    navigator.serviceWorker.register('{{ url('service-worker.js') }}').then(function(registration) {
                        console.log('ServiceWorker registration successful with scope: ', registration.scope);
                    }, function(err) {
                        console.log('ServiceWorker registration failed: ', err);
                    });
                    @endif
                });
            }
        </script>
        <script type="text/javascript">

          var alert_product = <?php echo json_encode($alert_product) ?>;

          if ($(window).outerWidth() > 1199) {
              $('nav.side-navbar').removeClass('shrink is-open');
              $('#sidebar-backdrop').removeClass('is-visible');
              $('body').removeClass('sidebar-open');
          } else {
              $('nav.side-navbar').removeClass('is-open');
              $('#sidebar-backdrop').removeClass('is-visible');
              $('body').removeClass('sidebar-open');
          }
          function fitShellHeader() {
              var header = document.querySelector('header.header');
              if (!header) {
                  return;
              }
              document.documentElement.style.setProperty('--shell-header', header.offsetHeight + 'px');
          }
          fitShellHeader();
          $(window).on('resize orientationchange', fitShellHeader);
          function myFunction() {
              setTimeout(showPage, 150);
          }
          function showPage() {
            var loader = document.getElementById("loader");
            var content = document.getElementById("content");
            if (loader) loader.style.display = "none";
            if (content) content.style.display = "block";
          }
          setTimeout(showPage, 3000);

          if ($('meta[name="csrf-token"]').length) {
              $.ajaxSetup({
                  headers: {
                      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                  }
              });
          }

          function saveValue(e) {
              if (e && e.id) {
                  localStorage.setItem(e.id, e.value);
              }
          }

          $("div.alert").delay(3000).slideUp(750);

          function confirmDelete() {
              if (confirm("Are you sure want to delete?")) {
                  return true;
              }
              return false;
          }

          $("li#notification-icon").on("click", function (argument) {
              $.get('notifications/mark-as-read', function(data) {
                  $("span.notification-number").text(alert_product);
              });
          });

          $("a#add-expense").click(function(e){
            e.preventDefault();
            $('#expense-modal').modal();
          });

          $("a#send-notification").click(function(e){
            e.preventDefault();
            $('#notification-modal').modal();
          });

          $("a#add-account").click(function(e){
            e.preventDefault();
            $('#account-modal').modal();
          });

          $("a#account-statement").click(function(e){
            e.preventDefault();
            $('#account-statement-modal').modal();
          });

          $("a#profitLoss-link").click(function(e){
            e.preventDefault();
            $("#profitLoss-report-form").submit();
          });

          $("a#report-link").click(function(e){
            e.preventDefault();
            $("#product-report-form").submit();
          });

          $("a#report-link-category").click(function(e){
            e.preventDefault();
            $("#category-report-form").submit();
          });

          $("a#purchase-report-link").click(function(e){
            e.preventDefault();
            $("#purchase-report-form").submit();
          });

          $("a#sale-report-link").click(function(e){
            e.preventDefault();
            $("#sale-report-form").submit();
          });

          $("a#payment-report-link").click(function(e){
            e.preventDefault();
            $("#payment-report-form").submit();
          });

          $("a#warehouse-report-link").click(function(e){
            e.preventDefault();
            $('#warehouse-modal').modal();
          });

          $("a#user-report-link").click(function(e){
            e.preventDefault();
            $('#user-modal').modal();
          });

          $("a#customer-report-link").click(function(e){
            e.preventDefault();
            $('#customer-modal').modal();
          });

          $("a#supplier-report-link").click(function(e){
            e.preventDefault();
            $('#supplier-modal').modal();
          });

          $("a#due-report-link").click(function(e){
            e.preventDefault();
            $("#due-report-form").submit();
          });

          $(".daterangepicker-field").daterangepicker({
              callback: function(startDate, endDate, period){
                var start_date = startDate.format('YYYY-MM-DD');
                var end_date = endDate.format('YYYY-MM-DD');
                var title = start_date + ' To ' + end_date;
                $(this).val(title);
                $('#account-statement-modal input[name="start_date"]').val(start_date);
                $('#account-statement-modal input[name="end_date"]').val(end_date);
              }
          });

          $('select.selectpicker').each(function () {
              var $el = $(this);
              if ($el.data('selectpicker') || $el.parent().hasClass('bootstrap-select')) {
                  return;
              }
              $el.selectpicker({
                  style: 'btn-link',
              });
          });

          (function () {
              function isCustomerSelect($select) {
                  var name = ($select.attr('name') || '').toLowerCase();
                  var id = ($select.attr('id') || '').toLowerCase();
                  return name.indexOf('customer') !== -1 || id.indexOf('customer') !== -1 || $select.hasClass('customer-type-search');
              }

              if (!$('#customer-type-search-style').length) {
                  $('head').append('<style id="customer-type-search-style">.customer-search-empty .dropdown-menu li:not(.bs-searchbox):not(.no-results){display:none!important;}.customer-search-empty .bs-searchbox input::placeholder{color:#6c757d;}</style>');
              }

              $(document).on('shown.bs.select', 'select.selectpicker', function () {
                  var $select = $(this);
                  if (!isCustomerSelect($select)) {
                      return;
                  }
                  var $input = $select.closest('.bootstrap-select').find('.bs-searchbox input');
                  if ($input.length && !$input.attr('placeholder')) {
                      $input.attr('placeholder', 'Type name or phone to search...');
                  }
              });

              $(document).on('show.bs.select', 'select.selectpicker', function () {
                  var $select = $(this);
                  if (!isCustomerSelect($select)) {
                      return;
                  }
                  var $wrapper = $select.closest('.bootstrap-select');
                  $wrapper.addClass('customer-search-empty');
                  setTimeout(function () {
                      $wrapper.find('.bs-searchbox input').val('').trigger('keyup');
                  }, 0);
              });

              $(document).on('hidden.bs.select', 'select.selectpicker', function () {
                  $(this).closest('.bootstrap-select').removeClass('customer-search-empty');
              });

              $(document).on('keyup input', '.bs-searchbox input', function () {
                  var term = $(this).val().trim();
                  var $wrapper = $(this).closest('.bootstrap-select');
                  var $select = $wrapper.find('select.selectpicker');
                  if (!$select.length || !isCustomerSelect($select)) {
                      return;
                  }
                  if (term.length === 0) {
                      $wrapper.addClass('customer-search-empty');
                  } else {
                      $wrapper.removeClass('customer-search-empty');
                  }
              });
          })();

          function numberWithCommas(x) {
              return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
          }

          (function () {
              var tabIconMap = {
                  'category-menu': 'dripicons-tags',
                  'product-list-menu': 'dripicons-view-list',
                  'product-create-menu': 'dripicons-plus',
                  'printBarcode-menu': 'dripicons-print',
                  'adjustment-list-menu': 'dripicons-document',
                  'adjustment-create-menu': 'dripicons-document-edit',
                  'stock-count-menu': 'dripicons-checklist',
                  'purchase-list-menu': 'dripicons-cart',
                  'purchase-create-menu': 'dripicons-plus',
                  'purchase-import-menu': 'dripicons-download',
                  'sale-list-menu': 'dripicons-view-list',
                  'sale-create-menu': 'dripicons-plus',
                  'sale-import-menu': 'dripicons-download',
                  'booking-create-menu': 'dripicons-plus',
                  'booking-index-menu': 'dripicons-view-list',
                  'booking-reminders-menu': 'dripicons-bell',
                  'booking-awaiting-menu': 'dripicons-pencil',
                  'booking-pending-menu': 'dripicons-hourglass',
                  'booking-signed-menu': 'dripicons-checkmark',
                  'booking-goods-received-menu': 'dripicons-archive',
                  'booking-product-menu': 'dripicons-basket',
                  'booking-report-menu': 'dripicons-graph-line',
                  'events-dashboard-menu': 'dripicons-graph-bar',
                  'events-calendar-menu': 'dripicons-calendar',
                  'events-timesheets-menu': 'dripicons-clock',
                  'events-payments-menu': 'dripicons-wallet',
                  'events-reminders-menu': 'dripicons-bell',
                  'events-settings-menu': 'dripicons-gear',
                  'payment-index-menu': 'fa fa-clock-o',
                  'momo-payments-menu': 'fa fa-list',
                  'payout-index-menu': 'fa fa-paper-plane',
                  'desposit-index-menu': 'fa fa-university',
                  'payment-transactions-menu': 'fa fa-exchange',
                  'role-menu': 'dripicons-lock',
                  'warehouse-menu': 'dripicons-home',
                  'biller-list-menu': 'dripicons-user-id',
                  'customer-list-menu': 'dripicons-view-list',
                  'user-list-menu': 'dripicons-user',
                  'supervisor-list-menu': 'dripicons-user-group',
                  'intern-list-menu': 'fa fa-graduation-cap',
                  'customer-create-menu': 'dripicons-plus',
                  'user-create-menu': 'dripicons-plus',
                  'supervisor-create-menu': 'dripicons-plus',
                  'intern-create-menu': 'dripicons-plus',
                  'biller-create-menu': 'dripicons-plus',
                  'customer-group-menu': 'dripicons-user-group',
                  'whatsapp-groups-menu': 'dripicons-user-group',
                  'brand-menu': 'dripicons-star',
                  'unit-menu': 'dripicons-scale',
                  'currency-menu': 'dripicons-wallet',
                  'tax-menu': 'dripicons-percent',
                  'user-menu': 'dripicons-user',
                  'my-transactions-menu': 'dripicons-swap',
                  'my-holiday-menu': 'dripicons-vibrate',
                  'create-sms-menu': 'dripicons-message',
                  'backup-database-menu': 'dripicons-stack',
                  'empty-database-menu': 'dripicons-trash',
                  'general-setting-menu': 'dripicons-gear',
                  'env-setting-menu': 'dripicons-document-edit',
                  'mail-setting-menu': 'dripicons-mail',
                  'reward-point-setting-menu': 'dripicons-star',
                  'messaging-setting-menu': 'dripicons-message',
                  'sms-setting-menu': 'dripicons-message',
                  'pos-setting-menu': 'dripicons-cart',
                  'hrm-setting-menu': 'dripicons-user-group',
                  'notification-menu': 'dripicons-bell',
                  'jobs-applicants-menu': 'dripicons-user',
                  'jobs-list-menu': 'dripicons-briefcase',
                  'jobs-create-menu': 'dripicons-plus',
                  'jobs-create-intern-menu': 'dripicons-user',
                  'jobs-apps-menu': 'dripicons-user-group',
                  'jobs-awaiting-menu': 'dripicons-clock',
                  'jobs-selected-menu': 'dripicons-checkmark',
                  'jobs-rejected-menu': 'dripicons-wrong',
                  'assets-dashboard-menu': 'dripicons-meter',
                  'region-menu': 'dripicons-location',
                  'station-menu': 'dripicons-store',
                  'donor-menu': 'dripicons-user',
                  'assets-category-menu': 'dripicons-tags',
                  'assets-add-menu': 'dripicons-plus',
                  'assets-list-menu': 'dripicons-view-list',
                  'assets-activity-menu-repair': 'fa fa-wrench',
                  'assets-activity-menu': 'dripicons-document',
                  'assets-expense-menu': 'dripicons-card',
                  'assets-dispose-menu': 'dripicons-trash',
                  'assets-transfer-menu': 'dripicons-swap',
                  'assets-sale-menu': 'dripicons-cart',
                  'assets-report-menu': 'dripicons-graph-bar',
                  'assets-report-menu-refined': 'dripicons-graph-pie'
              };

              function resolveTabIcon($link, $parentLink) {
                  var liId = $link.closest('li').attr('id');
                  if (liId && tabIconMap[liId]) {
                      return tabIconMap[liId];
                  }

                  var parentIcon = $parentLink.find('i').first().attr('class');
                  if (parentIcon) {
                      var classes = parentIcon.split(' ').filter(function (cls) {
                          return cls.indexOf('dripicons-') === 0 || cls.indexOf('fa-') === 0;
                      });
                      if (classes.length) {
                          return classes[0];
                      }
                  }

                  return 'dripicons-link';
              }

              function buildModuleTabs() {
                  if (typeof window.beyondMarkSidebar === 'function') {
                      window.beyondMarkSidebar();
                  }
                  var $tabsWrap = $('#beyond-module-tabs');
                  $tabsWrap.show();

                  var $activeItem = $('#side-main-menu ul.collapse li.active').first();
                  if (!$activeItem.length) {
                      $tabsWrap.removeClass('is-visible');
                      return;
                  }

                  var $submenu = $activeItem.closest('ul.collapse');
                  var $parentLink = $submenu.siblings('a').first();
                  var $parentLi = $submenu.closest('li');
                  var parentLabel = $.trim($parentLink.find('span').first().text()) || $.trim($parentLink.text());
                  var $nav = $('#beyond-module-tabs-nav');
                  var $sub = $('#beyond-module-tabs-sub');

                  $parentLi.children('a').addClass('menu-parent-active').attr('aria-expanded', 'true');
                  $('#beyond-module-tabs-label').text(parentLabel);
                  $nav.empty();
                  $sub.empty().removeClass('is-visible');
                  var seenHref = {};

                  $submenu.find('> li > a').each(function (index) {
                      var $link = $(this);
                      var href = $link.attr('href');
                      if (!href || href === '#' || href.indexOf('javascript') === 0 || seenHref[href]) {
                          return;
                      }
                      seenHref[href] = true;

                      var $li = $link.closest('li');
                      var $badge = $link.find('.beyond-attention-badge, .badge-count, .badge').first();
                      if (!$badge.length) {
                          $badge = $li.children('.beyond-attention-badge, .badge-count, .badge').first();
                      }
                      var badgeCount = $badge.length ? $.trim($badge.text()) : '';
                      var label = $.trim($link.clone().children('.beyond-attention-badge, .badge-count, .badge').remove().end().text());
                      if (!label) {
                          return;
                      }

                      var tones = ['tone-blue', 'tone-gold', 'tone-purple', 'tone-pink', 'tone-green', 'tone-orange', 'tone-teal', 'tone-red'];
                      var eventTones = {
                          'events-dashboard-menu': 'tone-blue',
                          'events-calendar-menu': 'tone-blue',
                          'events-timesheets-menu': 'tone-orange',
                          'events-payments-menu': 'tone-purple',
                          'events-reminders-menu': 'tone-green',
                          'events-settings-menu': 'tone-gold'
                      };
                      var toneClass = eventTones[$li.attr('id')] || tones[index % tones.length];
                      var isActive = $link.closest('li').hasClass('active');
                      var iconClass = resolveTabIcon($link, $parentLink);
                      var $tab = $('<a>', {
                          'class': 'beyond-module-tab ' + toneClass + (isActive ? ' is-active' : ''),
                          'href': href
                      });
                      $tab.append($('<i>', { 'class': iconClass }));
                      $tab.append($('<span>').text(label));
                      if (badgeCount !== '') {
                          var useAttention = $badge.hasClass('beyond-attention-badge') || (parseInt(badgeCount, 10) > 0 && /awaiting (approval|signature)/i.test(label));
                          $tab.append($('<span>', {
                              'class': useAttention ? 'beyond-attention-badge' : 'badge badge-primary badge-count',
                              'text': badgeCount,
                              'title': badgeCount + ' ' + label
                          }));
                      }

                      $nav.append($tab);
                  });

                  var $peopleItem = $('#people > li.active').first();
                  if ($peopleItem.length) {
                      $peopleItem.find('.people-sub > li > a').each(function () {
                          var $link = $(this);
                          var href = $link.attr('href');
                          if (!href || href === '#') {
                              return;
                          }
                          var label = $.trim($link.text());
                          if (!label) {
                              return;
                          }
                          var isActive = $link.closest('li').hasClass('active');
                          var $tab = $('<a>', {
                              'class': 'beyond-module-tab tone-teal' + (isActive ? ' is-active' : ''),
                              'href': href
                          });
                          $tab.append($('<i>', { 'class': 'dripicons-plus' }));
                          $tab.append($('<span>').text(label));
                          $sub.append($tab);
                      });
                      if ($sub.children().length) {
                          $sub.addClass('is-visible');
                      }
                  }

                  if ($submenu.attr('id') === 'payments') {
                      $tabsWrap.addClass('is-payments');
                  } else {
                      $tabsWrap.removeClass('is-payments');
                  }
                  if ($submenu.attr('id') === 'events-module') {
                      $tabsWrap.addClass('is-events');
                  } else {
                      $tabsWrap.removeClass('is-events');
                  }
                  if ($nav.children().length) {
                      $tabsWrap.addClass('is-visible');
                  } else {
                      $tabsWrap.removeClass('is-visible');
                  }
              }

              $('#side-main-menu > li > a[data-toggle="collapse"]').not('.product-submenu-toggle').each(function () {
                  $(this).removeAttr('data-toggle').removeAttr('aria-expanded');
              });

              $('#side-main-menu > li > a[href^="#"]').not('.product-submenu-toggle').on('click', function (e) {
                  e.preventDefault();
                  var target = $(this).attr('href');
                  var $firstLink = $(target).find('> li > a[href]').filter(function () {
                      var href = $(this).attr('href');
                      return href && href !== '#' && href.indexOf('javascript') !== 0;
                  }).first();

                  if ($firstLink.length) {
                      window.location.href = $firstLink.attr('href');
                  }
              });

              window.beyondBuildModuleTabs = buildModuleTabs;
              function queryOf(href) {
                  try {
                      var a = document.createElement('a');
                      a.href = href;
                      var out = {};
                      (a.search || '').replace(/^\?/, '').split('&').forEach(function (pair) {
                          if (!pair) return;
                          var bits = pair.split('=');
                          out[decodeURIComponent(bits[0])] = decodeURIComponent((bits[1] || '').replace(/\+/g, ' '));
                      });
                      return out;
                  } catch (e) {
                      return {};
                  }
              }
              function queryFits(linkQuery, pageQuery) {
                  var keys = Object.keys(linkQuery);
                  if (!keys.length) return true;
                  for (var i = 0; i < keys.length; i++) {
                      if (String(pageQuery[keys[i]] || '') !== String(linkQuery[keys[i]] || '')) return false;
                  }
                  return true;
              }
              function markCurrent(link) {
                  $('#side-main-menu li.active').removeClass('active');
                  var $li = $(link).closest('li');
                  $li.addClass('active');
                  $li.parents('li').addClass('active');
              }
              window.beyondMarkSidebar = function () {
                  function pathOf(href) {
                      if (!href || href.charAt(0) === '#' || href.indexOf('javascript') === 0) return '';
                      try {
                          var a = document.createElement('a');
                          a.href = href;
                          return (a.pathname || '').replace(/\/+$/, '') || '/';
                      } catch (e) {
                          return '';
                      }
                  }
                  var path = (window.location.pathname || '').replace(/\/+$/, '') || '/';
                  var pageQuery = queryOf(window.location.href);
                  var here = path + (window.location.search || '');
                  var $peopleSub = null;
                  $('#people .people-sub a[href]').each(function () {
                      var href = $(this).attr('href') || '';
                      var p = pathOf(href);
                      if (!p || !queryFits(queryOf(href), pageQuery)) return;
                      var search = '';
                      try {
                          var a = document.createElement('a');
                          a.href = href;
                          search = a.search || '';
                      } catch (e) {}
                      if ((p + search) === here) {
                          $peopleSub = $(this);
                      }
                  });
                  if ($peopleSub && $peopleSub.length) {
                      markCurrent($peopleSub);
                      return;
                  }
                  var $peopleList = null;
                  $('#people > li > a[href]').each(function () {
                      var p = pathOf($(this).attr('href'));
                      if (p && path === p) {
                          $peopleList = $(this);
                      }
                  });
                  if ($peopleList && $peopleList.length) {
                      markCurrent($peopleList);
                      return;
                  }
                  if (path === '/admin') {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#sidebar-dashboard').addClass('active');
                      return;
                  }
                  if (path.indexOf('/admin/internship/supervisor/submissions') === 0) {
                      var $grade = $('#ip-grade-queue, #ip-admin-queue').first();
                      if ($grade.length) {
                          markCurrent($grade);
                      }
                      return;
                  }
                  var best = null;
                  var bestScore = -1;
                  $('#side-main-menu ul.collapse > li > a[href]').each(function () {
                      var href = $(this).attr('href') || '';
                      var p = pathOf(href);
                      if (!p || p === '/admin') return;
                      var exact = path === p;
                      var child = path.indexOf(p + '/') === 0;
                      if (!exact && !child) return;
                      var linkQuery = queryOf(href);
                      if (!queryFits(linkQuery, pageQuery)) return;
                      var score = p.length + (exact ? 1000 : 0) + (Object.keys(linkQuery).length ? 5000 : 0);
                      var inHrm = $(this).closest('#hrm').length > 0;
                      var bestInHrm = best && $(best).closest('#hrm').length > 0;
                      if (score > bestScore || (score === bestScore && inHrm && !bestInHrm)) {
                          bestScore = score;
                          best = this;
                      }
                  });
                  if (!best) {
                      $('#side-main-menu > li > a[href]').each(function () {
                          var href = $(this).attr('href') || '';
                          if (href.charAt(0) === '#') return;
                          if (pathOf(href) === path) best = this;
                      });
                  }
                  if (best) {
                      markCurrent(best);
                  }
              };
              window.beyondMarkSidebar();
              buildModuleTabs();
              $(document).ready(buildModuleTabs);
          })();
        </script>
        <script>
            window.PEOPLE_PHONE_LOOKUP = @json(auth()->check() ? route('people.phone-lookup') : '');
        </script>
        @if(auth()->check())
            <script src="{{ asset('public/js/phone-holder-lookup.js') }}"></script>
        @endif
      @include('partials.christmas_santa')
</body>
    </html>
