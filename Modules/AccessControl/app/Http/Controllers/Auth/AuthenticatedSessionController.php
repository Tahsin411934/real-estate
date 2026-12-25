<?php

namespace Modules\AccessControl\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Modules\AccessControl\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('accesscontrol::auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if (app(\Modules\AccessControl\Services\AdminAccess::class)->hasGlobal($request->user(), 'access.manage')) {
            $request->session()->forget('url.intended');
            $request->session()->forget('platform.workspace_project_id');
            return redirect()->route('platform.dashboard');
        }

        if (\Illuminate\Support\Facades\DB::table('project_subscriptions')->where('admin_user_id',$request->user()->id)->exists()) {
            $request->session()->forget('url.intended');
            return redirect()->route('admin.dashboard');
        }
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
