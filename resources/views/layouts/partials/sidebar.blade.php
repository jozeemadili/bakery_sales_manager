@php($u = auth()->user())
<header class="main-nav">
  <div class="sidebar-user text-center">
    <img class="img-50 rounded-circle" src="{{ $u->tenant ? $u->tenant->logoUrl() : asset('assets/images/dashboard/1.png') }}" alt="" style="object-fit:contain;background:#fff">
    <h6 class="mt-3 f-14 f-w-600">{{ $u->name }}</h6>
    <p class="mb-0 font-roboto"><small>{{ $u->roleLabel() }}</small></p>
  </div>
  <nav>
    <div class="main-navbar">
      <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>
      <div id="mainnav">
        <ul class="nav-menu custom-scrollbar">
          <li class="back-btn"><div class="mobile-back text-end"><span>Back</span><i class="fa fa-angle-right ps-2" aria-hidden="true"></i></div></li>

          @if($u->isSuperAdmin())
            <li class="sidebar-main-title"><div><h6>Platform</h6></div></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav {{ request()->routeIs('admin.tenants.*') ? 'active' : '' }}" href="{{ route('admin.tenants.index') }}"><i data-feather="briefcase"></i><span>Bakeries (Tenants)</span></a></li>
          @else
            <li class="dropdown"><a class="nav-link menu-title link-nav {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i data-feather="home"></i><span>Dashboard</span></a></li>

            <li class="sidebar-main-title"><div><h6>Production</h6></div></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav" href="javascript:void(0)" title="Inakuja: Awamu 3"><i data-feather="package"></i><span>Materials <span class="badge badge-light-secondary">soon</span></span></a></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav" href="javascript:void(0)" title="Inakuja: Awamu 3"><i data-feather="layers"></i><span>Production Batches <span class="badge badge-light-secondary">soon</span></span></a></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav" href="javascript:void(0)" title="Inakuja: Awamu 4"><i data-feather="truck"></i><span>Dispatch <span class="badge badge-light-secondary">soon</span></span></a></li>

            <li class="sidebar-main-title"><div><h6>Sales</h6></div></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav" href="javascript:void(0)" title="Inakuja: Awamu 5"><i data-feather="shopping-cart"></i><span>POS <span class="badge badge-light-secondary">soon</span></span></a></li>
            <li class="dropdown"><a class="nav-link menu-title link-nav" href="javascript:void(0)" title="Inakuja: Awamu 6"><i data-feather="file-text"></i><span>Invoices <span class="badge badge-light-secondary">soon</span></span></a></li>

            @if($u->canManageSettings())
              <li class="sidebar-main-title"><div><h6>Settings</h6></div></li>
              <li class="dropdown"><a class="nav-link menu-title link-nav {{ request()->routeIs('settings.branding.*') ? 'active' : '' }}" href="{{ route('settings.branding.edit') }}"><i data-feather="droplet"></i><span>Branding &amp; Contacts</span></a></li>
              <li class="dropdown"><a class="nav-link menu-title link-nav {{ request()->routeIs('settings.website.*') ? 'active' : '' }}" href="{{ route('settings.website.index') }}"><i data-feather="image"></i><span>Website Images</span></a></li>
            @endif
          @endif
        </ul>
      </div>
      <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
    </div>
  </nav>
</header>
