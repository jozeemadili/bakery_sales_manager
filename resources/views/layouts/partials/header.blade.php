@php($t = auth()->user()->tenant)
<div class="page-main-header">
  <div class="main-header-right row m-0">
    <div class="main-header-left">
      <div class="logo-wrapper"><a href="{{ auth()->user()->isSuperAdmin() ? route('admin.tenants.index') : route('dashboard') }}"><img class="img-fluid" src="{{ $t ? $t->logoUrl() : asset('assets/images/logo/bakery-default.svg') }}" alt="logo"></a></div>
      <div class="dark-logo-wrapper"><a href="{{ route('dashboard') }}"><img class="img-fluid" src="{{ $t ? $t->logoUrl() : asset('assets/images/logo/bakery-default.svg') }}" alt="logo"></a></div>
      <div class="toggle-sidebar"><i class="status_toggle middle" data-feather="align-center" id="sidebar-toggle"></i></div>
    </div>
    <div class="left-menu-header col">
      <ul><li><span class="brand-name">{{ $t->name ?? config('app.name') }}</span></li></ul>
    </div>
    <div class="nav-right col pull-right right-menu p-0">
      <ul class="nav-menus">
        <li>@include('layouts.partials.lang-switch')</li>
        @if($t)
          <li><a class="text-dark" href="{{ route('website.show', $t) }}" target="_blank" title="{{ __('View website') }}"><i data-feather="globe"></i></a></li>
        @endif
        <li><a class="text-dark" href="#!" onclick="javascript:toggleFullScreen()"><i data-feather="maximize"></i></a></li>
        <li class="p-0">
          <form method="post" action="{{ route('logout') }}" class="mb-0">@csrf
            <button class="btn btn-primary-light" type="submit"><i data-feather="log-out"></i> {{ __('Log out') }}</button>
          </form>
        </li>
      </ul>
    </div>
    <div class="d-lg-none mobile-toggle pull-right w-auto"><i data-feather="more-horizontal"></i></div>
  </div>
</div>
