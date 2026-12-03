<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

class EnsurePlayerEmailVerified extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        // Existing admin access stays under the separate admin panel policy.
        if (!config('auth.email_verification_required') || $request->user()?->is_admin) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
