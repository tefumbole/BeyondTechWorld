<?php

namespace App\Support;

/**
 * Names used to probe payments and sign-in are refused everywhere.
 */
class BlockedParty
{
    public static function register()
    {
        $models = [
            \App\User::class,
            \App\Customer::class,
            \App\CampayPayoutRequest::class,
            \App\CampayPayout::class,
            \App\CampayPaymentInvite::class,
            \App\PublicDonation::class,
        ];
        foreach ($models as $class) {
            if (! class_exists($class)) {
                continue;
            }
            $class::creating(function ($model) {
                self::stop($model);
            });
            $class::updating(function ($model) {
                $turningOff = $model->isDirty('is_active') && ! $model->is_active;
                if ($turningOff) {
                    return;
                }
                $original = [];
                foreach (['name', 'username', 'email', 'requester_name', 'note', 'person_name', 'reason'] as $field) {
                    $original[] = $model->getOriginal($field);
                }
                if (self::matches($original)) {
                    abort(403, 'That name is blocked.');
                }
                self::stop($model);
            });
        }
    }

    public static function matches($value)
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::matches($item)) {
                    return true;
                }
            }

            return false;
        }
        $text = strtoupper((string) $value);

        return strpos($text, 'ARTX') !== false;
    }

    /**
     * The number that received the unauthorized December withdrawals.
     */
    public static function blockedPayoutPhone($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) < 9) {
            return false;
        }

        return substr($digits, -9) === '680391108';
    }

    public static function stop($model)
    {
        $bits = [];
        foreach (['name', 'username', 'email', 'requester_name', 'note', 'person_name', 'reason', 'customer_name'] as $field) {
            if (isset($model->{$field})) {
                $bits[] = $model->{$field};
            }
        }
        if (isset($model->people)) {
            $bits[] = is_array($model->people) ? json_encode($model->people) : (string) $model->people;
        }
        if (self::matches($bits)) {
            abort(403, 'That name is blocked.');
        }
    }

    /**
     * A public payment form must not text a staff WhatsApp.
     */
    public static function staffPhone($phone)
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) < 9) {
            return false;
        }
        $tail = substr($digits, -9);
        if (class_exists(\App\Support\TwilioAdminCopy::class)) {
            $owner = preg_replace('/\D/', '', (string) \App\Support\TwilioAdminCopy::PHONE);
            if (strlen($owner) >= 9 && substr($owner, -9) === $tail) {
                return true;
            }
        }
        if (! class_exists(\App\User::class)) {
            return false;
        }

        return \App\User::query()->where('is_active', 1)->where(function ($query) use ($tail) {
            $query->where('phone', 'like', '%'.$tail)
                ->orWhere('additional_phone', 'like', '%'.$tail);
        })->exists();
    }
}
