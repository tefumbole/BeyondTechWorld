<?php

namespace App\Http\Middleware;

use App\Support\MaiHost;
use App\Support\SiteSession;
use Illuminate\Support\Facades\Auth;

/**
 * A remembered Mai login must not survive Sign out.
 * The session cookie still keeps an open visit signed in.
 */
class RejectMaiRememberLogin
{
    public function handle($request, $next)
    {
        if (! MaiHost::is($request)) {
            return $next($request);
        }
        $guard = Auth::guard('web');
        $user = $guard->user();
        if (! $user || ! $guard->viaRemember()) {
            return $next($request);
        }
        $guard->logout();
        if (method_exists($user, 'setRememberToken')) {
            try {
                $user->setRememberToken(null);
                $user->save();
            } catch (\Throwable $e) {
            }
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $response = $next($request);
        if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
            SiteSession::expireRemember($response);
        }

        return $response;
    }
}
