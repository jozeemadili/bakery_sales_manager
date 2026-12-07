@php
    use App\Models\Tenant;
    $primary = '#b5651d'; $night = '#3b2314';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} | {{ __('Production and sales system for bakeries') }}</title>
<meta name="description" content="{{ __('Kitchen production, hand-over to sales points, mobile POS and invoices. Every bakery with its own brand and website.') }}">
<link rel="icon" href="{{ asset('assets/images/logo/bakery-default.svg') }}">
<script>document.documentElement.classList.add('js');</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Oswald:wght@600;700&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --blue: {{ $primary }}; --blue-dark: {{ Tenant::shade($primary, -0.22) }}; --blue-soft: {{ Tenant::shade($primary, 0.88) }};
        --green: {{ $primary }}; --green-soft: {{ Tenant::shade($primary, 0.88) }}; --accent: {{ Tenant::shade($primary, 0.45) }};
        --ink: #2a1f1a; --muted: #6b5f57; --bg: #fff; --soft: {{ Tenant::shade($primary, 0.94) }}; --line: #ece4dd;
        --night: {{ $night }}; --night-rgb: 59,35,20; --wa: #25d366; --head: 72px;
    }
@include('website._style')
    .hero { background: linear-gradient(135deg, var(--night), var(--blue-dark)); }
    .bakeries { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .bakeries a { display: flex; align-items: center; gap: 12px; background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 14px; color: var(--ink); font-weight: 600; }
    .bakeries img { width: 48px; height: 48px; object-fit: contain; border-radius: 10px; background: var(--soft); }
    .lang { display: inline-flex; border-radius: 999px; padding: 4px; gap: 2px; }
    .lang a { color: #fff; font-weight: 700; font-size: 13px; padding: 8px 10px; border-radius: 999px; }
    .lang a.on { background: rgba(255,255,255,.25); }
    .feature .price { font-size: 22px; font-weight: 800; color: var(--blue); margin: 4px 0 8px; }
    @media (max-width: 960px) { .bakeries { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="progress" aria-hidden="true"></div>
<header id="siteHeader">
    <div class="wrap">
        <a class="brand" href="#top"><span>{{ config('app.name') }}</span></a>
        <nav id="siteNav" class="glass">
            <a href="#system">{{ __('Features') }}</a>
            <a href="#pricing">{{ __('Pricing') }}</a>
            @if($bakeries->isNotEmpty())<a href="#bakeries">{{ __('Bakeries') }}</a>@endif
        </nav>
        <div class="head-right">
            <span class="lang glass">
                @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}" title="{{ $label }}">{{ strtoupper($code) }}</a>
                @endforeach
            </span>
            <a class="btn btn-glass glass login-pill" href="{{ route('login') }}"><span>{{ __('Sign in') }}</span><span class="arrow">&rarr;</span></a>
            <button type="button" class="menu-btn glass" aria-label="{{ __('Open menu') }}" aria-expanded="false" aria-controls="siteNav">&#9776;</button>
        </div>
    </div>
</header>

<div class="hero" id="top">
    <div class="wrap">
        <div class="hero-copy">
            <div class="eyebrow">{{ __('For bakeries in Tanzania') }}</div>
            <h1>{{ __('From kitchen to counter,') }} <span>{{ __('every piece counted') }}</span></h1>
            <p class="lead">{{ __('Receive materials, record production, hand products to your sales points, sell with a mobile POS and issue invoices. Every bakery gets its own logo, colours and website.') }}</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('register') }}">{{ __('Start a free 14-day trial') }} <span class="arrow">&rarr;</span></a>
                <a class="btn btn-light" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            </div>
        </div>
    </div>
</div>

<section id="system">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">{{ __('Features') }}</div>
            <h2>{{ __('Two modules, one flow') }}</h2>
            <p>{{ __('Production in the kitchen, Sales at your sales points.') }}</p>
        </div>
        <div class="grid3">
            <div class="feature"><span class="tag t">{{ __('Production') }}</span><h4>{{ __('Receive materials') }}</h4><p>{{ __('Flour by the bag, oil by the jerrycan, sugar by the kilo, with a price for every unit.') }}</p></div>
            <div class="feature"><span class="tag t">{{ __('Production') }}</span><h4>{{ __('Daily batches') }}</h4><p>{{ __('Materials used and the maandazi, kababu or kachori produced, with the cost per piece.') }}</p></div>
            <div class="feature"><span class="tag t">{{ __('Production') }}</span><h4>{{ __('Hand over products') }}</h4><p>{{ __('Send products from the kitchen to a sales point. The seller confirms what arrived.') }}</p></div>
            <div class="feature"><span class="tag l">{{ __('Sales') }}</span><h4>{{ __('Mobile POS') }}</h4><p>{{ __('Product photos, item or order discounts, cash and mobile money.') }}</p></div>
            <div class="feature"><span class="tag l">{{ __('Sales') }}</span><h4>{{ __('Invoices') }}</h4><p>{{ __('Credit customers: invoices, part payments and what is owed.') }}</p></div>
            <div class="feature"><span class="tag l">{{ __('Sales') }}</span><h4>{{ __('Many sales points') }}</h4><p>{{ __('Each sales point with its own sellers, prices and end-of-day count.') }}</p></div>
        </div>
    </div>
</section>

<section class="alt" id="pricing">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">{{ __('Pricing') }}</div>
            <h2>{{ __('Choose the plan that fits you') }}</h2>
            <p>{{ __('Start with a 14-day free trial.') }}</p>
        </div>
        <div class="grid3">
            @foreach($plans as $plan)
                <div class="feature">
                    <h4>{{ $plan->name }}</h4>
                    @if($plan->monthly_price > 0)<div class="price">TSh {{ number_format($plan->monthly_price) }} <small class="muted" style="font-size:14px">/ {{ __('month') }}</small></div>@endif
                    <p>{{ $plan->max_stations ? trans_choice(':count sales point|:count sales points', $plan->max_stations) : __('Unlimited sales points') }},
                       {{ $plan->max_users ? trans_choice(':count user|:count users', $plan->max_users) : __('unlimited users') }}.</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@if($bakeries->isNotEmpty())
<section id="bakeries">
    <div class="wrap">
        <div class="section-head center"><div class="eyebrow">{{ __('Bakeries') }}</div><h2>{{ __('Bakeries using the system') }}</h2></div>
        <div class="bakeries">
            @foreach($bakeries as $b)
                <a href="{{ route('website.show', $b) }}"><img src="{{ $b->logoUrl() }}" alt="">{{ $b->name }}</a>
            @endforeach
        </div>
    </div>
</section>
@endif

<footer>
    <div class="wrap">
        <div class="foot-bottom" style="margin-top:0;border-top:0">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
            <span><a href="{{ route('register') }}">{{ __('Register your bakery') }}</a> &middot; <a href="{{ route('login') }}">{{ __('Sign in') }}</a></span>
        </div>
    </div>
</footer>
@include('website._scripts')
</body>
</html>
