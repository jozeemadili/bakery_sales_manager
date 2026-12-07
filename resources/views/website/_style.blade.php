    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; font-family: Inter, system-ui, sans-serif; color: var(--ink); background: var(--bg); line-height: 1.6; overflow-x: clip; }
    a { color: var(--blue); text-decoration: none; }
    img { max-width: 100%; }
    .wrap { max-width: 1160px; margin: 0 auto; padding: 0 16px; }
    .eyebrow { color: var(--green); font-weight: 700; letter-spacing: .08em; text-transform: uppercase; font-size: 13px; }
    h1 { font-size: 54px; line-height: 1.08; margin: 12px 0 18px; letter-spacing: -.02em; }
    h2 { font-size: 34px; line-height: 1.2; margin: 6px 0 12px; letter-spacing: -.01em; }
    h3 { font-size: 20px; margin: 0 0 8px; }
    .muted { color: var(--muted); }

    /* Buttons */
    .btn { display: inline-flex; align-items: center; gap: 10px; padding: 12px 22px; border-radius: 999px; font-weight: 600; font-size: 15px; border: 1.5px solid transparent; cursor: pointer; transition: background .2s, color .2s; }
    .btn-primary { background: var(--blue); color: #fff; }
    .btn-primary:hover { background: var(--blue-dark); }
    .btn-wa { background: var(--wa); color: #0b3d1f; }
    .btn-wa:hover { background: #1fb457; }
    .btn-light { border-color: #fff; color: #fff; }
    .btn-light:hover { background: rgba(255,255,255,.14); }
    .btn .arrow { display: grid; place-items: center; width: 28px; height: 28px; margin-right: -12px; border-radius: 50%; background: #fff; color: var(--blue); font-size: 15px; }
    .btn-sm { padding: 8px 16px; font-size: 14px; }

    /* Glass: see-through panel, strong blur, thin bright gradient edge */
    .glass { position: relative; background: rgba(255,255,255,.12); -webkit-backdrop-filter: blur(20px) saturate(150%); backdrop-filter: blur(20px) saturate(150%); box-shadow: 0 10px 30px rgba(0,0,0,.18); }
    .glass::before { content: ""; position: absolute; inset: 0; border-radius: inherit; padding: 1px; pointer-events: none;
        background: linear-gradient(135deg, rgba(255,255,255,.65), rgba(255,255,255,.08) 40%, rgba(255,255,255,.08) 60%, rgba(255,255,255,.45));
        -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor; mask-composite: exclude; }
    .glass-dark { background: rgba(var(--night-rgb),.45); }
    @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
        .glass { background: rgba(var(--night-rgb),.82); }
    }
    .btn-glass { color: #fff; border-radius: 999px; }
    .btn-glass:hover { background: rgba(255,255,255,.22); }

    /* Header: logo + floating glass menu bar + glass login, over every section */
    header { position: fixed; top: 0; left: 0; right: 0; z-index: 20; padding-top: 14px; pointer-events: none; }
    header .wrap { display: flex; align-items: center; justify-content: space-between; height: 58px; gap: 12px; }
    header .wrap > * { pointer-events: auto; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 18px; color: #fff; }
    .brand img { height: 48px; background: #fff; border-radius: 14px; padding: 4px 8px; box-shadow: 0 6px 18px rgba(0,0,0,.18); }
    .brand span { text-shadow: 0 1px 8px rgba(0,0,0,.4); }
    nav { display: flex; align-items: center; gap: 4px; padding: 6px; border-radius: 999px; transition: background .25s; }
    nav a { color: #fff; font-weight: 500; font-size: 15px; padding: 9px 16px; border-radius: 999px; transition: background .2s; }
    nav a:hover, nav a.active { background: rgba(0,0,0,.35); color: #fff; }
    header.solid nav, header.solid .login-pill, header.solid .menu-btn { background: rgba(var(--night-rgb),.62); }
    header.solid .brand span { color: var(--ink); text-shadow: none; }
    .login-pill { padding: 6px 6px 6px 18px; font-size: 15px; }
    .head-right { display: flex; align-items: center; gap: 8px; }
    .menu-btn { display: none; width: 48px; height: 48px; border: 0; border-radius: 50%; font-size: 20px; color: #fff; cursor: pointer; }

    /* Hero */
    .hero { position: relative; overflow: hidden; min-height: 100vh; min-height: 100svh; display: flex; align-items: center; padding: calc(var(--head) + 40px) 0 90px; background: var(--night); color: #fff; }
    .hero .wrap { position: relative; z-index: 2; width: 100%; }
    .hero-copy { max-width: 660px; }
    /* Hero brand block, styled after the logo: condensed bold italic caps + rounded slogan */
    .hero-brand { max-width: 720px; text-align: left; }
    .hero-logo { display: block; width: 210px; max-width: 55%; margin-left: -6px; filter: drop-shadow(0 0 1px #fff) drop-shadow(0 0 1px #fff) drop-shadow(0 0 18px rgba(255,255,255,.5)); }
    .hero-brand h1 { margin: 18px 0 18px; font-family: Oswald, 'Arial Narrow', sans-serif; font-weight: 700; font-size: 84px; line-height: 1.02; text-transform: uppercase; letter-spacing: .005em; transform: skewX(-8deg); transform-origin: left bottom; text-shadow: 0 3px 18px rgba(0,0,0,.45); }
    .hero .hero-brand h1 > span { display: block; color: #fff; }
    .hero .hero-brand h1 .oppah { color: var(--accent); }
    .hero .hero-brand h1 .accent { background: linear-gradient(90deg, var(--accent), #fff); -webkit-background-clip: text; background-clip: text; color: transparent; text-shadow: none; }
    .hero-brand .slogan { margin: 0; font-family: Quicksand, Inter, sans-serif; font-weight: 700; font-size: 22px; color: rgba(255,255,255,.92); letter-spacing: .02em; text-shadow: 0 2px 12px rgba(0,0,0,.55); }
    .hero-slides { position: absolute; inset: 0; z-index: 0; }
    .hero-slides div { position: absolute; inset: 0; background-size: cover; background-position: center 40%; opacity: 0; transform: scale(1.06); transition: opacity 1.2s ease, transform 7s ease; }
    .hero-slides div.on { opacity: 1; transform: scale(1); }
    .hero::after { content: ""; position: absolute; inset: 0; z-index: 1; background: linear-gradient(90deg, rgba(var(--night-rgb),.88) 0%, rgba(var(--night-rgb),.6) 45%, rgba(var(--night-rgb),.15) 100%), linear-gradient(180deg, rgba(var(--night-rgb),.5) 0%, transparent 25%); }
    .hero .eyebrow { color: var(--accent); }
    .hero h1 span { color: var(--accent); }
    .hero .lead { font-size: 19px; color: rgba(255,255,255,.88); max-width: 560px; margin: 0; }
    .actions { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 30px; }
    .hero-dots { position: absolute; z-index: 2; left: 0; right: 0; bottom: 28px; display: flex; justify-content: center; gap: 8px; }
    .hero-dots button { width: 10px; height: 10px; padding: 0; border-radius: 50%; border: 0; background: rgba(255,255,255,.45); cursor: pointer; }
    .hero-dots button.on { background: #fff; width: 26px; border-radius: 5px; }

    /* Sections */
    section { padding: 88px 0; scroll-margin-top: var(--head); }
    section.alt { background: var(--soft); }
    .section-head { max-width: 700px; margin: 0 0 44px; }
    .section-head.center { text-align: center; margin-left: auto; margin-right: auto; }
    .section-head p { color: var(--muted); margin: 0; font-size: 17px; }

    /* About */
    .about { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }
    .about-photo { position: relative; border-radius: 20px; overflow: hidden; aspect-ratio: 4 / 5; max-height: 560px; box-shadow: 0 24px 50px rgba(var(--night-rgb),.18); }
    .about-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .about-photo .badge { position: absolute; left: 16px; bottom: 16px; background: #fff; border-radius: 12px; padding: 10px 14px; font-weight: 700; font-size: 14px; box-shadow: 0 8px 20px rgba(0,0,0,.15); }
    .about-photo .badge small { display: block; color: var(--muted); font-weight: 500; }
    .points { list-style: none; padding: 0; margin: 24px 0 0; display: grid; gap: 14px; }
    .points li { display: flex; gap: 12px; align-items: flex-start; }
    .points .tick { flex: none; width: 26px; height: 26px; border-radius: 50%; background: var(--green-soft); color: var(--green); display: grid; place-items: center; font-weight: 800; font-size: 14px; margin-top: 1px; }

    /* Services: full photo cards with a glass panel at the bottom */
    .services { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
    .service { position: relative; border-radius: 26px; overflow: hidden; min-height: 460px; display: flex; align-items: flex-end; padding: 14px; color: #fff; background: var(--night); }
    .service > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
    .service::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, transparent 35%, rgba(var(--night-rgb),.55)); }
    .service:hover > img { transform: scale(1.05); }
    .service .body { position: relative; z-index: 1; border-radius: 20px; padding: 20px; width: 100%; }
    .service h3 { color: #fff; }
    .service p { color: rgba(255,255,255,.88); margin: 0 0 14px; font-size: 15px; }
    .service .more { color: #fff; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; }
    .service .more .arrow { display: grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; background: #fff; color: var(--ink); font-size: 14px; }

    /* Customers we serve (tabs) */
    .tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 26px; }
    .tabs button { font: inherit; font-weight: 600; font-size: 15px; padding: 10px 18px; border-radius: 999px; border: 1.5px solid var(--line); background: #fff; color: var(--ink); cursor: pointer; }
    .tabs button[aria-selected="true"] { background: var(--ink); border-color: var(--ink); color: #fff; }
    .panel { display: grid; grid-template-columns: 1.1fr .9fr; gap: 36px; align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 32px; }
    .panel[hidden] { display: none; }
    .panel p { color: var(--muted); font-size: 17px; margin: 0 0 14px; }
    .panel ul { margin: 0; padding-left: 20px; }
    .panel li { margin: 6px 0; }
    .panel .pic { border-radius: 14px; overflow: hidden; aspect-ratio: 4 / 3; }
    .panel .pic img { width: 100%; height: 100%; object-fit: cover; display: block; }

    /* Fleet gallery */
    .fleet { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
    .fleet button { padding: 0; border: 0; background: none; cursor: zoom-in; border-radius: 14px; overflow: hidden; aspect-ratio: 3 / 4; display: block; }
    .fleet button:first-child { grid-column: span 2; grid-row: span 2; aspect-ratio: auto; }
    .fleet img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s; }
    .fleet button:hover img, .fleet button:focus-visible img { transform: scale(1.04); }
    .lightbox { position: fixed; inset: 0; z-index: 50; background: rgba(var(--night-rgb),.92); display: none; align-items: center; justify-content: center; padding: 16px; }
    .lightbox.open { display: flex; }
    .lightbox img { max-width: 100%; max-height: 90vh; border-radius: 8px; }
    .lightbox .close { position: absolute; top: 12px; right: 16px; background: none; border: 0; color: #fff; font-size: 38px; line-height: 1; cursor: pointer; }

    /* Our system */
    .grid3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
    .feature { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px; }
    .feature h4 { margin: 0 0 6px; font-size: 17px; }
    .feature p { margin: 0; color: var(--muted); font-size: 15px; }
    .tag { display: inline-block; font-size: 12px; font-weight: 600; padding: 2px 10px; border-radius: 99px; margin-bottom: 10px; }
    .tag.t { background: var(--green-soft); color: var(--green); }
    .tag.l { background: var(--blue-soft); color: var(--blue); }

    /* Find us */
    .findus { display: grid; grid-template-columns: .8fr 1.2fr; gap: 28px; align-items: stretch; }
    .info-wrap { position: relative; border-radius: 26px; overflow: hidden; padding: 14px; display: flex; background: var(--night) center / cover no-repeat; }
    .info-card { position: relative; z-index: 1; flex: 1; color: #fff; border-radius: 20px; padding: 28px; display: flex; flex-direction: column; gap: 18px; }
    .info-card .row strong { display: block; color: var(--accent); font-size: 13px; letter-spacing: .06em; text-transform: uppercase; }
    .info-card a { color: #fff; }
    .info-card .row span, .info-card .row a { font-size: 17px; }
    .map { border-radius: 26px; overflow: hidden; min-height: 380px; border: 1px solid var(--line); background: var(--soft); }
    .map iframe { width: 100%; height: 100%; min-height: 380px; border: 0; display: block; }

    /* Quote band: truck photo with a glass card on top */
    .quote { position: relative; border-radius: 30px; overflow: hidden; min-height: 420px; display: flex; align-items: center; justify-content: flex-end; padding: 32px; color: #fff; background: var(--night) center 55% / cover no-repeat; }
    .quote::after { content: ""; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(var(--night-rgb),.1), rgba(var(--night-rgb),.45)); }
    .quote .glass { z-index: 1; max-width: 520px; border-radius: 26px; padding: 32px; }
    .quote h2 { margin: 0 0 10px; color: #fff; }
    .quote p { margin: 0; color: rgba(255,255,255,.9); }
    .staff { margin-top: 22px; border: 1px solid var(--line); border-radius: 18px; padding: 24px 28px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .staff p { margin: 0; color: var(--muted); }

    /* Footer */
    footer { background: var(--night); color: #b9c3cf; padding: 56px 0 24px; font-size: 15px; }
    .foot-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr 1fr; gap: 32px; }
    footer h4 { color: #fff; margin: 0 0 12px; font-size: 15px; }
    footer a { color: #b9c3cf; }
    footer a:hover { color: #fff; }
    footer ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    footer .brand img { height: 52px; }
    .foot-bottom { border-top: 1px solid rgba(255,255,255,.12); margin-top: 40px; padding-top: 18px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; font-size: 14px; }

    /* Floating WhatsApp */
    .wa-float { position: fixed; right: 18px; bottom: 18px; z-index: 30; width: 58px; height: 58px; border-radius: 50%; background: var(--wa); display: grid; place-items: center; box-shadow: 0 10px 24px rgba(0,0,0,.25); transition: transform .2s; }
    .wa-float:hover { transform: scale(1.07); }
    .wa-float svg { width: 32px; height: 32px; fill: #fff; }

    @media (prefers-reduced-motion: reduce) { .hero-slides div { transition: none; transform: none; } .service, .fleet img { transition: none; } }

    /* ---------- Scroll animations (only when JS runs and motion is allowed) ---------- */
    html.lenis, html.lenis body { height: auto; }
    .lenis.lenis-smooth { scroll-behavior: auto !important; }
    .lenis.lenis-smooth [data-lenis-prevent] { overscroll-behavior: contain; }
    .progress { position: fixed; top: 0; left: 0; right: 0; height: 3px; z-index: 40; background: linear-gradient(90deg, var(--green), var(--accent) 50%, var(--blue)); transform-origin: 0 50%; transform: scaleX(0); pointer-events: none; }
    @media (prefers-reduced-motion: no-preference) {
        /* Fade + slide up */
        .js [data-reveal] { opacity: 0; transform: translateY(48px); transition: opacity .9s cubic-bezier(.2,.7,.2,1), transform .9s cubic-bezier(.2,.7,.2,1); transition-delay: calc(var(--i, 0) * 110ms); }
        .js [data-reveal="left"] { transform: translateX(-56px); }
        .js [data-reveal="right"] { transform: translateX(56px); }
        .js [data-reveal="zoom"] { transform: scale(.92); }
        @media (max-width: 960px) { .js [data-reveal="left"], .js [data-reveal="right"] { transform: translateY(48px); } }
        .js [data-reveal].in { opacity: 1; transform: none; }
        /* Headings: words rise out of a mask one after another */
        .js .split .w { display: inline-block; overflow: hidden; vertical-align: top; padding-bottom: .08em; margin-bottom: -.08em; }
        .js .split .w > span { display: inline-block; transform: translateY(110%); transition: transform .85s cubic-bezier(.2,.75,.2,1); transition-delay: calc(var(--i, 0) * 55ms); }
        .js .split.in .w > span { transform: none; }
        /* Photos: unveil from a curtain and settle from a slight zoom */
        .js [data-unveil] { clip-path: inset(12% 12% 12% 12% round 26px); transition: clip-path 1.2s cubic-bezier(.2,.7,.2,1); }
        .js [data-unveil].in { clip-path: inset(0 0 0 0 round 26px); }
        .js [data-unveil] img { transform: scale(1.18); transition: transform 1.6s cubic-bezier(.2,.7,.2,1); }
        .js [data-unveil].in img { transform: scale(1.06); }
        /* Hero entrance on page load */
        .js .hero-copy > * { opacity: 0; transform: translateY(30px); animation: heroIn 1s cubic-bezier(.2,.7,.2,1) forwards; }
        .js .hero-copy > :nth-child(1) { animation-delay: .15s; }
        .js .hero-copy > :nth-child(2) { animation-delay: .3s; }
        .js .hero-copy > :nth-child(3) { animation-delay: .5s; }
        .js .hero-copy > :nth-child(4) { animation-delay: .65s; }
        .js header .wrap > * { opacity: 0; animation: heroIn .9s .1s cubic-bezier(.2,.7,.2,1) forwards; }
        @keyframes heroIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: none; } }
        [data-parallax] { will-change: transform; }
    }

    @media (max-width: 960px) {
        h1 { font-size: 40px; }
        .hero-brand h1 { font-size: 62px; }
        h2 { font-size: 28px; }
        section { padding: 64px 0; }
        .about, .findus, .panel { grid-template-columns: 1fr; }
        .about { gap: 32px; }
        .about-photo { aspect-ratio: 4 / 3; }
        .services, .grid3 { grid-template-columns: 1fr 1fr; }
        .fleet { grid-template-columns: repeat(2, 1fr); }
        .foot-grid { grid-template-columns: 1fr 1fr; }
        .hero::after { background: linear-gradient(180deg, rgba(var(--night-rgb),.6) 0%, rgba(var(--night-rgb),.88) 100%); }
        .menu-btn { display: block; }
        .service { min-height: 420px; }
        .quote { justify-content: center; min-height: 0; padding: 16px; }
        nav#siteNav { display: none; position: absolute; top: 80px; left: 16px; right: 16px; flex-direction: column; align-items: stretch; gap: 2px; padding: 10px; border-radius: 24px; background: rgba(var(--night-rgb),.72); }
        nav#siteNav.open { display: flex; }
        nav a { padding: 13px 16px; font-size: 16px; }
    }
    @media (max-width: 600px) {
        h1 { font-size: 32px; }
        .hero-brand h1 { font-size: 46px; }
        .hero-logo { width: 150px; }
        .hero-brand .slogan { font-size: 18px; }
        .hero { padding-bottom: 80px; }
        .hero .lead { font-size: 17px; }
        .services, .grid3, .foot-grid { grid-template-columns: 1fr; }
        .panel, .info-card, .quote .glass { padding: 24px; }
        .brand span, .login-pill .label-long { display: none; }
        .actions .btn { flex: 1 1 auto; justify-content: center; }
    }
