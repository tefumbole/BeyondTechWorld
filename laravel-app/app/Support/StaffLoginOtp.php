<?php

namespace App\Support;

/**
 * Admin and Owner always confirm login with WhatsApp.
 * Other roles still follow the "OTP At Login Only" permission.
 */
class StaffLoginOtp
{
    public static function required($role)
    {
        if (! $role || LocalDevAuth::skipStaffOtp()) {
            return false;
        }
        $id = (int) $role->id;
        if ($id === 5) {
            return false;
        }
        if ($id === 1 || $id === 2) {
            return true;
        }
        try {
            return (bool) $role->hasPermissionTo('one_time_otp');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
