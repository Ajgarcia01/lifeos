/**
 * Safari on iOS ignores `user-scalable=no`, so pinch-zoom is blocked here to
 * keep Life OS feeling like an installed app (double-tap zoom is handled by
 * `touch-action: manipulation` in app.css).
 */
export function preventPageZoom(): void {
    if (typeof document === 'undefined') {
        return;
    }

    const block = (event: Event) => event.preventDefault();

    for (const type of ['gesturestart', 'gesturechange', 'gestureend']) {
        document.addEventListener(type, block, { passive: false });
    }

    document.addEventListener(
        'touchmove',
        (event: TouchEvent) => {
            if (event.touches.length > 1) {
                event.preventDefault();
            }
        },
        { passive: false },
    );
}
