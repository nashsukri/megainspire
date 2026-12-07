/**
 * Pure helpers for bilingual paths (English at /, Bahasa Melayu under a prefix such as /ms).
 * No imports, so they can be unit tested with `node --test` (see tests/js).
 */

/** lp('/portfolio', '/ms') → '/ms/portfolio'. External URLs, anchors, /admin and prefixed paths are unchanged. */
export function localizePath(path, prefix) {
    if (!prefix || typeof path !== 'string' || !path.startsWith('/') || path.startsWith('//')) return path;
    if (path === prefix || path.startsWith(`${prefix}/`) || path.startsWith(`${prefix}?`)) return path;
    if (path === '/admin' || path.startsWith('/admin/')) return path;
    if (path.startsWith('/?')) return `${prefix}${path.slice(1)}`;
    return path === '/' ? prefix : `${prefix}${path}`;
}

/** Strips the locale prefix: unlocalizePath('/ms/portfolio', '/ms') → '/portfolio'. */
export function unlocalizePath(path, prefix) {
    if (!prefix || typeof path !== 'string') return path;
    if (path === prefix) return '/';
    if (path.startsWith(`${prefix}?`)) return `/${path.slice(prefix.length)}`;
    return path.startsWith(`${prefix}/`) ? path.slice(prefix.length) : path;
}
