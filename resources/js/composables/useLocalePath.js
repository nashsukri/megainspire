import { usePage } from '@inertiajs/vue3';
import { localizePath, unlocalizePath } from '@/lib/localePath';

/**
 * Locale-aware internal paths. English pages live at the root and Bahasa Melayu pages under /ms,
 * so internal links must keep the visitor's language: lp('/portfolio') → '/ms/portfolio'.
 */
export function useLocalePath() {
    const page = usePage();
    const prefix = () => page.props.app?.locale_prefix ?? '';

    return {
        lp: (path) => localizePath(path, prefix()),
        unlp: (path) => unlocalizePath(path, prefix()),
    };
}

export { localizePath, unlocalizePath };
