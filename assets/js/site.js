(function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var nav = document.querySelector('.pub-nav');
    var toggle = document.querySelector('.nav-toggle');
    var menu = document.querySelector('.pub-menu');

    function onScroll() {
        if (!nav) return;
        nav.classList.toggle('is-scrolled', window.scrollY > 16);
    }
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    if (toggle && menu) {
        toggle.addEventListener('click', function () {
            var open = !document.body.classList.contains('nav-open');
            document.body.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        });
        menu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                document.body.classList.remove('nav-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Open menu');
            });
        });
    }

    if (reduce) {
        document.querySelectorAll('[data-reveal]').forEach(function (el) {
            el.classList.add('is-in');
        });
        return;
    }

    var reveals = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && reveals.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var delay = entry.target.getAttribute('data-delay') || '0';
                entry.target.style.transitionDelay = delay + 'ms';
                entry.target.classList.add('is-in');
                io.unobserve(entry.target);
            });
        }, { threshold: 0.14, rootMargin: '0px 0px -8% 0px' });
        reveals.forEach(function (el) { io.observe(el); });
    } else {
        reveals.forEach(function (el) { el.classList.add('is-in'); });
    }

    var visual = document.querySelector('.hero-visual img');
    if (visual) {
        window.addEventListener('scroll', function () {
            var y = Math.min(window.scrollY, 480);
            visual.style.transform = 'scale(1.08) translate3d(0,' + (y * 0.12) + 'px,0)';
        }, { passive: true });
    }
})();
