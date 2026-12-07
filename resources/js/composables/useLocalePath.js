import { usePage } from '@inertiajs/vue3';

/**
 * Locale-aware internal paths. English pages live at the root and Bahasa Melayu pages under /ms,
 * so internal links must keep the visitor's language: lp('/portfolio') → '/ms/portfolio'.
 * External URLs, anchors, /admin and already-prefixed paths are returned unchanged.
 */
export function localizePath(path, prefix) {
    if (!prefix || typeof path !== 'string' || !path.startsWith('/') || path.startsWith('//')) return path;
    if (path === prefix || path.startsWith(`${prefix}/`) || path.startsWith(`${prefix}?`)) return path;
    if (path === '/admin' || path.startsWith('/admin/')) return path;
    return path === '/' ? prefix : `${prefix}${path}`;
}

/** Strips the locale prefix, e.g. for comparing the current page with navigation links. */
export function unlocalizePath(path, prefix) {
    if (!prefix || typeof path !== 'string') return path;
    if (path === prefix) return '/';
    return path.startsWith(`${prefix}/`) || path.startsWith(`${prefix}?`) ? path.slice(prefix.length) || '/' : path;
}

export function useLocalePath() {
    const page = usePage();
    const prefix = () => page.props.app?.locale_prefix ?? '';

    return {
        lp: (path) => localizePath(path, prefix()),
        unlp: (path) => unlocalizePath(path, prefix()),
    };
}
