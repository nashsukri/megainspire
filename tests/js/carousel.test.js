import assert from 'node:assert/strict';
import { test } from 'node:test';
import { nextIndex, prevIndex, swipeDirection, wrapIndex } from '../../resources/js/lib/carousel.js';

test('indexes wrap around in both directions', () => {
    assert.equal(nextIndex(4, 5), 0);
    assert.equal(nextIndex(1, 5), 2);
    assert.equal(prevIndex(0, 5), 4);
    assert.equal(wrapIndex(-6, 5), 4);
});

test('an empty slider stays at 0', () => {
    assert.equal(nextIndex(0, 0), 0);
    assert.equal(prevIndex(0, 0), 0);
});

test('only clear horizontal drags count as swipes', () => {
    assert.equal(swipeDirection(-80, 10), 1);
    assert.equal(swipeDirection(80, 10), -1);
    assert.equal(swipeDirection(30, 0), 0);
    assert.equal(swipeDirection(-80, 120), 0);
});
