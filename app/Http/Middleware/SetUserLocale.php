<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Apply the authenticated user's language so validation messages and
 * server-side copy match the interface language.
 */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            app()->setLocale($user->locale->value);
        }

        return $next($request);
    }
}
