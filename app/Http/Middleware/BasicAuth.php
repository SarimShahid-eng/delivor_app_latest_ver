<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * HTTP Basic auth used by the mobile app for /api/user/* routes.
 *
 * Same behaviour as the legacy middleware (fixed credentials, 401 with a
 * WWW-Authenticate header), but the credentials can now be changed from .env
 * (API_BASIC_USER / API_BASIC_PASSWORD) and the request ends through Laravel
 * instead of exit().
 */
// GRK AFRIDI
class BasicAuth
{
    public function handle(Request $request, Closure $next)
    {
        $authUser = (string) config('services.mobile_api.user', 'admin');
        $authPass = (string) config('services.mobile_api.password', 'admin');

        $user = $request->getUser();
        $pass = $request->getPassword();

        $hasCredentials = ! (empty($user) && empty($pass));

        if (! $hasCredentials || ! hash_equals($authUser, (string) $user) || ! hash_equals($authPass, (string) $pass)) {
            return response('', 401, [
                'WWW-Authenticate' => 'Basic realm="Access denied"',
                'Cache-Control' => 'no-cache, must-revalidate, max-age=0',
            ]);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-cache, must-revalidate, max-age=0');

        return $response;
    }
}
