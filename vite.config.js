import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        host: true,
        port: 5173,
        strictPort: true,
        // Vite 5+ only allows localhost/127.0.0.1 as a cross-origin asset
        // request source by default (defaultAllowedOrigins in Vite itself).
        // The Laravel app served via the LAN IP (a different port, so a
        // different origin) gets its @vite/client and app.js requests
        // rejected without this - no Access-Control-Allow-Origin header,
        // so the browser blocks them and Alpine.js never starts.
        cors: true,
        hmr: {
            // Laravel's Vite plugin writes this host into the @vite asset tags
            // (public/hot). Hardcoded 'localhost' only resolves on the machine
            // running `npm run dev` - other devices on the network need the
            // LAN IP here too (same one passed to `php artisan serve --host`).
            host: '192.168.2.170',
        },
    },
});
