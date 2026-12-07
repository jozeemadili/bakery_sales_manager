@extends('layouts.auth')
@section('title', 'Login')
@section('content')
<form class="theme-form login-form" method="post" action="{{ route('login') }}">
  @csrf
  <h4>Ingia kwenye akaunti</h4>
  <h6>Karibu {{ config('app.name') }}</h6>
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
  <div class="form-group">
    <label>Email</label>
    <div class="input-group"><span class="input-group-text"><i class="icon-email"></i></span>
      <input class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="email@bakery.co.tz"></div>
    @error('email')<span class="text-danger small">{{ $message }}</span>@enderror
  </div>
  <div class="form-group">
    <label>Password</label>
    <div class="input-group"><span class="input-group-text"><i class="icon-lock"></i></span>
      <input class="form-control" type="password" name="password" required placeholder="*********"></div>
  </div>
  <div class="form-group">
    <div class="checkbox"><input id="remember" type="checkbox" name="remember"><label class="text-muted" for="remember">Nikumbuke</label></div>
  </div>
  <div class="form-group"><button class="btn btn-primary w-100" type="submit">Ingia</button></div>
  <p>Huna akaunti? <a class="ms-2" href="{{ route('register') }}">Sajili bakery yako</a></p>
  <p class="mb-0"><a href="{{ route('home') }}">&larr; Rudi mwanzo</a></p>
</form>
@endsection
