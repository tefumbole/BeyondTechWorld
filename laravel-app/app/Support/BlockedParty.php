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
}
