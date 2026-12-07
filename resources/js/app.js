import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import { reveal } from './directives/reveal';

const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    // The server already formats the full title ("Page | Mega Inspire").
    title: (title) => title || 'Mega Inspire',
    resolve: (name) => {
        const page = pages[`./Pages/${name}.vue`];
        if (!page) throw new Error(`Page not found: ${name}`);
        return page();
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .directive('reveal', reveal)
            .mount(el);
    },
    progress: { color: '#FF2B83', showSpinner: false },
});

// Client-side visits between /… and /ms/… keep the same document: keep <html lang> in step with the page
// (screen readers and the language-aware `nav:` breakpoint read it).
router.on('navigate', (event) => {
    const locale = event.detail.page.props.app?.locale;
    if (locale) document.documentElement.lang = locale;
});
