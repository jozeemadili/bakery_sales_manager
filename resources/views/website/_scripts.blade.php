<script>
    // Header turns solid after scrolling past the top of the hero.
    (function () {
        var head = document.getElementById('siteHeader');
        function update() { head.classList.toggle('solid', window.scrollY > 40 || document.getElementById('siteNav').classList.contains('open')); }
        window.addEventListener('scroll', update, { passive: true });
        update();
        window.__updateHeader = update;
    })();

    // Phone menu: open/close, and close after picking a section.
    (function () {
        var btn = document.querySelector('.menu-btn'), nav = document.getElementById('siteNav');
        function set(open) { nav.classList.toggle('open', open); btn.setAttribute('aria-expanded', open); btn.innerHTML = open ? '&times;' : '&#9776;'; window.__updateHeader(); }
        btn.addEventListener('click', function () { set(!nav.classList.contains('open')); });
        nav.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { set(false); }); });
    })();

    // Hero background carousel: crossfade every 5 s, pause when the tab is hidden.
    (function () {
        var slides = document.querySelectorAll('.hero-slides div'), dots = document.querySelectorAll('.hero-dots button');
        if (!slides.length) { return; }
        var current = 0, timer = null, still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        slides.forEach(function (s) { var bg = s.getAttribute('data-bg'); if (bg) { s.style.backgroundImage = "url('" + bg + "')"; } });
        function show(n) {
            slides[current].classList.remove('on'); dots[current].classList.remove('on');
            current = (n + slides.length) % slides.length;
            slides[current].classList.add('on'); dots[current].classList.add('on');
        }
        function start() { if (!still) { clearInterval(timer); timer = setInterval(function () { show(current + 1); }, 5000); } }
        dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); start(); }); });
        document.addEventListener('visibilitychange', function () { document.hidden ? clearInterval(timer) : start(); });
        start();
    })();

    // "Who we serve" tabs (arrow keys move between tabs).
    (function () {
        var tabs = Array.prototype.slice.call(document.querySelectorAll('[role="tab"]'));
        function select(tab) {
            tabs.forEach(function (t) {
                var on = t === tab;
                t.setAttribute('aria-selected', on);
                t.tabIndex = on ? 0 : -1;
                document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
            });
        }
        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(tab); });
            tab.addEventListener('keydown', function (e) {
                var next = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
                if (next === null) { return; }
                next = tabs[(next + tabs.length) % tabs.length];
                select(next); next.focus(); e.preventDefault();
            });
        });
    })();

    // Gallery photos: click to enlarge.
    (function () {
        var box = document.getElementById('lightbox'); if (!box) { return; } var img = box.querySelector('img');
        document.querySelectorAll('.gallery button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                img.src = btn.getAttribute('data-full');
                img.alt = btn.querySelector('img').alt;
                box.classList.add('open');
            });
        });
        function close() { box.classList.remove('open'); img.src = ''; }
        box.addEventListener('click', function (e) { if (e.target !== img) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
</script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script>
    // Scroll animations: smooth scrolling, reveals, word-by-word headings, parallax, progress bar.
    (function () {
        if (!window.matchMedia('(prefers-reduced-motion: no-preference)').matches) { return; }
        var $ = function (sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); };

        // 1. Mark what animates (kept here so the markup stays clean).
        function mark(sel, kind) { $(sel).forEach(function (el) { el.setAttribute('data-reveal', kind || ''); }); }
        function group(sel) { $(sel).forEach(function (wrap) { Array.prototype.forEach.call(wrap.children, function (el, i) { el.setAttribute('data-reveal', ''); el.style.setProperty('--i', i % 4); }); }); }
        mark('.section-head .eyebrow, .section-head p, .about .eyebrow, .about p.muted');
        group('.services'); group('.grid3'); group('.gallery'); group('.products'); group('.points'); group('.foot-grid'); group('.tabs');
        mark('.panel, .staff'); mark('.info-wrap', 'left'); mark('.map', 'right'); mark('.quote .glass', 'zoom');
        $('.about-photo').forEach(function (el) { el.setAttribute('data-unveil', ''); });

        // 2. Split headings into words.
        function split(el) {
            var i = 0;
            (function walk(node) {
                Array.prototype.slice.call(node.childNodes).forEach(function (child) {
                    if (child.nodeType === 3) {
                        var frag = document.createDocumentFragment();
                        child.textContent.split(/(\s+)/).forEach(function (part) {
                            if (!part) { return; }
                            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
                            var w = document.createElement('span'), inner = document.createElement('span');
                            w.className = 'w'; inner.textContent = part; inner.style.setProperty('--i', i++);
                            w.appendChild(inner); frag.appendChild(w);
                        });
                        node.replaceChild(frag, child);
                    } else if (child.nodeType === 1) { walk(child); }
                });
            })(el);
            el.classList.add('split');
        }
        $('section h2, .quote h2').forEach(split);

        // 3. Reveal when 15% of an element enters the screen (once).
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
        $('[data-reveal], .split, [data-unveil]').forEach(function (el) { io.observe(el); });

        // 4. Parallax: photos drift slower than the page.
        var layers = [];
        $('.hero-slides').forEach(function (el) { layers.push({ el: el, speed: 0.35, hero: true }); });
        $('.panel .pic img').forEach(function (el) { el.style.transition = 'none'; layers.push({ el: el, speed: 0.12 }); });
        $('.quote, .info-wrap').forEach(function (el) { layers.push({ el: el, speed: 0.15, bg: true }); });
        var bar = document.querySelector('.progress');
        function frame() {
            var vh = window.innerHeight, y = window.scrollY, max = document.documentElement.scrollHeight - vh;
            bar.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';
            layers.forEach(function (l) {
                var r = l.el.getBoundingClientRect();
                if (r.bottom < -100 || r.top > vh + 100) { return; }
                if (l.hero) { l.el.style.transform = 'translate3d(0,' + (y * l.speed) + 'px,0)'; return; }
                var off = (r.top + r.height / 2 - vh / 2) * -l.speed;
                if (l.bg) { l.el.style.backgroundPosition = 'center calc(50% + ' + off + 'px)'; }
                else { l.el.style.transform = 'translate3d(0,' + off + 'px,0) scale(1.12)'; }
            });
        }

        // 5. Smooth scrolling (Lenis), with in-page links handled by it.
        var lenis = null;
        if (window.Lenis) {
            lenis = new Lenis({ duration: 1.15, smoothWheel: true });
            lenis.on('scroll', frame);
            (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(performance.now());
            $('a[href^="#"]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    var id = a.getAttribute('href');
                    if (id.length < 2 || !document.querySelector(id)) { return; }
                    e.preventDefault();
                    lenis.scrollTo(id === '#top' ? 0 : id, { offset: id === '#top' ? 0 : -72 });
                });
            });
            $('.lightbox').forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
        } else {
            window.addEventListener('scroll', function () { requestAnimationFrame(frame); }, { passive: true });
        }
        window.addEventListener('resize', frame);
        frame();
    })();
</script>
