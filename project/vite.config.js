import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // web3-global.js: standalone chunk for open-page fallback; also imported by app.js for load order
            input: ['resources/css/app.css', 'resources/js/web3-global.js', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
