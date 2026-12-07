(function () {
    'use strict';

    /* 0. CSP-safe image fallback & form delete confirmation */
    function applyImageFallback(img) {
        if (!img || !img.dataset || !img.dataset.fallbackSrc) return;
        if (img.dataset.fallbackApplied === '1') return;
        img.dataset.fallbackApplied = '1';
        img.src = img.dataset.fallbackSrc;
    }

    document.addEventListener('error', function (e) {
        var target = e.target;
        if (target && target.tagName === 'IMG' && target.dataset && target.dataset.fallbackSrc) {
            applyImageFallback(target);
        }
    }, true);

    Array.prototype.forEach.call(document.querySelectorAll('img[data-fallback-src]'), function (img) {
        if (img.complete && img.naturalWidth === 0) {
            applyImageFallback(img);
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form && form.dataset && form.dataset.confirm) {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        }
    });

    /* 1. Active section scroll-spy */
    var navLinks = Array.prototype.slice.call(document.querySelectorAll('.lg-nav-link'));
    var sections = navLinks.map(function (a) {
        var id = a.getAttribute('href');
        return { link: a, el: id ? document.querySelector(id) : null };
    }).filter(function (item) { return !!item.el; });

    function updateActiveNav() {
        if (!sections.length) return;
        var current = sections[0];
        var offset = 180;
        for (var i = 0; i < sections.length; i++) {
            if (sections[i].el.getBoundingClientRect().top <= offset) {
                current = sections[i];
            }
        }
        navLinks.forEach(function (l) { l.classList.remove('is-active'); });
        current.link.classList.add('is-active');
        if (window.lgPlaceInk) window.lgPlaceInk();
    }

    if (sections.length) {
        window.addEventListener('scroll', updateActiveNav, { passive: true });
        window.addEventListener('resize', updateActiveNav, { passive: true });
        window.addEventListener('hashchange', function () { setTimeout(updateActiveNav, 50); });
        window.addEventListener('load', updateActiveNav);
        updateActiveNav();
    }

    /* 2. Liquid glass cursor sheen & sliding pill indicator */
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.addEventListener('pointermove', function (e) {
        var el = e.target && e.target.closest && e.target.closest('#lg-navbar');
        if (!el) return;
        var r = el.getBoundingClientRect();
        el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        el.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });

    var nav = document.querySelector('.lg-nav');
    var ink = nav && nav.querySelector('.lg-nav-ink');
    var links = nav ? nav.querySelectorAll('.lg-nav-link') : [];

    function moveTo(link) {
        if (!link || !ink) return;
        ink.style.left = link.offsetLeft + 'px';
        ink.style.top = link.offsetTop + 'px';
        ink.style.width = link.offsetWidth + 'px';
        ink.style.height = link.offsetHeight + 'px';
        ink.classList.add('is-ready');
        if (!reduce) {
            ink.classList.remove('is-moving');
            void ink.offsetWidth;
            ink.classList.add('is-moving');
        }
    }

    window.lgPlaceInk = function () {
        var active = nav && nav.querySelector('.lg-nav-link.is-active');
        if (active) moveTo(active); else if (ink) ink.classList.remove('is-ready');
    };

    Array.prototype.forEach.call(links, function (l) {
        l.addEventListener('mouseenter', function () { moveTo(l); });
    });

    if (nav) {
        nav.addEventListener('mouseleave', window.lgPlaceInk);
        window.addEventListener('resize', window.lgPlaceInk);
        window.addEventListener('load', window.lgPlaceInk);
        window.lgPlaceInk();
    }

    /* 3. Navbar scroll glass state & floating WhatsApp visibility */
    var bar = document.getElementById('lg-navbar');
    var floatingWa = document.getElementById('lg-floating-wa');
    var floatingWaLink = floatingWa ? floatingWa.querySelector('a') : null;
    var beranda = document.getElementById('beranda');

    function onScroll() {
        if (bar) bar.classList.toggle('lg-scrolled', window.scrollY > 24);
        if (floatingWa) {
            var show = true;
            if (beranda) {
                var rect = beranda.getBoundingClientRect();
                var threshold = Math.min(window.innerHeight * 0.45, 360);
                show = window.scrollY > 40 && rect.bottom <= threshold;
            }
            floatingWa.classList.toggle('opacity-0', !show);
            floatingWa.classList.toggle('translate-y-4', !show);
            floatingWa.classList.toggle('pointer-events-none', !show);
            floatingWa.classList.toggle('opacity-100', show);
            floatingWa.classList.toggle('translate-y-0', show);
            floatingWa.setAttribute('aria-hidden', show ? 'false' : 'true');
            if (floatingWaLink) floatingWaLink.tabIndex = show ? 0 : -1;
        }
    }

    if (bar || floatingWa) {
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        onScroll();
    }
})();
