import { createInertiaApp } from '@inertiajs/react';
import AppLayout from './Layouts/AppLayout';

const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });

createInertiaApp({
    resolve: (name) => {
        const page = pages[`./Pages/${name}.jsx`];

        // Every page gets the nav and the flash banner, unless it sets its own layout.
        page.default.layout ??= (content) => <AppLayout>{content}</AppLayout>;

        return page;
    },
});
