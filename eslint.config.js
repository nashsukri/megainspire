import js from '@eslint/js';
import prettier from 'eslint-config-prettier';
import pluginVue from 'eslint-plugin-vue';
import globals from 'globals';

export default [
    { ignores: ['public/**', 'vendor/**', 'node_modules/**', 'storage/**', 'bootstrap/ssr/**'] },
    js.configs.recommended,
    ...pluginVue.configs['flat/recommended'],
    {
        files: ['resources/js/**/*.{js,vue}'],
        languageOptions: { globals: { ...globals.browser } },
        rules: {
            // Inertia page components are named after their file path (Pages/Public/Contact.vue).
            'vue/multi-word-component-names': 'off',
            // Rich text from InspireONE is sanitised on the server (symfony/html-sanitizer) before it reaches v-html.
            'vue/no-v-html': 'off',
        },
    },
    {
        files: ['tests/js/**/*.js', 'scripts/**/*.{js,mjs}', '*.config.js'],
        languageOptions: { globals: { ...globals.node } },
    },
    prettier,
];
