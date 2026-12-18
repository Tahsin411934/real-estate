<?php

namespace Modules\AccessControl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->account_active === false) {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Your account is inactive. Contact the office.']);
        }
        if ($request->user()?->member_portal_status === 'invited') {
            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        if ($request->user()?->member_portal_status === 'suspended' && ! $request->routeIs('logout')) {
            abort(403, 'Portal access is suspended. Contact the office.');
        }

        return $next($request);
    }
}
