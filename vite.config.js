import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Logos servis avec une URL versionnée (Vite::asset()).
                'resources/brand/logo-acl.svg',
                'resources/brand/logo-acl-sans-slogan.svg',
                'resources/brand/logo-acl-fond-sombre.svg',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
