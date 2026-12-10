import { readdirSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { nativephpMobile, nativephpHotFile } from './vendor/nativephp/mobile/resources/js/vite-plugin.js';

// CSS en JS komen van de website (scripts/sync-site.php zet ze in resources/css en resources/js).
// Elk bestand daar is een ingang, zodat @vite(...) in de gedeelde views precies zo werkt als op de site.
const filesIn = (dir, extension) => readdirSync(dir)
    .filter((file) => file.endsWith(extension))
    .map((file) => `${dir}/${file}`);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                ...filesIn('resources/css', '.css'),
                ...filesIn('resources/js', '.js'),
                // Admin-dashboard (ook van de site, zie scripts/sync-site.php)
                ...filesIn('admin/resources/css', '.css'),
                ...filesIn('admin/resources/js', '.js'),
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
