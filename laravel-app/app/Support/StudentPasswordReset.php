<?php

namespace App\Support;

use App\Services\Messaging\NotificationRouter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class StudentPasswordReset
{
    public static function remember(array $accounts, $phone, $name)
    {
        $token = Str::random(48);
        Cache::put(self::cacheKey($token), [
            'phone' => (string) $phone,
            'name' => (string) $name,
            'accounts' => array_values($accounts),
        ], now()->addHours(24));

        return $token;
    }

    public static function find($token)
    {
        $token = (string) $token;
        if (! preg_match('/^[A-Za-z0-9]{40,64}$/', $token)) {
            return null;
        }
        $row = Cache::get(self::cacheKey($token));

        return is_array($row) ? $row : null;
    }

    public static function forget($token)
    {
        Cache::forget(self::cacheKey((string) $token));
    }

    public static function url($token)
    {
        return url('/forgot-password/link/'.$token);
    }

    public static function send($phone, $name, $token)
    {
        $body = WhatsAppMessage::passwordResetLink($name, self::url($token));

        return app(NotificationRouter::class)->sendWasenderText($phone, $body);
    }

    protected static function cacheKey($token)
    {
        return 'student-password-reset:'.$token;
    }
}
