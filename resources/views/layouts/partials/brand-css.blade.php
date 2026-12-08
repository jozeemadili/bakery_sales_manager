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
    /* ---- Shared form look (step cards, row tables, summary) ---- */
    .fm-step { display: inline-grid; place-items: center; flex: 0 0 26px; width: 26px; height: 26px; border-radius: 50%; background: var(--brand); color: #fff; font-size: 13px; font-weight: 700; margin-right: 8px; }
    .fm-card .card-header { padding: 18px 24px; border-bottom: 1px solid #f0f2f3; }
    .fm-card .card-header h5 { margin: 0; display: flex; align-items: center; font-size: 16px; }
    .fm-card .card-header .sub { display: block; color: #6c757d; font-size: 13px; margin-top: 4px; }
    .fm-card .card-body { padding: 22px 24px; }
    .fm-hint { background: var(--brand-light); color: #5c4a3d; border-radius: 10px; padding: 12px 16px; font-size: 14px; }
    .fm-table { margin: 0; }
    .fm-table thead th, .page-body .table thead th { background: #f8f9fa; color: #6c757d; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; font-weight: 600; border-bottom: 0; padding: 10px 8px; white-space: nowrap; }
    .fm-table tbody td { padding: 10px 8px; border-color: #f0f2f3; }
    .fm-table .idx { width: 32px; color: #adb5bd; font-weight: 600; }
    .fm-table .col-main { min-width: 220px; }
    .fm-table .col-unit { min-width: 170px; }
    .fm-table .col-num { min-width: 110px; }
    .fm-table .muted-cell { color: #6c757d; font-size: 13px; }
    .fm-table .strong-cell { font-weight: 600; }
    .fm-remove { width: 32px; height: 32px; border-radius: 8px; border: 0; background: #fff0f0; color: #dc3545; font-size: 18px; line-height: 1; }
    .fm-remove:hover { background: #dc3545; color: #fff; }
    .fm-summary { position: sticky; top: 90px; }
    .fm-summary .total { font-size: 28px; font-weight: 700; color: var(--brand); font-variant-numeric: tabular-nums; }
    .fm-summary dl { display: grid; grid-template-columns: 1fr auto; gap: 6px 12px; margin: 0 0 18px; font-size: 14px; }
    .fm-summary dt { color: #6c757d; font-weight: 400; }
    .fm-summary dd { margin: 0; text-align: right; font-weight: 600; }
    .fm-empty { text-align: center; color: #adb5bd; padding: 18px 0 6px; font-size: 14px; }
    @media (max-width: 1199px) { .fm-summary { position: static; } }
    @media (max-width: 575px) { .fm-stat .card-body { padding: 12px !important; } .fm-stat .total { font-size: 15px; } .fm-stat .small { font-size: 11px; } }
    @media (max-width: 767px) {
        .fm-card .card-header, .fm-card .card-body { padding: 16px; }
        .fm-table thead { display: none; }
        .fm-table tbody tr { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 12px 0; border-bottom: 1px solid #f0f2f3; position: relative; }
        .fm-table tbody td { border: 0; padding: 0; text-align: left; }
        .fm-table tbody td.idx { display: none; }
        .fm-table tbody td.col-main { grid-column: 1 / -1; padding-right: 40px; }
        .fm-table tbody td[data-label]::before { content: attr(data-label); display: block; font-size: 11px; text-transform: uppercase; color: #adb5bd; margin-bottom: 2px; }
        .fm-table tbody td.act { position: absolute; top: 12px; right: 0; }
        .fm-table tfoot { display: none; }
    }
    @media (max-width: 575px) { .page-body .card .card-body { padding: 16px; } .page-header h3 { font-size: 20px; } }
    @media print { .page-main-header, .main-nav, .footer, .no-print, .page-header .text-sm-end { display: none !important; } .page-body { margin: 0 !important; } }
</style>
