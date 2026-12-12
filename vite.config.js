/// <reference types="vitest" />
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    test: {
        environment: 'jsdom',
        globals: true,
        include: ['resources/js/__tests__/**/*.test.js'],
        setupFiles: ['resources/js/__tests__/setup.js'],
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/management.css',
                'resources/css/portal.css',
                'resources/css/public-profile.css',
                'resources/js/app.js',
                'resources/js/spa/main.js',
                'resources/js/public-profile.js',
                'resources/js/public-campaign.js',
                'resources/js/portal/main.js',
                // Role apps beside the current app (/#/): /staff, /admin, /coach
                'resources/css/apps.css',
                'resources/js/apps/staff/main.js',
                'resources/js/apps/admin/main.js',
                'resources/js/apps/coach/main.js',
                // v2: the redesigned apps (resources/js/v2), beside everything above
                'resources/js/v2/common/v2.css',
                'resources/js/v2/staff/main.js',
                'resources/js/v2/admin/main.js',
                'resources/js/v2/coach/main.js',
                'resources/js/v2/member/main.js',
            ],
            refresh: true,
        }),
        vue(),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
