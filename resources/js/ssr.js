import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { renderToString } from '@vue/server-renderer';
import { createSSRApp, h } from 'vue';
import { reveal } from './directives/reveal';

const pages = import.meta.glob('./Pages/**/*.vue');

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => title || 'Mega Inspire',
        resolve: (name) => pages[`./Pages/${name}.vue`](),
        setup({ App, props, plugin }) {
            return createSSRApp({ render: () => h(App, props) })
                .use(plugin)
                .directive('reveal', reveal);
        },
    }),
);
