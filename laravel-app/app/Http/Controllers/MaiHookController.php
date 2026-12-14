<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Accepts Whats MAI delivery notices. The body is not stored.
 */
class MaiHookController extends Controller
{
    public function receive(Request $request)
    {
        $secret = trim((string) config('services.whatsapp.mai_webhook_secret'));
        $body = (string) $request->getContent();
        $signed = (string) $request->header('X-Mai-Signature', '');
        if ($signed === '') {
            $signed = (string) $request->header('X-Webhook-Signature', '');
        }
        $expected = $secret !== '' ? 'sha256='.hash_hmac('sha256', $body, $secret) : '';
        $headerSecret = (string) $request->header('X-Webhook-Secret', '');
        $ok = $secret !== '' && (
            ($expected !== '' && hash_equals($expected, $signed))
            || ($headerSecret !== '' && hash_equals($secret, $headerSecret))
        );
        if (! $ok) {
            return response()->json(['ok' => false], 401);
        }
        \Log::info('[mai-hook] event accepted', ['bytes' => strlen($body)]);

        return response()->json(['ok' => true]);
    }
}
