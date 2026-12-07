@extends('layouts.app')
@section('title', $user->exists ? __('Edit user') : __('Add user'))
@section('content')
<form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="card">
  @csrf @if($user->exists) @method('PUT') @endif
  <div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">{{ __('Name') }}</label><input class="form-control" name="name" value="{{ old('name', $user->name) }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('Email (used to log in)') }}</label><input class="form-control" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
    <div class="col-md-6"><label class="form-label">{{ __('Phone') }}</label><input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}"></div>
    <div class="col-md-6"><label class="form-label">{{ __('Role') }}</label>
      <select class="form-select" name="role">@foreach(\App\Models\User::TENANT_ROLES as $r)<option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ __(\App\Models\User::ROLES[$r]) }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">{{ $user->exists ? __('New password (leave empty to keep)') : __('Password') }}</label><input class="form-control" type="password" name="password" autocomplete="new-password" @required(! $user->exists)></div>
    <div class="col-md-6"><label class="form-label">{{ __('Confirm password') }}</label><input class="form-control" type="password" name="password_confirmation" autocomplete="new-password"></div>
    <div class="col-12">
      <label class="form-label">{{ __('Stations this user sells at') }}</label>
      <div class="d-flex flex-wrap gap-3">
        @forelse($stations as $s)
          <label class="form-check"><input class="form-check-input" type="checkbox" name="stations[]" value="{{ $s->id }}" @checked(in_array($s->id, old('stations', $user->exists ? $user->stations->pluck('id')->all() : [])))> {{ $s->name }}</label>
        @empty
          <span class="text-muted">{{ __('No stations yet.') }}</span>
        @endforelse
      </div>
      <small class="text-muted">{{ __('Owners, managers and accountants see all stations.') }}</small>
    </div>
    <div class="col-12"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->exists ? $user->is_active : true))> {{ __('Active (can log in)') }}</label></div>
  </div>
  <div class="card-footer text-end"><a class="btn btn-light" href="{{ route('users.index') }}">{{ __('Cancel') }}</a> <button class="btn btn-primary">{{ __('Save') }}</button></div>
</form>
@endsection
