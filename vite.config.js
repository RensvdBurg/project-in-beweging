import { defineConfig } from 'vite';
import laravel, { refreshPaths } from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/footer-nav.js',
                'resources/js/login.js',
                'resources/js/home.js',
                'resources/js/settings-page.js',
                'resources/js/account-page.js',
                'resources/js/activities.js',
                'resources/js/community.js',
                'resources/js/learn.js',
                'resources/js/friends.js',
                'resources/js/leaderboard.js',
                'resources/css/page-transition.css',
                // Rondleiding voor nieuwe gebruikers (driver.js)
                'resources/css/tour.css',
                'resources/js/tour.js',
                // Admin-dashboard (alles in de map admin/)
                'admin/resources/css/admin.css',
                'admin/resources/js/admin.js',
            ],
            refresh: [...refreshPaths, 'admin/**'],
            // Montserrat wordt bij het bouwen gedownload en lokaal meegebundeld,
            // zodat de site geen externe lettertype-CDN nodig heeft.
            fonts: [
                google('Montserrat', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
