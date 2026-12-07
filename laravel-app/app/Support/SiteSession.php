<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class SiteSession
{
    /**
     * Beyond and Mai each keep a login on their own host.
     * A parent-domain cookie would be sent to the other site.
     */
    public static function apply($host)
    {
        $host = strtolower((string) $host);
        if (! self::family($host)) {
            return false;
        }
        $lifetime = (int) config('session.lifetime');
        if ($lifetime < 60 * 24 * 30) {
            $lifetime = 60 * 24 * 30;
        }
        $mai = strtolower((string) config('cloud.mai_customer.host', 'mai.beyondtechworld.com'));
        if ($host === $mai) {
            config([
                'session.cookie' => 'mai_session',
                'session.domain' => null,
                'session.secure' => true,
                'session.same_site' => 'lax',
                'session.expire_on_close' => false,
                'session.lifetime' => $lifetime,
            ]);
            if (app()->bound('cookie')) {
                app('cookie')->setDefaultPathAndDomain('/', null, true, 'lax');
            }

            return true;
        }
        config([
            'session.cookie' => 'beyond_site_session',
            'session.domain' => null,
            'session.secure' => true,
            'session.same_site' => 'lax',
            'session.expire_on_close' => false,
            'session.lifetime' => $lifetime,
        ]);
        if (app()->bound('cookie')) {
            app('cookie')->setDefaultPathAndDomain('/', null, true, 'lax');
        }

        return true;
    }

    /**
     * A closed phone drops the short session cookie.
     * The remember cookie signs the same person back in.
     */
    public static function keep($request, $response = null)
    {
        if (MaiHost::is($request) || ! \Illuminate\Support\Facades\Auth::guard('web')->check()) {
            return;
        }
        $guard = \Illuminate\Support\Facades\Auth::guard('web');
        $user = $guard->user();
        if (! $user || $request->cookies->has($guard->getRecallerName())) {
            return;
        }
        if ($user->getRememberToken() === null || $user->getRememberToken() === '') {
            if (! \Illuminate\Support\Facades\Schema::hasColumn($user->getTable(), 'remember_token')) {
                return;
            }
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
            $user->save();
        }
        $cookie = cookie(
            $guard->getRecallerName(),
            $user->getAuthIdentifier().'|'.$user->getRememberToken().'|'.$user->getAuthPassword(),
            60 * 24 * 365,
            '/',
            config('session.domain'),
            true,
            true,
            false,
            'lax'
        );
        cookie()->queue($cookie);
        if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
            $response->headers->setCookie($cookie);
        }
    }

    public static function family($host)
    {
        $host = strtolower((string) $host);

        return $host === 'beyondtechworld.com'
            || (strlen($host) > 20 && substr($host, -20) === '.beyondtechworld.com');
    }

    /**
     * Drop the shared login cookie and the older host-only cookie.
     * A parent-domain cookie is not cleared by a host-only delete.
     */
    public static function expire(Response $response)
    {
        $names = [
            'mai_session',
            'beyond_site_session',
            'beyond_enterprise_session',
            (string) config('session.cookie'),
            'remember_web_'.sha1(\Illuminate\Auth\SessionGuard::class),
            'remember_beyond_'.sha1(\Illuminate\Auth\SessionGuard::class),
        ];
        $seen = [];
        foreach ($names as $name) {
            $name = trim($name);
            if ($name === '' || isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $response->headers->setCookie(new Cookie($name, '', 1, '/', '.beyondtechworld.com', true, true, false, 'lax'));
            self::dropHostCookie($response, $name);
        }
        self::dropHostCookie($response, 'XSRF-TOKEN');

        return $response;
    }

    /**
     * Drop only the year-long login cookie, on this host and on the parent domain.
     */
    public static function expireRemember(Response $response)
    {
        foreach ([
            'remember_web_'.sha1(\Illuminate\Auth\SessionGuard::class),
            'remember_beyond_'.sha1(\Illuminate\Auth\SessionGuard::class),
        ] as $name) {
            $response->headers->setCookie(new Cookie($name, '', 1, '/', '.beyondtechworld.com', true, true, false, 'lax'));
            self::dropHostCookie($response, $name);
        }

        return $response;
    }

    /**
     * A host-only cookie left from an older login is sent ahead of the shared one.
     * The page then posts a token from a different session.
     */
    public static function dropHostOnly(Response $response)
    {
        $domain = config('session.domain');
        if ($domain === null || $domain === '') {
            return $response;
        }
        foreach (['beyond_site_session', 'beyond_enterprise_session', 'XSRF-TOKEN'] as $name) {
            self::dropHostCookie($response, $name);
        }

        return $response;
    }

    /**
     * Retire a cookie that used to cover every subdomain.
     */
    public static function dropParent(Response $response)
    {
        foreach ([
            'beyond_site_session',
            'beyond_enterprise_session',
            'XSRF-TOKEN',
            'remember_web_'.sha1(\Illuminate\Auth\SessionGuard::class),
            'remember_beyond_'.sha1(\Illuminate\Auth\SessionGuard::class),
        ] as $name) {
            $httpOnly = $name !== 'XSRF-TOKEN';
            $response->headers->setCookie(new Cookie($name, '', 1, '/', '.beyondtechworld.com', true, $httpOnly, false, 'lax'));
        }

        return $response;
    }

    protected static function dropHostCookie(Response $response, $name)
    {
        $httpOnly = $name !== 'XSRF-TOKEN';
        $response->headers->setCookie(new Cookie($name, '', 1, '/', null, true, $httpOnly, false, 'lax'));
    }
}
