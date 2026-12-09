<?php

namespace App\Security;

class SecurityAlerts
{
    public static function note(array $event)
    {
        try {
            if (! function_exists('app')) {
                return;
            }
            app(SecurityAlertDispatcher::class)->accept($event);
        } catch (\Throwable $e) {
            return;
        }
    }
}
