import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        port: 5179,
        strictPort: true,
        cors: true,
        origin: 'http://192.168.0.254:5179',
        hmr: {
            host: '192.168.0.254',
        },
    },
});
