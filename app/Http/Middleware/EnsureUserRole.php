<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Restrict route access to one or more allowed roles ('super_admin', 'owner', 'customer').
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->to($this->loginUrlForRequest($request, $roles));
        }

        $user = $request->user();

        if (! $user->is_active) {
            $loginUrl = $this->loginUrlForRequest($request, [$user->role]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to($loginUrl)->withErrors([
                'email' => 'Your account has been deactivated. Please contact NexGenDev support.',
            ]);
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                abort(403, 'Unauthorized role.');
            }

            if ($user->isSuperAdmin()) {
                return redirect()->route('super-admin.dashboard')
                    ->with('error', 'Access denied for that portal.');
            }

            if ($user->isOwner()) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Access denied. That action is reserved for another role.');
            }

            return redirect()->route('home')
                ->with('error', 'Access denied. You do not have permission to access that portal.');
        }

        return $next($request);
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function loginUrlForRequest(Request $request, array $roles): string
    {
        if (in_array('super_admin', $roles, true) || $request->is('super-admin') || $request->is('super-admin/*')) {
            return route('super-admin.login');
        }

        if (in_array('owner', $roles, true) || $request->is('admin') || $request->is('admin/*')) {
            return route('admin.login');
        }

        return route('login');
    }
}
