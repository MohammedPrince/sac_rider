/* SAC Rider landing page: mobile menu, nav shadow on scroll, reveal on scroll, a live-looking phone. */
(function () {
    'use strict';

    const root = document.documentElement;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    root.classList.add('js');

    // Mobile menu
    const toggle = document.querySelector('[data-nav-toggle]');
    const links = document.querySelector('[data-nav-links]');
    if (toggle && links) {
        const close = () => { links.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); };
        toggle.addEventListener('click', () => {
            const open = links.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        links.querySelectorAll('a[href^="#"]').forEach((a) => a.addEventListener('click', close));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    }

    // Nav border once the page scrolls
    const nav = document.querySelector('[data-nav]');
    const onScroll = () => nav && nav.classList.toggle('scrolled', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Reveal sections as they come into view
    const items = document.querySelectorAll('.reveal');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('in'));
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        items.forEach((el) => io.observe(el));
    }

    // The phone mock counts down and its power moves a little, like a real ride.
    if (reduceMotion) return;
    const clock = document.querySelector('[data-countdown]');
    const power = document.querySelector('[data-power]');
    let seconds = 7 * 60 + 42;
    setInterval(() => {
        seconds = seconds > 0 ? seconds - 1 : 10 * 60;
        if (clock) clock.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        if (power) power.textContent = String(136 + Math.round(Math.random() * 12));
    }, 1000);
})();
