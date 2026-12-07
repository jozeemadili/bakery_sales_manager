@php
    use App\Models\Tenant;
    $primary = '#b5651d'; $night = '#3b2314';
@endphp
<!doctype html>
<html lang="sw">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ config('app.name') }} | Mfumo wa Production na Mauzo kwa Bakery</title>
<meta name="description" content="Mfumo wa bakery: production jikoni, kukabidhi bidhaa kwa vituo vya mauzo, POS ya simu na invoices. Kila bakery na branding yake.">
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
    @media (max-width: 960px) { .bakeries { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="progress" aria-hidden="true"></div>
<header id="siteHeader">
    <div class="wrap">
        <a class="brand" href="#top"><span>{{ config('app.name') }}</span></a>
        <nav id="siteNav" class="glass">
            <a href="#system">Mfumo</a>
            <a href="#pricing">Bei</a>
            @if($bakeries->isNotEmpty())<a href="#bakeries">Bakeries</a>@endif
        </nav>
        <div class="head-right">
            <a class="btn btn-glass glass login-pill" href="{{ route('login') }}"><span>Ingia</span><span class="arrow">&rarr;</span></a>
            <button type="button" class="menu-btn glass" aria-label="Fungua menu" aria-expanded="false" aria-controls="siteNav">&#9776;</button>
        </div>
    </div>
</header>

<div class="hero" id="top">
    <div class="wrap">
        <div class="hero-copy">
            <div class="eyebrow">Kwa bakery za Tanzania</div>
            <h1>Jikoni hadi kaunta, <span>kila kipande kinahesabika</span></h1>
            <p class="lead">Pokea malighafi, rekodi uzalishaji, kabidhi bidhaa kwa vituo vya mauzo, uza kwa POS ya simu na tengeneza invoices. Kila bakery na logo, rangi na website yake.</p>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('register') }}">Anza bure siku 14 <span class="arrow">&rarr;</span></a>
                <a class="btn btn-light" href="{{ route('login') }}">Ingia</a>
            </div>
        </div>
    </div>
</div>

<section id="system">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">Mfumo</div>
            <h2>Module mbili, mtiririko mmoja</h2>
            <p>Production upande wa jikoni, Sales upande wa vituo vya mauzo.</p>
        </div>
        <div class="grid3">
            <div class="feature"><span class="tag t">Production</span><h4>Kupokea malighafi</h4><p>Unga kwa bag, mafuta kwa dumu, sukari kwa kilo, na bei kwa kila unit.</p></div>
            <div class="feature"><span class="tag t">Production</span><h4>Batch za kila siku</h4><p>Malighafi zilizotumika na maandazi, kababu au kachori zilizotoka, pamoja na gharama kwa kipande.</p></div>
            <div class="feature"><span class="tag t">Production</span><h4>Kukabidhi bidhaa</h4><p>Toa bidhaa jikoni kwenda kituo cha mauzo. Muuzaji anathibitisha alichopokea.</p></div>
            <div class="feature"><span class="tag l">Sales</span><h4>POS ya simu</h4><p>Picha za bidhaa, discount kwa item au kwa jumla, cash na mobile money.</p></div>
            <div class="feature"><span class="tag l">Sales</span><h4>Invoices</h4><p>Wateja wa mkopo: invoice, malipo ya sehemu na deni linalodaiwa.</p></div>
            <div class="feature"><span class="tag l">Sales</span><h4>Vituo vingi</h4><p>Kila kituo na muuzaji wake, bei yake na hesabu ya kufunga siku.</p></div>
        </div>
    </div>
</section>

<section class="alt" id="pricing">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">Bei</div>
            <h2>Chagua plan inayokufaa</h2>
            <p>Anza na trial ya siku 14. Bei za plans zitatangazwa.</p>
        </div>
        <div class="grid3">
            <div class="feature"><h4>Starter</h4><p>Kituo 1 cha mauzo, watumiaji 3.</p></div>
            <div class="feature"><h4>Business</h4><p>Vituo 5, watumiaji 15, recipes na ripoti kamili.</p></div>
            <div class="feature"><h4>Enterprise</h4><p>Vituo na watumiaji bila kikomo, API na domain yako.</p></div>
        </div>
    </div>
</section>

@if($bakeries->isNotEmpty())
<section id="bakeries">
    <div class="wrap">
        <div class="section-head center"><div class="eyebrow">Wanaotumia</div><h2>Bakeries kwenye mfumo</h2></div>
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
            <span><a href="{{ route('register') }}">Sajili bakery</a> &middot; <a href="{{ route('login') }}">Ingia</a></span>
        </div>
    </div>
</footer>
@include('website._scripts')
</body>
</html>
