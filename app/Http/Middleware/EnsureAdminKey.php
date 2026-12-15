<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin pages exist only while ADMIN_KEY is set (404 otherwise). By default they also need a
 * session that entered the key; `ensure.admin:enabled` only checks that the feature is on, for the
 * key form itself.
 */
class EnsureAdminKey
{
    public function handle(Request $request, Closure $next, string $mode = 'session'): Response
    {
        abort_if(blank(config('admin.key')), 404);

        if ($mode === 'session' && $request->session()->get('admin') !== true) {
            return redirect()->route('admin');
        }

        return $next($request);
    }
}
