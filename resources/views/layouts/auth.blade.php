@php
    $siteTenant = $siteTenant ?? null;
    $brandName = $siteTenant?->name ?? config('app.name');
    $brandLogo = $siteTenant?->logoUrl() ?? asset('assets/images/logo/bakery-default.svg');
    $brand = $siteTenant->primary_color ?? '#b5651d';
    $night = \App\Models\Tenant::shade($brand, -0.72);
    $deep = \App\Models\Tenant::shade($brand, -0.45);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="{{ $brandLogo }}">
    <title>@yield('title') | {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('layouts.partials.css', ['brandTenant' => $siteTenant])
    <style>
      :root { --au-night: {{ $night }}; --au-deep: {{ $deep }}; }
      html, body { height: 100%; }
      body.au { margin: 0; font-family: Inter, system-ui, -apple-system, sans-serif; background: #f7f4f0; color: #2a211b; }
      .au-shell { display: grid; grid-template-columns: minmax(0, 46fr) minmax(0, 54fr); min-height: 100vh; }

      /* ---- Brand panel ---- */
      .au-side { position: relative; overflow: hidden; display: flex; flex-direction: column; padding: 40px 48px 0; color: #fff;
        background: radial-gradient(120% 80% at 100% 0%, color-mix(in srgb, var(--brand) 55%, transparent) 0%, transparent 55%),
                    radial-gradient(90% 70% at 0% 100%, color-mix(in srgb, var(--brand) 35%, transparent) 0%, transparent 60%),
                    linear-gradient(160deg, var(--au-deep) 0%, var(--au-night) 70%); }
      .au-side::before { content: ""; position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,.07) 1px, transparent 1px); background-size: 22px 22px; mask-image: linear-gradient(180deg, #000 0%, transparent 75%); pointer-events: none; }
      .au-side > * { position: relative; }
      .au-brand { display: flex; align-items: center; gap: 12px; color: #fff; font-weight: 700; font-size: 18px; text-decoration: none; }
      .au-brand:hover { color: #fff; }
      .au-brand .logo { width: 46px; height: 46px; border-radius: 12px; background: #fff; display: grid; place-items: center; padding: 5px; box-shadow: 0 6px 18px rgba(0,0,0,.25); }
      .au-brand .logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
      .au-pitch { margin-top: clamp(32px, 7vh, 72px); max-width: 480px; }
      .au-chip { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.16); font-size: 12px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: rgba(255,255,255,.9); }
      .au-chip i { color: color-mix(in srgb, var(--brand) 60%, #fff); }
      .au-pitch h2 { margin: 18px 0 14px; font-size: clamp(28px, 2.6vw, 38px); line-height: 1.15; font-weight: 800; letter-spacing: -.02em; color: #fff; }
      .au-pitch h2 em { font-style: normal; background: linear-gradient(90deg, color-mix(in srgb, var(--brand) 55%, #fff), #fff); -webkit-background-clip: text; background-clip: text; color: transparent; }
      .au-pitch p { margin: 0; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,.75); }
      .au-points { list-style: none; padding: 0; margin: 26px 0 0; display: grid; gap: 14px; }
      .au-points li { display: flex; gap: 12px; align-items: flex-start; font-size: 14px; color: rgba(255,255,255,.85); line-height: 1.45; }
      .au-points li i { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: rgba(255,255,255,.1); color: #fff; font-size: 15px; }
      .au-points b { display: block; color: #fff; font-weight: 600; }
      .au-shot { margin-top: auto; padding-top: 36px; }
      .au-frame { border-radius: 14px 14px 0 0; overflow: hidden; background: #fff; box-shadow: 0 -10px 60px rgba(0,0,0,.35); transform: perspective(1400px) rotateX(6deg); transform-origin: bottom center; max-height: 260px; }
      .au-frame .bar { display: flex; gap: 6px; padding: 9px 12px; background: #efe9e3; }
      .au-frame .bar span { width: 9px; height: 9px; border-radius: 50%; background: #d4c8bd; }
      .au-frame img { display: block; width: 100%; }
      .au-pay { position: absolute; right: 28px; bottom: 210px; display: flex; gap: 6px; flex-wrap: wrap; background: #fff; color: #2a211b; border-radius: 12px; padding: 10px 12px; box-shadow: 0 14px 30px rgba(0,0,0,.3); font-size: 12px; font-weight: 600; z-index: 2; }
      .au-pay i { color: var(--brand); margin-right: 4px; }

      /* ---- Form side ---- */
      .au-main { display: flex; flex-direction: column; padding: 24px clamp(20px, 5vw, 64px); }
      .au-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
      .au-back { color: #6f6259; font-size: 14px; font-weight: 500; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
      .au-back:hover { color: var(--brand); }
      .au-mbrand { display: none; }
      .au-body { flex: 1; display: flex; align-items: center; justify-content: center; padding: 32px 0; }
      .au-card { width: 100%; max-width: 420px; }
      .au-card.wide { max-width: 560px; }
      .au-card h1 { margin: 0 0 8px; font-size: 30px; font-weight: 800; letter-spacing: -.02em; color: #221a14; }
      .au-card .lead { margin: 0 0 28px; font-size: 15px; color: #7a6d63; }
      .au-trial { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 16px; padding: 6px 12px; border-radius: 999px; background: var(--brand-light); color: var(--brand-dark); font-size: 13px; font-weight: 600; }
      .au-alert { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; border-radius: 12px; background: #fdecea; color: #a12a1f; font-size: 14px; margin-bottom: 20px; border: 1px solid #f7cfca; }
      .au-alert ul { margin: 0; padding-left: 16px; }
      .au-field { margin-bottom: 18px; }
      .au-field label { display: block; margin-bottom: 7px; font-size: 13px; font-weight: 600; color: #3d322a; }
      .au-input { position: relative; }
      .au-input > i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #a3958a; font-size: 15px; pointer-events: none; transition: color .15s; }
      .au-input input { width: 100%; height: 50px; padding: 0 46px 0 44px; border: 1.5px solid #e6ddd5; border-radius: 12px; background: #fff; font: inherit; font-size: 15px; color: #221a14; outline: none; transition: border-color .15s, box-shadow .15s; }
      .au-input input::placeholder { color: #b9ada3; }
      .au-input input:focus { border-color: var(--brand); box-shadow: 0 0 0 4px color-mix(in srgb, var(--brand) 15%, transparent); }
      .au-input:focus-within > i { color: var(--brand); }
      .au-input.bad input { border-color: #d9534f; }
      .au-eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 38px; height: 38px; border: 0; background: none; border-radius: 9px; color: #9a8c81; cursor: pointer; }
      .au-eye:hover { background: #f4eee8; color: var(--brand); }
      .au-err { display: block; margin-top: 6px; font-size: 13px; color: #c0392b; }
      .au-row { display: flex; align-items: center; justify-content: space-between; margin: 4px 0 22px; font-size: 14px; }
      .au-check { display: inline-flex; align-items: center; gap: 9px; cursor: pointer; color: #5c5048; user-select: none; }
      .au-check input { width: 18px; height: 18px; accent-color: var(--brand); cursor: pointer; }
      .au-btn { position: relative; width: 100%; height: 52px; border: 0; border-radius: 12px; font: inherit; font-size: 16px; font-weight: 700; color: #fff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 10px;
        background: linear-gradient(135deg, var(--brand) 0%, var(--brand-dark) 100%); box-shadow: 0 10px 24px color-mix(in srgb, var(--brand) 35%, transparent); transition: transform .15s, box-shadow .15s, filter .15s; }
      .au-btn:hover { transform: translateY(-1px); filter: brightness(1.05); box-shadow: 0 14px 30px color-mix(in srgb, var(--brand) 40%, transparent); }
      .au-btn:disabled { opacity: .8; cursor: wait; transform: none; }
      .au-btn .spin { display: none; width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: au-spin .7s linear infinite; }
      .au-btn.busy .spin { display: inline-block; }
      .au-btn.busy .go { display: none; }
      @keyframes au-spin { to { transform: rotate(360deg); } }
      .au-alt { margin-top: 26px; padding-top: 22px; border-top: 1px solid #ece4dc; text-align: center; font-size: 14px; color: #7a6d63; }
      .au-alt a { font-weight: 700; color: var(--brand); text-decoration: none; margin-left: 4px; }
      .au-alt a:hover { text-decoration: underline; }
      .au-foot { text-align: center; font-size: 12px; color: #a3958a; }
      .au-sec { display: flex; align-items: center; gap: 10px; margin: 6px 0 14px; font-size: 13px; font-weight: 700; color: #3d322a; text-transform: uppercase; letter-spacing: .05em; }
      .au-sec .n { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; background: var(--brand); color: #fff; font-size: 12px; }
      .au-sec::after { content: ""; flex: 1; height: 1px; background: #ece4dc; }
      .au-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
      .au-meter { display: flex; gap: 5px; margin-top: 8px; }
      .au-meter span { flex: 1; height: 4px; border-radius: 4px; background: #ece4dc; transition: background .2s; }
      .au-hint { display: block; margin-top: 6px; font-size: 12px; color: #9a8c81; min-height: 16px; }
      .au-hint.ok { color: #2e7d4f; }
      .au-hint.no { color: #c0392b; }
      .au-terms { font-size: 12.5px; color: #9a8c81; text-align: center; margin: 14px 0 0; }
      .lang-switch { background: #fff; }

      @media (max-width: 991px) {
        .au-shell { grid-template-columns: 1fr; }
        .au-side { display: none; }
        .au-mbrand { display: flex; align-items: center; gap: 10px; font-weight: 700; color: #221a14; text-decoration: none; }
        .au-mbrand img { width: 38px; height: 38px; object-fit: contain; border-radius: 10px; background: #fff; padding: 3px; box-shadow: 0 2px 8px rgba(0,0,0,.08); }
        .au-back { display: none; }
        .au-body { align-items: flex-start; padding-top: 28px; }
      }
      @media (max-width: 560px) {
        .au-grid { grid-template-columns: 1fr; }
        .au-card h1 { font-size: 26px; }
      }
    </style>
  </head>
  <body class="au">
    <div class="au-shell">
      <aside class="au-side">
        <a class="au-brand" href="{{ route('home') }}">
          <span class="logo"><img src="{{ $brandLogo }}" alt=""></span>
          <span>{{ $brandName }}</span>
        </a>
        <div class="au-pitch">
          @yield('pitch')
        </div>
        <div class="au-shot">
          <div class="au-pay"><span><i class="fa fa-money"></i>{{ __('Cash') }}</span><span>· M-Pesa</span><span>· Mixx</span><span>· Airtel Money</span></div>
          <div class="au-frame"><div class="bar"><span></span><span></span><span></span></div><img src="{{ asset('images/auth-dashboard.jpg') }}" alt="{{ __('Dashboard preview') }}"></div>
        </div>
      </aside>

      <main class="au-main">
        <div class="au-top">
          <a class="au-mbrand" href="{{ route('home') }}"><img src="{{ $brandLogo }}" alt=""><span>{{ $brandName }}</span></a>
          <a class="au-back" href="{{ route('home') }}"><i class="fa fa-arrow-left"></i> {{ __('Back to website') }}</a>
          @include('layouts.partials.lang-switch')
        </div>
        <div class="au-body">
          @yield('content')
        </div>
        <div class="au-foot">&copy; {{ date('Y') }} {{ $brandName }}</div>
      </main>
    </div>
    <script>
      // Show / hide password
      document.querySelectorAll('[data-eye]').forEach(function (b) {
        b.addEventListener('click', function () {
          var i = document.getElementById(b.dataset.eye), show = i.type === 'password';
          i.type = show ? 'text' : 'password';
          b.querySelector('i').className = show ? 'fa fa-eye-slash' : 'fa fa-eye';
          b.setAttribute('aria-label', show ? @json(__('Hide password')) : @json(__('Show password')));
        });
      });
      // Spinner + no double submit
      document.querySelectorAll('form[data-busy]').forEach(function (f) {
        f.addEventListener('submit', function () {
          var b = f.querySelector('.au-btn'); b.classList.add('busy'); b.disabled = true;
        });
      });
    </script>
    @stack('scripts')
  </body>
</html>
