<?php

namespace App\Http\Middleware;

use App\Support\MaiHost;
use Closure;

/**
 * beyondtechworld.com does not serve Whats MAI.
 * The Mai host keeps its own pages.
 */
class SeparateMaiSite
{
    public function handle($request, Closure $next)
    {
        if (! MaiHost::isMainSite($request) || ! $this->maiPath($request)) {
            return $next($request);
        }

        abort(404);
    }

    protected function maiPath($request)
    {
        $path = trim((string) $request->path(), '/');
        foreach (['mai', 'whatsapp-mai', 'admin/whatsapp/mai', 'api/mai', 'cloud/login'] as $prefix) {
            if ($path === $prefix || strpos($path, $prefix.'/') === 0) {
                return true;
            }
        }

        return false;
    }
}
