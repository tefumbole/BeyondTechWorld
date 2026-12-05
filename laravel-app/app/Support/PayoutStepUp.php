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
     * Send a fresh 3-minute code to the signed-in person's WhatsApp.
     * Being logged in does not skip this, and a login code cannot be reused.
     */
    public static function send(Request $request, $phone)
    {
        $code = MemorableOtp::code();
        $digits = preg_replace('/\D+/', '', (string) $code);
        $result = app(NotificationRouter::class)->sendWhatsAppOtp($phone, $code, 'payout', 3);
        if (empty($result['success'])) {
            return false;
        }
        $request->session()->put(self::KEY, [
            'hash' => hash('sha256', $digits),
            'until' => time() + 180,
            'sent' => time(),
        ]);

        return true;
    }
}
