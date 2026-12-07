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
    $products = $t->imagesFor('product');
    $gallery = $t->imagesFor('gallery');
    $heroTitle = $t->hero_title ?: $name;
    $tagline = $t->tagline;
@endphp
<!doctype html>
<html lang="sw">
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
    @media (max-width: 960px) { .products { grid-template-columns: repeat(2, 1fr); } .gallery { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 600px) { .products { grid-template-columns: repeat(2, 1fr); gap: 12px; } .product .body { padding: 12px; } .product h3 { font-size: 15px; } }
</style>
</head>
<body>

<div class="progress" aria-hidden="true"></div>
<header id="siteHeader">
    <div class="wrap">
        <a class="brand" href="#top"><img src="{{ $t->logoUrl() }}" alt="{{ $name }} logo"><span>{{ $name }}</span></a>
        <nav id="siteNav" class="glass">
            <a href="#about">Kuhusu sisi</a>
            @if($products->isNotEmpty())<a href="#products">Bidhaa</a>@endif
            @if($gallery->isNotEmpty())<a href="#gallery">Picha</a>@endif
            <a href="#findus">Tupate</a>
        </nav>
        <div class="head-right">
            <a class="btn btn-glass glass login-pill" href="{{ route('login') }}"><span>Staff<span class="label-long"> login</span></span><span class="arrow">&rarr;</span></a>
            <button type="button" class="menu-btn glass" aria-label="Fungua menu" aria-expanded="false" aria-controls="siteNav">&#9776;</button>
        </div>
    </div>
</header>

<div class="hero {{ $hero->isEmpty() ? 'no-photo' : '' }}" id="top">
    @if($hero->isNotEmpty())
        <div class="hero-slides" aria-hidden="true">
            @foreach($hero as $i => $img)
                <div class="{{ $i === 0 ? 'on' : '' }}" @if($i === 0) style="background-image:url('{{ $img->url() }}')" @else data-bg="{{ $img->url() }}" @endif></div>
            @endforeach
        </div>
    @endif
    <div class="wrap">
        <div class="hero-copy hero-brand">
            <img class="hero-logo" src="{{ $t->logoUrl() }}" alt="{{ $name }} logo">
            <h1><span class="name">{{ $heroTitle }}</span>@if($tagline)<span class="accent">{{ $tagline }}</span>@endif</h1>
            @if($t->hero_subtitle)<p class="slogan">{{ $t->hero_subtitle }}</p>@endif
            <div class="actions">
                @if($wa())<a class="btn btn-wa" href="{{ $wa('Habari '.$name.', ningependa kuagiza: ') }}" target="_blank" rel="noopener">Agiza kwa WhatsApp</a>@endif
                @if($products->isNotEmpty())<a class="btn btn-light" href="#products">Ona bidhaa zetu</a>@endif
            </div>
        </div>
    </div>
    @if($hero->count() > 1)
        <div class="hero-dots">
            @foreach($hero as $i => $img)
                <button type="button" class="{{ $i === 0 ? 'on' : '' }}" aria-label="Picha {{ $i + 1 }}"></button>
            @endforeach
        </div>
    @endif
</div>

<section id="about">
    <div class="wrap about {{ $aboutImg ? '' : 'no-photo' }}">
        <div>
            <div class="eyebrow">Kuhusu sisi</div>
            <h2>{{ $tagline ?: 'Imeokwa leo, kwa ajili yako' }}</h2>
            <p class="muted">{!! nl2br(e($t->about ?: $name.' huoka bidhaa safi kila siku: maandazi, kababu, kachori, mikate na zaidi. Agiza kwa simu au WhatsApp, au tutembelee.')) !!}</p>
            <ul class="points">
                <li><span class="tick">&check;</span><span><strong>Safi kila siku.</strong> Tunaoka kila asubuhi.</span></li>
                <li><span class="tick">&check;</span><span><strong>Oda kubwa na ndogo.</strong> Sherehe, ofisi, maduka na wateja binafsi.</span></li>
                @if($t->opening_hours)<li><span class="tick">&check;</span><span><strong>Saa za kazi.</strong> {{ $t->opening_hours }}</span></li>@endif
            </ul>
        </div>
        @if($aboutImg)
            <div class="about-photo">
                <img src="{{ $aboutImg->url() }}" alt="{{ $aboutImg->title ?: $name }}" loading="lazy">
                @if($aboutImg->title || $t->address)<div class="badge">{{ $aboutImg->title ?: $name }}@if($t->address)<small>{{ $t->address }}</small>@endif</div>@endif
            </div>
        @endif
    </div>
</section>

@if($products->isNotEmpty())
<section class="alt" id="products">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">Bidhaa zetu</div>
            <h2>Kutoka jikoni kwetu</h2>
            <p>Chagua unachopenda, tutumie ujumbe, tunakuandalia.</p>
        </div>
        <div class="products">
            @foreach($products as $p)
                <article class="product">
                    <div class="pic"><img src="{{ $p->url() }}" alt="{{ $p->title ?: $name }}" loading="lazy"></div>
                    <div class="body">
                        @if($p->title)<h3>{{ $p->title }}</h3>@endif
                        @if($p->caption)<p>{{ $p->caption }}</p>@endif
                        @if($p->price)<div class="price">{{ $p->price }}</div>@endif
                        @if($wa())<a class="order" href="{{ $wa('Habari '.$name.', naomba kuagiza '.($p->title ?: 'bidhaa').'. Idadi: ') }}" target="_blank" rel="noopener">Agiza &rarr;</a>@endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($gallery->isNotEmpty())
<section id="gallery">
    <div class="wrap">
        <div class="section-head center">
            <div class="eyebrow">Picha</div>
            <h2>Ndani ya {{ $name }}</h2>
        </div>
        <div class="gallery">
            @foreach($gallery as $g)
                <button type="button" data-full="{{ $g->url() }}" aria-label="Ona kubwa: {{ $g->title ?: $name }}">
                    <img src="{{ $g->url() }}" alt="{{ $g->title ?: $name }}" loading="lazy">
                </button>
            @endforeach
        </div>
    </div>
</section>
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Picha">
    <button type="button" class="close" aria-label="Funga">&times;</button>
    <img src="" alt="">
</div>
@endif

<section class="alt" id="findus">
    <div class="wrap">
        <div class="section-head">
            <div class="eyebrow">Tupate</div>
            <h2>Karibu {{ $name }}</h2>
            <p>Tupigie, tutumie WhatsApp au tutembelee.</p>
        </div>
        <div class="findus">
            <div class="info-wrap" @if($hero->isNotEmpty()) style="background-image:url('{{ $hero->last()->url() }}')" @endif>
                <div class="info-card glass glass-dark">
                    @if($t->address)<div class="row"><strong>Mahali</strong><span>{{ $t->address }}</span></div>@endif
                    @if($phoneShow)<div class="row"><strong>Simu</strong><a href="tel:+{{ $phoneDigits }}">{{ $phoneShow }}</a></div>@endif
                    @if($t->email)<div class="row"><strong>Email</strong><a href="mailto:{{ $t->email }}">{{ $t->email }}</a></div>@endif
                    @if($t->opening_hours)<div class="row"><strong>Saa za kazi</strong><span>{{ $t->opening_hours }}</span></div>@endif
                    <div class="actions" style="margin-top:auto">
                        @if($wa())<a class="btn btn-wa btn-sm" href="{{ $wa('Habari '.$name.', mko wapi?') }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                        <a class="btn btn-glass glass btn-sm" href="https://www.google.com/maps/search/?api=1&query={{ $mapQuery }}" target="_blank" rel="noopener">Fungua Google Maps</a>
                    </div>
                </div>
            </div>
            <div class="map">
                <iframe src="https://www.google.com/maps?q={{ $mapQuery }}&z=15&output=embed" title="Ramani: {{ $name }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </div>
</section>

<section id="contact">
    <div class="wrap">
        <div class="quote" @if($products->isNotEmpty()) style="background-image:url('{{ $products->first()->url() }}')" @elseif($hero->isNotEmpty()) style="background-image:url('{{ $hero->first()->url() }}')" @endif>
            <div class="glass">
                <h2>Una sherehe au oda kubwa?</h2>
                <p>Tuambie bidhaa, idadi na tarehe. Tunakujibu na bei na muda wa kuandaa.</p>
                <div class="actions" style="margin-top:22px">
                    @if($wa())<a class="btn btn-wa" href="{{ $wa('Habari '.$name.', naomba bei ya oda: ') }}" target="_blank" rel="noopener">Omba bei kwa WhatsApp</a>@endif
                    @if($phoneShow)<a class="btn btn-glass glass" href="tel:+{{ $phoneDigits }}">Piga {{ $phoneShow }}</a>@endif
                </div>
            </div>
        </div>
        <div class="staff">
            <div>
                <strong>Wafanyakazi wa {{ $name }}</strong>
                <p>Production, mauzo (POS), invoices na ripoti: ingia kwenye mfumo.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('login') }}">Staff login <span class="arrow">&rarr;</span></a>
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
                <h4>Viungo</h4>
                <ul>
                    <li><a href="#about">Kuhusu sisi</a></li>
                    @if($products->isNotEmpty())<li><a href="#products">Bidhaa</a></li>@endif
                    @if($gallery->isNotEmpty())<li><a href="#gallery">Picha</a></li>@endif
                    <li><a href="#findus">Tupate</a></li>
                </ul>
            </div>
            <div>
                <h4>Mawasiliano</h4>
                <ul>
                    @if($phoneShow)<li><a href="tel:+{{ $phoneDigits }}">{{ $phoneShow }}</a></li>@endif
                    @if($wa())<li><a href="{{ $wa('Habari '.$name) }}" target="_blank" rel="noopener">WhatsApp</a></li>@endif
                    @if($t->email)<li><a href="mailto:{{ $t->email }}">{{ $t->email }}</a></li>@endif
                    @if($t->address)<li>{{ $t->address }}</li>@endif
                </ul>
            </div>
            <div>
                <h4>Mitandao</h4>
                <ul>
                    @if($t->facebook)<li><a href="{{ $t->facebook }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                    @if($t->instagram)<li><a href="{{ $t->instagram }}" target="_blank" rel="noopener">Instagram</a></li>@endif
                    @if($t->tiktok)<li><a href="{{ $t->tiktok }}" target="_blank" rel="noopener">TikTok</a></li>@endif
                    <li><a href="{{ route('login') }}">Staff login</a></li>
                </ul>
            </div>
        </div>
        <div class="foot-bottom">
            <span>&copy; {{ date('Y') }} {{ $name }}. Haki zote zimehifadhiwa.</span>
            <span>Powered by {{ config('app.name') }}</span>
        </div>
    </div>
</footer>

@if($wa())
<a class="wa-float" href="{{ $wa('Habari '.$name) }}" target="_blank" rel="noopener" aria-label="Ongea nasi WhatsApp">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.5.7 4.8 2 6.8L3.2 29l6.8-2.1c1.9 1 4 1.6 6.1 1.6 7 0 12.7-5.7 12.7-12.7S23 3 16 3zm0 23.2c-2 0-3.9-.6-5.5-1.6l-.4-.2-4 1.2 1.3-3.9-.3-.4c-1.1-1.7-1.7-3.6-1.7-5.6C5.4 9.8 10.2 5.1 16 5.1s10.6 4.7 10.6 10.5S21.8 26.2 16 26.2zm5.8-7.9c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1-.3-.2-1.3-.5-2.5-1.6-.9-.8-1.6-1.8-1.7-2.1-.2-.3 0-.5.1-.7l.5-.6c.2-.2.2-.3.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.2-1.2 2.9s1.2 3.4 1.4 3.6c.2.2 2.4 3.7 5.8 5.2 2.9 1.1 3.4.9 4.1.8.6-.1 1.9-.8 2.2-1.6.3-.8.3-1.4.2-1.6-.1-.1-.3-.2-.7-.4z"/></svg>
</a>
@endif

@include('website._scripts')
</body>
</html>
