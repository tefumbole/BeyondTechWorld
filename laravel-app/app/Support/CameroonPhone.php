<?php

namespace App\Support;

class CameroonPhone
{
    /**
     * Digits only. Cameroon mobiles keep country code 237 and the leading 6.
     * Example: 23775321739 becomes 237675321739.
     */
    public static function digits($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (strpos($digits, '237') === 0) {
            $local = substr($digits, 3);
            if ($local !== '' && strlen($local) < 9) {
                $local = '6'.$local;
            }

            return '237'.$local;
        }
        if (strlen($digits) === 8 && $digits[0] !== '6') {
            return '2376'.$digits;
        }
        if (strlen($digits) === 9 && $digits[0] === '6') {
            return '237'.$digits;
        }

        return $digits;
    }

    public static function local($phone)
    {
        $digits = self::digits($phone);
        if (strpos($digits, '237') === 0 && strlen($digits) > 3) {
            return substr($digits, 3);
        }

        return $digits;
    }

    public static function same($left, $right)
    {
        $a = self::digits($left);
        $b = self::digits($right);
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        $tailA = substr($a, -9);
        $tailB = substr($b, -9);

        return $tailA !== '' && $tailA === $tailB;
    }
}
