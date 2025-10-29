import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/locationFilter.js',
                'resources/js/barberServices.js',
                'resources/js/booking-flow.js',
                'resources/js/queue-status.js',
            ],
            refresh: true,
        }),
    ],
    optimizeDeps: {
        include: ['mqtt'],
    },
    define: {
        global: 'globalThis',
    },
});
