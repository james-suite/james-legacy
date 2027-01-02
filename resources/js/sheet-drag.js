const IGNORED_SELECTOR = 'input, textarea, select, [contenteditable]:not([contenteditable="false"]), [data-sheet-no-drag]';
const INTERACTIVE_SELECTOR = 'button, a[href], summary, label, [role="button"], [role="tab"]';

const VELOCITY_HORIZON_MS = 70;
const VELOCITY_STALE_MS = 50;
const VELOCITY_MAX_PX_PER_MS = 8;
const VELOCITY_CAPACITY = 20;

const RUBBER_BAND_COEFF = 1.9;
const RUBBER_BAND_DIM = 24;
const PROJECTION_RATE = 0.99;

const TOUCH_SLOP = 8;
const MOUSE_SLOP = 4;

const IOS_SHEET_EASE = 'cubic-bezier(0.32, 0.72, 0, 1)';

function prefersReducedMotion() {
    return typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function rubberBand(overshoot, dimension = RUBBER_BAND_DIM, coeff = RUBBER_BAND_COEFF) {
    if (overshoot <= 0) {
        return 0;
    }

    return (1 - 1 / ((overshoot * coeff) / dimension + 1)) * dimension;
}

function createVelocityTracker() {
    const times = new Float64Array(VELOCITY_CAPACITY);
    const positions = new Float64Array(VELOCITY_CAPACITY);
    const winTimes = new Float64Array(VELOCITY_CAPACITY);
    const winPositions = new Float64Array(VELOCITY_CAPACITY);
    let count = 0;
    let newest = -1;

    function add(time, position) {
        if (count > 0 && time <= times[newest]) {
            return;
        }
        newest = (newest + 1) % VELOCITY_CAPACITY;
        times[newest] = time;
        positions[newest] = position;
        count = Math.min(count + 1, VELOCITY_CAPACITY);
    }

    function linearSlope(len) {
        let meanT = 0;
        let meanX = 0;
        for (let i = 0; i < len; i++) {
            meanT += winTimes[i] / len;
            meanX += winPositions[i] / len;
        }
        let cov = 0;
        let variance = 0;
        for (let i = 0; i < len; i++) {
            const dt = winTimes[i] - meanT;
            cov += dt * (winPositions[i] - meanX);
            variance += dt * dt;
        }

        return variance > 0 ? cov / variance : 0;
    }

    function velocity(now) {
        if (count < 2) {
            return 0;
        }
        const newestTime = times[newest];
        if (now - newestTime > VELOCITY_STALE_MS) {
            return 0;
        }

        let len = 0;
        for (let age = count - 1; age >= 0; age--) {
            const idx = (newest - age + VELOCITY_CAPACITY) % VELOCITY_CAPACITY;
            if (newestTime - times[idx] > VELOCITY_HORIZON_MS) {
                continue;
            }
            winTimes[len] = times[idx];
            winPositions[len] = positions[idx];
            len++;
        }

        if (len < 2) {
            return 0;
        }

        let slope;
        if (len < 4) {
            slope = linearSlope(len);
        } else {
            let s0 = 0;
            let s1 = 0;
            let s2 = 0;
            let s3 = 0;
            let s4 = 0;
            let x0 = 0;
            let x1 = 0;
            let x2 = 0;

            for (let i = 0; i < len; i++) {
                const t = winTimes[i] - newestTime;
                const x = winPositions[i];
                const t2 = t * t;
                s0 += 1;
                s1 += t;
                s2 += t2;
                s3 += t2 * t;
                s4 += t2 * t2;
                x0 += x;
                x1 += x * t;
                x2 += x * t2;
            }

            const det =
                s0 * (s2 * s4 - s3 * s3) -
                s1 * (s1 * s4 - s3 * s2) +
                s2 * (s1 * s3 - s2 * s2);

            if (Math.abs(det) < 1e-9) {
                slope = linearSlope(len);
            } else {
                const num =
                    s0 * (x1 * s4 - s3 * x2) -
                    x0 * (s1 * s4 - s3 * s2) +
                    s2 * (s1 * x2 - x1 * s2);
                slope = num / det;
            }
        }

        return Math.max(-VELOCITY_MAX_PX_PER_MS, Math.min(VELOCITY_MAX_PX_PER_MS, slope));
    }

    function reset() {
        count = 0;
        newest = -1;
    }

    return { add, velocity, reset };
}

function findScrollableAncestor(target, boundary) {
    let node = target instanceof Element ? target : null;
    while (node && node !== boundary) {
        if (isVerticallyScrollable(node)) {
            return node;
        }
        node = node.parentElement;
    }
    if (boundary instanceof Element && isVerticallyScrollable(boundary)) {
        return boundary;
    }

    return null;
}

function isVerticallyScrollable(el) {
    const style = window.getComputedStyle(el);
    const overflowY = style.overflowY;
    if (overflowY !== 'auto' && overflowY !== 'scroll') {
        return false;
    }

    return el.scrollHeight > el.clientHeight + 1;
}

function readCurrentTranslateY(el) {
    const transform = window.getComputedStyle(el).transform;
    if (!transform || transform === 'none') {
        return 0;
    }
    try {
        return new DOMMatrix(transform).m42;
    } catch {
        return 0;
    }
}

function swallowNextClick(doc) {
    const handler = (event) => {
        event.preventDefault();
        event.stopPropagation();
    };
    doc.addEventListener('click', handler, { capture: true, once: true });
    setTimeout(() => {
        doc.removeEventListener('click', handler, { capture: true });
    }, 350);
}

export function attachSheetDrag(surface, getConfig) {
    const doc = surface.ownerDocument;
    const tracker = createVelocityTracker();

    let activeTouchId = null;
    let activePointerId = null;
    let phase = 'idle'; // 'idle' | 'pending' | 'dragging' | 'settling-open' | 'settling-close'
    let startX = 0;
    let startY = 0;
    let baseOffset = 0;
    let currentOffset = 0;
    let surfaceHeight = 320;
    let scrollEl = null;
    let startedAtTop = true;
    let startedOnHandle = false;
    let hasDragged = false;
    let settleTimer = null;
    let settleListener = null;
    let cleanupTimer = null;
    let currentBackdrop = null;

    const resolveConfig = () => {
        const cfg = typeof getConfig === 'function' ? getConfig() : getConfig;
        return cfg && typeof cfg === 'object' ? cfg : {};
    };

    const resolveBackdrop = (cfg) => {
        if (typeof cfg.backdrop === 'function') {
            return cfg.backdrop();
        }
        if (cfg.backdrop instanceof Element) {
            return cfg.backdrop;
        }
        const sibling = surface.previousElementSibling;
        if (sibling && sibling.hasAttribute('data-sheet-backdrop')) {
            return sibling;
        }
        return surface.parentElement?.querySelector('[data-sheet-backdrop]') ?? null;
    };

    const isActiveBreakpoint = (cfg) => {
        const query = cfg.media || '(max-width: 767px)';
        return typeof window !== 'undefined' && window.matchMedia(query).matches;
    };

    const isSheetOpen = (cfg) => {
        if (typeof cfg.isOpen === 'function') {
            return Boolean(cfg.isOpen());
        }
        return true;
    };

    const clearSettle = () => {
        if (settleTimer !== null) {
            clearTimeout(settleTimer);
            settleTimer = null;
        }
        if (settleListener) {
            surface.removeEventListener('transitionend', settleListener);
            settleListener = null;
        }
        if (cleanupTimer !== null) {
            clearTimeout(cleanupTimer);
            cleanupTimer = null;
        }
    };

    const clearInlineStyles = (backdrop) => {
        surface.removeAttribute('data-sheet-dragging');
        surface.removeAttribute('data-sheet-dismissed');
        surface.style.removeProperty('transform');
        surface.style.removeProperty('transition');
        surface.style.removeProperty('opacity');
        surface.style.removeProperty('user-select');

        const bd = backdrop ?? currentBackdrop;
        if (bd) {
            bd.removeAttribute('data-sheet-dragging');
            bd.removeAttribute('data-sheet-dismissed');
            bd.style.removeProperty('opacity');
            bd.style.removeProperty('transition');
        }
    };

    const applyDragOffset = (rawDelta, reduced) => {
        const raw = baseOffset + rawDelta;
        let y;
        if (raw >= 0) {
            y = raw;
        } else {
            y = reduced ? 0 : -rubberBand(-raw);
        }

        currentOffset = y;
        surface.style.transform = `translate3d(0, ${y}px, 0)`;

        if (currentBackdrop) {
            const travel = Math.max(surfaceHeight, 120);
            const progress = Math.max(0, Math.min(1, y / travel));
            currentBackdrop.style.opacity = String(1 - progress);
        }
    };

    const enterDragging = (cfg) => {
        phase = 'dragging';
        hasDragged = true;
        surfaceHeight = Math.max(surface.offsetHeight || surface.getBoundingClientRect().height || 300, 120);
        currentBackdrop = resolveBackdrop(cfg);

        surface.setAttribute('data-sheet-dragging', '');
        surface.style.transition = 'none';
        surface.style.userSelect = 'none';

        if (currentBackdrop) {
            currentBackdrop.setAttribute('data-sheet-dragging', '');
            currentBackdrop.style.transition = 'none';
        }
    };

    const snapBack = () => {
        clearSettle();
        phase = 'settling-open';
        const reduced = prefersReducedMotion();
        const duration = reduced ? 100 : 240;
        const ease = reduced ? 'ease-out' : IOS_SHEET_EASE;

        surface.removeAttribute('data-sheet-dragging');
        surface.style.removeProperty('user-select');
        surface.style.transition = `transform ${duration}ms ${ease}`;
        surface.style.transform = 'translate3d(0, 0, 0)';

        if (currentBackdrop) {
            currentBackdrop.removeAttribute('data-sheet-dragging');
            currentBackdrop.style.transition = `opacity ${duration}ms ${ease}`;
            currentBackdrop.style.opacity = '1';
        }

        const finish = () => {
            if (phase !== 'settling-open') {
                return;
            }
            clearSettle();
            phase = 'idle';
            currentOffset = 0;
            baseOffset = 0;
            clearInlineStyles(currentBackdrop);
            currentBackdrop = null;
        };

        settleListener = (event) => {
            if (event.target === surface && event.propertyName === 'transform') {
                finish();
            }
        };
        surface.addEventListener('transitionend', settleListener);
        settleTimer = setTimeout(finish, duration + 60);
    };

    const dismissWithMotion = (velocity, cfg) => {
        clearSettle();
        phase = 'settling-close';
        const reduced = prefersReducedMotion();
        const bd = currentBackdrop ?? resolveBackdrop(cfg);
        currentBackdrop = bd;

        surface.removeAttribute('data-sheet-dragging');
        surface.style.removeProperty('user-select');
        if (bd) {
            bd.removeAttribute('data-sheet-dragging');
        }

        let duration;
        if (reduced) {
            duration = 100;
            surface.style.transition = `opacity ${duration}ms ease-out`;
            surface.style.opacity = '0';
            if (bd) {
                bd.style.transition = `opacity ${duration}ms ease-out`;
                bd.style.opacity = '0';
            }
        } else {
            const targetY = Math.ceil(surfaceHeight + 36);
            const remaining = Math.max(0, targetY - Math.max(0, currentOffset));
            const speed = Math.max(velocity, 1.15);
            duration = Math.round(Math.max(130, Math.min(260, remaining / speed)));

            surface.style.transition = `transform ${duration}ms ${IOS_SHEET_EASE}`;
            surface.style.transform = `translate3d(0, ${targetY}px, 0)`;

            if (bd) {
                bd.style.transition = `opacity ${duration}ms ${IOS_SHEET_EASE}`;
                bd.style.opacity = '0';
            }
        }

        const expectedProp = reduced ? 'opacity' : 'transform';

        const finish = () => {
            if (phase !== 'settling-close') {
                return;
            }
            clearSettle();
            phase = 'idle';
            currentOffset = 0;
            baseOffset = 0;

            surface.setAttribute('data-sheet-dismissed', '');
            if (bd) {
                bd.setAttribute('data-sheet-dismissed', '');
            }

            if (typeof cfg.dismiss === 'function') {
                cfg.dismiss();
            }

            cleanupTimer = setTimeout(() => {
                cleanupTimer = null;
                if (phase === 'idle') {
                    clearInlineStyles(bd);
                    currentBackdrop = null;
                }
            }, 60);
        };

        settleListener = (event) => {
            if (event.target === surface && event.propertyName === expectedProp) {
                finish();
            }
        };
        surface.addEventListener('transitionend', settleListener);
        settleTimer = setTimeout(finish, duration + 60);
    };

    const finishGesture = (cancelled, timeStamp, cfg) => {
        if (phase !== 'dragging') {
            phase = 'idle';
            return;
        }

        if (hasDragged) {
            swallowNextClick(doc);
        }

        if (cancelled) {
            snapBack();
            return;
        }

        const velocity = tracker.velocity(timeStamp);
        const flickedBack = velocity < -0.2;
        const distanceThreshold = Math.min(surfaceHeight * 0.35, 150);
        const projected = currentOffset + (velocity * PROJECTION_RATE) / (1 - PROJECTION_RATE);

        const shouldDismiss =
            !flickedBack &&
            currentOffset > 0 &&
            (currentOffset >= distanceThreshold ||
                (velocity > 0.5 && currentOffset >= 20) ||
                (velocity > 0.3 && projected >= surfaceHeight * 0.55));

        if (shouldDismiss) {
            dismissWithMotion(velocity, cfg);
        } else {
            snapBack();
        }
    };

    const beginCandidate = (target, clientX, clientY, timeStamp, cfg) => {
        if (!isActiveBreakpoint(cfg) || !isSheetOpen(cfg)) {
            return false;
        }
        if (phase === 'settling-close') {
            return false;
        }
        if (target instanceof Element && target.closest(IGNORED_SELECTOR)) {
            return false;
        }

        if (phase === 'settling-open') {
            const liveY = readCurrentTranslateY(surface);
            clearSettle();
            baseOffset = Math.max(0, liveY);
            currentOffset = baseOffset;
            surface.style.transition = 'none';
            surface.style.transform = `translate3d(0, ${baseOffset}px, 0)`;
        } else {
            baseOffset = 0;
            currentOffset = 0;
        }

        startedOnHandle = target instanceof Element && target.closest('[data-sheet-handle]') !== null;
        scrollEl = startedOnHandle ? null : findScrollableAncestor(target, surface);
        startedAtTop = !scrollEl || scrollEl.scrollTop <= 1;
        startX = clientX;
        startY = clientY;
        hasDragged = false;
        phase = 'pending';

        tracker.reset();
        tracker.add(timeStamp, clientY);

        return true;
    };

    // --- Touch listeners (matches iOS Safari / Android Chrome scroll handoff) ---
    const detachTouchDoc = () => {
        doc.removeEventListener('touchmove', onTouchMove, { capture: true });
        doc.removeEventListener('touchend', onTouchEnd, { capture: true });
        doc.removeEventListener('touchcancel', onTouchCancel, { capture: true });
    };

    const onTouchStart = (event) => {
        if (activeTouchId !== null || activePointerId !== null || event.touches.length !== 1) {
            return;
        }
        const cfg = resolveConfig();
        const touch = event.changedTouches[0];
        if (!touch) {
            return;
        }
        if (!beginCandidate(event.target, touch.clientX, touch.clientY, event.timeStamp, cfg)) {
            return;
        }
        activeTouchId = touch.identifier;
        doc.addEventListener('touchmove', onTouchMove, { capture: true, passive: false });
        doc.addEventListener('touchend', onTouchEnd, { capture: true, passive: true });
        doc.addEventListener('touchcancel', onTouchCancel, { capture: true, passive: true });
    };

    const findActiveTouch = (touchList) => {
        for (let i = 0; i < touchList.length; i++) {
            if (touchList[i].identifier === activeTouchId) {
                return touchList[i];
            }
        }
        return null;
    };

    const onTouchMove = (event) => {
        const touch = findActiveTouch(event.changedTouches);
        if (!touch) {
            return;
        }

        const cfg = resolveConfig();
        if (!isActiveBreakpoint(cfg)) {
            activeTouchId = null;
            detachTouchDoc();
            clearInlineStyles(currentBackdrop);
            phase = 'idle';
            return;
        }

        const dx = touch.clientX - startX;
        const dy = touch.clientY - startY;
        const absX = Math.abs(dx);
        const absY = Math.abs(dy);

        tracker.add(event.timeStamp, touch.clientY);

        if (phase === 'pending') {
            if (absX > absY && absX > TOUCH_SLOP) {
                activeTouchId = null;
                detachTouchDoc();
                phase = 'idle';
                return;
            }

            if (scrollEl) {
                if (dy < -TOUCH_SLOP || !startedAtTop || scrollEl.scrollTop > 1) {
                    if (absY > TOUCH_SLOP || !startedAtTop || scrollEl.scrollTop > 1) {
                        activeTouchId = null;
                        detachTouchDoc();
                        phase = 'idle';
                    }
                    return;
                }
                if (dy > 2 && absY >= absX && event.cancelable) {
                    event.preventDefault();
                }
                if (dy >= TOUCH_SLOP) {
                    enterDragging(cfg);
                    startY += TOUCH_SLOP;
                    applyDragOffset(touch.clientY - startY, prefersReducedMotion());
                }
                return;
            }

            if (absY > 2 && absY >= absX && event.cancelable) {
                event.preventDefault();
            }
            if (absY >= TOUCH_SLOP && absY >= absX) {
                if (dy < 0 && !startedOnHandle && baseOffset === 0) {
                    activeTouchId = null;
                    detachTouchDoc();
                    phase = 'idle';
                    return;
                }
                enterDragging(cfg);
                startY += Math.sign(dy) * TOUCH_SLOP;
                applyDragOffset(touch.clientY - startY, prefersReducedMotion());
            }
            return;
        }

        if (phase === 'dragging') {
            if (event.cancelable) {
                event.preventDefault();
            }
            applyDragOffset(touch.clientY - startY, prefersReducedMotion());
        }
    };

    const onTouchEnd = (event) => {
        if (!findActiveTouch(event.changedTouches)) {
            return;
        }
        const cfg = resolveConfig();
        activeTouchId = null;
        detachTouchDoc();
        finishGesture(false, event.timeStamp, cfg);
    };

    const onTouchCancel = (event) => {
        if (!findActiveTouch(event.changedTouches)) {
            return;
        }
        const cfg = resolveConfig();
        activeTouchId = null;
        detachTouchDoc();
        finishGesture(true, event.timeStamp, cfg);
    };

    // --- Pointer listeners for mouse / pen (e.g. desktop DevTools mobile view or stylus) ---
    const detachPointerDoc = () => {
        doc.removeEventListener('pointermove', onPointerMove, { capture: true });
        doc.removeEventListener('pointerup', onPointerUp, { capture: true });
        doc.removeEventListener('pointercancel', onPointerCancel, { capture: true });
    };

    const onPointerDown = (event) => {
        if (
            event.pointerType === 'touch' ||
            event.button !== 0 ||
            activePointerId !== null ||
            activeTouchId !== null
        ) {
            return;
        }

        const target = event.target;
        const onHandle = target instanceof Element && target.closest('[data-sheet-handle]') !== null;
        const onInteractive = target instanceof Element && target.closest(INTERACTIVE_SELECTOR) !== null;
        if (!onHandle && onInteractive) {
            return;
        }

        const cfg = resolveConfig();
        if (!beginCandidate(target, event.clientX, event.clientY, event.timeStamp, cfg)) {
            return;
        }

        activePointerId = event.pointerId;
        doc.addEventListener('pointermove', onPointerMove, { capture: true });
        doc.addEventListener('pointerup', onPointerUp, { capture: true });
        doc.addEventListener('pointercancel', onPointerCancel, { capture: true });
    };

    const onPointerMove = (event) => {
        if (event.pointerId !== activePointerId) {
            return;
        }

        const cfg = resolveConfig();
        if (!isActiveBreakpoint(cfg)) {
            activePointerId = null;
            detachPointerDoc();
            clearInlineStyles(currentBackdrop);
            phase = 'idle';
            return;
        }

        const coalesced = event.getCoalescedEvents?.();
        if (coalesced && coalesced.length > 0) {
            for (const sample of coalesced) {
                tracker.add(sample.timeStamp, sample.clientY);
            }
        } else {
            tracker.add(event.timeStamp, event.clientY);
        }

        const dx = event.clientX - startX;
        const dy = event.clientY - startY;
        const absX = Math.abs(dx);
        const absY = Math.abs(dy);

        if (phase === 'pending') {
            if (absX > absY && absX > MOUSE_SLOP) {
                activePointerId = null;
                detachPointerDoc();
                phase = 'idle';
                return;
            }

            if (scrollEl) {
                if (dy < -MOUSE_SLOP || !startedAtTop || scrollEl.scrollTop > 1) {
                    if (absY > MOUSE_SLOP || !startedAtTop || scrollEl.scrollTop > 1) {
                        activePointerId = null;
                        detachPointerDoc();
                        phase = 'idle';
                    }
                    return;
                }
                if (dy >= MOUSE_SLOP) {
                    enterDragging(cfg);
                    startY += MOUSE_SLOP;
                    doc.getSelection()?.removeAllRanges();
                    try {
                        surface.setPointerCapture(event.pointerId);
                    } catch {}
                    applyDragOffset(event.clientY - startY, prefersReducedMotion());
                }
                return;
            }

            if (absY >= MOUSE_SLOP && absY >= absX) {
                if (dy < 0 && !startedOnHandle && baseOffset === 0) {
                    activePointerId = null;
                    detachPointerDoc();
                    phase = 'idle';
                    return;
                }
                enterDragging(cfg);
                startY += Math.sign(dy) * MOUSE_SLOP;
                doc.getSelection()?.removeAllRanges();
                try {
                    surface.setPointerCapture(event.pointerId);
                } catch {}
                applyDragOffset(event.clientY - startY, prefersReducedMotion());
            }
            return;
        }

        if (phase === 'dragging') {
            applyDragOffset(event.clientY - startY, prefersReducedMotion());
        }
    };

    const onPointerUp = (event) => {
        if (event.pointerId !== activePointerId) {
            return;
        }
        const cfg = resolveConfig();
        activePointerId = null;
        detachPointerDoc();
        try {
            if (surface.hasPointerCapture?.(event.pointerId)) {
                surface.releasePointerCapture(event.pointerId);
            }
        } catch {}
        finishGesture(false, event.timeStamp, cfg);
    };

    const onPointerCancel = (event) => {
        if (event.pointerId !== activePointerId) {
            return;
        }
        const cfg = resolveConfig();
        activePointerId = null;
        detachPointerDoc();
        finishGesture(true, event.timeStamp, cfg);
    };

    surface.addEventListener('touchstart', onTouchStart, { passive: true });
    surface.addEventListener('pointerdown', onPointerDown);

    return () => {
        clearSettle();
        detachTouchDoc();
        detachPointerDoc();
        surface.removeEventListener('touchstart', onTouchStart);
        surface.removeEventListener('pointerdown', onPointerDown);
        clearInlineStyles(currentBackdrop);
    };
}

export function registerSheetDragDirective(Alpine) {
    Alpine.directive('sheet-drag', (el, { expression }, { evaluateLater, cleanup }) => {
        const getConfig = expression ? evaluateLater(expression) : (cb) => cb({});
        let latest = {};

        const readConfig = () => {
            getConfig((val) => {
                latest = val || {};
            });
            return latest;
        };

        const detach = attachSheetDrag(el, readConfig);
        cleanup(detach);
    });
}
