<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        // On a bakery's own domain the login page wears that bakery's logo and colour.
        $site = Tenant::forHost($request->getHost());

        return view('auth.login', [
            'siteTenant' => $site && $site->status !== 'suspended' ? $site : null,
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('Wrong email or password.')]);
        }

        $request->session()->regenerate();

        return Auth::user()->isSuperAdmin()
            ? redirect()->route('admin.tenants.index')
            : redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
