<?php

namespace App\Http\Middleware;

use App\Support\SiteSession;

class ShareBrowserLogin
{
    public function handle($request, $next)
    {
        $shared = SiteSession::apply($request->getHost());
        $response = $next($request);
        if ($shared && $response instanceof \Symfony\Component\HttpFoundation\Response) {
            SiteSession::keep($request, $response);
            SiteSession::dropHostOnly($response);
            if (! \App\Support\MaiHost::is($request)) {
                SiteSession::dropParent($response);
            }
        }

        return $response;
    }
}
