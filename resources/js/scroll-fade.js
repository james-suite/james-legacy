const FADE_SELECTOR = '.scroll-fade-y, .scroll-fade-x';
const MAX_FADE_PX = 40;
const FADE_RATIO = 0.12;
const RAMP_PX = 32;

function computeFade(distance, maxScroll, containerSize) {
    if (maxScroll <= 1 || distance <= 1) {
        return 0;
    }
    const maxFade = Math.min(containerSize * FADE_RATIO, MAX_FADE_PX);
    return Math.min(1, distance / RAMP_PX) * maxFade;
}

function updateScrollFade(el) {
    if (el.classList.contains('scroll-fade-y')) {
        const maxY = Math.max(0, el.scrollHeight - el.clientHeight);
        const top = Math.max(0, el.scrollTop);
        const bottom = Math.max(0, maxY - top);
        const t = computeFade(top, maxY, el.clientHeight);
        const b = computeFade(bottom, maxY, el.clientHeight);
        el.style.setProperty('--scroll-fade-t', `${t.toFixed(1)}px`);
        el.style.setProperty('--scroll-fade-b', `${b.toFixed(1)}px`);
    }

    if (el.classList.contains('scroll-fade-x')) {
        const maxX = Math.max(0, el.scrollWidth - el.clientWidth);
        const left = Math.max(0, el.scrollLeft);
        const right = Math.max(0, maxX - left);
        const l = computeFade(left, maxX, el.clientWidth);
        const r = computeFade(right, maxX, el.clientWidth);
        el.style.setProperty('--scroll-fade-l', `${l.toFixed(1)}px`);
        el.style.setProperty('--scroll-fade-r', `${r.toFixed(1)}px`);
    }
}

export default function initScrollFades() {
    if (typeof document === 'undefined') {
        return;
    }

    const bound = new WeakSet();
    const resizeObserver =
        typeof ResizeObserver !== 'undefined'
            ? new ResizeObserver((entries) => {
                  for (const entry of entries) {
                      updateScrollFade(entry.target);
                  }
              })
            : null;

    const bindElement = (el) => {
        if (!(el instanceof HTMLElement) || bound.has(el)) {
            return;
        }
        bound.add(el);

        let rafId = 0;
        const schedule = () => {
            if (rafId) {
                return;
            }
            rafId = requestAnimationFrame(() => {
                rafId = 0;
                updateScrollFade(el);
            });
        };

        el.addEventListener('scroll', schedule, { passive: true });
        resizeObserver?.observe(el);
        updateScrollFade(el);
    };

    const scan = (root) => {
        if (!(root instanceof Element || root instanceof Document)) {
            return;
        }
        if (root instanceof Element && root.matches(FADE_SELECTOR)) {
            bindElement(root);
        }
        root.querySelectorAll(FADE_SELECTOR).forEach(bindElement);
    };

    const start = () => {
        scan(document);

        if (typeof MutationObserver !== 'undefined' && document.body) {
            const mo = new MutationObserver((mutations) => {
                for (const mutation of mutations) {
                    for (const node of mutation.addedNodes) {
                        if (node instanceof Element) {
                            scan(node);
                        }
                    }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
}
