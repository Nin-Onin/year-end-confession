import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    build: {
        // Vite's own default needs Safari 16.4. The site supports iOS 15 and Chrome 100.
        // Keep "browserslist" in package.json the same as this list.
        target: ['chrome100', 'safari15', 'ios15'],
    },
    server: {
        // Without this, Vite may use the address [::1], which a security policy can't name.
        host: 'localhost',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
