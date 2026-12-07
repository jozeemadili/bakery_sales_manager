@php
    use App\Models\Tenant;

    $t = $tenant;
    $name = $t->name;
    $primary = $t->primary_color ?: '#b5651d';
    $night = $t->secondary_color ?: '#3b2314';
    [$nr, $ng, $nb] = sscanf($night, '#%02x%02x%02x');

    $phoneDigits = $t->intlPhone($t->phone);
    $phoneShow = $phoneDigits ? '+255 '.implode(' ', str_split(substr($phoneDigits, 3), 3)) : null;
    $wa = fn (string $text = '') => $t->whatsappLink($text);
    $mapQuery = rawurlencode($t->map_query ?: $t->address ?: $name);

    $hero = $t->imagesFor('hero');
    $aboutImg = $t->imagesFor('about')->first();
    // Real products from the system first; uploaded "product" photos as a fallback.
    $items = $products->map(fn ($p) => [
        'name' => $p->name, 'text' => $p->description, 'img' => $p->imageUrl(),
        'price' => (float) $p->default_price > 0 ? $t->money($p->default_price) : null,
        'cat' => $p->category?->name,
    ]);
    if ($items->isEmpty()) {
        $items = $t->imagesFor('product')->map(fn ($i) => ['name' => $i->title, 'text' => $i->caption, 'img' => $i->url(), 'price' => $i->price, 'cat' => null]);
    }
    $cats = $items->pluck('cat')->filter()->unique()->values();
    $heroPhoto = $hero->first()?->url() ?? $items->firstWhere('img')['img'] ?? null;
    $gallery = $t->imagesFor('gallery');
    $heroTitle = $t->hero_title ?: $name;
    $tagline = $t->tagline;
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $name }}{{ $tagline ? ' | '.$tagline : '' }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($t->hero_subtitle ?: $t->about ?: $name, 155) }}">
<meta property="og:title" content="{{ $name }}">
<meta property="og:image" content="{{ $hero->first()?->url() ?? $t->logoUrl() }}">
<meta name="theme-color" content="{{ $primary }}">
<link rel="icon" href="{{ $t->logoUrl() }}">
<script>document.documentElement.classList.add('js');</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Oswald:wght@600;700&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --blue: {{ $primary }}; --blue-dark: {{ Tenant::shade($primary, -0.22) }}; --blue-soft: {{ Tenant::shade($primary, 0.88) }};
        --green: {{ $primary }}; --green-soft: {{ Tenant::shade($primary, 0.88) }}; --accent: {{ Tenant::shade($primary, 0.45) }};
        --ink: #2a1f1a; --muted: #6b5f57; --bg: #ffffff; --soft: {{ Tenant::shade($primary, 0.94) }}; --line: #ece4dd;
        --night: {{ $night }}; --night-rgb: {{ $nr }},{{ $ng }},{{ $nb }}; --wa: #25d366; --head: 72px;
    }
@include('website._style')
    /* Bakery additions */
    .hero.no-photo { background: linear-gradient(135deg, var(--night) 0%, {{ Tenant::shade($night, 0.15) }} 55%, var(--blue-dark) 100%); }
    .hero-brand h1 .name { color: #fff; }
    .products { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
    .product { background: #fff; border: 1px solid var(--line); border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; }
    .product .pic { aspect-ratio: 1 / 1; overflow: hidden; background: var(--soft); }
    .product .pic img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s; }
    .product:hover .pic img { transform: scale(1.05); }
    .product .body { padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
    .product h3 { margin: 0; font-size: 18px; }
    .product p { margin: 0; color: var(--muted); font-size: 14px; }
    .product .price { font-weight: 800; color: var(--blue); font-size: 17px; }
    .product .order { margin-top: auto; padding-top: 8px; font-weight: 600; font-size: 14px; }
    .gallery { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .gallery button { padding: 0; border: 0; background: none; cursor: zoom-in; border-radius: 14px; overflow: hidden; aspect-ratio: 1 / 1; display: block; }
    .gallery button:first-child { grid-column: span 2; grid-row: span 2; aspect-ratio: auto; }
    .gallery img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s; }
    .gallery button:hover img { transform: scale(1.04); }
    .social { display: flex; gap: 10px; flex-wrap: wrap; }
    .about.no-photo { grid-template-columns: 1fr; max-width: 760px; }
    .brand img { object-fit: contain; }
    .product .pic.empty { display: grid; place-items: center; font-family: Oswald, sans-serif; font-size: 44px; color: var(--blue); }
    .product .tag { font-size: 12px; font-weight: 700; color: var(--green); text-transform: uppercase; letter-spacing: .06em; }
    .product[hidden] { display: none; }
    .chips { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin: -8px 0 26px; }
    .chips button { border: 1.5px solid var(--line); background: #fff; color: var(--ink); border-radius: 999px; padding: 8px 16px; font: inherit; font-weight: 600; font-size: 14px; cursor: pointer; }
    .chips button.on { background: var(--blue); border-color: var(--blue); color: #fff; }
    .lang { display: inline-flex; border-radius: 999px; padding: 4px; gap: 2px; }
    .lang a { color: #fff; font-weight: 700; font-size: 13px; padding: 8px 10px; border-radius: 999px; }
    .lang a.on { background: rgba(255,255,255,.25); }
    header.solid .lang { background: rgba(var(--night-rgb),.62); }
    .promise { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 34px; }
    .promise div { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 22px; }
    .promise b { display: block; font-size: 17px; margin-bottom: 4px; }
    .promise span { color: var(--muted); font-size: 14px; }
    .foot-staff { color: rgba(255,255,255,.55); font-size: 13px; }
    @media (max-width: 760px) { .promise { grid-template-columns: 1fr; } }
    @media (max-width: 960px) { .products { grid-template-columns: repeat(2, 1fr); } .gallery { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .products { grid-template-columns: repeat(2, 1fr); gap: 12px; } .product .body { padding: 12px; } .product h3 { font-size: 15px; } }
</style>
</head>
<body>
@php
    $hi = __('Hello :name', ['name' => $name]);
@endphp
<div class="progress" aria-hidden="true"></div>
<header id="siteHeader">
    <div class="wrap">
        <a class="brand" href="#top"><img src="{{ $t->logoUrl() }}" alt="{{ $name }} logo"><span>{{ $name }}</span></a>
        <nav id="siteNav" class="glass">
            @if($items->isNotEmpty())<a href="#products">{{ __('Our products') }}</a>@endif
            <a href="#about">{{ __('About us') }}</a>
            @if($gallery->isNotEmpty())<a href="#gallery">{{ __('Gallery') }}</a>@endif
            <a href="#findus">{{ __('Visit us') }}</a>
        </nav>
        <div class="head-right">
            <span class="lang glass">
                @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                    <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'on' : '' }}" hreflang="{{ $code }}" title="{{ $label }}">{{ strtoupper($code) }}</a>
                @endforeach
            </span>
            @if($wa())<a class="btn btn-glass glass login-pill" href="{{ $wa($hi.', '.__('I would like to order: ')) }}" target="_blank" rel="noopener"><span>{{ __('Order') }}</span><span class="arrow">&rarr;</span></a>@endif
            <button type="button" class="menu-btn glass" aria-label="{{ __('Open menu') }}" aria-expanded="false" aria-controls="siteNav">&#9776;</button>
        </div>
    </div>
</header>

<div class="hero {{ $hero->isEmpty() && ! $heroPhoto ? 'no-photo' : '' }}" id="top">
    @if($hero->isNotEmpty())
        <div class="hero-slides" aria-hidden="true">
            @foreach($hero as $i => $img)
                <div class="{{ $i === 0 ? 'on' : '' }}" @if($i === 0) style="background-image:url('{{ $img->url() }}')" @else data-bg="{{ $img->url() }}" @endif></div>
            @endforeach
        </div>
    @elseif($heroPhoto)
        <div class="hero-slides" aria-hidden="true"><div class="on" style="background-image:url('{{ $heroPhoto }}')"></div></div>
    @endif
    <div class="wrap">
        <div class="hero-copy hero-brand">
            <img class="hero-logo" src="{{ $t->logoUrl() }}" alt="{{ $name }} logo">
            <h1><span class="name">{{ $heroTitle }}</span>@if($tagline)<span class="accent">{{ $tagline }}</span>@endif</h1>
            <p class="slogan">{{ $t->hero_subtitle ?: __('Freshly baked every morning. Order by phone or WhatsApp, or visit us.') }}</p>
            <div class="actions">
                @if($items->isNotEmpty())<a class="btn btn-light" href="#products">{{ __('See our products') }}</a>@endif
                @if($wa())<a class="btn btn-wa" href="{{ $wa($hi.', '.__('I would like to order: ')) }}" target="_blank" rel="noopener">{{ __('Order on WhatsApp') }}</a>
                @elseif($phoneShow)<a class="btn btn-wa" href="tel:+{{ $phoneDigits }}">{{ __('Call :phone', ['phone' => $phoneShow]) }}</a>@endif
            </div>
        </div>
    </div>
    @if($hero->count() > 1)
        <div class="hero-dots">
            @foreach($hero as $i => $img)
                <button type="button" class="{{ $i === 0 ? 'on' : '' }}" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}"></button>
            @endforeach
        </div>
    @endif
</div>

@if($items->isNotEmpty())
<section id="products">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">{{ __('Our products') }}</div>
            <h2>{{ __('Fresh from our kitchen') }}</h2>
            <p>{{ __('Pick what you love, send us a message and we will have it ready.') }}</p>
        </div>
        @if($cats->count() > 1)
            <div class="chips" id="chips">
                <button type="button" class="on" data-cat="">{{ __('All') }}</button>
                @foreach($cats as $c)<button type="button" data-cat="{{ $c }}">{{ $c }}</button>@endforeach
            </div>
        @endif
        <div class="products">
            @foreach($items as $p)
                <article class="product" data-cat="{{ $p['cat'] }}">
                    @if($p['img'])<div class="pic"><img src="{{ $p['img'] }}" alt="{{ $p['name'] ?: $name }}" loading="lazy"></div>
                    @else<div class="pic empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($p['name'] ?? $name, 0, 1)) }}</div>@endif
                    <div class="body">
                        @if($p['cat'])<div class="tag">{{ $p['cat'] }}</div>@endif
                        @if($p['name'])<h3>{{ $p['name'] }}</h3>@endif
                        @if($p['text'])<p>{{ $p['text'] }}</p>@endif
                        @if($p['price'])<div class="price">{{ $p['price'] }}</div>@endif
                        @if($wa())<a class="order" href="{{ $wa($hi.', '.__('I would like to order :item. Quantity: ', ['item' => $p['name'] ?: __('this product')])) }}" target="_blank" rel="noopener">{{ __('Order') }} &rarr;</a>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="alt" id="about">
    <div class="wrap about {{ $aboutImg ? '' : 'no-photo' }}">
        <div>
            <div class="eyebrow">{{ __('About us') }}</div>
            <h2>{{ $tagline ?: __('Baked today, for you') }}</h2>
            <p class="muted">{!! nl2br(e($t->about ?: __(':name bakes fresh every day: maandazi, kababu, kachori, bread, cakes and more. Order by phone or WhatsApp, or visit us.', ['name' => $name]))) !!}</p>
            <ul class="points">
                <li><span class="tick">&check;</span><span><strong>{{ __('Fresh every day.') }}</strong> {{ __('We bake every morning.') }}</span></li>
                <li><span class="tick">&check;</span><span><strong>{{ __('Big and small orders.') }}</strong> {{ __('Parties, offices, shops and families.') }}</span></li>
                @if($t->opening_hours)<li><span class="tick">&check;</span><span><strong>{{ __('Opening hours.') }}</strong> {{ $t->opening_hours }}</span></li>@endif
            </ul>
        </div>
        @if($aboutImg)
            <div class="about-photo">
                <img src="{{ $aboutImg->url() }}" alt="{{ $aboutImg->title ?: $name }}" loading="lazy">
                @if($aboutImg->title || $t->address)<div class="badge">{{ $aboutImg->title ?: $name }}@if($t->address)<small>{{ $t->address }}</small>@endif</div>@endif
            </div>
        @endif
    </div>
    <div class="wrap">
        <div class="promise">
            <div><b>{{ __('Quality ingredients') }}</b><span>{{ __('Good flour, clean oil and honest recipes.') }}</span></div>
            <div><b>{{ __('Made to order') }}</b><span>{{ __('Tell us the quantity and date, we prepare it fresh.') }}</span></div>
            <div><b>{{ __('Fair prices') }}</b><span>{{ __('Great taste at a price for every day.') }}</span></div>
        </div>
    </div>
</section>

@if($gallery->isNotEmpty())
<section id="gallery">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">{{ __('Gallery') }}</div>
            <h2>{{ __('Inside :name', ['name' => $name]) }}</h2>
        </div>
        <div class="gallery">
            @foreach($gallery as $g)
                <button type="button" data-full="{{ $g->url() }}" aria-label="{{ __('View larger') }}: {{ $g->title ?: $name }}">
                    <img src="{{ $g->url() }}" alt="{{ $g->title ?: $name }}" loading="lazy">
                </button>
            @endforeach
        </div>
    </div>
</section>
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="{{ __('Photo') }}">
    <button type="button" class="close" aria-label="{{ __('Close') }}">&times;</button>
    <img src="" alt="">
</div>
@endif

<section class="alt" id="findus">
    <div class="wrap">
        <div class="section-head">
            <div class="eyebrow">{{ __('Visit us') }}</div>
            <h2>{{ __('Welcome to :name', ['name' => $name]) }}</h2>
            <p>{{ __('Call us, message us on WhatsApp or come by.') }}</p>
        </div>
        <div class="findus">
            <div class="info-wrap" @if($heroPhoto) style="background-image:url('{{ $hero->last()?->url() ?? $heroPhoto }}')" @endif>
                <div class="info-card glass glass-dark">
                    @if($t->address)<div class="row"><strong>{{ __('Address') }}</strong><span>{{ $t->address }}</span></div>@endif
                    @if($phoneShow)<div class="row"><strong>{{ __('Phone') }}</strong><a href="tel:+{{ $phoneDigits }}">{{ $phoneShow }}</a></div>@endif
                    @if($t->email)<div class="row"><strong>{{ __('Email') }}</strong><a href="mailto:{{ $t->email }}">{{ $t->email }}</a></div>@endif
                    @if($t->opening_hours)<div class="row"><strong>{{ __('Opening hours') }}</strong><span>{{ $t->opening_hours }}</span></div>@endif
                    <div class="actions" style="margin-top:auto">
                        @if($wa())<a class="btn btn-wa btn-sm" href="{{ $wa($hi.', '.__('where are you located?')) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                        <a class="btn btn-glass glass btn-sm" href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener">{{ __('Open in Google Maps') }}</a>
                    </div>
                </div>
            </div>
            <div class="map">
                <iframe src="https://www.google.com/maps?q={{ $mapQuery }}&z=15&output=embed" title="{{ __('Map') }}: {{ $name }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

<section id="contact">
    <div class="wrap">
        <div class="quote" @if($heroPhoto) style="background-image:url('{{ $items->firstWhere('img')['img'] ?? $heroPhoto }}')" @endif>
            <div class="glass">
                <h2>{{ __('Planning a party or a big order?') }}</h2>
                <p>{{ __('Tell us the products, quantity and date. We reply with the price and when it will be ready.') }}</p>
                <div class="actions" style="margin-top:22px">
                    @if($wa())<a class="btn btn-wa" href="{{ $wa($hi.', '.__('please quote me for an order: ')) }}" target="_blank" rel="noopener">{{ __('Ask for a quote on WhatsApp') }}</a>@endif
                    @if($phoneShow)<a class="btn btn-glass glass" href="tel:+{{ $phoneDigits }}">{{ __('Call :phone', ['phone' => $phoneShow]) }}</a>@endif
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <a class="brand" href="#top"><img src="{{ $t->logoUrl() }}" alt="{{ $name }} logo"></a>
                <p style="margin:14px 0 0">{{ $tagline ?: $name }}</p>
            </div>
            <div>
                <h4>{{ __('Links') }}</h4>
                <ul>
                    @if($items->isNotEmpty())<li><a href="#products">{{ __('Our products') }}</a></li>@endif
                    <li><a href="#about">{{ __('About us') }}</a></li>
                    @if($gallery->isNotEmpty())<li><a href="#gallery">{{ __('Gallery') }}</a></li>@endif
                    <li><a href="#findus">{{ __('Visit us') }}</a></li>
                </ul>
            </div>
            <div>
                <h4>{{ __('Contact') }}</h4>
                <ul>
                    @if($phoneShow)<li><a href="tel:+{{ $phoneDigits }}">{{ $phoneShow }}</a></li>@endif
                    @if($wa())<li><a href="{{ $wa($hi) }}" target="_blank" rel="noopener">WhatsApp</a></li>@endif
                    @if($t->email)<li><a href="mailto:{{ $t->email }}">{{ $t->email }}</a></li>@endif
                    @if($t->address)<li>{{ $t->address }}</li>@endif
                </ul>
            </div>
            @if($t->facebook || $t->instagram || $t->tiktok)
            <div>
                <h4>{{ __('Follow us') }}</h4>
                <ul>
                    @if($t->facebook)<li><a href="{{ $t->facebook }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                    @if($t->instagram)<li><a href="{{ $t->instagram }}" target="_blank" rel="noopener">Instagram</a></li>@endif
                    @if($t->tiktok)<li><a href="{{ $t->tiktok }}" target="_blank" rel="noopener">TikTok</a></li>@endif
                </ul>
            </div>
            @endif
        </div>
        <div class="foot-bottom">
            <span>&copy; {{ date('Y') }} {{ $name }}. {{ __('All rights reserved.') }}</span>
            <a class="foot-staff" href="{{ route('login') }}">{{ __('Staff') }}</a>
        </div>
    </div>
</footer>

@if($wa())
<a class="wa-float" href="{{ $wa($hi) }}" target="_blank" rel="noopener" aria-label="{{ __('Chat with us on WhatsApp') }}">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.5.7 4.8 2 6.8L3.2 29l6.8-2.1c1.9 1 4 1.6 6.1 1.6 7 0 12.7-5.7 12.7-12.7S23 3 16 3zm0 23.2c-2 0-3.9-.6-5.5-1.6l-.4-.2-4 1.2 1.3-3.9-.3-.4c-1.1-1.7-1.7-3.6-1.7-5.6C5.4 9.8 10.2 5.1 16 5.1s10.6 4.7 10.6 10.5S21.8 26.2 16 26.2zm5.8-7.9c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.3-.5-2.5-1.6-.9-.8-1.6-1.8-1.7-2.1-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.3.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.2-1.2 2.9s1.2 3.4 1.4 3.6c.2.2 2.4 3.7 5.8 5.2 2.9 1.1 3.4.9 4.1.8.6-.1 1.9-.8 2.2-1.6.3-.8.3-1.4.2-1.6-.1-.1-.3-.2-.7-.4z"/></svg>
</a>
@endif

<script>
    // Product category filter.
    (function () {
        var chips = document.getElementById('chips');
        if (!chips) { return; }
        chips.addEventListener('click', function (e) {
            var b = e.target.closest('button'); if (!b) { return; }
            chips.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
            var c = b.getAttribute('data-cat');
            document.querySelectorAll('.product').forEach(function (p) { p.hidden = c !== '' && p.getAttribute('data-cat') !== c; });
        });
    })();
</script>
@include('website._scripts')
</body>
</html>
