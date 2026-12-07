<!DOCTYPE html>
<html lang="sw">
  <head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ auth()->user()->tenant?->logoUrl() ?? asset('assets/images/logo/bakery-default.svg') }}">
    <title>@yield('title') | {{ auth()->user()->tenant->name ?? config('app.name') }}</title>
    @include('layouts.partials.css')
  </head>
  <body>
    <div class="loader-wrapper"><div class="theme-loader"></div></div>
    <div class="page-wrapper compact-sidebar" id="pageWrapper">
      @include('layouts.partials.header')
      <div class="page-body-wrapper sidebar-icon">
        @include('layouts.partials.sidebar')
        <div class="page-body">
          <div class="container-fluid">
            <div class="page-header">
              <div class="row">
                <div class="col-sm-6"><h3>@yield('title')</h3></div>
                <div class="col-sm-6 text-sm-end">@yield('actions')</div>
              </div>
            </div>
          </div>
          <div class="container-fluid">
            @include('layouts.partials.alerts')
            @yield('content')
          </div>
        </div>
        <footer class="footer">
          <div class="container-fluid">
            <div class="row"><div class="col-md-12 footer-copyright text-center"><p class="mb-0">&copy; {{ date('Y') }} {{ config('app.name') }}</p></div></div>
          </div>
        </footer>
      </div>
    </div>
    @include('layouts.partials.js')
  </body>
</html>
