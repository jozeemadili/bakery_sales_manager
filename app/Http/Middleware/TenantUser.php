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

            return redirect()->route('login')->with('error', 'Akaunti yako au ya bakery imesimamishwa. Wasiliana na msimamizi.');
        }

        if ($ability === 'settings' && ! $user->canManageSettings()) {
            abort(403, 'Huna ruhusa ya kubadilisha settings.');
        }

        return $next($request);
    }
}
