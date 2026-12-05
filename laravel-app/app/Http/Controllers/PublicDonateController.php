<?php

namespace App\Http\Controllers;

use App\PublicDonation;
use App\Services\BinancePayService;
use App\Services\CampayPayoutService;
use App\Services\ClientNoticeService;
use App\Services\StripeCheckoutService;
use App\Services\MobileMoneyHolderService;
use App\Support\CountryDialCodes;
use App\Support\TwilioAdminCopy;
use App\Support\WhatsAppMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PublicDonateController extends Controller
{
    public function hub()
    {
        return view('beyond.payments');
    }

    public function show()
    {
        return view('beyond.donate');
    }

    public function adminIndex()
    {
        if (! Auth::check() || ! in_array((int) Auth::user()->role_id, [1, 2], true)) {
            abort(403);
        }
        if (! Cache::has('btw.donations.refreshed')) {
            $pending = PublicDonation::whereIn('status', ['pending', 'waiting'])->orderByDesc('id')->limit(8)->get();
            foreach ($pending as $donation) {
                try {
                    $this->refresh($donation);
                } catch (\Throwable $e) {
                    \Log::warning('Donation status check failed', ['id' => $donation->id, 'error' => $e->getMessage()]);
                }
            }
            Cache::put('btw.donations.refreshed', 1, now()->addSeconds(90));
        }
        $rows = PublicDonation::orderByDesc('id')->limit(100)->get();

        return view('payment.donations', [
            'rows' => $rows,
            'tab' => 'donations',
        ]);
    }

    public function adminDeleteSelection(Request $request)
    {
        if (! Auth::check() || ! in_array((int) Auth::user()->role_id, [1, 2], true)) {
            abort(403);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (count($ids) < 1) {
            return redirect()->route('donations.index')->with('not_permitted', 'Select the payments to delete.');
        }
        $deleted = PublicDonation::whereIn('id', $ids)->delete();

        return redirect()->route('donations.index')->with('message', $deleted.' '.($deleted === 1 ? 'payment was' : 'payments were').' deleted.');
    }

    public function lookup(Request $request)
    {
        $service = app(CampayPayoutService::class);
        $full = $this->fullPhone($request->get('country_code'), $request->get('phone'));
        $phone = $service->momoNumber($full);
        if (! $phone) {
            return response()->json([
                'ok' => true,
                'phone' => $full,
                'name' => '',
                'operator' => '',
            ]);
        }
        $hit = app(MobileMoneyHolderService::class)->lookup($phone);

        return response()->json([
            'ok' => true,
            'phone' => $phone,
            'name' => ($hit && ! empty($hit['name'])) ? $hit['name'] : '',
            'operator' => $service->operatorName($phone),
        ]);
    }

    public function store(Request $request)
    {
        $service = app(CampayPayoutService::class);
        $note = trim((string) $request->input('note'));
        $method = (string) $request->input('method');
        if (! in_array($method, ['momo', 'visa', 'crypto'], true)) {
            $method = 'momo';
        }
        $phones = $request->input('phone', []);
        if (! is_array($phones)) {
            $phones = [$phones];
        }
        $names = (array) $request->input('person_name', []);
        $amounts = (array) $request->input('amount', []);
        $codes = (array) $request->input('country_code', []);
        $lines = [];
        $seen = [];
        foreach ($phones as $index => $rawPhone) {
            $rawPhone = trim((string) $rawPhone);
            if ($rawPhone === '') {
                continue;
            }
            $code = isset($codes[$index]) ? $codes[$index] : '+237';
            $full = $this->fullPhone($code, $rawPhone);
            $phone = $service->momoNumber($full);
            if ($full === '') {
                return back()->withInput()->with('not_permitted', 'Enter a phone number.');
            }
            if ($method === 'momo' && ! $phone) {
                return back()->withInput()->with('not_permitted', 'MTN and Orange need a Cameroon number. Choose VISA or Crypto for another country.');
            }
            if (! $phone) {
                $phone = $full;
            }
            if (isset($seen[$phone])) {
                return back()->withInput()->with('not_permitted', 'That number is already on the list.');
            }
            $name = isset($names[$index]) ? trim((string) $names[$index]) : '';
            $amount = isset($amounts[$index]) ? (int) $amounts[$index] : 0;
            if ($name === '' || strlen($name) > 191) {
                return back()->withInput()->with('not_permitted', 'Enter the name on this number.');
            }
            if (\App\Support\BlockedParty::matches([$name, $note])) {
                return back()->withInput()->with('not_permitted', 'That name is blocked.');
            }
            if ($amount < 100 || $amount > 1000000) {
                return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF for '.$name.'.');
            }
            $seen[$phone] = true;
            $lines[] = ['phone' => $phone, 'name' => $name, 'amount' => $amount];
        }
        $count = count($lines);
        if ($count < 1 || $count > 20) {
            return back()->withInput()->with('not_permitted', 'Add between 1 and 20 numbers.');
        }
        if ($method !== 'momo' && $count > 1) {
            return back()->withInput()->with('not_permitted', 'VISA and Crypto pay one number at a time.');
        }

        @set_time_limit(120);
        $donations = [];
        foreach ($lines as $line) {
            $donation = new PublicDonation();
            $donation->token = bin2hex(random_bytes(16));
            $donation->person_name = $line['name'];
            $donation->phone = $line['phone'];
            $donation->amount = $line['amount'];
            $donation->note = $note !== '' ? substr($note, 0, 191) : null;
            $donation->method = $method;
            $donation->status = 'pending';
            $donation->save();
            $donations[] = $donation;
        }
        if ($method === 'crypto') {
            return $this->startCrypto($donations[0]);
        }
        if ($method === 'visa') {
            return $this->startVisa($donations[0]);
        }

        $description = $note !== '' ? substr($note, 0, 80) : 'Donation';
        $sent = 0;
        foreach ($donations as $donation) {
            $reference = 'don-'.date('YmdHis').'-'.$donation->id;
            $body = $service->collect($donation->phone, (int) $donation->amount, $reference, $description);
            $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
            if (! is_array($body) || empty($body['reference']) || $status === 'FAILED') {
                $donation->status = 'failed';
                $donation->error = 'Campay could not ask for the Mobile Money approval.';
                $donation->save();
                continue;
            }
            $donation->campay_reference = (string) $body['reference'];
            foreach (['ussd_code', 'ussd'] as $key) {
                if (! empty($body[$key]) && is_string($body[$key]) && preg_match('/^[#*]/', $body[$key])) {
                    $donation->payment_link = $body[$key];
                    break;
                }
            }
            $donation->save();
            $sent++;
        }
        if ($sent < 1) {
            return back()->withInput()->with('not_permitted', 'Campay could not ask for the Mobile Money approval.');
        }
        if ($sent === 1) {
            foreach ($donations as $donation) {
                if ($donation->campay_reference) {
                    return redirect()->route('donate.status', ['token' => $donation->token]);
                }
            }
        }
        $message = 'Sent to '.$sent.' '.($sent === 1 ? 'number' : 'numbers').'. Approve each prompt on the phone.';
        if ($sent < $count) {
            $message .= ' '.($count - $sent).' could not be asked.';
        }

        return redirect()->route('donate.show')->with('message', $message);
    }

    protected function startCrypto(PublicDonation $donation)
    {
        $return = route('donate.status', ['token' => $donation->token]);
        $result = app(BinancePayService::class)->instructions($donation->amount, $donation->id);
        if (empty($result['ok'])) {
            $donation->status = 'failed';
            $donation->error = isset($result['error']) ? substr((string) $result['error'], 0, 250) : 'Binance could not open this payment.';
            $donation->save();

            return redirect($return)->with('not_permitted', $donation->error);
        }
        $donation->campay_reference = 'usdt:'.$result['usdt'];
        $donation->payment_link = json_encode([
            'address' => $result['address'],
            'network' => $result['network'],
            'usdt' => $result['usdt'],
            'coin' => $result['coin'],
        ]);
        $donation->save();

        return redirect($return);
    }

    protected function startVisa(PublicDonation $donation)
    {
        $return = route('donate.status', ['token' => $donation->token]);
        $card = app(StripeCheckoutService::class)->checkout(
            'Donation',
            $donation->amount,
            $return.'?session_id={CHECKOUT_SESSION_ID}',
            route('donate.show'),
            ['donation' => (string) $donation->id]
        );
        if (empty($card['ok'])) {
            $donation->status = 'failed';
            $donation->error = isset($card['error']) ? substr((string) $card['error'], 0, 250) : 'VISA could not be opened.';
            $donation->save();

            return redirect($return)->with('not_permitted', $donation->error);
        }
        $donation->campay_reference = (string) $card['id'];
        $donation->payment_link = (string) $card['url'];
        $donation->save();

        return redirect($card['url']);
    }

    public function waiting(Request $request, $token)
    {
        $donation = $this->find($token);
        $this->refresh($donation);
        $donation = $donation->fresh();
        if ($donation->status === 'paid') {
            return redirect()->route('donate.show')->with('message', 'Your deposit of '.number_format($donation->amount, 0, '.', ' ').' XAF has been received.');
        }
        $returned = trim((string) $request->query('session_id')) !== '';
        if ($donation->method === 'visa' && $donation->payment_link && ! $returned) {
            return redirect($donation->payment_link);
        }

        return view('beyond.donate_status', ['donation' => $donation]);
    }

    public function status($token)
    {
        $donation = $this->find($token);
        $this->refresh($donation);
        $donation = $donation->fresh();

        return response()->json([
            'status' => $donation->status,
            'message' => $donation->status === 'paid' ? 'Deposit received.' : ($donation->error ?: 'Waiting for approval.'),
        ]);
    }

    protected function refresh(PublicDonation $donation)
    {
        if ($donation->status === 'paid' || ! $donation->campay_reference) {
            return;
        }
        if ($donation->method === 'crypto') {
            $info = json_decode((string) $donation->payment_link, true);
            if (! is_array($info) || empty($info['address']) || empty($info['usdt'])) {
                return;
            }
            $since = $donation->created_at
                ? $donation->created_at->copy()->subMinutes(10)->getTimestamp() * 1000
                : (time() - 3600) * 1000;
            $tx = app(BinancePayService::class)->findPayment($info['address'], $info['usdt'], $since);
            if ($tx && ! PublicDonation::where('campay_reference', $tx)->exists()) {
                $donation->campay_reference = $tx;
                $donation->save();
                $this->markPaid($donation);
            }

            return;
        }
        if (strpos((string) $donation->campay_reference, 'cs_') === 0) {
            if (app(StripeCheckoutService::class)->isPaid($donation->campay_reference)) {
                $this->markPaid($donation);
            }

            return;
        }
        $body = app(CampayPayoutService::class)->transaction($donation->campay_reference);
        $status = strtoupper((string) (is_array($body) && isset($body['status']) ? $body['status'] : ''));
        if ($status === 'SUCCESSFUL') {
            $this->markPaid($donation);
        } elseif ($status === 'FAILED') {
            $donation->status = 'failed';
            $donation->error = 'The deposit was not approved.';
            $donation->save();
        }
    }

    protected function markPaid(PublicDonation $donation)
    {
        if ($donation->status === 'paid') {
            return;
        }
        if (\App\Support\BlockedParty::matches([$donation->person_name, $donation->note])) {
            PublicDonation::where('id', $donation->id)->where('status', '!=', 'paid')->update([
                'status' => 'failed',
                'error' => 'Blocked.',
            ]);

            return;
        }
        $updated = PublicDonation::where('id', $donation->id)->where('status', '!=', 'paid')->update([
            'status' => 'paid',
            'error' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (! $updated) {
            return;
        }
        $donation->status = 'paid';
        $donation->error = null;
        $amount = number_format($donation->amount, 0, '.', ' ');
        $note = trim((string) $donation->note);
        $method = $this->methodLabel($donation->method);
        $donor = WhatsAppMessage::statusBlock('✅', 'Payment Received');
        $donor .= 'Dear *'.$donation->person_name.'*,'."\n\n";
        $donor .= 'Your payment of *'.$amount."* XAF has been received.\n";
        $donor .= "\n".WhatsAppMessage::bullet('Paid with', $method);
        if ($note !== '') {
            $donor .= "\n".WhatsAppMessage::bullet('Note', $note);
        }
        $donor .= "\n".WhatsAppMessage::bullet('Date', date('d M Y'));
        $donor .= WhatsAppMessage::footer();
        app(ClientNoticeService::class)->send($donation->phone, $donor);
        if ($donation->method !== 'visa' && $donation->method !== 'crypto') {
            app(\App\Services\MomoMiniReceipt::class)->send([
                'phone' => $donation->phone,
                'name' => $donation->person_name,
                'amount' => $donation->amount,
                'reason' => $note !== '' ? $note : 'Payment',
                'reference' => $donation->campay_reference ?: ('donation-'.$donation->id),
                'date' => now(),
            ]);
        }
        $copy = WhatsAppMessage::statusBlock('✅', 'Payment Received');
        $copy .= 'Dear *'.$this->adminName().'*,'."\n\n";
        $copy .= 'A payment of *'.$amount.'* XAF has been received from *'.$donation->person_name."*.\n";
        $copy .= "\n".WhatsAppMessage::bullet('From', $donation->person_name);
        $copy .= "\n".WhatsAppMessage::bullet('Phone', $donation->phone);
        $copy .= "\n".WhatsAppMessage::bullet('Paid with', $method);
        $copy .= "\n".WhatsAppMessage::bullet('Amount', $amount.' XAF');
        if ($note !== '') {
            $copy .= "\n".WhatsAppMessage::bullet('Note', $note);
        }
        $copy .= "\n".WhatsAppMessage::bullet('Date', date('d M Y'));
        $copy .= WhatsAppMessage::footer();
        app(ClientNoticeService::class)->send(TwilioAdminCopy::PHONE, $copy);
    }

    protected function methodLabel($method)
    {
        if ($method === 'visa') {
            return 'VISA';
        }
        if ($method === 'crypto') {
            return 'Crypto';
        }

        return 'Momo/OM';
    }

    protected function adminName()
    {
        $tail = substr(preg_replace('/\D/', '', TwilioAdminCopy::PHONE), -9);
        $user = \App\User::query()->where('is_active', 1)
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%'.$tail)->orWhere('additional_phone', 'like', '%'.$tail);
            })
            ->first(['name']);
        $name = $user ? trim((string) $user->name) : '';

        return $name !== '' ? $name : 'Admin';
    }

    protected function fullPhone($code, $number)
    {
        $codes = CountryDialCodes::all();
        $code = trim((string) $code);
        if (! isset($codes[$code])) {
            $code = '+237';
        }
        $full = CountryDialCodes::combine($code, $number);
        $digits = preg_replace('/\D/', '', $full);
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return '';
        }

        return $digits;
    }

    protected function find($token)
    {
        $donation = PublicDonation::where('token', $token)->first();
        if (! $donation) {
            abort(404);
        }

        return $donation;
    }
}
