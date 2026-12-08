@extends('layouts.auth')
@section('title', __('Register your bakery'))

@section('pitch')
  <span class="au-chip"><i class="fa fa-gift"></i> {{ __('14-day free trial') }}</span>
  <h2>{!! __('Set up your business :em', ['em' => '<em>'.e(__('in a few minutes.')).'</em>']) !!}</h2>
  <p>{{ __('For bakeries, restaurants, cafés and food kiosks.') }}</p>
  <ul class="au-points">
    <li><i class="fa fa-globe"></i><span><b>{{ __('Your own brand and website') }}</b>{{ __('Logo, colours, menu and WhatsApp ordering.') }}</span></li>
    <li><i class="fa fa-shopping-basket"></i><span><b>{{ __('POS, production and stock') }}</b>{{ __('Everything your team needs, by role.') }}</span></li>
    <li><i class="fa fa-language"></i><span><b>{{ __('English or Kiswahili') }}</b>{{ __('Each person picks their language.') }}</span></li>
  </ul>
@endsection

@section('content')
<form class="au-card wide" method="post" action="{{ route('register') }}" data-busy>
  @csrf
  <span class="au-trial"><i class="fa fa-check-circle"></i> {{ __('14 days free. No payment details needed.') }}</span>
  <h1>{{ __('Create your account') }}</h1>
  <p class="lead">{{ __('Tell us about your business and set up the owner login.') }}</p>

  @if($errors->any())
    <div class="au-alert"><i class="fa fa-exclamation-circle mt-1"></i><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <div class="au-sec"><span class="n">1</span>{{ __('Your business') }}</div>
  <div class="au-grid">
    <div class="au-field">
      <label for="bakery_name">{{ __('Business name') }}</label>
      <div class="au-input @error('bakery_name') bad @enderror"><i class="fa fa-building-o"></i>
        <input id="bakery_name" name="bakery_name" value="{{ old('bakery_name') }}" required maxlength="120" autofocus placeholder="Iris Bakery"></div>
    </div>
    <div class="au-field">
      <label for="phone">{{ __('Phone / WhatsApp') }}</label>
      <div class="au-input @error('phone') bad @enderror"><i class="fa fa-phone"></i>
        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" placeholder="07XX XXX XXX"></div>
    </div>
  </div>

  <div class="au-sec"><span class="n">2</span>{{ __('Owner login') }}</div>
  <div class="au-grid">
    <div class="au-field">
      <label for="name">{{ __('Your name') }}</label>
      <div class="au-input @error('name') bad @enderror"><i class="fa fa-user-o"></i>
        <input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="{{ __('Full name') }}"></div>
    </div>
    <div class="au-field">
      <label for="email">{{ __('Email') }}</label>
      <div class="au-input @error('email') bad @enderror"><i class="fa fa-envelope-o"></i>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" placeholder="you@bakery.co.tz"></div>
    </div>
    <div class="au-field">
      <label for="password">{{ __('Password') }}</label>
      <div class="au-input @error('password') bad @enderror"><i class="fa fa-lock"></i>
        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('At least 8 characters') }}">
        <button class="au-eye" type="button" data-eye="password" aria-label="{{ __('Show password') }}"><i class="fa fa-eye"></i></button></div>
      <div class="au-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
      <span class="au-hint" id="pw-hint"></span>
    </div>
    <div class="au-field">
      <label for="password_confirmation">{{ __('Confirm password') }}</label>
      <div class="au-input"><i class="fa fa-lock"></i>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="{{ __('Type it again') }}">
        <button class="au-eye" type="button" data-eye="password_confirmation" aria-label="{{ __('Show password') }}"><i class="fa fa-eye"></i></button></div>
      <span class="au-hint" id="pw-match"></span>
    </div>
  </div>

  <button class="au-btn mt-2" type="submit"><span class="spin"></span><span class="go">{{ __('Start my free trial') }} <i class="fa fa-arrow-right ms-1"></i></span></button>

  <div class="au-alt">{{ __('Already have an account?') }}<a href="{{ route('login') }}">{{ __('Log in') }}</a></div>
</form>
@endsection

@push('scripts')
<script>
  (function () {
    var pw = document.getElementById('password'), cf = document.getElementById('password_confirmation');
    var bars = document.querySelectorAll('.au-meter span'), hint = document.getElementById('pw-hint'), match = document.getElementById('pw-match');
    var labels = [@json(__('Too short')), @json(__('Weak')), @json(__('Fair')), @json(__('Good')), @json(__('Strong'))];
    var colors = ['#d9534f', '#d9534f', '#e0a030', '#7cb342', '#2e7d4f'];
    function score(v) {
      if (v.length < 8) return 0;
      var s = 1;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
      if (/\d/.test(v)) s++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
      return Math.min(s, 4);
    }
    function update() {
      var v = pw.value, s = score(v);
      bars.forEach(function (b, i) { b.style.background = v && i < Math.max(s, 1) ? colors[s] : ''; });
      hint.textContent = v ? labels[s] : '';
      hint.style.color = v ? colors[s] : '';
      if (cf.value) {
        var ok = cf.value === v;
        match.textContent = ok ? @json(__('Passwords match')) : @json(__('Passwords do not match'));
        match.className = 'au-hint ' + (ok ? 'ok' : 'no');
      } else { match.textContent = ''; }
    }
    pw.addEventListener('input', update); cf.addEventListener('input', update);
  })();
</script>
@endpush
