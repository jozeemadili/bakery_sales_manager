@extends('layouts.auth')
@section('title', __('Log in'))
@section('content')
<form class="theme-form login-form" method="post" action="{{ route('login') }}">
  @csrf
  <h4>{{ __('Log in to your account') }}</h4>
  <h6>{{ __('Welcome to :name', ['name' => config('app.name')]) }}</h6>
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  <div class="form-group">
    <label>{{ __('Email') }}</label>
    <div class="input-group"><span class="input-group-text"><i class="icon-email"></i></span>
      <input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@bakery.co.tz"></div>
    @error('email')<span class="text-danger small">{{ $message }}</span>@enderror
  </div>
  <div class="form-group">
    <label>{{ __('Password') }}</label>
    <div class="input-group"><span class="input-group-text"><i class="icon-lock"></i></span>
      <input class="form-control" type="password" name="password" required placeholder="*********"></div>
  </div>
  <div class="form-group">
    <div class="checkbox"><input id="remember" type="checkbox" name="remember"><label class="text-muted" for="remember">{{ __('Remember me') }}</label></div>
  </div>
  <div class="form-group"><button class="btn btn-primary w-100" type="submit">{{ __('Log in') }}</button></div>
  <p>{{ __('No account yet?') }} <a class="ms-2" href="{{ route('register') }}">{{ __('Register your bakery') }}</a></p>
  <p class="mb-0"><a href="{{ route('home') }}">&larr; {{ __('Back to website') }}</a></p>
</form>
@endsection
