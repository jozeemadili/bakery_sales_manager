@extends('layouts.auth')
@section('title', __('Register your bakery'))
@section('content')
<form class="theme-form login-form" method="post" action="{{ route('register') }}">
  @csrf
  <h4>{{ __('Register your bakery') }}</h4>
  <h6>{{ __('14-day free trial') }}</h6>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <div class="form-group"><label>{{ __('Bakery name') }}</label><input class="form-control" name="bakery_name" value="{{ old('bakery_name') }}" required placeholder="Iris Bakery"></div>
  <div class="form-group"><label>{{ __('Your name') }}</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
  <div class="form-group"><label>{{ __('Phone') }}</label><input class="form-control" name="phone" value="{{ old('phone') }}" required placeholder="07XXXXXXXX"></div>
  <div class="form-group"><label>{{ __('Email') }}</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required></div>
  <div class="form-group"><label>{{ __('Password') }}</label><input class="form-control" type="password" name="password" required minlength="8"></div>
  <div class="form-group"><label>{{ __('Confirm password') }}</label><input class="form-control" type="password" name="password_confirmation" required></div>
  <div class="form-group"><button class="btn btn-primary w-100" type="submit">{{ __('Register') }}</button></div>
  <p class="mb-0">{{ __('Already have an account?') }} <a class="ms-2" href="{{ route('login') }}">{{ __('Log in') }}</a></p>
</form>
@endsection
