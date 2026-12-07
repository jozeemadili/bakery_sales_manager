<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Staff of the signed-in user's bakery. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        return view('users.index', [
            'users' => User::where('tenant_id', $request->user()->tenant_id)->with('stations')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        if (! $request->user()->tenant->withinLimit('users')) {
            return redirect()->route('users.index')->with('error', __('Your plan does not allow more users. Please upgrade.'));
        }

        return view('users.form', ['user' => new User(['role' => 'attendant']), 'stations' => Station::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->tenant->withinLimit('users'), 403, __('Your plan does not allow more users. Please upgrade.'));

        $data = $this->validated($request);
        $user = User::create($data + ['tenant_id' => $request->user()->tenant_id]);
        $user->stations()->sync($this->stationIds($request));

        return redirect()->route('users.index')->with('success', __('User created.'));
    }

    public function edit(Request $request, User $user)
    {
        $this->mine($request, $user);

        return view('users.form', ['user' => $user, 'stations' => Station::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $this->mine($request, $user);

        $data = $this->validated($request, $user);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($user->id === $request->user()->id) {
            unset($data['role'], $data['is_active']); // cannot demote or lock yourself out
        }
        $user->update($data);
        $user->stations()->sync($this->stationIds($request));

        return redirect()->route('users.index')->with('success', __('User updated.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(User::TENANT_ROLES)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
            'stations' => ['array'],
            'stations.*' => ['integer'],
        ]);
        $data['is_active'] = $request->boolean('is_active', ! $user);
        unset($data['stations']);

        return $data;
    }

    private function stationIds(Request $request): array
    {
        return Station::whereIn('id', (array) $request->input('stations', []))->pluck('id')->all();
    }

    private function mine(Request $request, User $user): void
    {
        abort_unless($user->tenant_id === $request->user()->tenant_id, 404);
    }
}
