<?php

namespace App\Support;

use App\Services\Messaging\NotificationRouter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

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
        if ($given === '') {
            return false;
        }
        $session = $request->session()->get(self::KEY);
        $cached = self::cached();
        if (! self::matches($session, $given) && ! self::matches($cached, $given)) {
            return false;
        }
        self::forget($request);

        return true;
    }

    /**
     * Send a new code for this payment. A code from a minute ago does not block this one.
     * Being logged in does not skip this, and a login code cannot be reused.
     *
     * @return true|string|false
     */
    public static function send(Request $request, $phone, $transaction = null)
    {
        if ($transaction === null) {
            $transaction = (string) $request->input('transaction', '');
        }
        $tx = self::transactionHash($transaction);
        $phoneDigits = preg_replace('/\D+/', '', (string) $phone);
        $code = MemorableOtp::code();
        $digits = preg_replace('/\D+/', '', (string) $code);
        $result = app(NotificationRouter::class)->sendWhatsAppOtp($phone, $code, 'payout', 10);
        if (empty($result['success'])) {
            $error = isset($result['error']) ? trim((string) $result['error']) : '';

            return $error !== '' ? $error : false;
        }
        $payload = [
            'hash' => hash('sha256', $digits),
            'phone' => $phoneDigits,
            'tx' => $tx,
            'until' => time() + self::FRESH_SECONDS,
            'sent' => time(),
        ];
        $request->session()->put(self::KEY, $payload);
        $request->session()->save();
        $key = self::cacheKey();
        if ($key !== '') {
            Cache::put($key, $payload, now()->addSeconds(self::FRESH_SECONDS));
        }

        return true;
    }

    protected static function matches($held, $given)
    {
        if (! is_array($held) || empty($held['hash']) || (int) $held['until'] < time()) {
            return false;
        }

        return hash_equals((string) $held['hash'], hash('sha256', $given));
    }

    protected static function cached()
    {
        $key = self::cacheKey();
        if ($key === '') {
            return null;
        }
        $held = Cache::get($key);

        return is_array($held) ? $held : null;
    }

    protected static function forget(Request $request)
    {
        $request->session()->forget(self::KEY);
        $key = self::cacheKey();
        if ($key !== '') {
            Cache::forget($key);
        }
    }

    protected static function cacheKey()
    {
        $id = Auth::id();

        return $id ? 'payout-otp-user:'.(int) $id : '';
    }

    protected static function transactionHash($transaction)
    {
        $transaction = trim((string) $transaction);

        return $transaction === '' ? '' : hash('sha256', $transaction);
    }
}
