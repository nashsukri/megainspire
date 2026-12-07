import assert from 'node:assert/strict';
import { test } from 'node:test';
import { localizePath, unlocalizePath } from '../../resources/js/lib/localePath.js';

test('English pages keep their paths', () => {
    assert.equal(localizePath('/portfolio', ''), '/portfolio');
    assert.equal(localizePath('/', ''), '/');
});

test('Bahasa Melayu paths are prefixed once', () => {
    assert.equal(localizePath('/', '/ms'), '/ms');
    assert.equal(localizePath('/portfolio', '/ms'), '/ms/portfolio');
    assert.equal(localizePath('/portfolio?division=events', '/ms'), '/ms/portfolio?division=events');
    assert.equal(localizePath('/?ref=x', '/ms'), '/ms?ref=x');
    assert.equal(localizePath('/ms/portfolio', '/ms'), '/ms/portfolio');
    assert.equal(localizePath('/ms', '/ms'), '/ms');
});

test('paths that must not be localised are unchanged', () => {
    for (const path of ['https://main.bcl.my/e/x', '//cdn.example.com/a.png', '#main', 'mailto:a@b.c', '/admin', '/admin/login', null, undefined]) {
        assert.equal(localizePath(path, '/ms'), path);
    }
    // "/msfoo" is an English page, not a Bahasa Melayu one.
    assert.equal(localizePath('/msfoo', '/ms'), '/ms/msfoo');
});

test('prefix is stripped for comparisons', () => {
    assert.equal(unlocalizePath('/ms', '/ms'), '/');
    assert.equal(unlocalizePath('/ms/events/past', '/ms'), '/events/past');
    assert.equal(unlocalizePath('/ms?page=2', '/ms'), '/?page=2');
    assert.equal(unlocalizePath('/msfoo', '/ms'), '/msfoo');
    assert.equal(unlocalizePath('/events', ''), '/events');
});
