<?php

namespace App\Http\Middleware;

use App\Support\MaiDatabase;
use App\Support\SiteSession;

/**
 * Set the shared cookie before the session starts, so a sign-in is not
 * written into a short host-only cookie and then thrown away.
 */
class ApplySiteSession
{
    public function handle($request, $next)
    {
        MaiDatabase::selectHost($request->getHost());
        SiteSession::apply($request->getHost());

        return $next($request);
    }
}
