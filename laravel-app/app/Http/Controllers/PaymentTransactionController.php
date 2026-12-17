<?php

namespace App\Http\Controllers;

use App\CampayPayout;
use App\Deposit;
use App\Payment;
use App\PublicDonation;
use App\Sale;
use App\Services\ClientNoticeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PaymentTransactionController extends Controller
{
    public function index()
    {
        $rows = $this->rows();

        return view('payment.transactions', compact('rows'));
    }

    public function sendMessage(Request $request)
    {
        if (! Auth::check() || ! in_array((int) Auth::user()->role_id, [1, 2], true)) {
            abort(403);
        }
        $template = trim(preg_replace("/\r\n?/", "\n", (string) $request->input('message', '')));
        if ($template === '') {
            return redirect()->route('payment.transactions')->with('not_permitted', 'Write the message to send.');
        }
        if (mb_strlen($template) > 900) {
            return redirect()->route('payment.transactions')->with('not_permitted', 'Keep the message under 900 characters.');
        }
        $recipients = $this->messageRecipients($request);
        if (count($recipients) < 1) {
            return redirect()->route('payment.transactions')->with('not_permitted', 'Select at least one number with a phone.');
        }
        if (count($recipients) > 30) {
            return redirect()->route('payment.transactions')->with('not_permitted', 'Select up to 30 numbers at a time.');
        }
        $sent = 0;
        $failed = 0;
        $notice = app(ClientNoticeService::class);
        foreach ($recipients as $index => $person) {
            if ($index > 0) {
                usleep(5500000);
            }
            $body = $this->personalizeMessage($template, $person);
            if (mb_strlen($body) > 1000) {
                $body = function_exists('mb_substr') ? mb_substr($body, 0, 1000) : substr($body, 0, 1000);
            }
            $result = $notice->send($person['phone'], $body, false);
            if ($result === 'none') {
                $failed++;
            } else {
                $sent++;
            }
        }
        if ($sent < 1) {
            return redirect()->route('payment.transactions')->with('not_permitted', 'No message was delivered.');
        }
        $text = $sent.' message'.($sent === 1 ? ' was' : 's were').' sent.';
        if ($failed > 0) {
            $text .= ' '.$failed.' failed.';
        }

        return redirect()->route('payment.transactions')->with('message', $text);
    }

    protected function messageRecipients(Request $request)
    {
        $out = [];
        $raw = (array) $request->input('recipients', []);
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $digits = preg_replace('/\D+/', '', (string) (isset($row['phone']) ? $row['phone'] : ''));
            if (strlen($digits) < 8 || strlen($digits) > 15) {
                continue;
            }
            $name = trim((string) (isset($row['name']) ? $row['name'] : ''));
            $amount = (int) round((float) (isset($row['amount']) ? $row['amount'] : 0));
            $type = trim((string) (isset($row['type']) ? $row['type'] : ''));
            $note = trim((string) (isset($row['note']) ? $row['note'] : ''));
            $out[$digits] = [
                'phone' => $digits,
                'name' => $name !== '' ? $name : 'Client',
                'amount' => $amount,
                'type' => $type !== '' ? $type : 'Transaction',
                'note' => $note,
            ];
        }
        if ($out) {
            return array_values($out);
        }
        foreach ((array) $request->input('phones', []) as $phone) {
            $digits = preg_replace('/\D+/', '', (string) $phone);
            if (strlen($digits) < 8 || strlen($digits) > 15) {
                continue;
            }
            $out[$digits] = [
                'phone' => $digits,
                'name' => 'Client',
                'amount' => 0,
                'type' => 'Transaction',
                'note' => '',
            ];
        }

        return array_values($out);
    }

    protected function personalizeMessage($template, array $person)
    {
        $amount = number_format((int) $person['amount'], 0, '.', ' ');
        $map = [
            '{{NAME}}' => (string) $person['name'],
            '{{PHONE}}' => (string) $person['phone'],
            '{{AMOUNT}}' => $amount.' XAF',
            '{{TYPE}}' => (string) $person['type'],
            '{{REASON}}' => (string) $person['note'],
        ];

        return strtr((string) $template, $map);
    }

    protected function rows()
    {
        $rows = [];
        $seen = [];

        if (Schema::hasTable('deposits')) {
            $hasReference = Schema::hasColumn('deposits', 'campay_reference');
            $deposits = Deposit::with('customer')->orderByDesc('id');
            if (Schema::hasColumn('deposits', 'payment_method')) {
                $deposits->where('payment_method', 3);
            }
            foreach ($deposits->get() as $deposit) {
                $ref = $hasReference ? trim((string) $deposit->campay_reference) : '';
                if ($ref !== '') {
                    $seen[$ref] = true;
                }
                $paid = (int) $deposit->status === 1;
                $waiting = (int) $deposit->status === 0;
                $phone = '';
                if (Schema::hasColumn('deposits', 'mtn_number')) {
                    $phone = trim((string) $deposit->mtn_number);
                }
                if ($phone === '' && $deposit->customer) {
                    $phone = trim((string) $deposit->customer->phone_number);
                }
                $rows[] = $this->line(
                    $deposit->created_at,
                    'Deposit',
                    'in',
                    optional($deposit->customer)->name ?: 'Deposit',
                    $phone,
                    (int) round((float) $deposit->amount),
                    $paid ? 'Paid' : ($waiting ? 'Pending' : 'Not paid'),
                    $paid ? 'ok' : ($waiting ? 'wait' : 'no'),
                    trim((string) $deposit->note)
                );
            }
        }

        if (Schema::hasTable('public_donations')) {
            $donations = PublicDonation::where('status', 'paid')->orderByDesc('id');
            if (Schema::hasColumn('public_donations', 'method')) {
                $donations->where('method', 'momo');
            }
            foreach ($donations->get() as $donation) {
                $ref = trim((string) $donation->campay_reference);
                if ($ref !== '' && isset($seen[$ref])) {
                    continue;
                }
                if ($ref !== '') {
                    $seen[$ref] = true;
                }
                $name = trim((string) $donation->person_name);
                $rows[] = $this->line(
                    $donation->created_at,
                    'Deposit',
                    'in',
                    $name !== '' ? $name : 'Donation',
                    trim((string) $donation->phone),
                    (int) round((float) $donation->amount),
                    'Paid',
                    'ok',
                    trim((string) $donation->note)
                );
            }
        }

        if (Schema::hasTable('payments')) {
            $payments = Payment::query()->orderByDesc('id')->get();
            $sales = Sale::with('customer')->whereIn('id', $payments->pluck('sale_id')->filter()->unique()->all())->get()->keyBy('id');
            $hasProvider = Schema::hasColumn('payments', 'provider_reference');
            foreach ($payments as $payment) {
                if (! $this->isMobileMoney($payment->paying_method, $payment->payment_note)) {
                    continue;
                }
                $ref = $hasProvider ? trim((string) $payment->provider_reference) : '';
                if ($ref === '' && preg_match('/Campay\s+(\S+)/', (string) $payment->payment_note, $match)) {
                    $ref = $match[1];
                }
                if ($ref !== '' && isset($seen[$ref])) {
                    continue;
                }
                $sale = $sales->get($payment->sale_id);
                $person = ($sale && $sale->customer) ? $sale->customer->name : 'Sale';
                $phone = ($sale && $sale->customer) ? trim((string) $sale->customer->phone_number) : '';
                $note = $sale ? 'Sale '.$sale->reference_no : 'Sale payment';
                $method = trim((string) $payment->paying_method);
                if ($method !== '') {
                    $note .= ' · '.$method;
                }
                $rows[] = $this->line(
                    $payment->created_at,
                    'Payment',
                    'in',
                    $person,
                    $phone,
                    (int) round((float) $payment->amount),
                    'Paid',
                    'ok',
                    $note
                );
            }
        }

        if (Schema::hasTable('campay_payouts')) {
            foreach (CampayPayout::orderByDesc('id')->get() as $payout) {
                $paid = $payout->status === 'paid';
                $waiting = $payout->status === 'pending';
                $name = trim((string) $payout->momo_name);
                if ($name === '') {
                    $name = trim((string) $payout->person_name);
                }
                $rows[] = $this->line(
                    $payout->created_at,
                    'Withdrawal',
                    'out',
                    $name !== '' ? $name : 'Withdrawal',
                    trim((string) $payout->phone),
                    (int) $payout->amount,
                    $paid ? 'Paid' : ($waiting ? 'Pending' : 'Not paid'),
                    $paid ? 'ok' : ($waiting ? 'wait' : 'no'),
                    trim((string) $payout->note)
                );
            }
        }

        usort($rows, function ($a, $b) {
            if ($a['sort'] === $b['sort']) {
                return 0;
            }

            return $a['sort'] < $b['sort'] ? 1 : -1;
        });

        return $rows;
    }

    protected function isMobileMoney($method, $note = '')
    {
        $method = strtolower(trim((string) $method));
        $note = strtolower((string) $note);
        if (in_array($method, ['momo/om', 'momo/orange', 'mobile money', 'momo', 'orange money', 'mtn momo', 'campay'], true)) {
            return true;
        }
        if ($method !== '' && (strpos($method, 'momo') !== false || strpos($method, 'orange money') !== false || strpos($method, 'mobile money') !== false)) {
            return true;
        }

        return strpos($note, 'campay') !== false || strpos($note, 'mobile money') !== false;
    }

    protected function line($at, $type, $direction, $person, $phone, $amount, $status, $tone, $note)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        $display = $digits !== '' ? $digits : '';

        return [
            'sort' => $at ? $at->timestamp : 0,
            'when' => $at ? $at->format('M j, Y H:i') : '',
            'when_day' => $at ? $at->format('M j, Y') : '',
            'when_time' => $at ? $at->format('H:i') : '',
            'type' => $type,
            'direction' => $direction,
            'person' => trim((string) $person) !== '' ? $person : '—',
            'phone' => $display,
            'amount' => (int) $amount,
            'status' => $status,
            'tone' => $tone,
            'note' => $note,
        ];
    }
}
