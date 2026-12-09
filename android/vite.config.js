import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { nativephpMobile, nativephpHotFile } from './vendor/nativephp/mobile/resources/js/vite-plugin.js';

// Gedeelde bestanden van de website staan in resources/site (scripts/sync-site.php).
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                // Van de website
                'resources/site/js/login.js',
            ],
            refresh: true,
            hotFile: nativephpHotFile(),
            // Montserrat lokaal meebundelen (zelfde lettertype als de site, geen CDN nodig).
            fonts: [
                google('Montserrat', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
        nativephpMobile(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
