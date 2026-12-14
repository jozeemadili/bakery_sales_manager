@php
  $u = auth()->user();
  $item = fn ($route, $icon, $label, $active = null) => ['route' => $route, 'icon' => $icon, 'label' => $label, 'active' => $active ?? $route];
  $groups = $u->isSuperAdmin() ? [
      __('Platform') => [$item('admin.tenants.index', 'briefcase', __('Bakeries'), 'admin.tenants.*'), $item('admin.plans.index', 'layers', __('Plans'), 'admin.plans.*')],
  ] : array_filter([
      '' => [$item('dashboard', 'home', __('Dashboard'))],
      __('Production') => array_values(array_filter([
          $u->can('materials') ? $item('receipts.index', 'download', __('Receive materials'), 'receipts.*') : null,
          $u->can('materials') ? $item('materials.index', 'package', __('Materials'), 'materials.*') : null,
          $u->can('materials') ? $item('suppliers.index', 'truck', __('Suppliers'), 'suppliers.*') : null,
          $u->can('products') ? $item('products.index', 'shopping-bag', __('Products & recipes'), ['products.*', 'recipes.*']) : null,
          $u->can('production') ? $item('batches.index', 'layers', __('Production batches'), 'batches.*') : null,
          $u->can('production') ? $item('kitchen.index', 'archive', __('Kitchen store'), 'kitchen.*') : null,
          ($u->can('dispatch') || $u->can('receive_dispatch')) ? $item('dispatches.index', 'send', __('Dispatch to stations'), 'dispatches.*') : null,
      ])),
      __('Sales') => array_values(array_filter([
          $u->can('pos') ? $item('pos.index', 'shopping-cart', __('POS'), 'pos.*') : null,
          $item('sales.index', 'list', __('Sales history'), 'sales.*'),
          $u->can('invoices') ? $item('invoices.index', 'file-text', __('Invoices'), 'invoices.*') : null,
          $u->can('customers') ? $item('customers.index', 'users', __('Customers'), 'customers.*') : null,
          $u->can('day_closing') ? $item('closings.index', 'check-square', __('Close the day'), 'closings.*') : null,
      ])),
      __('Money') => array_values(array_filter([
          $u->can('expenses') ? $item('expenses.index', 'credit-card', __('Expenses'), 'expenses.*') : null,
          $u->can('reports') ? $item('reports.index', 'bar-chart-2', __('Reports'), 'reports.*') : null,
      ])),
      __('Settings') => array_values(array_filter([
          $u->can('stations') ? $item('stations.index', 'map-pin', __('Sales stations'), 'stations.*') : null,
          $u->can('users') ? $item('users.index', 'user-check', __('Users'), 'users.*') : null,
          $u->can('settings') ? $item('settings.branding.edit', 'droplet', __('Branding & contacts'), 'settings.branding.*') : null,
          $u->can('settings') ? $item('settings.website.index', 'image', __('Website images'), 'settings.website.*') : null,
      ])),
  ]);
@endphp
<header class="main-nav">
  <div class="sidebar-user text-center">
    <img class="img-50 rounded-circle" src="{{ $u->tenant ? $u->tenant->logoUrl() : asset('assets/images/logo/bakery-default.svg') }}" alt="" style="object-fit:contain;background:#fff">
    <h6 class="mt-3 f-14 f-w-600">{{ $u->name }}</h6>
    <p class="mb-0 font-roboto"><small>{{ $u->roleLabel() }}</small></p>
  </div>
  <nav>
    <div class="main-navbar">
      <div class="left-arrow" id="left-arrow"><i data-feather="arrow-left"></i></div>
      <div id="mainnav">
        <ul class="nav-menu custom-scrollbar">
          <li class="back-btn"><div class="mobile-back text-end"><span>{{ __('Back') }}</span><i class="fa fa-angle-right ps-2" aria-hidden="true"></i></div></li>
          @foreach($groups as $title => $links)
            @continue(empty($links))
            @if($title !== '')<li class="sidebar-main-title"><div><h6>{{ $title }}</h6></div></li>@endif
            @foreach($links as $l)
              <li class="dropdown"><a class="nav-link menu-title link-nav {{ request()->routeIs(...(array) $l['active']) ? 'active' : '' }}" href="{{ route($l['route']) }}"><i data-feather="{{ $l['icon'] }}"></i><span>{{ $l['label'] }}</span></a></li>
            @endforeach
          @endforeach
        </ul>
      </div>
      <div class="right-arrow" id="right-arrow"><i data-feather="arrow-right"></i></div>
    </div>
  </nav>
</header>
