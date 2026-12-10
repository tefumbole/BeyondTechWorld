<?php

namespace App\Support;

use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The language a person chose (English or French) follows them onto WhatsApp notices.
 */
class NoticeLocale
{
    public static function normalize($locale)
    {
        $locale = strtolower(substr((string) $locale, 0, 2));

        return $locale === 'fr' ? 'fr' : 'en';
    }

    public static function digits($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) < 8) {
            return '';
        }

        return $digits;
    }

    public static function remember($phone, $locale)
    {
        $digits = self::digits($phone);
        $locale = self::normalize($locale);
        if ($digits === '') {
            return;
        }
        Cache::put(self::cacheKey($digits), $locale, now()->addYear());
        self::storeOnUser($digits, $locale);
    }

    public static function forPhone($phone)
    {
        $digits = self::digits($phone);
        if ($digits === '') {
            return 'en';
        }
        $stored = self::stored($digits);
        if ($stored) {
            return $stored;
        }
        $cookie = isset($_COOKIE['language']) ? $_COOKIE['language'] : null;
        if (! in_array($cookie, ['en', 'fr'], true)) {
            return 'en';
        }
        if (! Auth::check() || self::belongsToUser($digits, Auth::user())) {
            self::remember($phone, $cookie);

            return $cookie;
        }

        return 'en';
    }

    public static function translateOutbound($phone, $message)
    {
        $message = (string) $message;
        if (! self::isSystemNotice($message)) {
            return $message;
        }
        $locale = self::forPhone($phone);
        if ($locale !== 'fr') {
            return $message;
        }

        return NoticePhrases::toFrench($message);
    }

    public static function isSystemNotice($message)
    {
        $message = (string) $message;
        if (strpos($message, '━━━━━━━━━━━━━━━━') !== false) {
            return true;
        }
        if (stripos($message, 'verification code') !== false) {
            return true;
        }

        return false;
    }

    protected static function cacheKey($digits)
    {
        return 'notice.locale.'.substr($digits, -9);
    }

    protected static function stored($digits)
    {
        $cached = Cache::get(self::cacheKey($digits));
        if (in_array($cached, ['en', 'fr'], true)) {
            return $cached;
        }
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'locale')) {
            return null;
        }
        $tail = substr($digits, -9);
        $query = User::query()->where('locale', 'fr');
        $query->where(function ($q) use ($tail) {
            $q->where('phone', 'like', '%'.$tail);
            if (Schema::hasColumn('users', 'additional_phone')) {
                $q->orWhere('additional_phone', 'like', '%'.$tail);
            }
        });
        $user = $query->first();

        return $user ? 'fr' : null;
    }

    protected static function storeOnUser($digits, $locale)
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'locale')) {
            return;
        }
        $tail = substr($digits, -9);
        $query = User::query();
        $query->where(function ($q) use ($tail) {
            $q->where('phone', 'like', '%'.$tail);
            if (Schema::hasColumn('users', 'additional_phone')) {
                $q->orWhere('additional_phone', 'like', '%'.$tail);
            }
        });
        $query->update(['locale' => $locale]);
    }

    protected static function belongsToUser($digits, $user)
    {
        if (! $user) {
            return false;
        }
        $tail = substr($digits, -9);
        foreach (['phone', 'additional_phone'] as $attr) {
            $value = preg_replace('/\D/', '', (string) $user->{$attr});
            if ($value !== '' && substr($value, -9) === $tail) {
                return true;
            }
        }

        return false;
    }
}
