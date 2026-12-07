import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createVuetify } from 'vuetify';
import * as components from 'vuetify/components';
import * as directives from 'vuetify/directives';
import 'vuetify/styles';
import '@mdi/font/css/materialdesignicons.css';

const vuetify = createVuetify({
    components,
    directives,
    theme: {
        defaultTheme: 'bakeryLight',
        themes: {
            bakeryLight: {
                dark: false,
                colors: {
                    primary: '#6E0D25',
                    secondary: '#3B0714',
                    accent: '#E8CFA9',
                    cocoa: '#7A4930',
                    chocolate: '#4A2110',
                    deep: '#3B0714',
                    background: '#F4EFEA',
                    surface: '#FFFFFF',
                    error: '#6E0D25',
                    warning: '#E8CFA9',
                    info: '#3B0714',
                    success: '#7A4930',
                    'on-primary': '#FFFFFF',
                    'on-secondary': '#FFFFFF',
                    'on-accent': '#3B0714',
                    'on-cocoa': '#FFFFFF',
                    'on-chocolate': '#FFFFFF',
                    'on-deep': '#FFFFFF',
                    'on-background': '#3B0714',
                    'on-surface': '#3B0714',
                    'on-error': '#FFFFFF',
                    'on-warning': '#3B0714',
                    'on-info': '#FFFFFF',
                    'on-success': '#FFFFFF',
                },
            },
        },
    },
});

createInertiaApp({
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(vuetify)
            .mount(el);
    },
});