@extends('layouts.auth')
@section('title', __('Log in'))

@section('pitch')
  @if($siteTenant)
    <span class="au-chip"><i class="fa fa-lock"></i> {{ __('Staff portal') }}</span>
    <h2>{!! __('Welcome to :name', ['name' => '<em>'.e($siteTenant->name).'</em>']) !!}</h2>
    <p>{{ __('Sales, production and stock for the whole team, in one place.') }}</p>
  @else
    <span class="au-chip"><i class="fa fa-cutlery"></i> {{ __('Bakeries & restaurants') }}</span>
    <h2>{!! __('From ingredients to cash, :em', ['em' => '<em>'.e(__('in one place.')).'</em>']) !!}</h2>
    <p>{{ __('Track production, stock and every sale, and see your profit each day.') }}</p>
  @endif
  <ul class="au-points">
    <li><i class="fa fa-shopping-basket"></i><span><b>{{ __('Fast point of sale') }}</b>{{ __('Cash, mobile money and credit customers.') }}</span></li>
    <li><i class="fa fa-cubes"></i><span><b>{{ __('Production & stock') }}</b>{{ __('Recipes, batches and ingredients that update themselves.') }}</span></li>
    <li><i class="fa fa-line-chart"></i><span><b>{{ __('Live dashboard') }}</b>{{ __('Revenue, profit and best sellers at a glance.') }}</span></li>
  </ul>
@endsection

@section('content')
<form class="au-card" method="post" action="{{ route('login') }}" data-busy novalidate>
  @csrf
  <h1>{{ __('Welcome back') }} 👋</h1>
  <p class="lead">{{ __('Log in to continue to your account.') }}</p>

  @if(session('error'))<div class="au-alert"><i class="fa fa-exclamation-circle mt-1"></i><span>{{ session('error') }}</span></div>@endif
  @error('email')<div class="au-alert"><i class="fa fa-exclamation-circle mt-1"></i><span>{{ $message }}</span></div>@enderror

  <div class="au-field">
    <label for="email">{{ __('Email') }}</label>
    <div class="au-input @error('email') bad @enderror">
      <i class="fa fa-envelope-o"></i>
      <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="you@bakery.co.tz">
    </div>
  </div>

  <div class="au-field">
    <label for="password">{{ __('Password') }}</label>
    <div class="au-input">
      <i class="fa fa-lock"></i>
      <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="{{ __('Your password') }}">
      <button class="au-eye" type="button" data-eye="password" aria-label="{{ __('Show password') }}"><i class="fa fa-eye"></i></button>
    </div>
  </div>

  <div class="au-row">
    <label class="au-check"><input type="checkbox" name="remember" @checked(old('remember'))> {{ __('Remember me') }}</label>
  </div>

  <button class="au-btn" type="submit"><span class="spin"></span><span class="go">{{ __('Log in') }} <i class="fa fa-arrow-right ms-1"></i></span></button>

  @unless($siteTenant)
    <div class="au-alt">{{ __('No account yet?') }}<a href="{{ route('register') }}">{{ __('Register your bakery') }}</a></div>
  @else
    <p class="au-terms">{{ __('Forgot your password? Ask the owner or manager to reset it.') }}</p>
  @endunless
</form>
@endsection
