
import Chart from 'chart.js/auto';

window.Chart = Chart;
import './bootstrap';
document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-password-toggle]');

    if (!button) return;

    const inputId = button.getAttribute('data-password-toggle');
    const input = document.getElementById(inputId);

    if (!input) return;

    const isVisible = input.type === 'text';

    input.type = isVisible ? 'password' : 'text';
    button.classList.toggle('is-visible', !isVisible);
    button.setAttribute(
        'aria-label',
        isVisible ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور'
    );
});

/* ==========================================
   MOZH.ERA — Customer interactions
========================================== */

document.addEventListener('DOMContentLoaded', () => {

    // Mobile navigation
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const navigation = document.querySelector('#mainNavigation');

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', () => {
            const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';

            menuToggle.setAttribute('aria-expanded', String(!isOpen));
            navigation.classList.toggle('is-open', !isOpen);
        });

        navigation.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                menuToggle.setAttribute('aria-expanded', 'false');
                navigation.classList.remove('is-open');
            });
        });

        document.addEventListener('click', event => {
            if (
                !navigation.contains(event.target) &&
                !menuToggle.contains(event.target)
            ) {
                menuToggle.setAttribute('aria-expanded', 'false');
                navigation.classList.remove('is-open');
            }
        });
    }

    // Sticky header
    const header = document.querySelector('#siteHeader');

    const updateHeader = () => {
        if (!header) return;

        header.classList.toggle('is-scrolled', window.scrollY > 35);
    };

    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    // Reveal sections
    const revealElements = document.querySelectorAll('[data-reveal]');

    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -35px 0px'
        });

        revealElements.forEach(element => {
            revealObserver.observe(element);
        });
    } else {
        revealElements.forEach(element => {
            element.classList.add('is-visible');
        });
    }

    // Gentle flower parallax
    const flower = document.querySelector('[data-parallax-flower]');

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    if (flower && !reducedMotion && window.matchMedia('(min-width: 761px)').matches) {
        let ticking = false;

        window.addEventListener('scroll', () => {
            if (ticking) return;

            ticking = true;

            window.requestAnimationFrame(() => {
                const movement = Math.min(window.scrollY * 0.055, 35);

                flower.style.translate = `0 ${movement}px`;

                ticking = false;
            });
        }, { passive: true });
    }
});
