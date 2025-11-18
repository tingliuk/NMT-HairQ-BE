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
                'resources/js/calendar-modal.js',
                'resources/js/mqtt-config.js',
                'resources/js/mqtt-client.js',
                'resources/js/mqtt-manager.js',
                'resources/js/schedule-interactions.js',
                'resources/js/pages/schedules/schedules-calendar.js',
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
