<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Only active users of a usable (trial/active) bakery reach the bakery portal. */
class TenantUser
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.tenants.index');
        }

        if (! $user->is_active || ! $user->tenant || ! $user->tenant->isUsable()) {
            Auth::logout();

            return redirect()->route('login')->with('error', __('Your account or your bakery is suspended. Please contact the administrator.'));
        }

        if ($ability === 'settings' && ! $user->canManageSettings()) {
            abort(403);
        }

        return $next($request);
    }
}
