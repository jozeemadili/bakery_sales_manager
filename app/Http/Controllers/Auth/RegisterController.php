<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Self sign-up: a bakery registers, gets a 14-day trial and an owner account. */
class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bakery_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['bakery_name'],
                'slug' => $this->uniqueSlug($data['bakery_name']),
                'status' => 'trial',
                'plan_id' => Plan::where('is_active', true)->orderBy('monthly_price')->value('id'),
                'trial_ends_at' => now()->addDays(14),
                'phone' => $data['phone'],
                'whatsapp' => $data['phone'],
                'email' => $data['email'],
                'hero_title' => $data['bakery_name'],
                'tagline' => 'Fresh from our oven, every day',
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => 'owner',
                'password' => $data['password'],
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('settings.branding.edit')
            ->with('success', __('Welcome! Add your logo, colours and contact details.'));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'bakery';
        $slug = $base;
        $i = 2;
        while (Tenant::where('slug', $slug)->exists() || in_array($slug, ['admin', 'app', 'login', 'register', 'www'], true)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
