import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    // Phone makers' own Android browsers run on old Chromium (Oppo A16 and the like). Without this the build writes
    // "@media (width<=500px)", which they drop with every phone rule inside it, the root font size included.
    // Newer features than these targets: postcss-legacy-fallbacks.js and invitation.css "Older browsers".
    build: {
        target: ['chrome84', 'safari14'],
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/invitation.css',
                'resources/js/invitation.js',
                'resources/js/static-cover.js',
                'resources/js/story.js',
                // Design packs (config/invitation.php > designs.*.assets)
                'resources/css/designs/mocha-glass.css',
                'resources/js/designs/mocha-glass.js',
                'resources/css/designs/botanical-cream.css',
                'resources/js/designs/botanical-cream.js',
                'resources/css/designs/palace.css',
                'resources/css/designs/rose-garden.css',
            ],
            refresh: true,
        }),
    ],
});
