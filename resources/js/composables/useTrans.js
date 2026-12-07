import { usePage } from '@inertiajs/vue3';

/**
 * UI string translation. English strings are used as keys (Laravel JSON convention);
 * the active locale's lang/<locale>.json is shared by HandleInertiaRequests.
 * Supports :placeholder replacement, e.g. t('Hello :name', { name: 'Aina' }).
 */
export function useTrans() {
    const page = usePage();

    const t = (key, replacements = {}) => {
        let value = page.props.translations?.[key] ?? key;
        for (const [k, v] of Object.entries(replacements)) {
            value = value.replaceAll(`:${k}`, v);
        }
        return value;
    };

    return { t };
}
