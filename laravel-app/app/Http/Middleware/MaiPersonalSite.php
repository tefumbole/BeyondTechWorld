<?php

namespace App\Http\Middleware;

use App\Support\MaiHost;
use Closure;

/**
 * mai.beyondtechworld.com keeps WhatsApp MAI and the services copied onto it.
 */
class MaiPersonalSite
{
    public function handle($request, Closure $next)
    {
        if (! MaiHost::is($request)) {
            return $next($request);
        }
        if ($this->allowed($request)) {
            return $next($request);
        }

        return redirect()->route($request->user() ? 'whatsapp.mai.inbox' : 'whatsapp.mai');
    }

    protected function allowed($request)
    {
        foreach ([
            'login', 'logout', 'password', 'user',
            'whatsapp-mai', 'cloud/register', 'cloud/login',
            'admin/whatsapp', 'admin/announcements',
            'products', 'sales', 'pos', 'quotations', 'quotation-approval', 'quotation-view',
            'expenses', 'expense_categories', 'wealth/expenses',
            'letters', 'customer', 'customer_group', 'warehouse', 'tax', 'category', 'brand', 'unit', 'biller',
            'sale/scan', 'quotation/scan', 'verify/invoice', 'setting/pos_setting',
            'css', 'js', 'branding', 'public', 'images', 'fonts', 'vendor',
        ] as $prefix) {
            if ($request->is($prefix) || $request->is($prefix.'/*')) {
                return true;
            }
        }
        $name = (string) optional($request->route())->getName();
        if ($name === 'beyond.home' || $name === 'mai.customer.home') {
            return ! $request->user();
        }
        if ($name === '') {
            return $request->is('/') || $request->is('mai');
        }

        if (strpos($name, 'announcements.') === 0) {
            return ! in_array($name, ['announcements.settings', 'announcements.settings.update'], true);
        }

        return strpos($name, 'whatsapp.chats') === 0
            || strpos($name, 'whatsapp.mai') === 0
            || strpos($name, 'whatsapp.groups') === 0
            || strpos($name, 'cloud.register') === 0
            || strpos($name, 'cloud.login') === 0;
    }
}
