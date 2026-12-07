{{-- Re-colours the Viho template with the bakery's own brand colour. --}}
@php
    $brandTenant = $brandTenant ?? auth()->user()?->tenant;
    $brand = $brandTenant->primary_color ?? '#b5651d';
    $brandDark = \App\Models\Tenant::shade($brand, -0.18);
    $brandLight = \App\Models\Tenant::shade($brand, 0.88);
@endphp
<style>
    :root { --theme-deafult: {{ $brand }}; --brand: {{ $brand }}; --brand-dark: {{ $brandDark }}; --brand-light: {{ $brandLight }}; }
    .btn-primary, .btn-primary:disabled, .bg-primary, .badge-primary, .badge.bg-primary { background-color: var(--brand) !important; border-color: var(--brand) !important; color: #fff !important; }
    .btn-primary:hover, .btn-primary:focus, .btn-primary:active { background-color: var(--brand-dark) !important; border-color: var(--brand-dark) !important; }
    .btn-outline-primary { color: var(--brand) !important; border-color: var(--brand) !important; }
    .btn-outline-primary:hover { background-color: var(--brand) !important; color: #fff !important; }
    .btn-primary-light { background-color: var(--brand-light) !important; color: var(--brand) !important; }
    .text-primary, a.txt-primary, .font-primary { color: var(--brand) !important; }
    a { color: var(--brand); }
    .form-control:focus, .form-select:focus { border-color: var(--brand); box-shadow: 0 0 0 .2rem {{ $brand }}33; }
    .main-nav .nav-menu > li .nav-link.active, .main-nav .nav-menu > li .nav-link:hover { background-color: var(--brand-light) !important; color: var(--brand) !important; }
    .main-nav .nav-menu > li .nav-link.active svg, .main-nav .nav-menu > li .nav-link:hover svg { stroke: var(--brand) !important; }
    .main-nav .nav-menu > li .nav-submenu li a.active, .main-nav .nav-menu > li .nav-submenu li a:hover { color: var(--brand) !important; }
    .page-main-header .main-header-right .left-menu-header .brand-name { font-weight: 700; color: var(--brand); font-size: 18px; }
    .card .card-header h5 { color: #2b2b2b; }
    .loader-wrapper .theme-loader { border-color: var(--brand); }
    .login-card .login-form h4, .login-card .login-form .link { color: var(--brand); }
    .logo-wrapper img, .dark-logo-wrapper img { max-height: 42px; width: auto; }
    .lang-switch { display: inline-flex; border: 1px solid #e6e6e6; border-radius: 20px; overflow: hidden; }
    .lang-switch a { padding: 4px 10px; font-size: 12px; font-weight: 600; color: #777; }
    .lang-switch a.active { background: var(--brand); color: #fff; }
    .table td, .table th { vertical-align: middle; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .stat-card h4 { font-weight: 700; }
    .rows-table input, .rows-table select { min-width: 90px; }
    @media (max-width: 575px) { .page-body .card .card-body { padding: 16px; } .page-header h3 { font-size: 20px; } }
    @media print { .page-main-header, .main-nav, .footer, .no-print, .page-header .text-sm-end { display: none !important; } .page-body { margin: 0 !important; } }
</style>
