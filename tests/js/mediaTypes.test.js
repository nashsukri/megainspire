import assert from 'node:assert/strict';
import { test } from 'node:test';
import { MEDIA_TYPES, mediaTypeLabel, mediaTypePlural } from '../../resources/js/lib/mediaTypes.js';

test('every admin media type has public labels', () => {
    for (const type of ['news', 'announcement', 'article', 'video', 'gallery']) {
        assert.ok(MEDIA_TYPES[type], type);
        assert.notEqual(mediaTypeLabel(type), undefined);
    }
});

test('labels are singular for badges and plural for filters', () => {
    assert.equal(mediaTypeLabel('video'), 'Video');
    assert.equal(mediaTypePlural('video'), 'Videos');
});

test('unknown types fall back to News', () => {
    assert.equal(mediaTypeLabel('podcast'), 'News');
    assert.equal(mediaTypePlural(undefined), 'News');
});
