/* Isolated, accessible About Facebook carousel using native scroll-snap. */
(function () {
    'use strict';

    function init(block) {
        if (block.dataset.gbFacebookReady === '1') return;
        const viewport = block.querySelector('.swiper');
        const track = viewport && viewport.querySelector('.swiper-wrapper');
        if (!track) return;
        const slides = Array.from(track.children).filter(el => el.classList.contains('swiper-slide'));
        if (!slides.length) return;

        const button = (className, label, glyph) => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = className;
            el.setAttribute('aria-label', label);
            if (glyph) el.textContent = glyph;
            return el;
        };
        const prev = button('gb-facebook-arrow gb-facebook-prev', block.dataset.gbFacebookPrev || 'Previous', '‹');
        const next = button('gb-facebook-arrow gb-facebook-next', block.dataset.gbFacebookNext || 'Next', '›');
        const dots = document.createElement('div');
        dots.className = 'gb-facebook-dots';
        dots.setAttribute('role', 'group');
        dots.setAttribute('aria-label', block.dataset.gbFacebookPage || 'Carousel position');
        viewport.append(prev, next, dots);
        track.tabIndex = 0;
        track.setAttribute('role', 'region');
        track.setAttribute('aria-label', block.dataset.gbFacebookTrack || 'News carousel');
        block.dataset.gbFacebookReady = '1';
        let positions = [];
        let frame = 0;

        function nearest() {
            return positions.reduce((best, offset, i) =>
                Math.abs(offset - track.scrollLeft) < Math.abs(positions[best] - track.scrollLeft) ? i : best, 0);
        }
        function sync() {
            const active = nearest();
            prev.disabled = active === 0;
            next.disabled = active >= positions.length - 1;
            Array.from(dots.children).forEach((dot, i) => {
                if (i === active) dot.setAttribute('aria-current', 'true');
                else dot.removeAttribute('aria-current');
            });
        }
        function go(index) {
            if (!positions.length) return;
            const i = Math.min(positions.length - 1, Math.max(0, index));
            track.scrollTo({
                left: positions[i],
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
            });
        }
        function measure() {
            const max = Math.max(0, track.scrollWidth - track.clientWidth);
            const first = slides[0].getBoundingClientRect().left;
            const offsets = slides.map(slide => Math.max(0, Math.min(max, slide.getBoundingClientRect().left - first)));
            positions = offsets.filter((offset, i) => i === 0 || offset - offsets[i - 1] > 1);
            if (dots.children.length !== positions.length) {
                dots.replaceChildren(...positions.map((_, i) => {
                    const dot = button('gb-facebook-dot', (block.dataset.gbFacebookPage || 'Carousel position') + ' ' + (i + 1));
                    dot.addEventListener('click', () => go(i));
                    return dot;
                }));
            }
            prev.hidden = next.hidden = dots.hidden = positions.length < 2;
            sync();
        }
        prev.addEventListener('click', () => go(nearest() - 1));
        next.addEventListener('click', () => go(nearest() + 1));
        track.addEventListener('scroll', () => {
            if (frame) return;
            frame = window.requestAnimationFrame(() => { frame = 0; sync(); });
        }, {passive: true});
        track.addEventListener('keydown', event => {
            if (event.target !== track) return;
            const keys = {ArrowLeft: nearest() - 1, ArrowRight: nearest() + 1, Home: 0, End: positions.length - 1};
            if (!Object.prototype.hasOwnProperty.call(keys, event.key)) return;
            event.preventDefault();
            go(keys[event.key]);
        });
        if ('ResizeObserver' in window) new ResizeObserver(measure).observe(track);
        else window.addEventListener('resize', measure);
        measure();
    }

    function boot() { document.querySelectorAll('.gb-about-facebook-news').forEach(init); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})();
