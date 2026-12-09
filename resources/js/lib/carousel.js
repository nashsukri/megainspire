/** Index helpers for the homepage hero slider (wrap around in both directions). */

export function wrapIndex(index, count) {
    if (!count) return 0;
    return ((index % count) + count) % count;
}

export function nextIndex(index, count) {
    return wrapIndex(index + 1, count);
}

export function prevIndex(index, count) {
    return wrapIndex(index - 1, count);
}

/** Swipe direction from a horizontal drag: 1 = next, -1 = previous, 0 = not a swipe. */
export function swipeDirection(deltaX, deltaY, threshold = 50) {
    if (Math.abs(deltaX) < threshold || Math.abs(deltaX) < Math.abs(deltaY)) return 0;
    return deltaX < 0 ? 1 : -1;
}
