<?php

namespace App\Support;

use App\Services\Messaging\NotificationRouter;
use Illuminate\Http\Request;

/**
 * A withdrawal needs a new WhatsApp code for that payment.
 * A code from signing in does not count, and the same code cannot be used twice.
 */
class PayoutStepUp
{
    const KEY = 'payout_step';

    const FRESH_SECONDS = 600;

    public static function passes(Request $request)
    {
        $given = preg_replace('/\D+/', '', (string) $request->input('payout_code', ''));
        $held = $request->session()->get(self::KEY);
        if ($given === '' || ! is_array($held) || empty($held['hash']) || (int) $held['until'] < time()) {
            return false;
        }
        if (! hash_equals((string) $held['hash'], hash('sha256', $given))) {
            return false;
        }
        $request->session()->forget(self::KEY);

        return true;
    }

    /**
     * Send a code for this payment. The same payment does not get another code for 5 minutes.
     * Being logged in does not skip this, and a login code cannot be reused.
     *
     * @return true|string|false true when sent, "kept" when the recent code still stands
     */
    public static function send(Request $request, $phone, $transaction = null)
    {
        if ($transaction === null) {
            $transaction = (string) $request->input('transaction', '');
        }
        $tx = self::transactionHash($transaction);
        $phoneDigits = preg_replace('/\D+/', '', (string) $phone);
        if (self::fresh($request, $phoneDigits, $tx)) {
            return 'kept';
        }
        $code = MemorableOtp::code();
        $digits = preg_replace('/\D+/', '', (string) $code);
        $result = app(NotificationRouter::class)->sendWhatsAppOtp($phone, $code, 'payout', 10);
        if (empty($result['success'])) {
            if (self::fresh($request, $phoneDigits, $tx)) {
                return 'kept';
            }
            $error = isset($result['error']) ? trim((string) $result['error']) : '';

            return $error !== '' ? $error : false;
        }
        $request->session()->put(self::KEY, [
            'hash' => hash('sha256', $digits),
            'phone' => $phoneDigits,
            'tx' => $tx,
            'until' => time() + self::FRESH_SECONDS,
            'sent' => time(),
        ]);

        return true;
    }

    protected static function fresh(Request $request, $phone, $tx)
    {
        if ($tx === '') {
            return false;
        }
        $held = $request->session()->get(self::KEY);
        if (! is_array($held) || empty($held['hash']) || empty($held['tx'])) {
            return false;
        }
        if ((string) $held['phone'] !== $phone || (string) $held['tx'] !== $tx) {
            return false;
        }
        $sent = isset($held['sent']) ? (int) $held['sent'] : 0;

        return $sent >= time() - self::FRESH_SECONDS && (int) $held['until'] >= time();
    }

    protected static function transactionHash($transaction)
    {
        $transaction = trim((string) $transaction);

        return $transaction === '' ? '' : hash('sha256', $transaction);
    }
}
