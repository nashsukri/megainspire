import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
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
    progress: { color: '#D5B66C', showSpinner: false },
});
