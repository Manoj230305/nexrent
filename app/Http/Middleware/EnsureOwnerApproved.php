<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerApproved
{
    /**
     * Ensure the authenticated owner has an approved and active owner profile.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isOwner()) {
            return redirect()->route('admin.login');
        }

        if (! $user->isApprovedActiveOwner()) {
            if ($request->expectsJson()) {
                abort(403, 'Your owner account is not approved or is currently suspended.');
            }

            return redirect()->route('admin.account-status');
        }

        return $next($request);
    }
}
