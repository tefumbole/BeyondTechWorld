<?php

namespace App\Http\Controllers;

use App\StockDuration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Redirect;
use App\Customer;
use App\CustomerGroup;
use App\Warehouse;
use App\Biller;
use App\Brand;
use App\Category;
use App\Product;
use App\Unit;
use App\Tax;
use App\Sale;
use App\Delivery;
use App\PosSetting;
use App\Product_Sale;
use App\Product_Warehouse;
use App\Payment;
use App\Account;
use App\Coupon;
use App\GiftCard;
use App\PaymentWithCheque;
use App\PaymentWithGiftCard;
use App\PaymentWithCreditCard;
use App\PaymentWithPaypal;
use App\User;
use App\Variant;
use App\ProductVariant;
use App\CashRegister;
use App\Returns;
use App\Expense;
use App\ProductPurchase;
use App\ProductBatch;
use App\Purchase;
use App\RewardPointSetting;
use DB;
use App\Services\CampayPayoutService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use PDF;
use App\GeneralSetting;
use Stripe\Stripe;
use NumberToWords\NumberToWords;
use Auth;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Mail\UserNotification;
use Illuminate\Support\Facades\Mail;
use Srmklive\PayPal\Services\ExpressCheckout;
use Srmklive\PayPal\Services\AdaptivePayments;
use GeniusTS\HijriDate\Date;
use Illuminate\Support\Facades\Validator;

class SaleController extends Controller
{
    public function sendWhatsapp(Request $request)
    {
        $data = $request->all();
        return $this->genPDFInvoice($data['sale_id']);
    }

    public function genPDFInvoice($id)
    {
        $lims_sale_data = Sale::find($id);
        if (!$lims_sale_data) {
            return back()->with('not_permitted', 'Sale not found.');
        }
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        $content = $this->buildSaleInvoicePdfBinary($id);
        $safeRef = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $lims_sale_data->reference_no);
        if ($safeRef === '' || $safeRef === null) {
            $safeRef = 'sale-'.$id;
        }
        $dir = public_path('sale-invoices');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            $path = $dir.'/'.$safeRef.'.pdf';
            file_put_contents($path, $content);
        } else {
            Storage::put('public/sale/sale_invoice.pdf', $content);
            $path = storage_path('app/public/sale/sale_invoice.pdf');
        }

        $message = 'Sale notification sent successfully';
        try{
            $this->wpPDFMessage($path, $lims_customer_data, 'sale_invoice.pdf', null, null, true);
        }
        catch(\Exception $e){
            $message = 'Sale notification not sent: '.$e->getMessage().'. Please verify WhatsApp settings and customer phone number.';
        }
        return back()->with('message', $message);
    }

    public function index(Request $request)
    {
        try {
            app(\App\Services\ReceivedMomoSettlement::class)->settle();
        } catch (\Throwable $e) {
        }
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-index')) {
            $permissions = Role::findByName($role->name)->permissions;
            foreach ($permissions as $permission)
                $all_permission[] = $permission->name;
            if(empty($all_permission))
                $all_permission[] = 'dummy text';

            if($request->input('warehouse_id'))
                $warehouse_id = $request->input('warehouse_id');
            else
                $warehouse_id = 0;

            if($request->input('starting_date')) {
                $starting_date = $request->input('starting_date');
                $ending_date = $request->input('ending_date');
            }
            else {
                $starting_date = date("Y-m-d", strtotime(date('Y-m-d', strtotime('-1 year', strtotime(date('Y-m-d') )))));
                $ending_date = date("Y-m-d");
            }

            $lims_gift_card_list = GiftCard::where("is_active", true)->get();
            $balance = [];
            $expired_date = [];
            foreach ($lims_gift_card_list as $gift_card) {
                $balance[$gift_card->id] = $gift_card->amount - $gift_card->expense;
                $expired_date[$gift_card->id] = $gift_card->expired_date;
            }
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_account_list = Account::with('departments')->where('is_active', true)->get();

            $lims_customer_list = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone_number']);

            return view('sale.index',compact('starting_date', 'ending_date', 'warehouse_id', 'lims_gift_card_list', 'lims_pos_setting_data', 'lims_reward_point_setting_data', 'lims_account_list', 'lims_warehouse_list', 'all_permission', 'lims_customer_list', 'balance', 'expired_date'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function saleData(Request $request)
    {
        try {
            app(PaymentController::class)->applyConfirmedSalePayments();
        } catch (\Throwable $e) {
            \Log::warning('Confirmed sale payments were not applied: '.$e->getMessage());
        }
        $columns = array(
            1 => 'created_at',
            3 => 'grand_total',
            4 => 'paid_amount',
        );

        $warehouse_id = $request->input('warehouse_id');

        if(Auth::user()->role_id > 2 && config('staff_access') == 'own')
            $totalData = Sale::where('user_id', Auth::id())
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->count();
        elseif($warehouse_id != 0)
            $totalData = Sale::where('warehouse_id', $warehouse_id)->whereDate('created_at', '>=' ,$request->input('starting_date'))->whereDate('created_at', '<=' ,$request->input('ending_date'))->count();
        else
            $totalData = Sale::whereDate('created_at', '>=' ,$request->input('starting_date'))->whereDate('created_at', '<=' ,$request->input('ending_date'))->count();

        $totalFiltered = $totalData;
        if($request->input('length') != -1)
            $limit = $request->input('length');
        else
            $limit = $totalData;
        $start = $request->input('start');
        $orderColumn = (int) $request->input('order.0.column');
        $order = 'sales.'.(isset($columns[$orderColumn]) ? $columns[$orderColumn] : 'created_at');
        $dir = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        if(empty($request->input('search.value'))) {
            if(Auth::user()->role_id > 2 && config('staff_access') == 'own')
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->where('user_id', Auth::id())
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderBy($order, $dir)
                        ->get();
            elseif($warehouse_id != 0)
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->where('warehouse_id', $warehouse_id)
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderBy($order, $dir)
                        ->get();
            else
                $sales = Sale::with('biller', 'customer', 'warehouse', 'user')
                        ->whereDate('created_at', '>=' ,$request->input('starting_date'))
                        ->whereDate('created_at', '<=' ,$request->input('ending_date'))
                        ->offset($start)
                        ->limit($limit)
                        ->orderBy($order, $dir)
                        ->get();
        }
        else
        {
            $search = $request->input('search.value');
            if(Auth::user()->role_id > 2 && config('staff_access') == 'own') {
                $sales =  Sale::select('sales.*')
                            ->with('biller', 'customer', 'warehouse', 'user')
                            ->join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere([
                                ['sales.reference_no', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.phone_number', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['billers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->offset($start)
                            ->limit($limit)
                            ->orderBy($order,$dir)->get();

                $totalFiltered = Sale::
                            join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere([
                                ['sales.reference_no', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['customers.phone_number', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->orwhere([
                                ['billers.name', 'LIKE', "%{$search}%"],
                                ['sales.user_id', Auth::id()]
                            ])
                            ->count();
            }
            else {
                $sales =  Sale::select('sales.*')
                            ->with('biller', 'customer', 'warehouse', 'user')
                            ->join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere('sales.reference_no', 'LIKE', "%{$search}%")
                            ->orwhere('customers.name', 'LIKE', "%{$search}%")
                            ->orwhere('customers.phone_number', 'LIKE', "%{$search}%")
                            ->orwhere('billers.name', 'LIKE', "%{$search}%")
                            ->offset($start)
                            ->limit($limit)
                            ->orderBy($order,$dir)->get();

                $totalFiltered = Sale::
                            join('customers', 'sales.customer_id', '=', 'customers.id')
                            ->join('billers', 'sales.biller_id', '=', 'billers.id')
                            ->whereDate('sales.created_at', '=' , date('Y-m-d', strtotime(str_replace('/', '-', $search))))
                            ->where('sales.user_id', Auth::id())
                            ->orwhere('sales.reference_no', 'LIKE', "%{$search}%")
                            ->orwhere('customers.name', 'LIKE', "%{$search}%")
                            ->orwhere('customers.phone_number', 'LIKE', "%{$search}%")
                            ->orwhere('billers.name', 'LIKE', "%{$search}%")
                            ->count();
            }
        }
        $data = array();
        if(!empty($sales))
        {
            foreach ($sales as $key=>$sale)
            {
                $nestedData['id'] = $sale->id;
                $nestedData['key'] = $key;
                $nestedData['date'] = date(config('date_format'), strtotime($sale->created_at->toDateString()));
                $nestedData['reference_no'] = $sale->reference_no;
                $nestedData['biller'] = $sale->biller->name ?? 'NAN';
                $nestedData['customer'] = $sale->customer->name.'<input type="hidden" class="deposit" value="'.($sale->customer->deposit - $sale->customer->expense).'" />'.'<input type="hidden" class="points" value="'.$sale->customer->points.'" />';

                if($sale->sale_status == 1){
                    $nestedData['sale_status'] = '<div class="badge badge-success">'.trans('file.Completed').'</div>';
                    $sale_status = trans('file.Completed');
                }
                elseif($sale->sale_status == 2){
                    $nestedData['sale_status'] = '<div class="badge badge-danger">'.trans('file.Pending').'</div>';
                    $sale_status = trans('file.Pending');
                }
                else{
                    $nestedData['sale_status'] = '<div class="badge badge-warning">'.trans('file.Draft').'</div>';
                    $sale_status = trans('file.Draft');
                }

                if($sale->payment_status == 1)
                    $nestedData['payment_status'] = '<div class="badge badge-danger">'.trans('file.Pending').'</div>';
                elseif($sale->payment_status == 2)
                    $nestedData['payment_status'] = '<div class="badge badge-danger">'.trans('file.Due').'</div>';
                elseif($sale->payment_status == 3)
                    $nestedData['payment_status'] = '<div class="badge badge-warning">'.trans('file.Partial').'</div>';
                else
                    $nestedData['payment_status'] = '<div class="badge badge-success">'.trans('file.Paid').'</div>';

                $nestedData['grand_total'] = number_format($sale->grand_total, 0);
                $nestedData['paid_amount'] = number_format($sale->paid_amount, 0);
                $nestedData['due'] = number_format($sale->grand_total - $sale->paid_amount, 0);
                $nestedData['options'] = '<div class="btn-group">
                            <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'.trans("file.action").'
                              <span class="caret"></span>
                              <span class="sr-only">Toggle Dropdown</span>
                            </button>
                            <ul class="dropdown-menu edit-options dropdown-menu-right dropdown-default" user="menu">
                                <li><a href="'.route('sale.invoice', $sale->id).'" class="btn btn-link"><i class="fa fa-copy"></i> '.trans('file.Generate Invoice').'</a></li>
                                <li>
                                    <button type="button" class="btn btn-link view"><i class="fa fa-eye"></i> '.trans('file.View').'</button>
                                </li>';
                if(in_array("sales-edit", $request['all_permission'])){
                    if($sale->sale_status != 3)
                        $nestedData['options'] .= '<li>
                            <a href="'.route('sales.edit', $sale->id).'" class="btn btn-link"><i class="dripicons-document-edit"></i> '.trans('file.edit').'</a>
                            </li>';
                    else
                        $nestedData['options'] .= '<li>
                            <a href="'.url('sales/'.$sale->id.'/create').'" class="btn btn-link"><i class="dripicons-document-edit"></i> '.trans('file.edit').'</a>
                        </li>';
                }
                $dueNow = (float) $sale->grand_total - (float) $sale->paid_amount;
                if ((int) $sale->payment_status !== 4 && (float) $sale->paid_amount <= 0 && $dueNow > 0.5) {
                    $nestedData['options'] .= \Form::open(["route" => ["sale.send_payment", $sale->id], "method" => "POST"]).'
                        <li>
                            <button type="submit" class="btn btn-link"><i class="fa fa-paper-plane"></i> Send to Payment</button>
                        </li>'.\Form::close();
                }
                $nestedData['options'] .=
                    '<li>
                        <button type="button" class="add-payment btn btn-link" data-id="'.$sale->id.'" data-name="'.e(optional($sale->customer)->name).'" data-phone="'.e(optional($sale->customer)->phone_number).'" data-ref="'.e($sale->reference_no).'" data-due="'.(int) round(max(0, $dueNow)).'" data-toggle="modal" data-target="#add-payment"><i class="fa fa-plus"></i> '.trans('file.Add Payment').'</button>
                    </li>';
                if($dueNow >= 100) {
                    $nestedData['options'] .= '<li>
                        <button type="button" class="btn btn-link request-payment" data-id="'.$sale->id.'" data-due="'.(int) round($dueNow).'" data-name="'.e(optional($sale->customer)->name).'" data-ref="'.e($sale->reference_no).'"><i class="fa fa-whatsapp"></i> Request payment</button>
                    </li>';
                }
                $nestedData['options'] .=
                    '<li>
                        <button type="button" class="get-payment btn btn-link" data-id = "'.$sale->id.'"><i class="fa fa-money"></i> '.trans('file.View Payment').'</button>
                    </li>
                    <li>
                        <button type="button" class="add-delivery btn btn-link" data-id = "'.$sale->id.'"><i class="fa fa-truck"></i> '.trans('file.Add Delivery').'</button>
                    </li>';
                if(in_array("sales-delete", $request['all_permission']))
                    $nestedData['options'] .= \Form::open(["route" => ["sales.destroy", $sale->id], "method" => "DELETE"] ).'
                            <li>
                              <button type="submit" class="btn btn-link" onclick="return confirmDelete()"><i class="dripicons-trash"></i> '.trans("file.delete").'</button>
                            </li>'.\Form::close().'
                        </ul>
                    </div>';
                // data for sale details by one click
                $coupon = Coupon::find($sale->coupon_id);
                if($coupon)
                    $coupon_code = $coupon->code;
                else
                    $coupon_code = null;

                $nestedData['sale'] = array( '[ "'.date(config('date_format'), strtotime($sale->created_at->toDateString())).'"', ' "'.$sale->reference_no.'"', ' "'.$sale_status.'"', ' "'.$sale->biller->name.'"', ' "'.$sale->biller->company_name.'"', ' "'.$sale->biller->email.'"', ' "'.$sale->biller->phone_number.'"', ' "'.$sale->biller->address.'"', ' "'.$sale->biller->city.'"', ' "'.$sale->customer->name.'"', ' "'.$sale->customer->phone_number.'"', ' "'.$sale->customer->address.'"', ' "'.$sale->customer->city.'"', ' "'.$sale->id.'"', ' "'.$sale->total_tax.'"', ' "'.$sale->total_discount.'"', ' "'.$sale->total_price.'"', ' "'.$sale->order_tax.'"', ' "'.$sale->order_tax_rate.'"', ' "'.$sale->order_discount.'"', ' "'.$sale->shipping_cost.'"', ' "'.$sale->grand_total.'"', ' "'.$sale->paid_amount.'"', ' "'.\App\Support\BookingNoteFormatter::forCompactHtml($sale->sale_note).'"', ' "'.preg_replace('/[\n\r]/', "<br>", $sale->staff_note).'"', ' "'.$sale->user->name.'"', ' "'.$sale->user->email.'"', ' "'.$sale->warehouse->name.'"', ' "'.$coupon_code.'"', ' "'.$sale->coupon_discount.'"]'
                );
                $data[] = $nestedData;
            }
        }
        $json_data = array(
            "draw"            => intval($request->input('draw')),
            "recordsTotal"    => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data"            => $data
        );

        echo json_encode($json_data);
    }

    public function create()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-add')) {
            $lims_customer_list = Customer::where('is_active', true)->get();
            if(Auth::user()->role_id > 2) {
                $lims_warehouse_list = Warehouse::where([
                    ['is_active', true],
                    ['id', Auth::user()->warehouse_id]
                ])->get();
                $lims_biller_list = Biller::where([
                    ['is_active', true],
                    ['id', Auth::user()->biller_id]
                ])->get();
            }
            else {
                $lims_warehouse_list = Warehouse::where('is_active', true)->get();
                $lims_biller_list = Biller::where('is_active', true)->get();
            }
            $permissions = $role->permissions;
            foreach ($permissions as $permission) {
                $all_permission[] = $permission->name;
            }

            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_category_list = Category::where('is_active', true)->orderBy('name')->get();
            $lims_unit_list = Unit::where('is_active', true)->orderBy('unit_name')->get();
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            list($lims_customer_list, $lims_warehouse_list, $lims_biller_list, $lims_pos_setting_data) = $this->companySaleLists(
                $lims_customer_list,
                $lims_warehouse_list,
                $lims_biller_list,
                $lims_pos_setting_data
            );

            return view('sale.create',compact('all_permission', 'lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_pos_setting_data', 'lims_tax_list', 'lims_reward_point_setting_data', 'lims_category_list', 'lims_unit_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function store(Request $request)
    {
        $data = $request->all();
        if(isset($request->reference_no)) {
            $this->validate($request, [
                'reference_no' => [
                    'max:191', 'required', 'unique:sales'
                ],
            ]);
        }
        //return dd($data);
        $data['user_id'] = Auth::id();
        $cash_register_data = CashRegister::where([
            ['user_id', $data['user_id']],
            ['warehouse_id', $data['warehouse_id']],
            ['status', true]
        ])->first();

        if($cash_register_data)
            $data['cash_register_id'] = $cash_register_data->id;

        $posSplit = [];
        if($data['pos']) {
            if (in_array((int) $data['paid_by_id'], [3, 10, 11], true)) {
                return back()->with('not_permitted', 'Use Cash, MoMo, Deposit, or Send to payment.');
            }
            if ((int) $data['paid_by_id'] === 6) {
                $depositCustomer = Customer::find($data['customer_id']);
                $available = $depositCustomer ? ((float) $depositCustomer->deposit - (float) $depositCustomer->expense) : 0;
                $depositPay = (float) str_replace(',', '', (string) (isset($data['paid_amount']) ? $data['paid_amount'] : 0));
                if ($depositPay - $available > 0.01) {
                    return back()->with('not_permitted', 'The deposit balance is '.number_format(max(0, $available), 0, '.', ' ').' XAF.');
                }
            }
            if(!isset($data['reference_no']))
                $data['reference_no'] = 'posr-' . date("Ymd") . '-'. date("his");

            $typedPosPaid = (float) str_replace(',', '', (string) (isset($data['paid_amount']) ? $data['paid_amount'] : 0));
            $balance = $data['grand_total'] - $data['paid_amount'];
            $data['payment_status'] = $this->paymentStatusForBalance($data['paid_amount'], $balance);

            if($data['paid_by_id'] == 8 || $data['paid_by_id'] == 9) {
                $data['payment_status'] = 1;
                $data['paid_amount'] = 0;
                if($data['paid_by_id'] == 9) {
                    $paying_method = 'Pay Later';
                }
            }
            $posSplit = (! empty($data['pos']) && $request->input('pay_mode') === 'split')
                ? $this->posSplitLines($request)
                : [];
            if ($posSplit instanceof \Illuminate\Http\RedirectResponse) {
                return $posSplit;
            }
            if ($posSplit && (int) $data['paid_by_id'] === 1) {
                $splitSum = 0;
                foreach ($posSplit as $splitLine) {
                    $splitSum += $splitLine['amount'];
                }
                $grand = (float) str_replace(',', '', (string) $data['grand_total']);
                if ($splitSum - $grand > 0.01) {
                    return back()->with('not_permitted', 'The split is more than the bill.');
                }
                $data['paid_amount'] = $splitSum;
                $data['paying_amount'] = $grand;
                $data['payment_status'] = $this->paymentStatusForBalance($splitSum, $grand - $splitSum);
            } elseif ($posSplit && (int) $data['paid_by_id'] === 8) {
                $splitSum = 0;
                foreach ($posSplit as $splitLine) {
                    $splitSum += $splitLine['amount'];
                }
                $grand = (float) str_replace(',', '', (string) $data['grand_total']);
                if ($splitSum - $grand > 0.01) {
                    return back()->with('not_permitted', 'The split is more than the bill.');
                }
            } elseif ($posSplit) {
                return back()->with('not_permitted', 'Split payment works with Cash or MoMo / OM.');
            }
            if($data['draft']) {
                $lims_sale_data = Sale::find($data['sale_id']);
                $lims_product_sale_data = Product_Sale::where('sale_id', $data['sale_id'])->get();
                foreach ($lims_product_sale_data as $product_sale_data) {
                    $product_sale_data->delete();
                }
                $lims_sale_data->delete();
            }
        }
        else {
            if(!isset($data['reference_no']))
                $data['reference_no'] = 'sr-' . date("Ymd") . '-'. date("his");
            foreach (['paid_amount', 'paying_amount', 'order_discount', 'order_tax', 'shipping_cost'] as $moneyField) {
                if (! isset($data[$moneyField]) || $data[$moneyField] === '' || $data[$moneyField] === null) {
                    $data[$moneyField] = 0;
                }
            }
            if ((int) $data['payment_status'] === 2) {
                $data['paid_amount'] = 0;
                $data['paying_amount'] = 0;
            }
        }

        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $documentName = $document->getClientOriginalName();
            $document->move('public/sale/documents', $documentName);
            $data['document'] = $documentName;
        }
        if($data['coupon_active']) {
            $lims_coupon_data = Coupon::find($data['coupon_id']);
            $lims_coupon_data->used += 1;
            $lims_coupon_data->save();
        }

        $lims_customer_data = Customer::find($data['customer_id']);
        if($data['paid_by_id'] == 10 && $lims_customer_data->credit_limit != null) {
            $customer_balance = $lims_customer_data->deposit - $data['paid_amount'];
            if ($lims_customer_data->credit_limit + $customer_balance < 0) {
                return back()->with('not_permitted', 'Your credit limit is exceeded.');
            }
        }

        if($data['paid_by_id'] == 11) {
            $customer_group = CustomerGroup::where('id',$lims_customer_data->customer_group_id)->first();
            if($customer_group) {
                $data['customer_group_id'] = $customer_group->id;
                if ($customer_group->credit_limit != null) {
                    $after_sale_total_credit = $customer_group->deposit - $data['paid_amount'];
                    if ($customer_group->credit_limit + $after_sale_total_credit < 0) {
                        return back()->with('not_permitted', 'Your Group Credit limit is exceeded.');
                    }
                }
            } else {
                return back()->with('not_permitted', 'You do not have customer Group.');
            }
        }

        $posMomoPhone = null;
        $posMomoAmount = 0;
        if (! $posSplit && ! empty($data['pos']) && isset($data['paid_by_id']) && (int) $data['paid_by_id'] === 8) {
            $typedMomo = trim((string) (isset($data['momo_phone']) ? $data['momo_phone'] : ''));
            $momoSource = $typedMomo !== '' ? $typedMomo : ($lims_customer_data ? $lims_customer_data->phone_number : '');
            $posMomoPhone = app(CampayPayoutService::class)->momoNumber($momoSource);
            if (! $posMomoPhone) {
                return back()->with('not_permitted', 'Enter an MTN or Orange number for MOMO/OM.');
            }
            $grand = (float) str_replace(',', '', (string) $data['grand_total']);
            $posMomoAmount = (int) round(isset($typedPosPaid) ? $typedPosPaid : 0);
            if ($posMomoAmount < 100 || $posMomoAmount - $grand > 0.01) {
                return back()->with('not_permitted', 'Enter a Mobile Money amount from 100 XAF up to the '.number_format($grand, 0, '.', ' ').' XAF bill.');
            }
        }

        $checkoutClaim = ['response' => null, 'submission' => null, 'key' => null];
        if (! empty($data['pos'])) {
            $checkoutClaim = app(\App\Services\Sales\OrderSubmissionService::class)->claimBeforeCreate($request, $data);
            if (! empty($checkoutClaim['response'])) {
                return $checkoutClaim['response'];
            }
        }

        if (! isset($data['sale_status']) || $data['sale_status'] === '' || $data['sale_status'] === null) {
            $data['sale_status'] = 1;
        }
        if (! isset($data['payment_status']) || $data['payment_status'] === '' || $data['payment_status'] === null) {
            $data['payment_status'] = 2;
        }
        if (! isset($data['paid_amount']) || $data['paid_amount'] === '' || $data['paid_amount'] === null) {
            $data['paid_amount'] = 0;
        }
        if (! isset($data['paying_amount']) || $data['paying_amount'] === '' || $data['paying_amount'] === null) {
            $data['paying_amount'] = $data['paid_amount'];
        }

        $lims_sale_data = Sale::create($data);
        if (! empty($checkoutClaim['submission'])) {
            app(\App\Services\Sales\OrderSubmissionService::class)->link($checkoutClaim['submission'], $lims_sale_data);
        }

        $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
        //checking if customer gets some points or not
        if($lims_reward_point_setting_data->is_active &&  $data['grand_total'] >= $lims_reward_point_setting_data->minimum_amount) {
            $point = (int)($data['grand_total'] / $lims_reward_point_setting_data->per_point_amount);
            $lims_customer_data->points += $point;
            $lims_customer_data->save();
        }

        if ($data['paid_by_id'] == 10) {
            $lims_customer_data->deposit -= $lims_sale_data->paid_amount;
            $lims_customer_data->save();
        }

        if ($data['paid_by_id'] == 11) {
            $customer_group->deposit -= $lims_sale_data->paid_amount;
            $customer_group->save();
        }

        //collecting male data
        $mail_data['email'] = $lims_customer_data->email;
        $mail_data['reference_no'] = $lims_sale_data->reference_no;
        $mail_data['sale_status'] = $lims_sale_data->sale_status;
        $mail_data['payment_status'] = $lims_sale_data->payment_status;
        $mail_data['total_qty'] = $lims_sale_data->total_qty;
        $mail_data['total_price'] = $lims_sale_data->total_price;
        $mail_data['order_tax'] = $lims_sale_data->order_tax;
        $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
        $mail_data['order_discount'] = $lims_sale_data->order_discount;
        $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
        $mail_data['grand_total'] = $lims_sale_data->grand_total;
        $mail_data['paid_amount'] = $lims_sale_data->paid_amount;

        $product_id = $data['product_id'];
        $product_batch_id = $data['product_batch_id'];
        $product_code = $data['product_code'];
        $qty = $data['qty'];
        $sale_unit = $data['sale_unit'];
        $net_unit_price = $data['net_unit_price'];
        $discount = $data['discount'];
        $tax_rate = $data['tax_rate'];
        $tax = $data['tax'];
        $total = $data['subtotal'];
        $product_sale = [];

        foreach ($product_id as $i => $id) {
            $product_sale['multi_product_batch_id'] = null;
            $product_sale['multi_product_batch_qty'] = null;
            $lims_product_data = Product::where('id', $id)->first();
            $product_sale['variant_id'] = null;
            $product_sale['product_batch_id'] = null;
            if($lims_product_data->type == 'combo' && $data['sale_status'] == 1){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);
                $price_list = explode(",", $lims_product_data->price_list);

                foreach ($product_list as $key=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $data['warehouse_id'] ],
                        ])->first();

                    $child_data->qty -= $qty[$i] * $qty_list[$key];
                    $child_warehouse_data->qty -= $qty[$i] * $qty_list[$key];
                    if($child_warehouse_data->qty < 0) {
                        $child_warehouse_data->qty = 0;
                    }

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }

            if($sale_unit[$i] != 'n/a') {
                $lims_sale_unit_data  = Unit::where('unit_name', $sale_unit[$i])->first();
                $sale_unit_id = $lims_sale_unit_data->id;
                if($lims_product_data->is_variant) {
                    $lims_product_variant_data = ProductVariant::select('id', 'variant_id', 'qty')->FindExactProductWithCode($id, $product_code[$i])->first();
                    $product_sale['variant_id'] = $lims_product_variant_data->variant_id;
                }

                if($data['sale_status'] == 1) {
                    if($lims_sale_unit_data->operator == '*')
                        $quantity = $qty[$i] * $lims_sale_unit_data->operation_value;
                    elseif($lims_sale_unit_data->operator == '/')
                        $quantity = $qty[$i] / $lims_sale_unit_data->operation_value;
                    //deduct quantity
                    $lims_product_data->qty = $lims_product_data->qty - $quantity;
                    if ($lims_product_data->qty < 0) {
                        $lims_product_data->qty = 0;
                    }
                    $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                    $lims_product_data->save();
                    //deduct product variant quantity if exist
                    $multi_qty = 1;
                    if($lims_product_data->is_variant) {
                        $lims_product_variant_data->qty -= $quantity;
                        if ($lims_product_variant_data->qty < 0) {
                            $lims_product_variant_data->qty = 0;
                        }
                        $lims_product_variant_data->save();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($id, $lims_product_variant_data->variant_id, $data['warehouse_id'])->first();
                    }
                    elseif($product_batch_id[$i] && $product_batch_id[$i] != "null") {
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_batch_id', $product_batch_id[$i] ],
                            ['warehouse_id', $data['warehouse_id'] ]
                        ])->first();
                        $lims_product_batch_data = ProductBatch::find($product_batch_id[$i]);

                        if ($lims_product_batch_data->qty < $quantity) {
                            $lims_product_batch_data_multi = ProductBatch::where('product_id', $lims_product_batch_data->product_id)->where('qty', '>', 0)->orderBy('expired_date')->get();
                            $multi_qty = $quantity;
                            $multi_product_batch_id = [];
                            $multi_product_batch_qty = [];

                            foreach ($lims_product_batch_data_multi as $item) {
                                $lims_product_batch_data = ProductBatch::find($item->id);
                                $lims_product_warehouse_data = Product_Warehouse::where('product_batch_id', $item->id)->first();
                                $product_sale['product_batch_id'] = $lims_product_batch_data->id;

                                if ($lims_product_batch_data->qty <= $multi_qty) {
                                    //deduct product batch quantity
                                    $multi_product_batch_id[] = $lims_product_batch_data->id;
                                    $multi_product_batch_qty[] = $lims_product_batch_data->qty;
                                    $multi_qty -= $lims_product_batch_data->qty;
                                    $lims_product_batch_data->qty = 0;
                                    $lims_product_batch_data->save();
                                    $lims_product_warehouse_data->qty = 0;
                                    $lims_product_warehouse_data->save();
                                } else {
                                    //deduct product batch quantity
                                    $lims_product_batch_data->qty -= $multi_qty;
                                    if ($lims_product_batch_data->qty < 0) {
                                        $lims_product_batch_data->qty = 0;
                                    }
                                    $multi_product_batch_id[] = $lims_product_batch_data->id;
                                    $multi_product_batch_qty[] = $multi_qty;
                                    $lims_product_batch_data->save();
                                    $lims_product_warehouse_data->qty -= $multi_qty;
                                    if ($lims_product_batch_data->qty < 0) {
                                        $lims_product_batch_data->qty = 0;
                                    }
                                    $lims_product_warehouse_data->save();
                                    break;
                                }
                                if ($multi_qty == 0) {
                                    break;
                                }
                            }
                            $product_sale['multi_product_batch_id'] = json_encode($multi_product_batch_id);
                            $product_sale['multi_product_batch_qty'] = json_encode($multi_product_batch_qty);
                        } else {
                            $product_sale['product_batch_id'] = $lims_product_batch_data->id;
                            //deduct product batch quantity
                            $lims_product_batch_data->qty -= $quantity;
                            if ($lims_product_batch_data->qty < 0) {
                                $lims_product_batch_data->qty = 0;
                            }
                            $lims_product_batch_data->save();
                        }

                    }
                    else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($id, $data['warehouse_id'])->first();
                    }

                    if ($multi_qty == 1) {
                        //deduct quantity from warehouse
                        if($lims_product_warehouse_data) {
                            $lims_product_warehouse_data->qty -= $quantity;
                            if ($lims_product_warehouse_data->qty < 0) {
                                $lims_product_warehouse_data->qty = 0;
                            }
                            $lims_product_warehouse_data->save();
                        }
                    }
                }
            }
            else
                $sale_unit_id = 0;
            if($product_sale['variant_id']){
                $variant_data = Variant::select('name')->find($product_sale['variant_id']);
                $mail_data['products'][$i] = $lims_product_data->name . ' ['. $variant_data->name .']';
            }
            else
                $mail_data['products'][$i] = $lims_product_data->name;
            if($lims_product_data->type == 'digital')
                $mail_data['file'][$i] = url('/public/product/files').'/'.$lims_product_data->file;
            else
                $mail_data['file'][$i] = '';
            if($sale_unit_id)
                $mail_data['unit'][$i] = $lims_sale_unit_data->unit_code;
            else
                $mail_data['unit'][$i] = '';

            $product_sale['sale_id'] = $lims_sale_data->id ;
            $product_sale['category_id'] = $lims_product_data->category_id;
            $product_sale['warehouse_id'] = (int)$data['warehouse_id'];
            $product_sale['product_id'] = $id;
            $product_sale['qty'] = $mail_data['qty'][$i] = $qty[$i];
            $product_sale['sale_unit_id'] = $sale_unit_id;
            $product_sale['net_unit_price'] = $net_unit_price[$i];
            $product_sale['discount'] = $discount[$i];
            $product_sale['tax_rate'] = $tax_rate[$i];
            $product_sale['tax'] = $tax[$i];
            $product_sale['total'] = $mail_data['total'][$i] = $total[$i];
            $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
            Product_Sale::create($product_sale);
        }
        if($data['sale_status'] == 3)
            $message = 'Sale successfully added to draft';
        else
            $message = ' Sale created successfully';
        if($mail_data['email'] && $data['sale_status'] == 1 && (int) $data['paid_by_id'] !== 8) {
            try {
                Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                });
            }
            catch(\Exception $e){
                $message = ' Sale created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }

        if ($posSplit && (int) $data['paid_by_id'] === 8) {
            return $this->collectPosSplit($lims_sale_data, $posSplit, $checkoutClaim, false);
        }
        if ($posSplit && (int) $data['paid_by_id'] === 1) {
            $this->recordPosCashSplit($lims_sale_data, $posSplit, isset($cash_register_data) ? $cash_register_data : null);
        } elseif((int) $data['payment_status'] === 3 || (int) $data['payment_status'] === 4 || ($data['pos'] && $data['paying_amount'] > 0)) {

            $lims_payment_data = new Payment();
            $lims_payment_data->user_id = Auth::id();

            if($data['paid_by_id'] == 1)
                $paying_method = 'Cash';
            elseif ($data['paid_by_id'] == 2) {
                $paying_method = 'Gift Card';
            }
            elseif ($data['paid_by_id'] == 10) {
                $paying_method = 'Credit';
            }
            elseif ($data['paid_by_id'] == 11) {
                $paying_method = 'Group Credit';
            }
            elseif ($data['paid_by_id'] == 9) {
                $paying_method = 'Pay Later';
            }
            elseif ($data['paid_by_id'] == 8) {
                $phone = $posMomoPhone ?: app(CampayPayoutService::class)->momoNumber($lims_customer_data->phone_number);
                $amount = $posMomoAmount ?: (int) round((float) $lims_sale_data->grand_total);
                $orders = app(\App\Services\Sales\OrderSubmissionService::class);
                $checkoutKey = ! empty($checkoutClaim['key']) ? $checkoutClaim['key'] : $orders->keyFrom($request);
                $attempt = null;
                $claimed = ['reuse' => false];
                try {
                    $claimed = app(\App\Services\Sales\PaymentAttemptService::class)->claim(
                        $checkoutKey,
                        $orders->hashPos($data),
                        $amount,
                        ['phone' => $phone, 'amount' => $amount, 'sale_id' => $lims_sale_data->id],
                        $lims_sale_data->id
                    );
                    $attempt = $claimed['attempt'];
                } catch (\App\Services\Sales\CheckoutConflictException $e) {
                    return back()->with('not_permitted', $e->getMessage());
                }
                if ($attempt && ! empty($claimed['reuse'])) {
                    if ($attempt->status === 'paid') {
                        return redirect('sales/gen_invoice/'.$lims_sale_data->id)->with('message', 'This order was already placed.');
                    }
                    if (Cache::get('pos_momo:'.$lims_sale_data->id)) {
                        return redirect()->route('pos.momo.wait', ['id' => $lims_sale_data->id]);
                    }

                    return back()->with('not_permitted', 'A Mobile Money attempt is already open for this checkout. It will not send another prompt until that attempt is reconciled.');
                }
                $external = $attempt ? (string) $attempt->external_reference : ('pos-'.$lims_sale_data->id.'-'.substr(md5(uniqid('', true)), 0, 6));
                try {
                    $body = app(CampayPayoutService::class)->collect($phone, $amount, $external, substr('POS '.$lims_sale_data->reference_no, 0, 80));
                } catch (\Throwable $e) {
                    if ($attempt) {
                        app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'unknown', null, 'timeout');
                    }
                    \Log::warning('POS Mobile Money collect did not answer: '.$e->getMessage());

                    return back()->with('not_permitted', 'Mobile Money did not answer. This checkout will not send another prompt until that attempt is reconciled.');
                }
                $campayStatus = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
                if (! is_array($body) || empty($body['reference']) || $campayStatus === 'FAILED') {
                    if ($attempt) {
                        app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'failed', ! empty($body['reference']) ? (string) $body['reference'] : null, 'declined');
                    }
                    $reason = is_array($body) && isset($body['reason']) ? $body['reason'] : '';
                    $this->parkFailedPosMomo($lims_sale_data, $phone, $amount, $external, $this->posFailureMessage($reason, $amount), is_array($body) && ! empty($body['reference']) ? (string) $body['reference'] : '');

                    return redirect()->route('pos.momo.wait', ['id' => $lims_sale_data->id]);
                }
                if ($attempt) {
                    app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'pending', (string) $body['reference']);
                }
                Cache::put('pos_momo:'.$lims_sale_data->id, [
                    'reference' => (string) $body['reference'],
                    'phone' => $phone,
                    'amount' => $amount,
                    'external' => $external,
                    'checkout_key' => $checkoutKey,
                ], now()->addHours(6));

                return redirect()->route('pos.momo.wait', ['id' => $lims_sale_data->id]);
            }
            elseif ($data['paid_by_id'] == 3) {
                $paying_method = 'JE method';
                $lims_payment_data_debit = new Payment();

                $lims_payment_data_debit->user_id = Auth::id();
                if($cash_register_data) {
                    $lims_payment_data_debit->cash_register_id = $cash_register_data->id;
                }
                if($data['credit'] == null ) {
                    $lims_account_data = Account::where('is_default_debit', true)->first();
                }else{
                    $lims_account_data = Account::where('id', $data['debit'])->first();
                }
                $lims_payment_data_debit->account_id = $lims_account_data->id;
                $lims_payment_data_debit->debit_sale_id = $lims_sale_data->id;
                $data['payment_reference'] = 'spr-'.date("Ymd").'-'.date("his");
                $lims_payment_data_debit->payment_reference = $data['payment_reference'];
                $lims_payment_data_debit->amount = $data['paid_amount'];
                $lims_payment_data_debit->change = $data['paying_amount'] - $data['paid_amount'];
                $lims_payment_data_debit->paying_method = $paying_method;
                $lims_payment_data_debit->payment_note = $data['payment_note'];
                $lims_payment_data_debit->save();
            }
            elseif ($data['paid_by_id'] == 4)
                $paying_method = 'Cheque';
            elseif ($data['paid_by_id'] == 5)
                $paying_method = 'Paypal';
            elseif($data['paid_by_id'] == 6)
                $paying_method = 'Deposit';
            elseif($data['paid_by_id'] == 7) {
                $paying_method = 'Points';
                $lims_payment_data->used_points = $data['used_points'];
            }

            if($cash_register_data) {
                $lims_payment_data->cash_register_id = $cash_register_data->id;
            }
            if(!array_key_exists('credit', $data)) {
                $lims_account_data = Account::where('is_default', true)->first();
            }else{
                $lims_account_data = Account::where('id', $data['credit'])->first();
            }
            if (! $lims_account_data) {
                $lims_account_data = Account::orderBy('id')->first();
            }
            if (! $lims_account_data) {
                return redirect('sales/gen_invoice/'.$lims_sale_data->id)->with('message', 'Sale created. Add an account before this payment can be recorded.');
            }
            if (! isset($paying_method)) {
                $paying_method = 'Cash';
            }
            $lims_payment_data->account_id = $lims_account_data->id;
            $lims_payment_data->sale_id = $lims_sale_data->id;
            $data['payment_reference'] = 'spr-'.date("Ymd").'-'.date("his");
            $lims_payment_data->payment_reference = $data['payment_reference'];
            $lims_payment_data->amount = $data['paid_amount'];
            $lims_payment_data->change = $data['paying_amount'] - $data['paid_amount'];
            $lims_payment_data->paying_method = $paying_method;
            $lims_payment_data->payment_note = $data['payment_note'];
            $lims_payment_data->save();

            $lims_payment_data = Payment::latest()->first();
            $data['payment_id'] = $lims_payment_data->id;

            if($paying_method == 'Credit Card'){
                $lims_pos_setting_data = PosSetting::latest()->first();
                Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
                $token = $data['stripeToken'];
                $grand_total = $data['grand_total'];

                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $data['customer_id'])->first();

                if(!$lims_payment_with_credit_card_data) {
                    // Create a Customer:
                    $customer = \Stripe\Customer::create([
                        'source' => $token
                    ]);

                    // Charge the Customer instead of the card:
                    $charge = \Stripe\Charge::create([
                        'amount' => $grand_total * 100,
                        'currency' => 'usd',
                        'customer' => $customer->id
                    ]);
                    $data['customer_stripe_id'] = $customer->id;
                }
                else {
                    $customer_id =
                        $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $grand_total * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id, // Previously stored, then retrieved
                    ]);
                    $data['customer_stripe_id'] = $customer_id;
                }
                $data['charge_id'] = $charge->id;
                PaymentWithCreditCard::create($data);
            }
            elseif ($paying_method == 'Gift Card') {
                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['paid_amount'];
                $lims_gift_card_data->save();
                PaymentWithGiftCard::create($data);
            }
            elseif ($paying_method == 'Cheque') {
                PaymentWithCheque::create($data);
            }
            elseif ($paying_method == 'Paypal') {
                $provider = new ExpressCheckout;
                $paypal_data = [];
                $paypal_data['items'] = [];
                foreach ($data['product_id'] as $key => $product_id) {
                    $lims_product_data = Product::find($product_id);
                    $paypal_data['items'][] = [
                        'name' => $lims_product_data->name,
                        'price' => ($data['subtotal'][$key]/$data['qty'][$key]),
                        'qty' => $data['qty'][$key]
                    ];
                }
                $paypal_data['items'][] = [
                    'name' => 'Order Tax',
                    'price' => $data['order_tax'],
                    'qty' => 1
                ];
                $paypal_data['items'][] = [
                    'name' => 'Order Discount',
                    'price' => $data['order_discount'] * (-1),
                    'qty' => 1
                ];
                $paypal_data['items'][] = [
                    'name' => 'Shipping Cost',
                    'price' => $data['shipping_cost'],
                    'qty' => 1
                ];
                if($data['grand_total'] != $data['paid_amount']){
                    $paypal_data['items'][] = [
                        'name' => 'Due',
                        'price' => ($data['grand_total'] - $data['paid_amount']) * (-1),
                        'qty' => 1
                    ];
                }
                //return $paypal_data;
                $paypal_data['invoice_id'] = $lims_sale_data->reference_no;
                $paypal_data['invoice_description'] = "Reference # {$paypal_data['invoice_id']} Invoice";
                $paypal_data['return_url'] = url('/sale/paypalSuccess');
                $paypal_data['cancel_url'] = url('/sale/create');

                $total = 0;
                foreach($paypal_data['items'] as $item) {
                    $total += $item['price']*$item['qty'];
                }

                $paypal_data['total'] = $total;
                $response = $provider->setExpressCheckout($paypal_data);
                // This will redirect user to PayPal
                app(\App\Services\Sales\OrderSubmissionService::class)->finish($lims_sale_data);

                return redirect($response['paypal_link']);
            }
            elseif($paying_method == 'Deposit'){
                $lims_customer_data->deposit -= $data['paid_amount'];
                $lims_customer_data->save();
            }
            elseif($paying_method == 'Points'){
                $lims_customer_data->points -= $data['used_points'];
                $lims_customer_data->save();
            }
        }

        $biller = Biller::find($request->biller_id);

        if($data['paid_by_id'] == 1)
            $paying_method = 'Cash';
        elseif ($data['paid_by_id'] == 2)
            $paying_method = 'Gift Card';
        elseif ($data['paid_by_id'] == 3)
            $paying_method = 'JE Method';
        elseif ($data['paid_by_id'] == 4)
            $paying_method = 'Cheque';
        elseif ($data['paid_by_id'] == 5)
            $paying_method = 'Paypal';
        elseif($data['paid_by_id'] == 6)
            $paying_method = 'Deposit';
        elseif($data['paid_by_id'] == 7)
            $paying_method = 'Points';
        elseif($data['paid_by_id'] == 8)
            $paying_method = 'Momo/Orange';
        elseif($data['paid_by_id'] == 9)
            $paying_method = 'Pay Later';
        elseif($data['paid_by_id'] == 10)
            $paying_method = 'Credit';
        elseif($data['paid_by_id'] == 11)
            $paying_method = 'Group Credit';

        $message = $this->sendWhatsappMsg($lims_customer_data, $lims_sale_data, $mail_data, $biller, $paying_method, $net_unit_price);
        app(\App\Services\Sales\OrderSubmissionService::class)->finish($lims_sale_data);

        $role = Role::find(Auth::user()->role_id);
        $role->revokePermissionTo('search_all_products');

        if($data['paid_by_id'] == 9) {
            return back()->with('message', $message)        ;
        }

        if ($data['payment_status'] == 4) {
            if ($lims_sale_data->products->count() > 0) {
                Delivery::create([
                    'sale_id' => $lims_sale_data->id,
                    'reference_no' => 'dr-' . date("Ymd") . '-'. date("his"),
                    'user_id' => Auth::id(),
                    'customer_id' => $lims_customer_data->id,
                    'address' => $lims_customer_data->address.' '.$lims_customer_data->city.' '.$lims_customer_data->country,
                    'delivered_by' => Auth::user()->name,
                    'recieved_by' => $lims_customer_data->name,
                    'status' => 0,
                ]);
            }
        }

        if($data['pos'] == 1) {
            if($lims_sale_data->sale_status == '1') {
                return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', $message);
            }
            return redirect('pos')->with('message', $message);
        }else{
            if($lims_sale_data->sale_status == '1') {
                return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', $message);
            }
            return redirect('sales')->with('message', $message);
        }
    }


    public function addPaymentMTN(Request $request)
    {
        $data = $request->all();
//        dd($data);
        if($data['status'] != 'SUCCESSFUL'){
            return back()->with('not_permitted', 'payment failed.');
        }

        $data['sale_id'] = $data['external_reference'];
        $data['amount'] = $data['app_amount'];
        $data['payment_reference'] = $data['reference'];

        if (!$data['amount'])
            $data['amount'] = 0.00;

        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        if ($balance > 0 || $balance < 0) {

            $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        } elseif ($balance == 0) {
            $lims_sale_data->payment_status = 4;
            if ($lims_sale_data->products->count() > 0) {
                Delivery::create([
                    'sale_id' => $lims_sale_data->id,
                    'reference_no' => 'dr-' . date("Ymd") . '-' . date("his"),
                    'user_id' => Auth::id(),
                    'customer_id' => $lims_customer_data->id,
                    'address' => $lims_customer_data->address . ' ' . $lims_customer_data->city . ' ' . $lims_customer_data->country,
                    'delivered_by' => Auth::user()->name,
                    'recieved_by' => $lims_customer_data->name,
                    'status' => 0,
                ]);
            }
        }
        $paying_method = 'Momo/Orange';

        $cash_register_data = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $lims_sale_data->warehouse_id],
            ['status', true]
        ])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if($cash_register_data)
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        $lims_payment_data->account_id = 1;
        $data['payment_reference'] = 'spr-' . date("Ymd") . '-'. date("his");
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $balance - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = $data['payment_note'] ?? '';
        $lims_payment_data->save();
        $lims_sale_data->save();

        $lims_payment_data = Payment::latest()->first();

        $message = 'Payment created successfully';
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }

        }
        app(\App\Services\MomoMiniReceipt::class)->send([
            'phone' => $lims_customer_data->phone_number,
            'name' => $lims_customer_data->name,
            'city' => $lims_customer_data->city,
            'amount' => $data['amount'],
            'reason' => 'Sale '.$lims_sale_data->reference_no,
            'reference' => $lims_sale_data->reference_no,
            'date' => now(),
        ]);

        return back()->with('message', $message);
    }

    public function addPaymentMTNPOS(Request $request)
    {
        $data = $request->all();
//        dd($data);
        if($data['status'] != 'SUCCESSFUL'){
            return back()->with('not_permitted', 'payment failed.');
        }

        $data['sale_id'] = $data['external_reference'];
        $data['amount'] = $data['app_amount'];
        $data['payment_reference'] = $data['reference'];

        if (!$data['amount'])
            $data['amount'] = 0.00;

        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        $paying_method = 'Momo/Orange';

        $cash_register_data = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $lims_sale_data->warehouse_id],
            ['status', true]
        ])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if($cash_register_data)
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        $lims_payment_data->account_id = 1;
        $data['payment_reference'] = 'spr-' . date("Ymd") . '-'. date("his");
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $balance - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = $data['payment_note'] ?? '';
        $lims_payment_data->save();
        $lims_sale_data->save();

        $lims_payment_data = Payment::latest()->first();

        $message = 'Payment created successfully';
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }

        }

        app(\App\Services\MomoMiniReceipt::class)->send([
            'phone' => $lims_customer_data->phone_number,
            'name' => $lims_customer_data->name,
            'city' => $lims_customer_data->city,
            'amount' => $data['amount'],
            'reason' => 'Sale '.$lims_sale_data->reference_no,
            'reference' => $lims_sale_data->reference_no,
            'date' => now(),
        ]);

        return redirect('sales/gen_invoice/' . $lims_sale_data->id)->with('message', $message);
    }

    public function posMomoWait($id)
    {
        $sale = Sale::with('customer')->findOrFail($id);
        $pending = Cache::get('pos_momo:'.$sale->id);
        if ((int) $sale->payment_status === 4) {
            return redirect($this->momoDoneUrl($sale, $pending));
        }
        if (! is_array($pending)) {
            $pending = [
                'phone' => optional($sale->customer)->phone_number,
                'amount' => max(0, (float) $sale->grand_total - (float) $sale->paid_amount),
                'lines' => [],
                'failed' => true,
                'message' => 'This Mobile Money request has ended. The sale is in Awaiting Payment.',
            ];
        }

        return view('sale.momo_wait', [
            'sale' => $sale,
            'phone' => isset($pending['phone']) ? $pending['phone'] : '',
            'amount' => isset($pending['amount']) ? $pending['amount'] : 0,
            'lines' => isset($pending['lines']) && is_array($pending['lines']) ? $pending['lines'] : [],
            'statusUrl' => route('pos.momo.status', ['id' => $sale->id]),
            'cancelUrl' => route('pos.momo.cancel', ['id' => $sale->id]),
            'failedMessage' => ! empty($pending['failed']) ? (isset($pending['message']) ? $pending['message'] : 'The payment was not approved.') : '',
            'backUrl' => $this->momoReturnToPayment($pending) ? route('payment.index') : url('pos'),
            'backLabel' => $this->momoReturnToPayment($pending) ? 'Back to payments' : 'Back to POS',
            'cancelConfirm' => $this->momoReturnToPayment($pending) ? 'Cancel this request? The sale stays due.' : 'Cancel this transaction? The sale will be removed.',
            'waitTimeout' => $this->momoReturnToPayment($pending)
                ? 'Still waiting. The sale stays in Awaiting Payment. Go back to payments, or cancel this request.'
                : 'Still waiting. The sale is in Awaiting Payment. Go back to POS, or cancel this transaction.',
        ]);
    }

    public function posMomoCancel($id)
    {
        $sale = Sale::findOrFail($id);
        $pending = Cache::get('pos_momo:'.$sale->id);
        if ($this->momoReturnToPayment(is_array($pending) ? $pending : [])) {
            Cache::forget('pos_momo:'.$sale->id);

            return redirect()->route('payment.index')->with('message', 'The Mobile Money request was cancelled. The sale is still due.');
        }
        if ((int) $sale->payment_status === 4 || Payment::where('sale_id', $sale->id)->exists()) {
            return redirect('pos')->with('not_permitted', 'This payment was already received and cannot be cancelled.');
        }
        Cache::forget('pos_momo:'.$sale->id);
        $this->eraseSale($sale);

        return redirect('pos')->with('message', 'Transaction cancelled.');
    }

    public function sendToPayment($id)
    {
        $sale = Sale::findOrFail($id);
        $due = (float) $sale->grand_total - (float) $sale->paid_amount;
        if ((int) $sale->payment_status === 4 || $due <= 0.5) {
            return back()->with('not_permitted', 'This sale is already paid.');
        }
        if ((float) $sale->paid_amount <= 0) {
            $sale->payment_status = 1;
            $sale->paid_amount = 0;
            $sale->save();
        }

        return redirect()->route('payment.index')->with('message', 'Sale '.$sale->reference_no.' is in Awaiting Payment.');
    }

    public function posMomoStatus($id)
    {
        $sale = Sale::findOrFail($id);
        $pending = Cache::get('pos_momo:'.$sale->id);
        if ((int) $sale->payment_status === 4) {
            return response()->json([
                'status' => 'paid',
                'url' => $this->momoDoneUrl($sale, $pending),
            ]);
        }
        if (! is_array($pending)) {
            $this->holdSaleForPayment($sale);

            return response()->json([
                'status' => 'failed',
                'message' => 'This Mobile Money request has ended. The sale is in Awaiting Payment.',
            ]);
        }
        if (! empty($pending['failed'])) {
            $this->holdSaleForPayment($sale);

            return response()->json([
                'status' => 'failed',
                'message' => isset($pending['message']) ? $pending['message'] : 'The payment was not approved.',
            ]);
        }
        if (! empty($pending['lines']) && is_array($pending['lines'])) {
            return $this->posSplitStatus($sale, $pending);
        }
        $campay = app(CampayPayoutService::class);
        $pattern = '/^'.preg_quote($pending['external'], '/').'$/';
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
            $pending = $this->posBillPortion($pending, $outcome);
            $this->recordPosMomoPayment($sale, $pending);
            $note = 'Campay '.$pending['reference'];
            if (! Payment::where('sale_id', $sale->id)->where('payment_note', $note)->exists()) {
                return response()->json(['status' => 'pending']);
            }
            Cache::forget('pos_momo:'.$sale->id);

            return response()->json([
                'status' => 'paid',
                'url' => $this->momoDoneUrl($sale, $pending),
            ]);
        }
        if ($outcome['state'] === 'failed') {
            $message = $this->posFailureMessage(isset($outcome['reason']) ? $outcome['reason'] : '', $pending['amount']);
            $this->markPosMomoFailed($sale, $pending, $message);

            return response()->json([
                'status' => 'failed',
                'message' => $message,
            ]);
        }

        return response()->json(['status' => 'pending']);
    }

    public function settlePendingPosMomo(Sale $sale)
    {
        if (! $sale || (int) $sale->payment_status === 4) {
            return;
        }
        $pending = Cache::get('pos_momo:'.$sale->id);
        if (! is_array($pending)) {
            $pending = $this->pendingFromAttempt($sale);
        }
        if (! is_array($pending) || ! empty($pending['failed'])) {
            return;
        }
        if (! empty($pending['lines']) && is_array($pending['lines'])) {
            $this->posSplitStatus($sale, $pending);

            return;
        }
        if (empty($pending['reference'])) {
            return;
        }
        $campay = app(CampayPayoutService::class);
        $pattern = ! empty($pending['external']) ? '/^'.preg_quote($pending['external'], '/').'$/' : null;
        $outcome = $campay->collectionOutcome($pending['reference'], $pending['amount'], $pending['phone'], $pattern);
        if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
            $pending = $this->posBillPortion($pending, $outcome);
            $this->recordPosMomoPayment($sale, $pending);
            $note = 'Campay '.$pending['reference'];
            if (Payment::where('sale_id', $sale->id)->where('payment_note', $note)->exists()) {
                Cache::forget('pos_momo:'.$sale->id);
            }

            return;
        }
        if ($outcome['state'] === 'failed') {
            $message = $this->posFailureMessage(isset($outcome['reason']) ? $outcome['reason'] : '', $pending['amount']);
            $this->markPosMomoFailed($sale, $pending, $message);
        }
    }

    protected function pendingFromAttempt(Sale $sale)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('payment_attempts')) {
            return null;
        }
        $attempt = \App\PaymentAttempt::where('sale_id', $sale->id)
            ->whereIn('status', ['pending', 'unknown'])
            ->whereNotNull('provider_reference')
            ->orderByDesc('id')
            ->first();
        if (! $attempt) {
            return null;
        }
        $payload = is_array($attempt->request_payload) ? $attempt->request_payload : [];
        $phone = isset($payload['phone']) ? $payload['phone'] : (isset($payload['momo_phone']) ? $payload['momo_phone'] : '');
        $pending = [
            'reference' => (string) $attempt->provider_reference,
            'phone' => $phone,
            'amount' => (int) $attempt->amount,
            'external' => (string) $attempt->external_reference,
            'checkout_key' => (string) $attempt->checkout_key,
            'keep_sale' => true,
        ];
        Cache::put('pos_momo:'.$sale->id, $pending, now()->addHours(6));

        return $pending;
    }

    protected function posSplitLines(Request $request)
    {
        $phones = (array) $request->input('split_phone', []);
        $amounts = (array) $request->input('split_amount', []);
        $lines = [];
        foreach ($amounts as $i => $raw) {
            $amount = (float) str_replace([',', ' '], '', (string) $raw);
            if ($amount <= 0) {
                continue;
            }
            $lines[] = [
                'phone' => isset($phones[$i]) ? trim((string) $phones[$i]) : '',
                'amount' => $amount,
            ];
        }
        if (count($lines) < 2) {
            return back()->with('not_permitted', 'Add at least two numbers and amounts for a split payment.');
        }

        return $lines;
    }

    protected function recordPosCashSplit(Sale $sale, array $lines, $cashRegister)
    {
        $account = Account::where('is_default', true)->first();
        foreach ($lines as $line) {
            $payment = new Payment();
            $payment->user_id = Auth::id();
            $payment->sale_id = $sale->id;
            if ($cashRegister) {
                $payment->cash_register_id = $cashRegister->id;
            }
            $payment->account_id = $account ? $account->id : 1;
            $payment->payment_reference = 'spr-'.date('Ymd').'-'.substr(md5($line['phone'].'|'.$line['amount'].uniqid('', true)), 0, 8);
            $payment->amount = $line['amount'];
            $payment->change = 0;
            $payment->paying_method = 'Cash';
            $payment->payment_note = trim('Split '.$line['phone']);
            $payment->save();
        }
    }

    protected function collectPosSplit(Sale $sale, array $lines, array $checkoutClaim, $eraseOnFail = true)
    {
        $campay = app(CampayPayoutService::class);
        $pending = [];
        foreach ($lines as $index => $line) {
            $phone = $campay->momoNumber($line['phone']);
            $amount = (int) round($line['amount']);
            if (! $phone || $amount < 100) {
                if (! $pending && $eraseOnFail) {
                    $this->eraseSale($sale);
                }

                return back()->with('not_permitted', 'Each MoMo share needs an MTN or Orange number and at least 100 XAF.');
            }
            $external = 'pos-'.$sale->id.'-'.$index.'-'.substr(md5(uniqid('', true)), 0, 6);
            try {
                $body = $campay->collect($phone, $amount, $external, substr('POS '.$sale->reference_no, 0, 80));
            } catch (\Throwable $e) {
                \Log::warning('POS split Mobile Money collect did not answer: '.$e->getMessage());
                $body = null;
            }
            $campayStatus = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
            if (! is_array($body) || empty($body['reference']) || $campayStatus === 'FAILED') {
                if (! $pending) {
                    if ($eraseOnFail) {
                        $this->eraseSale($sale);
                    }

                    return back()->with('not_permitted', $this->campayCollectError($body));
                }
                continue;
            }
            $pending[] = [
                'phone' => $phone,
                'amount' => $amount,
                'reference' => (string) $body['reference'],
                'external' => $external,
            ];
        }
        if (! $pending) {
            if ($eraseOnFail) {
                $this->eraseSale($sale);
            }

            return back()->with('not_permitted', 'None of the numbers could be asked to pay.');
        }
        $first = $pending[0];
        Cache::put('pos_momo:'.$sale->id, [
            'lines' => $pending,
            'keep_sale' => true,
            'phone' => $first['phone'],
            'amount' => $first['amount'],
            'reference' => $first['reference'],
            'external' => $first['external'],
            'checkout_key' => ! empty($checkoutClaim['key']) ? $checkoutClaim['key'] : null,
            'return_to' => request()->input('after_payment') === 'payment' ? 'payment' : null,
        ], now()->addHours(6));

        return redirect()->route('pos.momo.wait', ['id' => $sale->id]);
    }

    protected function posSplitStatus(Sale $sale, array $pending)
    {
        $campay = app(CampayPayoutService::class);
        $lines = $pending['lines'];
        $waiting = false;
        foreach ($lines as $index => $line) {
            if (! empty($line['failed'])) {
                continue;
            }
            $note = 'Campay '.$line['reference'];
            if (Payment::where('sale_id', $sale->id)->where('payment_note', $note)->exists()) {
                $lines[$index]['paid'] = true;
                continue;
            }
            $pattern = '/^'.preg_quote($line['external'], '/').'$/';
            $outcome = $campay->collectionOutcome($line['reference'], $line['amount'], $line['phone'], $pattern);
            if ($outcome['state'] === 'paid' && ! empty($outcome['confirmed'])) {
                $share = $this->posBillPortion([
                    'reference' => $line['reference'],
                    'phone' => $line['phone'],
                    'amount' => $line['amount'],
                    'external' => $line['external'],
                    'checkout_key' => isset($pending['checkout_key']) ? $pending['checkout_key'] : null,
                ], $outcome);
                $this->recordPosMomoPayment($sale, $share);
                if (! Payment::where('sale_id', $sale->id)->where('payment_note', $note)->exists()) {
                    $waiting = true;
                } else {
                    $lines[$index]['paid'] = true;
                }
                continue;
            }
            if ($outcome['state'] === 'failed') {
                $lines[$index]['failed'] = true;
                $lines[$index]['message'] = $this->posFailureMessage(isset($outcome['reason']) ? $outcome['reason'] : '', $line['amount']);
                continue;
            }
            $waiting = true;
        }
        $pending['lines'] = $lines;
        Cache::put('pos_momo:'.$sale->id, $pending, now()->addHours(6));
        if ($waiting) {
            return response()->json(['status' => 'pending']);
        }
        $anyPaid = Payment::where('sale_id', $sale->id)->exists();
        if (! $anyPaid) {
            $message = 'None of the numbers approved the payment.';
            foreach ($lines as $line) {
                if (! empty($line['message']) && strpos($line['message'], 'Insufficient fund') === 0) {
                    $message = $line['message'];
                    break;
                }
            }
            $this->markPosMomoFailed($sale, $pending, $message);

            return response()->json([
                'status' => 'failed',
                'message' => $message,
            ]);
        }
        Cache::forget('pos_momo:'.$sale->id);

        return response()->json([
            'status' => 'paid',
            'url' => $this->momoDoneUrl($sale, $pending),
        ]);
    }

    protected function posBillPortion(array $pending, array $outcome)
    {
        if (! empty($outcome['bill']) && (int) $outcome['bill'] > 0) {
            $pending['amount'] = (int) $outcome['bill'];
        }
        $pending['fee'] = isset($outcome['fee']) ? (int) $outcome['fee'] : 0;
        $pending['operator'] = isset($outcome['operator']) ? (string) $outcome['operator'] : '';

        return $pending;
    }

    protected function recordPosMomoPayment(Sale $sale, array $pending)
    {
        $note = 'Campay '.$pending['reference'];
        if (Payment::where('sale_id', $sale->id)->where('payment_note', $note)->exists()) {
            return;
        }
        if (! Cache::add('pos_momo_lock:'.$sale->id.':'.md5((string) $pending['reference']), 1, now()->addSeconds(30))) {
            return;
        }
        $recorded = false;
        try {
            $recorded = \Illuminate\Support\Facades\DB::transaction(function () use ($sale, $pending, $note) {
                $locked = Sale::where('id', $sale->id)->lockForUpdate()->first();
                if (! $locked) {
                    return false;
                }
                if (Payment::where('sale_id', $locked->id)->where('payment_note', $note)->lockForUpdate()->exists()) {
                    return false;
                }
                $amount = (int) $pending['amount'];
                $locked->paid_amount = (float) $locked->paid_amount + $amount;
                $balance = (float) $locked->grand_total - (float) $locked->paid_amount;
                $locked->payment_status = $this->paymentStatusForBalance($locked->paid_amount, $balance);
                $cashRegister = Auth::id() ? CashRegister::where([
                    ['user_id', Auth::id()],
                    ['warehouse_id', $locked->warehouse_id],
                    ['status', true],
                ])->first() : null;
                $account = Account::where('is_default', true)->first();
                $payment = new Payment();
                $payment->user_id = Auth::id() ?: ($locked->user_id ?: 1);
                $payment->sale_id = $locked->id;
                if ($cashRegister) {
                    $payment->cash_register_id = $cashRegister->id;
                }
                $payment->account_id = $account ? $account->id : 1;
                $payment->payment_reference = 'spr-'.date('Ymd').'-'.date('his');
                $payment->amount = $amount;
                $payment->change = $balance < 0 ? abs($balance) : 0;
                $payment->paying_method = 'MOMO/OM';
                $payment->payment_note = $note;
                if (\Illuminate\Support\Facades\Schema::hasColumn('payments', 'provider')) {
                    $payment->provider = 'campay';
                    $payment->provider_reference = (string) $pending['reference'];
                }
                $payment->save();
                $locked->save();
                $sale->setRawAttributes($locked->getAttributes(), true);
                if (! empty($pending['fee'])) {
                    $bag = Cache::get('pos_momo_fee:'.$locked->id);
                    if (! is_array($bag)) {
                        $bag = ['fee' => 0, 'operator' => ''];
                    }
                    $bag['fee'] = (int) $bag['fee'] + (int) $pending['fee'];
                    if (! empty($pending['operator'])) {
                        $bag['operator'] = (string) $pending['operator'];
                    }
                    Cache::put('pos_momo_fee:'.$locked->id, $bag, now()->addDays(2));
                }

                return (int) $locked->payment_status === 4;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            \Log::warning('POS Mobile Money payment was not recorded twice: '.$e->getMessage());

            return;
        }
        if (! empty($pending['checkout_key']) && \Illuminate\Support\Facades\Schema::hasTable('payment_attempts')) {
            $attempt = \App\PaymentAttempt::where('cloud_tenant_id', app(\App\Services\Sales\OrderSubmissionService::class)->tenantId())
                ->where('checkout_key', $pending['checkout_key'])
                ->first();
            if ($attempt && $attempt->status !== 'paid') {
                app(\App\Services\Sales\PaymentAttemptService::class)->mark($attempt, 'paid', (string) $pending['reference']);
            }
        }
        app(\App\Services\Sales\OrderSubmissionService::class)->finish($sale);
        if ($recorded) {
            $this->notifyPosMomoPaid($sale->fresh() ?: $sale);
        }
    }

    /**
     * Receipt goes out only after Campay has confirmed the debit and the sale is fully paid.
     */
    protected function notifyPosMomoPaid(Sale $sale)
    {
        if (! Cache::add('pos_momo_notified:'.$sale->id, 1, now()->addDays(14))) {
            return;
        }
        $customer = Customer::find($sale->customer_id);
        if (! $customer) {
            return;
        }
        $biller = Biller::find($sale->biller_id);
        $rows = Product_Sale::where('sale_id', $sale->id)->get();
        $products = [];
        $qty = [];
        $totals = [];
        $prices = [];
        $files = [];
        $units = [];
        foreach ($rows as $i => $line) {
            $product = Product::find($line->product_id);
            $products[$i] = $product ? $product->name : 'Item';
            $qty[$i] = $line->qty;
            $totals[$i] = $line->total;
            $prices[$i] = $line->net_unit_price;
            $files[$i] = '';
            $unit = $line->sale_unit_id ? Unit::find($line->sale_unit_id) : null;
            $units[$i] = $unit ? $unit->unit_code : '';
        }
        $mail = [
            'email' => $customer->email,
            'reference_no' => $sale->reference_no,
            'sale_status' => $sale->sale_status,
            'payment_status' => $sale->payment_status,
            'total_qty' => $sale->total_qty,
            'total_price' => $sale->total_price,
            'order_tax' => $sale->order_tax,
            'order_tax_rate' => $sale->order_tax_rate,
            'order_discount' => $sale->order_discount,
            'shipping_cost' => $sale->shipping_cost,
            'grand_total' => $sale->grand_total,
            'paid_amount' => $sale->paid_amount,
            'products' => $products,
            'qty' => $qty,
            'total' => $totals,
            'file' => $files,
            'unit' => $units,
        ];
        $this->sendWhatsappMsg($customer, $sale, $mail, $biller, 'MOMO/OM', $prices);
        $feeBag = Cache::pull('pos_momo_fee:'.$sale->id);
        app(\App\Services\MomoMiniReceipt::class)->send([
            'phone' => $customer->phone_number,
            'name' => $customer->name,
            'city' => $customer->city,
            'amount' => $sale->paid_amount,
            'fee' => is_array($feeBag) ? (int) $feeBag['fee'] : 0,
            'operator' => is_array($feeBag) ? (string) $feeBag['operator'] : '',
            'pending' => max(0, (float) $sale->grand_total - (float) $sale->paid_amount),
            'invoice_total' => (float) $sale->grand_total,
            'reason' => count($products) ? implode(', ', $products) : 'Sale '.$sale->reference_no,
            'reference' => $sale->reference_no,
            'date' => $sale->updated_at ?: $sale->created_at,
        ]);
        $email = $customer->email;
        if ($email) {
            app()->terminating(function () use ($mail, $email) {
                try {
                    Mail::send('mail.sale_details', $mail, function ($message) use ($mail, $email) {
                        $message->to($email)->subject('Sale Details');
                    });
                } catch (\Throwable $e) {
                    \Log::warning('Paid MOMO sale email failed: '.$e->getMessage());
                }
            });
        }
    }

    protected function posFailureMessage($reason, $amount)
    {
        $reason = strtoupper(trim((string) $reason));
        if (strpos($reason, 'LOW_BALANCE') !== false || strpos($reason, 'INSUFFICIENT') !== false || strpos($reason, 'NOT_ENOUGH') !== false) {
            return 'Insufficient fund. The client does not have enough fund.';
        }

        return app(CampayPayoutService::class)->payerFailure($reason, $amount);
    }

    protected function holdSaleForPayment(Sale $sale)
    {
        $fresh = $sale->fresh();
        if (! $fresh || (int) $fresh->payment_status === 4) {
            return;
        }
        if (Payment::where('sale_id', $fresh->id)->exists()) {
            return;
        }
        $fresh->payment_status = 1;
        $fresh->paid_amount = 0;
        $fresh->save();
    }

    protected function markPosMomoFailed(Sale $sale, array $pending, $message)
    {
        $pending['failed'] = true;
        $pending['message'] = $message;
        $pending['keep_sale'] = true;
        Cache::put('pos_momo:'.$sale->id, $pending, now()->addHours(6));
        $this->holdSaleForPayment($sale);
    }

    protected function parkFailedPosMomo(Sale $sale, $phone, $amount, $external, $message, $reference = '')
    {
        Cache::put('pos_momo:'.$sale->id, [
            'reference' => $reference,
            'phone' => $phone,
            'amount' => $amount,
            'external' => $external,
            'failed' => true,
            'message' => $message,
            'keep_sale' => true,
        ], now()->addHours(6));
        $this->holdSaleForPayment($sale);
    }

    protected function campayCollectError($body)
    {
        if (is_array($body)) {
            foreach (['reason', 'message', 'detail', 'error'] as $key) {
                if (! empty($body[$key]) && is_string($body[$key])) {
                    return 'Campay could not send the payment: '.substr($body[$key], 0, 180);
                }
            }
        }

        return 'Campay could not send the payment to this number.';
    }

    public function sendWhatsappMsg($lims_customer_data, $lims_sale_data, $mail_data, $biller, $paying_method, $net_unit_price){
        $lines = [];
        foreach ($mail_data['products'] as $key => $product) {
            $lines[] = [
                'name' => $product,
                'qty' => $mail_data['qty'][$key] ?? '',
                'unit_price' => $net_unit_price[$key] ?? 0,
                'total' => $mail_data['total'][$key] ?? 0,
            ];
        }

        $orderDate = $lims_sale_data->created_at;
        if ($orderDate instanceof \DateTimeInterface) {
            $orderDate = $orderDate->format('D, M d, Y H:i');
        }

        $msg = \App\Support\WhatsAppMessage::saleConfirmation(
            $lims_customer_data->name,
            $lims_sale_data->reference_no,
            (string) $orderDate,
            $lines,
            $mail_data['grand_total'] ?? $lims_sale_data->grand_total,
            $paying_method,
            @$biller->name ?: @$biller->company_name,
            @$biller->address,
            @$lims_customer_data->address,
            ''
        );

        if (strcasecmp((string) $paying_method, 'Deposit') === 0) {
            \App\Support\PaymentNotice::send(
                $lims_customer_data,
                $lims_sale_data,
                'Deposit',
                isset($lims_sale_data->paid_amount) ? $lims_sale_data->paid_amount : 0
            );
        }

        $phone = $lims_customer_data->phone_number;
        $reference = $lims_sale_data->reference_no;
        $userId = isset($lims_sale_data->user_id) ? $lims_sale_data->user_id : null;
        app()->terminating(function () use ($phone, $msg, $reference, $userId) {
            \App\Support\TwilioAdminCopy::rememberUser($userId);
            try {
                $sent = app(\App\Services\Messaging\NotificationRouter::class)->sendWasenderText($phone, $msg);
                if (empty($sent['success']) && empty($sent['skipped'])) {
                    throw new \RuntimeException(isset($sent['error']) ? $sent['error'] : 'WhatsApp message sending failed.');
                }
            } catch (\Throwable $e) {
                \Log::warning('Sale WhatsApp notice failed: '.$e->getMessage());
            }
            try {
                $path = public_path('images/sales/qr');
                if (! File::exists($path)) {
                    File::makeDirectory($path, 0775, true);
                }
                $filename = 'qr_code_'.$reference.'.png';
                $url = url('sale/scan/'.$reference);
                QrCode::format('png')->size(300)->generate($url, $path.DIRECTORY_SEPARATOR.$filename);
                $this->wpAttachMessage($path.DIRECTORY_SEPARATOR.$filename, $phone, $filename, null, true);
                if (file_exists($path.DIRECTORY_SEPARATOR.$filename)) {
                    @unlink($path.DIRECTORY_SEPARATOR.$filename);
                }
            } catch (\Throwable $e) {
                \Log::warning('Sale QR WhatsApp attach failed: '.$e->getMessage());
            }
        });

        return 'Sale created successfully';
    }

    public function sendMail(Request $request)
    {
        $data = $request->all();
        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_product_sale_data = Product_Sale::where('sale_id', $data['sale_id'])->get();
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        if($lims_customer_data->email) {
            //collecting male data
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;

            foreach ($lims_product_sale_data as $key => $product_sale_data) {
                $lims_product_data = Product::find($product_sale_data->product_id);
                if($product_sale_data->variant_id) {
                    $variant_data = Variant::select('name')->find($product_sale_data->variant_id);
                    $mail_data['products'][$key] = $lims_product_data->name . ' [' . $variant_data->name . ']';
                }
                else
                    $mail_data['products'][$key] = $lims_product_data->name;
                if($lims_product_data->type == 'digital')
                    $mail_data['file'][$key] = url('/public/product/files').'/'.$lims_product_data->file;
                else
                    $mail_data['file'][$key] = '';
                if($product_sale_data->sale_unit_id){
                    $lims_unit_data = Unit::find($product_sale_data->sale_unit_id);
                    $mail_data['unit'][$key] = $lims_unit_data->unit_code;
                }
                else
                    $mail_data['unit'][$key] = '';

                $mail_data['qty'][$key] = $product_sale_data->qty;
                $mail_data['total'][$key] = $product_sale_data->qty;
            }

            $pdfBinary = null;
            try {
                $pdfBinary = $this->buildSaleInvoicePdfBinary($lims_sale_data->id);
            } catch (\Exception $e) {
                \Log::warning('Sale invoice PDF attach failed: '.$e->getMessage());
            }

            try{
                Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data, $pdfBinary, $lims_sale_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Sales Invoice '.$mail_data['reference_no'] );
                    if ($pdfBinary) {
                        $message->attachData($pdfBinary, $lims_sale_data->reference_no.'.pdf', [
                            'mime' => 'application/pdf',
                        ]);
                    }
                });
                $message = 'Mail sent successfully';
            }
            catch(\Exception $e){
                $message = 'Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        else
            $message = 'Customer doesnt have email!';

        return redirect()->back()->with('message', $message);
    }

    /**
     * Shared A4 Beyond sales invoice PDF bytes (WhatsApp / email attachment).
     */
    public function buildSaleInvoicePdfBinary($id)
    {
        $lims_sale_data = Sale::find($id);
        if (! $lims_sale_data) {
            throw new \RuntimeException('Sale not found');
        }

        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_biller_data = Biller::find($lims_sale_data->biller_id);
        $lims_warehouse_data = Warehouse::find($lims_sale_data->warehouse_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        $setting = GeneralSetting::first();

        $numberToWords = new NumberToWords();
        if (\App::getLocale() == 'ar' || \App::getLocale() == 'hi' || \App::getLocale() == 'vi' || \App::getLocale() == 'en-gb') {
            $numberTransformer = $numberToWords->getNumberTransformer('en');
        } else {
            $numberTransformer = $numberToWords->getNumberTransformer(\App::getLocale());
        }
        $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);

        $pdf = PDF::loadView('pdf.sale_pdf', [
            'header' => $setting->email_header,
            'footer' => $setting->email_footer,
            'water_mark' => $setting->email_water_mark,
            'lims_sale_data' => $lims_sale_data,
            'lims_product_sale_data' => $lims_product_sale_data,
            'lims_biller_data' => $lims_biller_data,
            'lims_warehouse_data' => $lims_warehouse_data,
            'lims_customer_data' => $lims_customer_data,
            'lims_payment_data' => $lims_payment_data,
            'numberInWords' => $numberInWords,
        ])->setPaper('A4', 'portrait');

        return $pdf->output();
    }

    public function paypalSuccess(Request $request)
    {
        $lims_sale_data = Sale::latest()->first();
        $lims_payment_data = Payment::latest()->first();
        $lims_product_sale_data = Product_Sale::where('sale_id', $lims_sale_data->id)->get();
        $provider = new ExpressCheckout;
        $token = $request->token;
        $payerID = $request->PayerID;
        $paypal_data['items'] = [];
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $lims_product_data = Product::find($product_sale_data->product_id);
            $paypal_data['items'][] = [
                'name' => $lims_product_data->name,
                'price' => ($product_sale_data->total/$product_sale_data->qty),
                'qty' => $product_sale_data->qty
            ];
        }
        $paypal_data['items'][] = [
            'name' => 'order tax',
            'price' => $lims_sale_data->order_tax,
            'qty' => 1
        ];
        $paypal_data['items'][] = [
            'name' => 'order discount',
            'price' => $lims_sale_data->order_discount * (-1),
            'qty' => 1
        ];
        $paypal_data['items'][] = [
            'name' => 'shipping cost',
            'price' => $lims_sale_data->shipping_cost,
            'qty' => 1
        ];
        if($lims_sale_data->grand_total != $lims_sale_data->paid_amount){
            $paypal_data['items'][] = [
                'name' => 'Due',
                'price' => ($lims_sale_data->grand_total - $lims_sale_data->paid_amount) * (-1),
                'qty' => 1
            ];
        }

        $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
        $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
        $paypal_data['return_url'] = url('/sale/paypalSuccess');
        $paypal_data['cancel_url'] = url('/sale/create');

        $total = 0;
        foreach($paypal_data['items'] as $item) {
            $total += $item['price']*$item['qty'];
        }

        $paypal_data['total'] = $lims_sale_data->paid_amount;
        $response = $provider->getExpressCheckoutDetails($token);
        $response = $provider->doExpressCheckoutPayment($paypal_data, $token, $payerID);
        $data['payment_id'] = $lims_payment_data->id;
        $data['transaction_id'] = $response['PAYMENTINFO_0_TRANSACTIONID'];
        PaymentWithPaypal::create($data);
        return redirect('sales')->with('message', 'Sales created successfully');
    }

    public function paypalPaymentSuccess(Request $request, $id)
    {
        $lims_payment_data = Payment::find($id);
        $provider = new ExpressCheckout;
        $token = $request->token;
        $payerID = $request->PayerID;
        $paypal_data['items'] = [];
        $paypal_data['items'][] = [
            'name' => 'Paid Amount',
            'price' => $lims_payment_data->amount,
            'qty' => 1
        ];
        $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
        $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
        $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess');
        $paypal_data['cancel_url'] = url('/sale');

        $total = 0;
        foreach($paypal_data['items'] as $item) {
            $total += $item['price']*$item['qty'];
        }

        $paypal_data['total'] = $total;
        $response = $provider->getExpressCheckoutDetails($token);
        $response = $provider->doExpressCheckoutPayment($paypal_data, $token, $payerID);
        $data['payment_id'] = $lims_payment_data->id;
        $data['transaction_id'] = $response['PAYMENTINFO_0_TRANSACTIONID'];
        PaymentWithPaypal::create($data);
        return redirect('sales')->with('message', 'Payment created successfully');
    }

    public function getProduct($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $lims_product_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
            ['product_warehouse.qty', '>', 0]
        ])
        ->whereNull('product_warehouse.variant_id')
        ->whereNull('product_warehouse.product_batch_id')
        ->select('product_warehouse.*')
        ->get();

        config()->set('database.connections.mysql.strict', false);
        \DB::reconnect(); //important as the existing connection if any would be in strict mode

        $lims_product_with_batch_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
            ['product_warehouse.qty', '>', 0]
        ])
        ->whereNull('product_warehouse.variant_id')
        ->whereNotNull('product_warehouse.product_batch_id')
        ->select('product_warehouse.*')
        ->groupBy('product_warehouse.product_id')
        ->get();
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('multiple_batch')) {
            foreach ($lims_product_with_batch_warehouse_data as $item) {
                $product_batch = ProductBatch::where('product_id', $item->product_id)->where('qty', '>', 0)->orderBy('expired_date')->first();
                $product_batch_qty = ProductBatch::where('product_id', $item->product_id)->sum('qty');
                if(isset($product_batch)) {
                    $item['product_batch_id'] = $product_batch->id;
                    $item['qty'] = $product_batch_qty;
                    $item['expired_date'] = $product_batch->expired_date;
                    $item['created_at'] = $product_batch->created_at;
                    $item['updated_at'] = $product_batch->updated_at;
                }
            }
        }

        //now changing back the strict ON
        config()->set('database.connections.mysql.strict', true);
        \DB::reconnect();

        $lims_product_with_variant_warehouse_data = Product::join('product_warehouse', 'products.id', '=', 'product_warehouse.product_id')
        ->where([
            ['products.is_active', true],
            ['product_warehouse.warehouse_id', $id],
            ['product_warehouse.qty', '>', 0]
        ])->whereNotNull('product_warehouse.variant_id')->select('product_warehouse.*')->get();

        $product_code = [];
        $product_name = [];
        $product_qty = [];
        $product_type = [];
        $product_id = [];
        $product_list = [];
        $qty_list = [];
        $product_price = [];
        $batch_no = [];
        $product_batch_id = [];
        $product_expired_date = [];
        $product_data = [];
        //product without variant
        foreach ($lims_product_warehouse_data as $product_warehouse)
        {
            $lims_product_data = Product::find($product_warehouse->product_id);
            if (! $lims_product_data) {
                continue;
            }
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] =  $lims_product_data->code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }
        //product with batches
        foreach ($lims_product_with_batch_warehouse_data as $product_warehouse)
        {
            $lims_product_data = Product::find($product_warehouse->product_id);
            $product_batch_data = ProductBatch::select('id', 'batch_no', 'expired_date')->find($product_warehouse->product_batch_id);
            if (! $lims_product_data || ! $product_batch_data) {
                continue;
            }
            $product_qty[] = $product_warehouse->qty;
            $product_price[] = $product_warehouse->price;
            $product_code[] =  $lims_product_data->code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $batch_no[] = $product_batch_data->batch_no;
            $product_batch_id[] = $product_batch_data->id;
            $product_expired_date[] = $product_batch_data->expired_date;
        }
        //product with variant
        foreach ($lims_product_with_variant_warehouse_data as $product_warehouse)
        {
            $lims_product_data = Product::find($product_warehouse->product_id);
            $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_warehouse->product_id, $product_warehouse->variant_id)->first();
            if (! $lims_product_data || ! $lims_product_variant_data) {
                continue;
            }
            $product_qty[] = $product_warehouse->qty;
            $product_code[] =  $lims_product_variant_data->item_code;
            $product_name[] = htmlspecialchars($lims_product_data->name);
            $product_type[] = $lims_product_data->type;
            $product_id[] = $lims_product_data->id;
            $product_list[] = $lims_product_data->product_list;
            $qty_list[] = $lims_product_data->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }
        //retrieve product with type of digital and combo
        $lims_product_data = Product::whereNotIn('type', ['standard'])->where('is_active', true)->get();
        foreach ($lims_product_data as $product)
        {
            $product_qty[] = $product->qty;
            $product_code[] =  $product->code;
            $product_name[] = $product->name;
            $product_type[] = $product->type;
            $product_id[] = $product->id;
            $product_list[] = $product->product_list;
            $qty_list[] = $product->qty_list;
            $batch_no[] = null;
            $product_batch_id[] = null;
            $product_expired_date[] = null;
        }

        $catalog = Product::where('is_active', true)->orderBy('name')->get();
        foreach ($catalog as $zero) {
            if (in_array($zero->id, $product_id, false)) {
                continue;
            }
                $product_qty[] = $zero->qty;
                $product_price[] = $zero->price;
                $lims_product_data = $zero;
                $product_code[] = $zero->code;
                $product_name[] = htmlspecialchars($zero->name);
                $product_type[] = $zero->type;
                $product_id[] = $zero->id;
                $product_list[] = null;
                $qty_list[] = null;
                $batch_no[] = null;
                $product_batch_id[] = null;
                $product_expired_date[] = null;
        }

        $product_data = [$product_code, $product_name, $product_qty, $product_type, $product_id, $product_list, $qty_list, $product_price, $batch_no, $product_batch_id, $product_expired_date];
        return $product_data;
    }

    public function searchAllProducts()
    {
        $role = Role::find(Auth::user()->role_id);
        if (!$role->hasPermissionTo('search_all_products')) {
            $permission = Permission::firstOrCreate(['name' => 'search_all_products']);
            $role->givePermissionTo($permission);
        }

        return redirect()->route('sale.pos');
    }

    public function searchQuickProducts()
    {
        $role = Role::find(Auth::user()->role_id);
        if ($role->hasPermissionTo('search_all_products')) {
            $role->revokePermissionTo('search_all_products');
        }

        return redirect()->route('sale.pos');
    }

    public function posSale()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-add')){
            $permissions = Role::findByName($role->name)->permissions;
            foreach ($permissions as $permission)
                $all_permission[] = $permission->name;
            if(empty($all_permission))
                $all_permission[] = 'dummy text';

            $lims_customer_list = Customer::select('id', 'name', 'phone_number', 'email', 'address', 'city', 'deposit', 'expense', 'points')->where('is_active', true)->get();
            $customer_owing = \App\Sale::selectRaw('customer_id, SUM(grand_total - paid_amount) as owing')
                ->where('payment_status', '!=', 4)
                ->whereColumn('paid_amount', '<', 'grand_total')
                ->groupBy('customer_id')
                ->pluck('owing', 'customer_id')
                ->toArray();
            $lims_account_list = Account::select('id', 'name', 'account_no', 'is_default', 'is_default_debit', 'is_active')->where('is_active', true)->get();
            $lims_customer_group_all = CustomerGroup::select('id', 'name')->where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::select('id', 'name')->where('is_active', true)->get();
            $lims_biller_list = Biller::select('id', 'name', 'company_name', 'email', 'phone_number', 'address', 'city')->where('is_active', true)->get();
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $lims_tax_list = Tax::select('id', 'name', 'rate')->where('is_active', true)->get();
            $lims_unit_list = Unit::select('id', 'unit_name', 'unit_code')->where('is_active', true)->get();
            $lims_category_list = Category::select('id', 'name', 'parent_id')->where('is_active', true)->get();

            $canSearchAllProducts = $role->hasPermissionTo('search_all_products');
            $baseProductsLimit = $canSearchAllProducts ? 900 : 300;
            $variantProductsLimit = $canSearchAllProducts ? 400 : 180;

            $baseProductQuery = Product::select('id', 'name', 'code', 'image')
                ->ActiveFeatured()
                ->whereNull('is_variant')
                ->orderBy('id', 'desc')
                ->take($baseProductsLimit);
            if (!$canSearchAllProducts) {
                $baseProductQuery->where('qty', '>', 0);
            }
            $lims_product_list = $baseProductQuery->get();

            foreach ($lims_product_list as $key => $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
            }

            $variantProductQuery = Product::select('id', 'name', 'code', 'image')
                ->ActiveFeatured()
                ->whereNotNull('is_variant')
                ->with(['variant' => function ($query) {
                    $query->select('variants.id', 'name')->orderBy('position');
                }])
                ->orderBy('id', 'desc')
                ->take($variantProductsLimit);
            if (!$canSearchAllProducts) {
                $variantProductQuery->where('qty', '>', 0);
            }
            $lims_product_list_with_variant = $variantProductQuery->get();

            foreach ($lims_product_list_with_variant as $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
                $lims_product_variant_data = $product->variant;
                $main_name = $product->name;
                $temp_arr = [];
                foreach ($lims_product_variant_data as $key => $variant) {
                    $product->name = $main_name.' ['.$variant->name.']';
                    $product->code = $variant->pivot['item_code'];
                    $lims_product_list[] = clone($product);
                }
            }

            $product_number = count($lims_product_list);
            $lims_pos_setting_data = PosSetting::latest()->first();
            $general_setting_defaults = \App\GeneralSetting::latest()->first();
            $default_warehouse_id = $general_setting_defaults->default_warehouse_id ?? null;
            $default_biller_id = $general_setting_defaults->default_biller_id ?? null;
            // Prefer configured POS warehouse; then the General Settings default;
            // if missing/empty stock, use warehouse with most SKUs.
            $richestWarehouseId = \DB::table('product_warehouse')
                ->select('warehouse_id', \DB::raw('COUNT(DISTINCT product_id) as sku_count'), \DB::raw('SUM(qty) as total_qty'))
                ->where('qty', '>', 0)
                ->groupBy('warehouse_id')
                ->orderByDesc('sku_count')
                ->orderByDesc('total_qty')
                ->value('warehouse_id');
            if (! $lims_pos_setting_data) {
                $lims_pos_setting_data = new PosSetting();
            }
            if (! $lims_pos_setting_data->warehouse_id && $default_warehouse_id) {
                $lims_pos_setting_data->warehouse_id = $default_warehouse_id;
            }
            $configuredWarehouseId = $lims_pos_setting_data->warehouse_id ?: null;
            $configuredStock = $configuredWarehouseId
                ? (int) \DB::table('product_warehouse')
                    ->where('warehouse_id', $configuredWarehouseId)
                    ->where('qty', '>', 0)
                    ->selectRaw('COUNT(DISTINCT product_id) as c')
                    ->value('c')
                : 0;
            if (! $configuredWarehouseId || $configuredStock < 1) {
                if ($richestWarehouseId) {
                    $lims_pos_setting_data->warehouse_id = $richestWarehouseId;
                } elseif ($lims_warehouse_list->count()) {
                    $lims_pos_setting_data->warehouse_id = $lims_warehouse_list->first()->id;
                }
            }
            if (! $lims_pos_setting_data->biller_id && $default_biller_id) {
                $lims_pos_setting_data->biller_id = $default_biller_id;
            }
            if (! $lims_pos_setting_data->biller_id && $lims_biller_list->count()) {
                $lims_pos_setting_data->biller_id = $lims_biller_list->first()->id;
            }
            $lims_brand_list = Brand::select('id', 'title', 'image')->where('is_active', true)->get();

            if(Auth::user()->role_id > 2 && config('staff_access') == 'own') {
                $recent_sale = Sale::where([
                    ['sale_status', 1],
                    ['user_id', Auth::id()]
                ])->orderBy('id', 'desc')->take(10)->get();
                $recent_draft = Sale::where([
                    ['sale_status', 3],
                    ['user_id', Auth::id()]
                ])->orderBy('id', 'desc')->take(10)->get();
            }
            else {
                $recent_sale = Sale::where('sale_status', 1)->orderBy('id', 'desc')->take(10)->get();
                $recent_draft = Sale::where('sale_status', 3)->orderBy('id', 'desc')->take(10)->get();
            }

            $lims_account_default = Account::where('is_default', true)->first();
            $lims_account_default_debit = Account::where('is_default_debit', true)->first();
            $lims_coupon_list = Coupon::where('is_active',true)->get();
            $flag = 0;
            list($lims_customer_list, $lims_warehouse_list, $lims_biller_list, $lims_pos_setting_data) = $this->companySaleLists(
                $lims_customer_list,
                $lims_warehouse_list,
                $lims_biller_list,
                $lims_pos_setting_data
            );

            return view('sale.pos', compact('all_permission', 'lims_customer_list', 'customer_owing', 'lims_customer_group_all', 'lims_warehouse_list', 'lims_reward_point_setting_data', 'lims_product_list', 'product_number', 'lims_tax_list', 'lims_biller_list', 'lims_pos_setting_data', 'lims_brand_list', 'lims_category_list', 'recent_sale', 'recent_draft', 'lims_coupon_list', 'flag', 'lims_account_list', 'lims_account_default', 'lims_account_default_debit', 'lims_category_list', 'lims_unit_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function getProductByFilter($category_id, $brand_id)
    {
        $data = [];
        if(($category_id != 0) && ($brand_id != 0)){
            $lims_product_list = DB::table('products')
                                ->join('categories', 'products.category_id', '=', 'categories.id')
                                ->where([
                                    ['products.is_active', true],
                                    ['products.category_id', $category_id],
                                    ['brand_id', $brand_id]
                                ])->orWhere([
                                    ['categories.parent_id', $category_id],
                                    ['products.is_active', true],
                                    ['brand_id', $brand_id]
                                ])->select('products.name', 'products.code', 'products.image')->get();
        }
        elseif(($category_id != 0) && ($brand_id == 0)){
            $lims_product_list = DB::table('products')
                                ->join('categories', 'products.category_id', '=', 'categories.id')
                                ->where([
                                    ['products.is_active', true],
                                    ['products.category_id', $category_id],
                                ])->orWhere([
                                    ['categories.parent_id', $category_id],
                                    ['products.is_active', true]
                                ])->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')->get();
        }
        elseif(($category_id == 0) && ($brand_id != 0)){
            $lims_product_list = Product::where([
                                ['brand_id', $brand_id],
                                ['is_active', true]
                            ])
                            ->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')
                            ->get();
        }
        else
            $lims_product_list = Product::where('is_active', true)->get();

        $index = 0;
        foreach ($lims_product_list as $product) {
            if($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = $product->name.' ['.$variant->name.']';
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $images = explode(",", $product->image);
                    $data['image'][$index] = $images[0];
                    $index++;
                }
            }
            else {
                $data['name'][$index] = $product->name;
                $data['code'][$index] = $product->code;
                $images = explode(",", $product->image);
                $data['image'][$index] = $images[0];
                $index++;
            }
        }
        return $data;
    }

    public function getFeatured()
    {
        $data = [];
        $lims_product_list = Product::where([
            ['is_active', true],
            ['featured', true]
        ])->select('products.id', 'products.name', 'products.code', 'products.image', 'products.is_variant')->get();

        $index = 0;
        foreach ($lims_product_list as $product) {
            if($product->is_variant) {
                $lims_product_data = Product::select('id')->find($product->id);
                $lims_product_variant_data = $lims_product_data->variant()->orderBy('position')->get();
                foreach ($lims_product_variant_data as $key => $variant) {
                    $data['name'][$index] = $product->name.' ['.$variant->name.']';
                    $data['code'][$index] = $variant->pivot['item_code'];
                    $images = explode(",", $product->image);
                    $data['image'][$index] = $images[0];
                    $index++;
                }
            }
            else {
                $data['name'][$index] = $product->name;
                $data['code'][$index] = $product->code;
                $images = explode(",", $product->image);
                $data['image'][$index] = $images[0];
                $index++;
            }
        }
        return $data;
    }

    public function getCustomerGroup($id)
    {
         $lims_customer_data = Customer::find($id);
         $lims_customer_group_data = CustomerGroup::find($lims_customer_data->customer_group_id);
         return $lims_customer_group_data->percentage;
    }

    public function getBatchProduct($id) {
        $products = ProductBatch::where('product_id', $id)->select('batch_no', 'qty', 'expired_date')->where('qty', '>', 0)->get()->toArray();
        return $products;
    }



    public function storeModel(Request $request)
    {
        $this->validate($request, [
            'name' => [
                'max:255',
                Rule::unique('products')->where(function ($query) {
                    return $query->where('is_active', 1);
                }),
            ]
        ]);

        $data = $request->all();
        $data['type'] = 'standard';
        $data['barcode_symbology'] = 'C128';
        $data['name'] = htmlspecialchars(trim($data['product_name']));
        $data['code'] = mt_rand(10000000, 99999999);
        $data['price'] = $data['product_price'];
        $data['cost'] = $data['product_price'] - ($data['product_price']/100 * $data['profit']);
        $data['unit_id'] = $data['unit'];
        $data['category_id'] = $data['category'];
        $data['purchase_unit_id'] = $data['unit'];
        $data['sale_unit_id'] = 0;
        $data['rent_price_per_hour'] =  0;
        $data['rent_price_per_day'] = 0;
        $data['rent_price_per_month'] = 0;
        $data['qty'] = 0;
        $data['is_active'] = true;
        $data['featured'] = true;
        $data['image'] = 'zummXD2dvAtI.png';
        $lims_product_data = Product::create($data);

        $warehouse = Warehouse::where('is_active', true)->first();
        Product_Warehouse::create([
            "product_id" => $lims_product_data->id,
            "warehouse_id" => $warehouse->id,
            "qty" => $data['qty'],
        ]);

        if($lims_product_data) {

            $todayDate = date('Y-m-d');

            $product[] = $lims_product_data->name;
            $product[] = $lims_product_data->code;
            $product[] = $lims_product_data->price;
            $product[] = 0;
            $product[] = 'No Tax';
            $product[] = $lims_product_data->tax_method;
            if($lims_product_data->type == 'standard'){
                $units = Unit::where("base_unit", $lims_product_data->unit_id)
                    ->orWhere('id', $lims_product_data->unit_id)
                    ->get();
                $unit_name = array();
                $unit_operator = array();
                $unit_operation_value = array();
                foreach ($units as $unit) {
                    if($lims_product_data->sale_unit_id == $unit->id) {
                        array_unshift($unit_name, $unit->unit_name);
                        array_unshift($unit_operator, $unit->operator);
                        array_unshift($unit_operation_value, $unit->operation_value);
                    }
                    else {
                        $unit_name[]  = $unit->unit_name;
                        $unit_operator[] = $unit->operator;
                        $unit_operation_value[] = $unit->operation_value;
                    }
                }
                $product[] = implode(",",$unit_name) . ',';
                $product[] = implode(",",$unit_operator) . ',';
                $product[] = implode(",",$unit_operation_value) . ',';
            }
            else{
                $product[] = 'n/a'. ',';
                $product[] = 'n/a'. ',';
                $product[] = 'n/a'. ',';
            }
            $product[] = $lims_product_data->id;
            return $product;

        } else {
            return back()->with('message', 'Product created successfully');
        }
    }



    public function limsProductSearch(Request $request)
    {
        $todayDate = date('Y-m-d');
        $product_code = explode("(", $request['data']);
        $product_code[0] = rtrim($product_code[0], " ");
        $product_variant_id = null;
        $lims_product_data = Product::where([
            ['code', $product_code[0]],
            ['is_active', true]
        ])->first();
        if(!$lims_product_data) {
            $lims_product_data = Product::join('product_variants', 'products.id', 'product_variants.product_id')
                ->select('products.*', 'product_variants.id as product_variant_id', 'product_variants.item_code', 'product_variants.additional_price')
                ->where([
                    ['product_variants.item_code', $product_code[0]],
                    ['products.is_active', true]
                ])->first();
            if ($lims_product_data) {
                $product_variant_id = $lims_product_data->product_variant_id;
            }
        }
        if (! $lims_product_data) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $product[] = $lims_product_data->name;
        if($lims_product_data->is_variant){
            $product[] = $lims_product_data->item_code;
            $lims_product_data->price += $lims_product_data->additional_price;
        }
        else
            $product[] = $lims_product_data->code;

        if($lims_product_data->promotion && $todayDate <= $lims_product_data->last_date){
            $product[] = $lims_product_data->promotion_price;
        }
        else
            $product[] = $lims_product_data->price;

        if($lims_product_data->tax_id) {
            $lims_tax_data = Tax::find($lims_product_data->tax_id);
            $product[] = $lims_tax_data->rate;
            $product[] = $lims_tax_data->name;
        }
        else{
            $product[] = 0;
            $product[] = 'No Tax';
        }
        $product[] = $lims_product_data->tax_method;
        if($lims_product_data->type == 'standard'){
            $units = Unit::where("base_unit", $lims_product_data->unit_id)
                    ->orWhere('id', $lims_product_data->unit_id)
                    ->get();
            $unit_name = array();
            $unit_operator = array();
            $unit_operation_value = array();
            foreach ($units as $unit) {
                if($lims_product_data->sale_unit_id == $unit->id) {
                    array_unshift($unit_name, $unit->unit_name);
                    array_unshift($unit_operator, $unit->operator);
                    array_unshift($unit_operation_value, $unit->operation_value);
                }
                else {
                    $unit_name[]  = $unit->unit_name;
                    $unit_operator[] = $unit->operator;
                    $unit_operation_value[] = $unit->operation_value;
                }
            }
            $product[] = implode(",",$unit_name) . ',';
            $product[] = implode(",",$unit_operator) . ',';
            $product[] = implode(",",$unit_operation_value) . ',';
        }
        else{
            $product[] = 'n/a'. ',';
            $product[] = 'n/a'. ',';
            $product[] = 'n/a'. ',';
        }
        $product[] = $lims_product_data->id;
        $product[] = $product_variant_id;
        $product[] = $lims_product_data->promotion;
        $product[] = $lims_product_data->is_batch;
        $product[] = $lims_product_data->type;
        $warehouseId = (int) $request->get('warehouse_id', 0);
        $stockQty = null;
        if ($warehouseId > 0) {
            $pwQuery = Product_Warehouse::where('product_id', $lims_product_data->id)
                ->where('warehouse_id', $warehouseId);
            if ($product_variant_id) {
                $pwQuery->where('variant_id', $product_variant_id);
            }
            $stockQty = (float) $pwQuery->sum('qty');
        }
        if ($stockQty === null || ($stockQty <= 0 && $lims_product_data->type !== 'standard')) {
            $stockQty = (float) ($lims_product_data->qty ?? 0);
        }
        $product[] = $stockQty;

        return $product;
    }

    /**
     * POS autocomplete suggestions (code/name) so search works even when warehouse cache is incomplete.
     */
    public function posProductSuggest(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        if ($term === '') {
            return response()->json([]);
        }
        $like = '%' . $term . '%';
        $rows = Product::query()
            ->where('is_active', true)
            ->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                    ->orWhere('name', 'like', $like);
            })
            ->orderBy('name')
            ->limit(25)
            ->get(['code', 'name']);

        $out = [];
        foreach ($rows as $row) {
            $out[] = $row->code . ' (' . $row->name . ')';
        }

        $variants = Product::join('product_variants', 'products.id', '=', 'product_variants.product_id')
            ->where('products.is_active', true)
            ->where(function ($q) use ($like) {
                $q->where('product_variants.item_code', 'like', $like)
                    ->orWhere('products.name', 'like', $like);
            })
            ->orderBy('products.name')
            ->limit(15)
            ->get(['product_variants.item_code as code', 'products.name']);
        foreach ($variants as $row) {
            $label = $row->code . ' (' . $row->name . ')';
            if (! in_array($label, $out, true)) {
                $out[] = $label;
            }
        }

        return response()->json(array_values($out));
    }

    public function getGiftCard()
    {
        $gift_card = GiftCard::where("is_active", true)->whereDate('expired_date', '>=', date("Y-m-d"))->get(['id', 'card_no', 'amount', 'expense']);
        return json_encode($gift_card);
    }

    public function productSaleData($id)
    {
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        foreach ($lims_product_sale_data as $key => $product_sale_data) {
            $product = Product::find($product_sale_data->product_id);
            if($product_sale_data->variant_id) {
                $lims_product_variant_data = ProductVariant::select('item_code')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                $product->code = $lims_product_variant_data->item_code;
            }
            $unit_data = Unit::find($product_sale_data->sale_unit_id);
            if($unit_data){
                $unit = $unit_data->unit_code;
            }
            else
                $unit = '';
            if($product_sale_data->product_batch_id) {
                $product_batch_data = ProductBatch::select('batch_no')->find($product_sale_data->product_batch_id);
                $product_sale[7][$key] = $product_batch_data->batch_no;
            }
            else
                $product_sale[7][$key] = 'N/A';
            $product_sale[0][$key] = $product->name . ' [' . $product->code . ']';
            $product_sale[1][$key] = $product_sale_data->qty;
            $product_sale[2][$key] = $unit;
            $product_sale[3][$key] = $product_sale_data->tax;
            $product_sale[4][$key] = $product_sale_data->tax_rate;
            $product_sale[5][$key] = $product_sale_data->discount;
            $product_sale[6][$key] = $product_sale_data->total;
        }
        return $product_sale;
    }

    public function saleByCsv()
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-add')){
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();

            return view('sale.import',compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function importSale(Request $request)
    {
        //get the file
        $upload=$request->file('file');
        $ext = pathinfo($upload->getClientOriginalName(), PATHINFO_EXTENSION);
        //checking if this is a CSV file
        if($ext != 'csv')
            return redirect()->back()->with('message', 'Please upload a CSV file');

        $filePath=$upload->getRealPath();
        $file_handle = fopen($filePath, 'r');
        $i = 0;
        //validate the file
        while (!feof($file_handle) ) {
            $current_line = fgetcsv($file_handle);
            if($current_line && $i > 0){
                $product_data[] = Product::where('code', $current_line[0])->first();
                if(!$product_data[$i-1])
                    return redirect()->back()->with('message', 'Product does not exist!');
                $unit[] = Unit::where('unit_code', $current_line[2])->first();
                if(!$unit[$i-1] && $current_line[2] == 'n/a')
                    $unit[$i-1] = 'n/a';
                elseif(!$unit[$i-1]){
                    return redirect()->back()->with('message', 'Sale unit does not exist!');
                }
                if(strtolower($current_line[5]) != "no tax"){
                    $tax[] = Tax::where('name', $current_line[5])->first();
                    if(!$tax[$i-1])
                        return redirect()->back()->with('message', 'Tax name does not exist!');
                }
                else
                    $tax[$i-1]['rate'] = 0;

                $qty[] = $current_line[1];
                $price[] = $current_line[3];
                $discount[] = $current_line[4];
            }
            $i++;
        }
        //return $unit;
        $data = $request->except('document');
        $data['reference_no'] = 'sr-' . date("Ymd") . '-'. date("his");
        $data['user_id'] = Auth::user()->id;
        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $ext = pathinfo($document->getClientOriginalName(), PATHINFO_EXTENSION);
            $documentName = $data['reference_no'] . '.' . $ext;
            $document->move('public/documents/sale', $documentName);
            $data['document'] = $documentName;
        }
        $item = 0;
        $grand_total = $data['shipping_cost'];
        Sale::create($data);
        $lims_sale_data = Sale::latest()->first();
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);

        foreach ($product_data as $key => $product) {
            if($product['tax_method'] == 1){
                $net_unit_price = $price[$key] - $discount[$key];
                $product_tax = $net_unit_price * ($tax[$key]['rate'] / 100) * $qty[$key];
                $total = ($net_unit_price * $qty[$key]) + $product_tax;
            }
            elseif($product['tax_method'] == 2){
                $net_unit_price = (100 / (100 + $tax[$key]['rate'])) * ($price[$key] - $discount[$key]);
                $product_tax = ($price[$key] - $discount[$key] - $net_unit_price) * $qty[$key];
                $total = ($price[$key] - $discount[$key]) * $qty[$key];
            }
            if($data['sale_status'] == 1 && $unit[$key]!='n/a'){
                $sale_unit_id = $unit[$key]['id'];
                if($unit[$key]['operator'] == '*')
                    $quantity = $qty[$key] * $unit[$key]['operation_value'];
                elseif($unit[$key]['operator'] == '/')
                    $quantity = $qty[$key] / $unit[$key]['operation_value'];
                $product['qty'] -= $quantity;
                $product_warehouse = Product_Warehouse::where([
                    ['product_id', $product['id']],
                    ['warehouse_id', $data['warehouse_id']]
                ])->first();
                $product_warehouse->qty -= $quantity;
                if ($product_warehouse->qty < 0) {
                    $product_warehouse->qty = 0;
                }
                $product->save();
                $product_warehouse->save();
            }
            else
                $sale_unit_id = 0;
            //collecting mail data
            $mail_data['products'][$key] = $product['name'];
            if($product['type'] == 'digital')
                $mail_data['file'][$key] = url('/public/product/files').'/'.$product['file'];
            else
                $mail_data['file'][$key] = '';
            if($sale_unit_id)
                $mail_data['unit'][$key] = $unit[$key]['unit_code'];
            else
                $mail_data['unit'][$key] = '';

            $product_sale = new Product_Sale();
            $product_sale->sale_id = $lims_sale_data->id;
            $product_sale->product_id = $product['id'];
            $product_sale->qty = $mail_data['qty'][$key] = $qty[$key];
            $product_sale->sale_unit_id = $sale_unit_id;
            $product_sale->net_unit_price = number_format((float)$net_unit_price, 2, '.', '');
            $product_sale->discount = $discount[$key] * $qty[$key];
            $product_sale->tax_rate = $tax[$key]['rate'];
            $product_sale->tax = number_format((float)$product_tax, 2, '.', '');
            $product_sale->total = $mail_data['total'][$key] = number_format((float)$total, 2, '.', '');
            $product_sale->save();
            $lims_sale_data->total_qty += $qty[$key];
            $lims_sale_data->total_discount += $discount[$key] * $qty[$key];
            $lims_sale_data->total_tax += number_format((float)$product_tax, 2, '.', '');
            $lims_sale_data->total_price += number_format((float)$total, 2, '.', '');
        }
        $lims_sale_data->item = $key + 1;
        $lims_sale_data->order_tax = ($lims_sale_data->total_price - $lims_sale_data->order_discount) * ($data['order_tax_rate'] / 100);
        $lims_sale_data->grand_total = ($lims_sale_data->total_price + $lims_sale_data->order_tax + $lims_sale_data->shipping_cost) - $lims_sale_data->order_discount;
        $lims_sale_data->save();
        $message = 'Sale imported successfully';
        if($lims_customer_data->email){
            //collecting male data
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            if($mail_data['email']){
                try{
                    Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                    {
                        $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                    });
                }

                catch(\Exception $e){
                    $message = 'Sale imported successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
                }
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function createSale($id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-edit')){
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_customer_group_all = CustomerGroup::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            $lims_product_list = Product::where([
                                    ['featured', 1],
                                    ['is_active', true]
                                ])->get();
            foreach ($lims_product_list as $key => $product) {
                $images = explode(",", $product->image);
                $product->base_image = $images[0];
            }
            $product_number = count($lims_product_list);
            $lims_pos_setting_data = PosSetting::latest()->first();
            $lims_brand_list = Brand::where('is_active',true)->get();
            $lims_category_list = Category::where('is_active',true)->get();
            $lims_coupon_list = Coupon::where('is_active',true)->get();

            return view('sale.create_sale',compact('lims_biller_list', 'lims_customer_list', 'lims_warehouse_list', 'lims_tax_list', 'lims_sale_data','lims_product_sale_data', 'lims_pos_setting_data', 'lims_brand_list', 'lims_category_list', 'lims_coupon_list', 'lims_product_list', 'product_number', 'lims_customer_group_all'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function edit($id)
    {
        $role = Role::find(Auth::user()->role_id);
        if($role->hasPermissionTo('sales-edit')){
            $lims_customer_list = Customer::where('is_active', true)->get();
            $lims_warehouse_list = Warehouse::where('is_active', true)->get();
            $lims_biller_list = Biller::where('is_active', true)->get();
            $lims_tax_list = Tax::where('is_active', true)->get();
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            return view('sale.edit',compact('lims_customer_list', 'lims_warehouse_list', 'lims_biller_list', 'lims_tax_list', 'lims_sale_data','lims_product_sale_data'));
        }
        else
            return redirect()->back()->with('not_permitted', 'Sorry! You are not allowed to access this module');
    }

    public function update(Request $request, $id)
    {
        $data = $request->except('document');
        //return dd($data);
        $document = $request->document;
        if ($document) {
            $v = Validator::make(
                [
                    'extension' => strtolower($request->document->getClientOriginalExtension()),
                ],
                [
                    'extension' => 'in:jpg,jpeg,png,gif,pdf,csv,docx,xlsx,txt',
                ]
            );
            if ($v->fails())
                return redirect()->back()->withErrors($v->errors());

            $documentName = $document->getClientOriginalName();
            $document->move('public/sale/documents', $documentName);
            $data['document'] = $documentName;
        }
        $balance = $data['grand_total'] - $data['paid_amount'];
        $data['payment_status'] = $this->paymentStatusForBalance($data['paid_amount'], $balance);
        $lims_sale_data = Sale::find($id);
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $product_id = $data['product_id'];
        $product_batch_id = $data['product_batch_id'];
        $product_code = $data['product_code'];
        $product_variant_id = $data['product_variant_id'];
        $qty = $data['qty'];
        $sale_unit = $data['sale_unit'];
        $net_unit_price = $data['net_unit_price'];
        $discount = $data['discount'];
        $tax_rate = $data['tax_rate'];
        $tax = $data['tax'];
        $total = $data['subtotal'];
        $old_product_id = [];
        $product_sale = [];
        foreach ($lims_product_sale_data as  $key => $product_sale_data) {
            $old_product_id[] = $product_sale_data->product_id;
            $old_product_variant_id[] = null;
            $lims_product_data = Product::find($product_sale_data->product_id);

            if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ) {
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id ],
                        ])->first();

                    $child_data->qty += $product_sale_data->qty * $qty_list[$index];
                    $child_warehouse_data->qty += $product_sale_data->qty * $qty_list[$index];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            elseif( ($lims_sale_data->sale_status == 1) && ($product_sale_data->sale_unit_id != 0)) {
                $old_product_qty = $product_sale_data->qty;
                $lims_sale_unit_data = Unit::find($product_sale_data->sale_unit_id);
                if ($lims_sale_unit_data->operator == '*')
                    $old_product_qty = $old_product_qty * $lims_sale_unit_data->operation_value;
                else
                    $old_product_qty = $old_product_qty / $lims_sale_unit_data->operation_value;
                if($product_sale_data->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($product_sale_data->product_id, $product_sale_data->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($product_sale_data->product_id, $product_sale_data->variant_id, $lims_sale_data->warehouse_id)
                    ->first();
                    $old_product_variant_id[$key] = $lims_product_variant_data->id;
                    $lims_product_variant_data->qty += $old_product_qty;
                    $lims_product_variant_data->save();
                }
                elseif($product_sale_data->product_batch_id) {
                    $lims_product_warehouse_data = Product_Warehouse::where([
                        ['product_id', $product_sale_data->product_id],
                        ['product_batch_id', $product_sale_data->product_batch_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id]
                    ])->first();

                    $product_batch_data = ProductBatch::find($product_sale_data->product_batch_id);
                    $product_batch_data->qty += $old_product_qty;
                    $product_batch_data->save();
                }
                else
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($product_sale_data->product_id, $lims_sale_data->warehouse_id)
                    ->first();
                $lims_product_data->qty += $old_product_qty;
                if($lims_product_warehouse_data) {
                    $lims_product_warehouse_data->qty += $old_product_qty;
                    $lims_product_warehouse_data->save();
                }
                $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                $lims_product_data->save();
            }
            if($product_sale_data->variant_id && !(in_array($old_product_variant_id[$key], $product_variant_id)) ){
                $product_sale_data->delete();
            }
            elseif( !(in_array($old_product_id[$key], $product_id)) )
                $product_sale_data->delete();
        }
        foreach ($product_id as $key => $pro_id) {
            $lims_product_data = Product::find($pro_id);
            $product_sale['variant_id'] = null;
            if($lims_product_data->type == 'combo' && $data['sale_status'] == 1){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $data['warehouse_id'] ],
                        ])->first();

                    $child_data->qty -= $qty[$key] * $qty_list[$index];
                    $child_warehouse_data->qty -= $qty[$key] * $qty_list[$index];
                    if($child_warehouse_data->qty < 0) {
                        $child_warehouse_data->qty = 0;
                    }

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            if($sale_unit[$key] != 'n/a') {
                $lims_sale_unit_data = Unit::where('unit_name', $sale_unit[$key])->first();
                $sale_unit_id = $lims_sale_unit_data->id;
                if($data['sale_status'] == 1) {
                    $new_product_qty = $qty[$key];
                    if ($lims_sale_unit_data->operator == '*') {
                        $new_product_qty = $new_product_qty * $lims_sale_unit_data->operation_value;
                    } else {
                        $new_product_qty = $new_product_qty / $lims_sale_unit_data->operation_value;
                    }
                    if($lims_product_data->is_variant) {
                        $lims_product_variant_data = ProductVariant::select('id', 'variant_id', 'qty')->FindExactProductWithCode($pro_id, $product_code[$key])->first();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($pro_id, $lims_product_variant_data->variant_id, $data['warehouse_id'])
                        ->first();

                        $product_sale['variant_id'] = $lims_product_variant_data->variant_id;
                        $lims_product_variant_data->qty -= $new_product_qty;
                        if ($lims_product_variant_data->qty < 0) {
                            $lims_product_variant_data->qty = 0;
                        }
                        $lims_product_variant_data->save();
                    }
                    elseif($product_batch_id[$key]) {
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_id', $pro_id],
                            ['product_batch_id', $product_batch_id[$key] ],
                            ['warehouse_id', $data['warehouse_id'] ]
                        ])->first();

                        $product_batch_data = ProductBatch::find($product_batch_id[$key]);
                        $product_batch_data->qty -= $new_product_qty;
                        if ($product_batch_data->qty < 0) {
                            $product_batch_data->qty = 0;
                        }
                        $product_batch_data->save();
                    }
                    else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($pro_id, $data['warehouse_id'])
                        ->first();
                    }
                    $lims_product_data->qty -= $new_product_qty;
                    if ($lims_product_data->qty < 0) {
                        $lims_product_data->qty = 0;
                    }
                    if($lims_product_warehouse_data) {
                        $lims_product_warehouse_data->qty -= $new_product_qty;
                        if ($lims_product_warehouse_data->qty < 0) {
                            $lims_product_warehouse_data->qty = 0;
                        }
                        $lims_product_warehouse_data->save();
                    }

                    $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                    $lims_product_data->save();
                }
            }
            else
                $sale_unit_id = 0;

            //collecting mail data
            if($product_sale['variant_id']) {
                $variant_data = Variant::select('name')->find($product_sale['variant_id']);
                $mail_data['products'][$key] = $lims_product_data->name . ' [' . $variant_data->name . ']';
            }
            else
                $mail_data['products'][$key] = $lims_product_data->name;

            if($lims_product_data->type == 'digital')
                $mail_data['file'][$key] = url('/public/product/files').'/'.$lims_product_data->file;
            else
                $mail_data['file'][$key] = '';
            if($sale_unit_id)
                $mail_data['unit'][$key] = $lims_sale_unit_data->unit_code;
            else
                $mail_data['unit'][$key] = '';

            $product_sale['sale_id'] = $id ;
            $product_sale['product_id'] = $pro_id;
            $product_sale['product_batch_id'] = $product_batch_id[$key];
            $product_sale['qty'] = $mail_data['qty'][$key] = $qty[$key];
            $product_sale['sale_unit_id'] = $sale_unit_id;
            $product_sale['net_unit_price'] = $net_unit_price[$key];
            $product_sale['discount'] = $discount[$key];
            $product_sale['tax_rate'] = $tax_rate[$key];
            $product_sale['tax'] = $tax[$key];
            $product_sale['total'] = $mail_data['total'][$key] = $total[$key];

            if($product_sale['variant_id'] && in_array($product_variant_id[$key], $old_product_variant_id)) {
                Product_Sale::where([
                    ['product_id', $pro_id],
                    ['variant_id', $product_sale['variant_id']],
                    ['sale_id', $id]
                ])->update($product_sale);
            }
            elseif( $product_sale['variant_id'] === null && (in_array($pro_id, $old_product_id)) ) {
                Product_Sale::where([
                    ['sale_id', $id],
                    ['product_id', $pro_id]
                ])->update($product_sale);
            }
            else
                Product_Sale::create($product_sale);
        }
        $lims_sale_data->update($data);
        $lims_customer_data = Customer::find($data['customer_id']);
        $message = 'Sale updated successfully';
        //collecting mail data
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['reference_no'] = $lims_sale_data->reference_no;
            $mail_data['sale_status'] = $lims_sale_data->sale_status;
            $mail_data['payment_status'] = $lims_sale_data->payment_status;
            $mail_data['total_qty'] = $lims_sale_data->total_qty;
            $mail_data['total_price'] = $lims_sale_data->total_price;
            $mail_data['order_tax'] = $lims_sale_data->order_tax;
            $mail_data['order_tax_rate'] = $lims_sale_data->order_tax_rate;
            $mail_data['order_discount'] = $lims_sale_data->order_discount;
            $mail_data['shipping_cost'] = $lims_sale_data->shipping_cost;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_sale_data->paid_amount;
            if($mail_data['email']){
                try{
                    Mail::send( 'mail.sale_details', $mail_data, function( $message ) use ($mail_data)
                    {
                        $message->to( $mail_data['email'] )->subject( 'Sale Details' );
                    });
                }
                catch(\Exception $e){
                    $message = 'Sale updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
                }
            }
        }

        return redirect('sales')->with('message', $message);
    }

    public function printLastReciept()
    {
        $sale = Sale::where('sale_status', 1)->latest()->first();
        if (!$sale) {
            return redirect()->route('sales.index')->with('not_permitted', 'No completed sale found to print.');
        }
        return redirect()->route('sale.invoice', $sale->id);
    }

    /**
     * The sales list uses a modal for viewing; a direct GET /sales/{id} hit
     * (resource show) should land on the printable invoice instead of 500ing
     * on a missing controller method.
     */
    public function show($id)
    {
        return redirect()->route('sale.invoice', $id);
    }

    /**
     * Resolve a sale payment_status from the paid amount and remaining balance.
     * 4 = Paid (fully paid or overpaid), 3 = Partial (some paid, balance remains),
     * 2 = Due (nothing paid yet).
     */
    private function paymentStatusForBalance($paidAmount, $balance)
    {
        if ($balance <= 0) {
            return 4;
        }
        return $paidAmount > 0 ? 3 : 2;
    }

    public function barcodePng($ref)
    {
        $ref = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $ref);
        if ($ref === '') {
            abort(404);
        }
        $png = base64_decode(\DNS1D::getBarcodePNG($ref, 'C128'));

        return response($png, 200)->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=86400');
    }

    public function qrcodePng($id)
    {
        $sale = Sale::find($id);
        if (! $sale) {
            abort(404);
        }
        $url = \App\Support\SaleInvoiceQr::scanUrl($sale);
        $png = base64_decode(\DNS2D::getBarcodePNG($url, 'QRCODE'));

        return response($png, 200)->header('Content-Type', 'image/png')->header('Cache-Control', 'public, max-age=3600');
    }

    public function genInvoice($id)
    {
        $role = Role::find(Auth::user()->role_id);
        $permissions = Role::findByName($role->name)->permissions;

        foreach ($permissions as $permission) {
            $all_permission[] = $permission->name;
        }
        $lims_sale_data = Sale::find($id);
        if (!$lims_sale_data) {
            return redirect()->route('sales.index')->with('not_permitted', 'Sale not found.');
        }
        if ((int) $lims_sale_data->payment_status !== 4) {
            try {
                app(\App\Services\ReceivedMomoSettlement::class)->settleSale($lims_sale_data);
            } catch (\Throwable $e) {
            }
            $lims_sale_data = $lims_sale_data->fresh() ?: $lims_sale_data;
        }
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_biller_data = Biller::find($lims_sale_data->biller_id);
        $lims_warehouse_data = Warehouse::find($lims_sale_data->warehouse_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        $lims_payment_debit_data = Payment::where('debit_sale_id', $id)->get();
        $lims_account_data = null;
        $lims_account_data_debit = null;
        $lims_account_data_cradit = null;

        if(isset($lims_payment_data[0])) {
            $lims_account_data_cradit = Account::with('departments')->where('id', $lims_payment_data[0]->account_id)->first();
        }
        if(isset($lims_payment_debit_data[0])) {
            $lims_account_data_debit = Account::with('departments')->where('id', $lims_payment_debit_data[0]->account_id)->first();
        }

        $setting = GeneralSetting::first();
        $header = $setting->email_header;
        $footer = $setting->email_footer;
        $water_mark = $setting->email_water_mark;

        $numberToWords = new NumberToWords();
        if(\App::getLocale() == 'ar' || \App::getLocale() == 'hi' || \App::getLocale() == 'vi' || \App::getLocale() == 'en-gb')
            $numberTransformer = $numberToWords->getNumberTransformer('en');
        else
            $numberTransformer = $numberToWords->getNumberTransformer(\App::getLocale());
        $numberInWords = $numberTransformer->toWords($lims_sale_data->grand_total);

        return view('sale.invoice', compact('header', 'footer', 'water_mark', 'all_permission', 'lims_account_data_cradit', 'lims_account_data_debit', 'lims_sale_data', 'lims_product_sale_data', 'lims_biller_data', 'lims_warehouse_data', 'lims_customer_data', 'lims_payment_data', 'numberInWords'));
    }

    protected function startSaleMomo(Request $request)
    {
        $sale = Sale::find($request->input('sale_id'));
        if (! $sale) {
            return back()->with('not_permitted', 'That sale was not found.');
        }
        $customer = Customer::find($sale->customer_id);
        $typed = trim((string) $request->input('momo_phone'));
        $phone = app(CampayPayoutService::class)->momoNumber($typed !== '' ? $typed : ($customer ? $customer->phone_number : ''));
        if (! $phone) {
            return back()->with('not_permitted', 'Enter an MTN or Orange number for MOMO/OM.');
        }
        $amount = (int) round((float) str_replace(',', '', (string) $request->input('amount')));
        $due = (float) $sale->grand_total - (float) $sale->paid_amount;
        if ($amount < 100 || $amount - $due > 0.01) {
            return back()->with('not_permitted', 'Enter a whole amount of at least 100 XAF that is not more than the amount still due.');
        }
        $external = 'sale-'.$sale->id.'-'.substr(md5(uniqid('', true)), 0, 6);
        try {
            $body = app(CampayPayoutService::class)->collect($phone, $amount, $external, substr('Sale '.$sale->reference_no, 0, 80));
        } catch (\Throwable $e) {
            return back()->with('not_permitted', 'Mobile Money did not answer. Try again in a moment.');
        }
        $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        if (! is_array($body) || empty($body['reference']) || $status === 'FAILED') {
            return back()->with('not_permitted', $this->campayCollectError($body));
        }
        Cache::put('pos_momo:'.$sale->id, [
            'keep_sale' => true,
            'phone' => $phone,
            'amount' => $amount,
            'reference' => (string) $body['reference'],
            'external' => $external,
            'checkout_key' => null,
            'return_to' => $request->input('after_payment') === 'payment' ? 'payment' : null,
        ], now()->addHours(6));

        return redirect()->route('pos.momo.wait', ['id' => $sale->id]);
    }

    protected function addSplitSalePayments(Request $request)
    {
        $lines = $this->posSplitLines($request);
        if ($lines instanceof \Illuminate\Http\RedirectResponse) {
            return $lines;
        }
        $sale = Sale::find($request->input('sale_id'));
        if (! $sale) {
            return back()->with('not_permitted', 'That sale was not found.');
        }
        $sum = 0;
        foreach ($lines as $line) {
            $sum += $line['amount'];
        }
        $due = (float) $sale->grand_total - (float) $sale->paid_amount;
        if ($sum - $due > 0.01) {
            return back()->with('not_permitted', 'The split is more than the amount still due.');
        }
        $method = (int) $request->input('paid_by_id');
        if ($method === 8) {
            return $this->collectPosSplit($sale, $lines, ['key' => null], false);
        }
        if ($method !== 1) {
            return back()->with('not_permitted', 'Split payment works with Cash or MoMo / OM.');
        }
        $cash = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $sale->warehouse_id],
            ['status', true],
        ])->first();
        $this->recordPosCashSplit($sale, $lines, $cash);
        $sale->paid_amount = (float) $sale->paid_amount + $sum;
        $balance = (float) $sale->grand_total - (float) $sale->paid_amount;
        $sale->payment_status = $this->paymentStatusForBalance($sale->paid_amount, $balance);
        $sale->save();

        return back()->with('message', 'Split cash payment recorded.');
    }

    public function addPayment(Request $request)
    {
        if ($request->input('pay_mode') === 'split') {
            return $this->addSplitSalePayments($request);
        }
        if ((int) $request->input('paid_by_id') === 8) {
            return $this->startSaleMomo($request);
        }
        $data = $request->all();
        if (!$data['amount'])
            $data['amount'] = 0.00;

        $lims_sale_data = Sale::find($data['sale_id']);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        if ((int) $data['paid_by_id'] === 6) {
            $available = $lims_customer_data ? ((float) $lims_customer_data->deposit - (float) $lims_customer_data->expense) : 0;
            if ((float) $data['amount'] - $available > 0.01) {
                return back()->with('not_permitted', 'The deposit balance is '.number_format(max(0, $available), 0, '.', ' ').' XAF.');
            }
        }
        $lims_sale_data->paid_amount += $data['amount'];
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);

        if ($data['paid_by_id'] == 1)
            $paying_method = 'Cash';
        elseif ($data['paid_by_id'] == 2)
            $paying_method = 'Gift Card';
//        elseif ($data['paid_by_id'] == 3)
//            $paying_method = 'Credit Card';
        elseif ($data['paid_by_id'] == 3) {
            $paying_method = 'JE Method';
            $lims_payment_data = new Payment();
            $lims_payment_data->user_id = Auth::id();
            $lims_payment_data->debit_sale_id = $lims_sale_data->id;
            $lims_payment_data->account_id = $data['account_id_debit'];
            $data['payment_reference'] = 'spr-' . date("Ymd") . '-' . date("his");
            $lims_payment_data->payment_reference = $data['payment_reference'];
            $lims_payment_data->amount = $data['amount'];
            $lims_payment_data->change = $data['paying_amount'] - $data['amount'];
            $lims_payment_data->paying_method = $paying_method;
            $lims_payment_data->payment_note = $data['payment_note'];
            $lims_payment_data->save();
        }
        elseif($data['paid_by_id'] == 4)
            $paying_method = 'Cheque';
        elseif($data['paid_by_id'] == 5)
            $paying_method = 'Paypal';
        elseif($data['paid_by_id'] == 6)
            $paying_method = 'Deposit';
        elseif($data['paid_by_id'] == 7)
            $paying_method = 'Points';


        $cash_register_data = CashRegister::where([
            ['user_id', Auth::id()],
            ['warehouse_id', $lims_sale_data->warehouse_id],
            ['status', true]
        ])->first();

        $lims_payment_data = new Payment();
        $lims_payment_data->user_id = Auth::id();
        $lims_payment_data->sale_id = $lims_sale_data->id;
        if($cash_register_data)
            $lims_payment_data->cash_register_id = $cash_register_data->id;
        $lims_payment_data->account_id = $data['account_id'];
        $data['payment_reference'] = 'spr-' . date("Ymd") . '-'. date("his");
        $lims_payment_data->payment_reference = $data['payment_reference'];
        $lims_payment_data->amount = $data['amount'];
        $lims_payment_data->change = $data['paying_amount'] - $data['amount'];
        $lims_payment_data->paying_method = $paying_method;
        $lims_payment_data->payment_note = $data['payment_note'];
        $lims_payment_data->save();
        $lims_sale_data->save();

        $lims_payment_data = Payment::latest()->first();
        $data['payment_id'] = $lims_payment_data->id;

        if($paying_method == 'Gift Card'){
            $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
            $lims_gift_card_data->expense += $data['amount'];
            $lims_gift_card_data->save();
            PaymentWithGiftCard::create($data);
        }
        elseif($paying_method == 'Credit Cards'){
            $lims_pos_setting_data = PosSetting::latest()->first();
            Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
            $token = $data['stripeToken'];
            $amount = $data['amount'];

            $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

            if(!$lims_payment_with_credit_card_data) {
                // Create a Customer:
                $customer = \Stripe\Customer::create([
                    'source' => $token
                ]);

                // Charge the Customer instead of the card:
                $charge = \Stripe\Charge::create([
                    'amount' => $amount * 100,
                    'currency' => 'usd',
                    'customer' => $customer->id,
                ]);
                $data['customer_stripe_id'] = $customer->id;
            }
            else {
                $customer_id =
                $lims_payment_with_credit_card_data->customer_stripe_id;

                $charge = \Stripe\Charge::create([
                    'amount' => $amount * 100,
                    'currency' => 'usd',
                    'customer' => $customer_id, // Previously stored, then retrieved
                ]);
                $data['customer_stripe_id'] = $customer_id;
            }
            $data['customer_id'] = $lims_sale_data->customer_id;
            $data['charge_id'] = $charge->id;
            PaymentWithCreditCard::create($data);
        }
        elseif ($paying_method == 'Cheque') {
            PaymentWithCheque::create($data);
        }
        elseif ($paying_method == 'Paypal') {
            $provider = new ExpressCheckout;
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['amount'],
                'qty' => 1
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/'.$lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach($paypal_data['items'] as $item) {
                $total += $item['price']*$item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        }
        elseif ($paying_method == 'Deposit') {
            $lims_customer_data->expense += $data['amount'];
            $lims_customer_data->save();
        }
        elseif ($paying_method == 'Points') {
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['amount'] / $lims_reward_point_setting_data->per_point_amount);

            $lims_payment_data->used_points = $used_points;
            $lims_payment_data->save();

            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        $message = 'Payment created successfully';
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment created successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }

        }
        if ($paying_method === 'Deposit' || (int) $lims_sale_data->payment_status === 4) {
            \App\Support\PaymentNotice::send($lims_customer_data, $lims_sale_data, $paying_method, $lims_payment_data->amount);
        }
        return $this->afterSalePayment($message);
    }

    protected function afterSalePayment($message)
    {
        if (request()->input('after_payment') === 'payment') {
            return redirect()->route('payment.index')->with('message', $message);
        }

        return redirect('sales')->with('message', $message);
    }

    protected function momoReturnToPayment($pending)
    {
        return is_array($pending) && isset($pending['return_to']) && $pending['return_to'] === 'payment';
    }

    protected function momoDoneUrl(Sale $sale, $pending)
    {
        if ($this->momoReturnToPayment($pending)) {
            session()->flash('message', 'Payment received.');

            return route('payment.index');
        }

        return url('sales/gen_invoice/'.$sale->id);
    }

    public function getPayment($id)
    {
        $lims_payment_list = Payment::where('sale_id', $id)->get();
        $date = [];
        $payment_reference = [];
        $paid_amount = [];
        $paying_method = [];
        $payment_id = [];
        $payment_note = [];
        $gift_card_id = [];
        $cheque_no = [];
        $change = [];
        $paying_amount = [];
        $account_name = [];
        $account_id = [];

        foreach ($lims_payment_list as $payment) {
            $date[] = date(config('date_format'), strtotime($payment->created_at->toDateString())) . ' '. $payment->created_at->toTimeString();
            $payment_reference[] = $payment->payment_reference;
            $paid_amount[] = $payment->amount;
            $change[] = $payment->change;
            $paying_method[] = $payment->paying_method;
            $paying_amount[] = $payment->amount + $payment->change;
            if($payment->paying_method == 'Gift Card'){
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id',$payment->id)->first();
                $gift_card_id[] = $lims_payment_gift_card_data->gift_card_id;
            }
            elseif($payment->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id',$payment->id)->first();
                $cheque_no[] = $lims_payment_cheque_data->cheque_no;
            }
            else{
                $cheque_no[] = $gift_card_id[] = null;
            }
            $payment_id[] = $payment->id;
            $payment_note[] = $payment->payment_note;
            $lims_account_data = Account::find($payment->account_id);
            $account_name[] = $lims_account_data->name;
            $account_id[] = $lims_account_data->id;
        }
        $payments[] = $date;
        $payments[] = $payment_reference;
        $payments[] = $paid_amount;
        $payments[] = $paying_method;
        $payments[] = $payment_id;
        $payments[] = $payment_note;
        $payments[] = $cheque_no;
        $payments[] = $gift_card_id;
        $payments[] = $change;
        $payments[] = $paying_amount;
        $payments[] = $account_name;
        $payments[] = $account_id;

        return $payments;
    }

    public function updatePayment(Request $request)
    {
        $data = $request->all();
        //return $data;
        $lims_payment_data = Payment::find($data['payment_id']);
        $lims_sale_data = Sale::find($lims_payment_data->sale_id);
        $lims_customer_data = Customer::find($lims_sale_data->customer_id);
        //updating sale table
        $amount_dif = $lims_payment_data->amount - $data['edit_amount'];
        $lims_sale_data->paid_amount = $lims_sale_data->paid_amount - $amount_dif;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        $lims_sale_data->save();

        if($lims_payment_data->paying_method == 'Deposit') {
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        }
        elseif($lims_payment_data->paying_method == 'Points') {
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
            $lims_payment_data->used_points = 0;
        }
        if($data['edit_paid_by_id'] == 1)
            $lims_payment_data->paying_method = 'Cash';
        elseif ($data['edit_paid_by_id'] == 2){
            if($lims_payment_data->paying_method == 'Gift Card'){
                $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $data['payment_id'])->first();

                $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
                $lims_gift_card_data->expense -= $lims_payment_data->amount;
                $lims_gift_card_data->save();

                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();

                $lims_payment_gift_card_data->gift_card_id = $data['gift_card_id'];
                $lims_payment_gift_card_data->save();
            }
            else{
                $lims_payment_data->paying_method = 'Gift Card';
                $lims_gift_card_data = GiftCard::find($data['gift_card_id']);
                $lims_gift_card_data->expense += $data['edit_amount'];
                $lims_gift_card_data->save();
                PaymentWithGiftCard::create($data);
            }
        }
        elseif ($data['edit_paid_by_id'] == 3){
            $lims_pos_setting_data = PosSetting::latest()->first();
            Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
            if($lims_payment_data->paying_method == 'Credit Card'){
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $lims_payment_data->id)->first();

                \Stripe\Refund::create(array(
                  "charge" => $lims_payment_with_credit_card_data->charge_id,
                ));

                $customer_id =
                $lims_payment_with_credit_card_data->customer_stripe_id;

                $charge = \Stripe\Charge::create([
                    'amount' => $data['edit_amount'] * 100,
                    'currency' => 'usd',
                    'customer' => $customer_id
                ]);
                $lims_payment_with_credit_card_data->charge_id = $charge->id;
                $lims_payment_with_credit_card_data->save();
            }
            else{
                $token = $data['stripeToken'];
                $amount = $data['edit_amount'];
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('customer_id', $lims_sale_data->customer_id)->first();

                if(!$lims_payment_with_credit_card_data) {
                    $customer = \Stripe\Customer::create([
                        'source' => $token
                    ]);

                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer->id,
                    ]);
                    $data['customer_stripe_id'] = $customer->id;
                }
                else {
                    $customer_id =
                    $lims_payment_with_credit_card_data->customer_stripe_id;

                    $charge = \Stripe\Charge::create([
                        'amount' => $amount * 100,
                        'currency' => 'usd',
                        'customer' => $customer_id
                    ]);
                    $data['customer_stripe_id'] = $customer_id;
                }
                $data['customer_id'] = $lims_sale_data->customer_id;
                $data['charge_id'] = $charge->id;
                PaymentWithCreditCard::create($data);
            }
            $lims_payment_data->paying_method = 'Credit Card';
        }
        elseif($data['edit_paid_by_id'] == 4){
            if($lims_payment_data->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $data['payment_id'])->first();
                $lims_payment_cheque_data->cheque_no = $data['edit_cheque_no'];
                $lims_payment_cheque_data->save();
            }
            else{
                $lims_payment_data->paying_method = 'Cheque';
                $data['cheque_no'] = $data['edit_cheque_no'];
                PaymentWithCheque::create($data);
            }
        }
        elseif($data['edit_paid_by_id'] == 5){
            //updating payment data
            $lims_payment_data->amount = $data['edit_amount'];
            $lims_payment_data->paying_method = 'Paypal';
            $lims_payment_data->payment_note = $data['edit_payment_note'];
            $lims_payment_data->save();

            $provider = new ExpressCheckout;
            $paypal_data['items'] = [];
            $paypal_data['items'][] = [
                'name' => 'Paid Amount',
                'price' => $data['edit_amount'],
                'qty' => 1
            ];
            $paypal_data['invoice_id'] = $lims_payment_data->payment_reference;
            $paypal_data['invoice_description'] = "Reference: {$paypal_data['invoice_id']}";
            $paypal_data['return_url'] = url('/sale/paypalPaymentSuccess/'.$lims_payment_data->id);
            $paypal_data['cancel_url'] = url('/sale');

            $total = 0;
            foreach($paypal_data['items'] as $item) {
                $total += $item['price']*$item['qty'];
            }

            $paypal_data['total'] = $total;
            $response = $provider->setExpressCheckout($paypal_data);
            return redirect($response['paypal_link']);
        }
        elseif($data['edit_paid_by_id'] == 6){
            $lims_payment_data->paying_method = 'Deposit';
            $lims_customer_data->expense += $data['edit_amount'];
            $lims_customer_data->save();
        }
        elseif($data['edit_paid_by_id'] == 7) {
            $lims_payment_data->paying_method = 'Points';
            $lims_reward_point_setting_data = RewardPointSetting::latest()->first();
            $used_points = ceil($data['edit_amount'] / $lims_reward_point_setting_data->per_point_amount);
            $lims_payment_data->used_points = $used_points;
            $lims_customer_data->points -= $used_points;
            $lims_customer_data->save();
        }
        //updating payment data
        $lims_payment_data->account_id = $data['account_id'];
        $lims_payment_data->amount = $data['edit_amount'];
        $lims_payment_data->change = $data['edit_paying_amount'] - $data['edit_amount'];
        $lims_payment_data->payment_note = $data['edit_payment_note'];
        $lims_payment_data->save();
        $message = 'Payment updated successfully';
        //collecting male data
        if($lims_customer_data->email){
            $mail_data['email'] = $lims_customer_data->email;
            $mail_data['sale_reference'] = $lims_sale_data->reference_no;
            $mail_data['payment_reference'] = $lims_payment_data->payment_reference;
            $mail_data['payment_method'] = $lims_payment_data->paying_method;
            $mail_data['grand_total'] = $lims_sale_data->grand_total;
            $mail_data['paid_amount'] = $lims_payment_data->amount;
            try{
                Mail::send( 'mail.payment_details', $mail_data, function( $message ) use ($mail_data)
                {
                    $message->to( $mail_data['email'] )->subject( 'Payment Details' );
                });
            }
            catch(\Exception $e){
                $message = 'Payment updated successfully. Please setup your <a href="setting/mail_setting">mail setting</a> to send mail.';
            }
        }
        return redirect('sales')->with('message', $message);
    }

    public function deletePayment(Request $request)
    {
        $lims_payment_data = Payment::find($request['id']);
        $lims_sale_data = Sale::where('id', $lims_payment_data->sale_id)->first();
        $lims_sale_data->paid_amount -= $lims_payment_data->amount;
        $balance = $lims_sale_data->grand_total - $lims_sale_data->paid_amount;
        $lims_sale_data->payment_status = $this->paymentStatusForBalance($lims_sale_data->paid_amount, $balance);
        $lims_sale_data->save();

        if ($lims_payment_data->paying_method == 'Gift Card') {
            $lims_payment_gift_card_data = PaymentWithGiftCard::where('payment_id', $request['id'])->first();
            $lims_gift_card_data = GiftCard::find($lims_payment_gift_card_data->gift_card_id);
            $lims_gift_card_data->expense -= $lims_payment_data->amount;
            $lims_gift_card_data->save();
            $lims_payment_gift_card_data->delete();
        }
        elseif($lims_payment_data->paying_method == 'Credit Card'){
            $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $request['id'])->first();
            $lims_pos_setting_data = PosSetting::latest()->first();
            Stripe::setApiKey($lims_pos_setting_data->stripe_secret_key);
            \Stripe\Refund::create(array(
              "charge" => $lims_payment_with_credit_card_data->charge_id,
            ));

            $lims_payment_with_credit_card_data->delete();
        }
        elseif ($lims_payment_data->paying_method == 'Cheque') {
            $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $request['id'])->first();
            $lims_payment_cheque_data->delete();
        }
        elseif ($lims_payment_data->paying_method == 'Paypal') {
            $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $request['id'])->first();
            if($lims_payment_paypal_data){
                $provider = new ExpressCheckout;
                $response = $provider->refundTransaction($lims_payment_paypal_data->transaction_id);
                $lims_payment_paypal_data->delete();
            }
        }
        elseif ($lims_payment_data->paying_method == 'Deposit'){
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->expense -= $lims_payment_data->amount;
            $lims_customer_data->save();
        }
        elseif ($lims_payment_data->paying_method == 'Points'){
            $lims_customer_data = Customer::find($lims_sale_data->customer_id);
            $lims_customer_data->points += $lims_payment_data->used_points;
            $lims_customer_data->save();
        }
        $lims_payment_data->delete();
        return redirect('sales')->with('message', 'Payment deleted successfully');
    }

    public function todaySale()
    {
        $data['total_sale_amount'] = Sale::whereDate('created_at', date("Y-m-d"))->sum('grand_total');
        $data['total_payment'] = Payment::whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['cash_payment'] = Payment::where([
                                    ['paying_method', 'Cash']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['credit_card_payment'] = Payment::where([
                                    ['paying_method', 'Credit Card']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['gift_card_payment'] = Payment::where([
                                    ['paying_method', 'Gift Card']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['deposit_payment'] = Payment::where([
                                    ['paying_method', 'Deposit']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['cheque_payment'] = Payment::where([
                                    ['paying_method', 'Cheque']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['paypal_payment'] = Payment::where([
                                    ['paying_method', 'Paypal']
                                ])->whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['total_sale_return'] = Returns::whereDate('created_at', date("Y-m-d"))->sum('grand_total');
        $data['total_expense'] = Expense::whereDate('created_at', date("Y-m-d"))->sum('amount');
        $data['total_cash'] = $data['total_payment'] - ($data['total_sale_return'] + $data['total_expense']);
        return $data;
    }

    public function todayProfit($warehouse_id)
    {
        if($warehouse_id == 0)
            $product_sale_data = Product_Sale::select(DB::raw('product_id, product_batch_id, sum(qty) as sold_qty, sum(total) as sold_amount'))->whereDate('created_at', date("Y-m-d"))->groupBy('product_id', 'product_batch_id')->get();
        else
            $product_sale_data = Sale::join('product_sales', 'sales.id', '=', 'product_sales.sale_id')
            ->select(DB::raw('product_sales.product_id, product_sales.product_batch_id, sum(product_sales.qty) as sold_qty, sum(product_sales.total) as sold_amount'))
            ->where('sales.warehouse_id', $warehouse_id)->whereDate('sales.created_at', date("Y-m-d"))
            ->groupBy('product_sales.product_id', 'product_sales.product_batch_id')->get();

        $product_revenue = 0;
        $product_cost = 0;
        $profit = 0;
        foreach ($product_sale_data as $key => $product_sale) {
            if($warehouse_id == 0) {
                if($product_sale->product_batch_id)
                    $product_purchase_data = ProductPurchase::where([
                        ['product_id', $product_sale->product_id],
                        ['product_batch_id', $product_sale->product_batch_id]
                    ])->get();
                else
                    $product_purchase_data = ProductPurchase::where('product_id', $product_sale->product_id)->get();
            }
            else {
                if($product_sale->product_batch_id) {
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                    ->where([
                        ['product_purchases.product_id', $product_sale->product_id],
                        ['product_purchases.product_batch_id', $product_sale->product_batch_id],
                        ['purchases.warehouse_id', $warehouse_id]
                    ])->select('product_purchases.*')->get();
                }
                else
                    $product_purchase_data = Purchase::join('product_purchases', 'purchases.id', '=', 'product_purchases.purchase_id')
                    ->where([
                        ['product_purchases.product_id', $product_sale->product_id],
                        ['purchases.warehouse_id', $warehouse_id]
                    ])->select('product_purchases.*')->get();
            }

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;
            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->qty;
                $purchased_amount += $product_purchase->total;
                if($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->qty;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;
                }
            }

            $product_cost += $purchased_amount;
            $profit += $product_sale->sold_amount - $purchased_amount;
        }

        $data['product_revenue'] = $product_revenue;
        $data['product_cost'] = $product_cost;
        if($warehouse_id == 0)
            $data['expense_amount'] = Expense::whereDate('created_at', date("Y-m-d"))->sum('amount');
        else
            $data['expense_amount'] = Expense::where('warehouse_id', $warehouse_id)->whereDate('created_at', date("Y-m-d"))->sum('amount');

        $data['profit'] = $profit - $data['expense_amount'];
        return $data;
    }

    public function deleteBySelection(Request $request)
    {
        $sale_id = $request['saleIdArray'];
        foreach ($sale_id as $id) {
            $lims_sale_data = Sale::find($id);
            $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
            $lims_delivery_data = Delivery::where('sale_id',$id)->first();
            if($lims_sale_data->sale_status == 3)
                $message = 'Draft deleted successfully';
            else
                $message = 'Sale deleted successfully';
            foreach ($lims_product_sale_data as $product_sale) {
                $lims_product_data = Product::find($product_sale->product_id);
                //adjust product quantity
                if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ){
                    $product_list = explode(",", $lims_product_data->product_list);
                    $qty_list = explode(",", $lims_product_data->qty_list);

                    foreach ($product_list as $index=>$child_id) {
                        $child_data = Product::find($child_id);
                        $child_warehouse_data = Product_Warehouse::where([
                            ['product_id', $child_id],
                            ['warehouse_id', $lims_sale_data->warehouse_id ],
                            ])->first();

                        $child_data->qty += $product_sale->qty * $qty_list[$index];
                        $child_warehouse_data->qty += $product_sale->qty * $qty_list[$index];

                        $child_data->save();
                        $child_warehouse_data->save();
                    }
                }
                elseif(($lims_sale_data->sale_status == 1) && ($product_sale->sale_unit_id != 0)){
                    $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                    if ($lims_sale_unit_data->operator == '*')
                        $product_sale->qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                    else
                        $product_sale->qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                    if($product_sale->variant_id) {
                        $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                        $lims_product_variant_data->qty += $product_sale->qty;
                        $lims_product_variant_data->save();
                    }
                    elseif($product_sale->product_batch_id) {
                        $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                        $lims_product_warehouse_data = Product_Warehouse::where([
                            ['product_batch_id', $product_sale->product_batch_id],
                            ['warehouse_id', $lims_sale_data->warehouse_id]
                        ])->first();

                        $lims_product_batch_data->qty += $product_sale->qty;
                        if ($lims_product_batch_data->qty < 0) {
                            $lims_product_batch_data->qty = 0;
                        }
                        $lims_product_batch_data->save();
                    }
                    else {
                        $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                    }

                    $lims_product_data->qty += $product_sale->qty;
                    if($lims_product_warehouse_data) {
                        $lims_product_warehouse_data->qty += $product_sale->qty;
                        $this->stockDurationSave($lims_product_data->id, $lims_product_data->qty);
                        $lims_product_warehouse_data->save();
                    }
                        $lims_product_data->save();
                }
                $product_sale->delete();
            }
            $lims_payment_data = Payment::where('sale_id', $id)->get();
            foreach ($lims_payment_data as $payment) {
                if($payment->paying_method == 'Gift Card'){
                    $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                    $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                    $lims_gift_card_data->expense -= $payment->amount;
                    $lims_gift_card_data->save();
                    $lims_payment_with_gift_card_data->delete();
                }
                elseif($payment->paying_method == 'Cheque'){
                    $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $payment->id)->first();
                    $lims_payment_cheque_data->delete();
                }
                elseif($payment->paying_method == 'Credit Card'){
                    $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $payment->id)->first();
                    $lims_payment_with_credit_card_data->delete();
                }
                elseif($payment->paying_method == 'Paypal'){
                    $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $payment->id)->first();
                    if($lims_payment_paypal_data)
                        $lims_payment_paypal_data->delete();
                }
                elseif($payment->paying_method == 'Deposit'){
                    $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                    $lims_customer_data->expense -= $payment->amount;
                    $lims_customer_data->save();
                }
                $payment->delete();
            }
            if($lims_delivery_data)
                $lims_delivery_data->delete();
            if($lims_sale_data->coupon_id) {
                $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
                $lims_coupon_data->used -= 1;
                $lims_coupon_data->save();
            }
            $lims_sale_data->delete();
        }
        return 'Sale deleted successfully!';
    }

    public function destroy($id)
    {
        $url = url()->previous();
        $message = $this->eraseSale(Sale::find($id));

        return Redirect::to($url)->with('not_permitted', $message);
    }

    protected function eraseSale($lims_sale_data)
    {
        if (! $lims_sale_data) {
            return 'Sale deleted successfully';
        }
        app(\App\Services\Sales\OrderSubmissionService::class)->releaseSale($lims_sale_data->id);
        $id = $lims_sale_data->id;
        $lims_product_sale_data = Product_Sale::where('sale_id', $id)->get();
        $lims_delivery_data = Delivery::where('sale_id',$id)->first();
        if($lims_sale_data->sale_status == 3)
            $message = 'Draft deleted successfully';
        else
            $message = 'Sale deleted successfully';
        foreach ($lims_product_sale_data as $product_sale) {
            $lims_product_data = Product::find($product_sale->product_id);
            //adjust product quantity
            if( ($lims_sale_data->sale_status == 1) && ($lims_product_data->type == 'combo') ){
                $product_list = explode(",", $lims_product_data->product_list);
                $qty_list = explode(",", $lims_product_data->qty_list);

                foreach ($product_list as $index=>$child_id) {
                    $child_data = Product::find($child_id);
                    $child_warehouse_data = Product_Warehouse::where([
                        ['product_id', $child_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id ],
                        ])->first();

                    $child_data->qty += $product_sale->qty * $qty_list[$index];
                    $child_warehouse_data->qty += $product_sale->qty * $qty_list[$index];

                    $child_data->save();
                    $child_warehouse_data->save();
                }
            }
            elseif(($lims_sale_data->sale_status == 1) && ($product_sale->sale_unit_id != 0)){
                $lims_sale_unit_data = Unit::find($product_sale->sale_unit_id);
                if ($lims_sale_unit_data->operator == '*')
                    $product_sale->qty = $product_sale->qty * $lims_sale_unit_data->operation_value;
                else
                    $product_sale->qty = $product_sale->qty / $lims_sale_unit_data->operation_value;
                if($product_sale->variant_id) {
                    $lims_product_variant_data = ProductVariant::select('id', 'qty')->FindExactProduct($lims_product_data->id, $product_sale->variant_id)->first();
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithVariant($lims_product_data->id, $product_sale->variant_id, $lims_sale_data->warehouse_id)->first();
                    $lims_product_variant_data->qty += $product_sale->qty;
                    $lims_product_variant_data->save();
                }
                elseif($product_sale->product_batch_id) {
                    $lims_product_batch_data = ProductBatch::find($product_sale->product_batch_id);
                    $lims_product_warehouse_data = Product_Warehouse::where([
                        ['product_batch_id', $product_sale->product_batch_id],
                        ['warehouse_id', $lims_sale_data->warehouse_id]
                    ])->first();

                    $lims_product_batch_data->qty += $product_sale->qty;
                    if ($lims_product_batch_data->qty < 0) {
                        $lims_product_batch_data->qty = 0;
                    }
                    $lims_product_batch_data->save();
                }
                else {
                    $lims_product_warehouse_data = Product_Warehouse::FindProductWithoutVariant($lims_product_data->id, $lims_sale_data->warehouse_id)->first();
                }

                $lims_product_data->qty += $product_sale->qty;
                if($lims_product_warehouse_data) {
                    $lims_product_warehouse_data->qty += $product_sale->qty;
                    $lims_product_warehouse_data->save();
                }
                    $lims_product_data->save();
            }
            $product_sale->delete();
        }
        $lims_payment_data = Payment::where('sale_id', $id)->get();
        foreach ($lims_payment_data as $payment) {
            if($payment->paying_method == 'Gift Card'){
                $lims_payment_with_gift_card_data = PaymentWithGiftCard::where('payment_id', $payment->id)->first();
                $lims_gift_card_data = GiftCard::find($lims_payment_with_gift_card_data->gift_card_id);
                $lims_gift_card_data->expense -= $payment->amount;
                $lims_gift_card_data->save();
                $lims_payment_with_gift_card_data->delete();
            }
            elseif($payment->paying_method == 'Cheque'){
                $lims_payment_cheque_data = PaymentWithCheque::where('payment_id', $payment->id)->first();
                $lims_payment_cheque_data->delete();
            }
            elseif($payment->paying_method == 'Credit Card'){
                $lims_payment_with_credit_card_data = PaymentWithCreditCard::where('payment_id', $payment->id)->first();
                $lims_payment_with_credit_card_data->delete();
            }
            elseif($payment->paying_method == 'Paypal'){
                $lims_payment_paypal_data = PaymentWithPaypal::where('payment_id', $payment->id)->first();
                if($lims_payment_paypal_data)
                    $lims_payment_paypal_data->delete();
            }
            elseif($payment->paying_method == 'Deposit'){
                $lims_customer_data = Customer::find($lims_sale_data->customer_id);
                $lims_customer_data->expense -= $payment->amount;
                $lims_customer_data->save();
            }
            $payment->delete();
        }
        if($lims_delivery_data)
            $lims_delivery_data->delete();
        if($lims_sale_data->coupon_id) {
            $lims_coupon_data = Coupon::find($lims_sale_data->coupon_id);
            $lims_coupon_data->used -= 1;
            $lims_coupon_data->save();
        }
        $lims_sale_data->delete();

        return $message;
    }

    public function stockDurationSave($id, $qty) {
        $stockDuration = StockDuration::where([
            'product_id' => $id,
            'restock' => null
        ])->first();
        if ($qty == 0.0) {
            if(!$stockDuration) {
                StockDuration::create([
                    'product_id' => $id,
                    'out_of_stock' => date('Y-m-d')
                ]);
            }
        } else {
            if ($stockDuration) {
                $stockDuration->update(['restock' => date('Y-m-d')]);
            }
        }
    }

    /**
     * A customer company sells as itself. Walk-in is the default customer,
     * and the warehouse and biller are that company's own records.
     */
    protected function companySaleLists($customers, $warehouses, $billers, $posSetting)
    {
        $tenant = app(\App\Services\Cloud\CloudTenantContext::class)->tenant();
        if (! $tenant || $tenant->type !== \App\Cloud\CloudTenantType::CUSTOMER) {
            return [$customers, $warehouses, $billers, $posSetting];
        }
        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::where('is_active', true)->get();
        }
        $billerId = (int) Auth::user()->biller_id;
        if ($billerId) {
            $own = $billers->where('id', $billerId)->values();
            if ($own->count() < 1) {
                $own = Biller::where('is_active', true)->where('id', $billerId)->get();
            }
            if ($own->count()) {
                $billers = $own;
            }
        }
        if (! $posSetting) {
            $posSetting = new PosSetting();
        }
        $warehouseIds = $warehouses->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        if (! in_array((int) $posSetting->warehouse_id, $warehouseIds, true) && $warehouseIds) {
            $posSetting->warehouse_id = $warehouseIds[0];
        }
        if ($billerId && $billers->contains('id', $billerId)) {
            $posSetting->biller_id = $billerId;
        }
        $walkIn = null;
        foreach ($customers as $customer) {
            if (strcasecmp(trim($customer->name), 'Walk-in') === 0) {
                $walkIn = $customer->id;
                break;
            }
        }
        $customerIds = $customers->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();
        if ($walkIn && ! in_array((int) $posSetting->customer_id, $customerIds, true)) {
            $posSetting->customer_id = $walkIn;
        }

        return [$customers, $warehouses, $billers, $posSetting];
    }

    public function addCategoryIdInSale() {
        $sales = Product_Sale::select('product_id', 'id')->get();
        foreach ($sales as $sale) {
            $product = Product::where('id', $sale->product_id)->select('category_id')->first();
            if(isset($product->category_id)){
                $sale->update(['category_id' => $product->category_id]);
            }
        }
    }
}
