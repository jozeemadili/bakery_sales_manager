<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ asset('assets/images/logo/bakery-default.svg') }}">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @include('layouts.partials.css', ['brandTenant' => null])
  </head>
  <body>
    <div class="loader-wrapper"><div class="theme-loader"><div class="loader-p"></div></div></div>
    <section>
      <div class="container-fluid">
        <div class="row">
          <div class="col-xl-5 d-none d-xl-block p-0"><img class="bg-img-cover bg-center" src="{{ asset('assets/images/login/lbg.png') }}" alt=""></div>
          <div class="col-xl-7 p-0">
            <div class="login-card" style="position:relative">
              <div class="position-absolute" style="top:16px;right:16px">@include('layouts.partials.lang-switch')</div>
              @yield('content')
            </div>
          </div>
        </div>
      </div>
    </section>
    <script src="{{ asset('assets/js/jquery-3.5.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather.min.js') }}"></script>
    <script src="{{ asset('assets/js/icons/feather-icon/feather-icon.js') }}"></script>
    <script src="{{ asset('assets/js/config.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/script.js') }}"></script>
  </body>
</html>
