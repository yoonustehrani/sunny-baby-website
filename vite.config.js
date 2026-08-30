import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/admin.css',
                'resources/css/fonts.css',
                'resources/css/app.css',
                'resources/css/affiliate.css',
                'resources/css/theme.css',
                'resources/js/app.js',
                'resources/js/affiliate.js',
                'resources/js/photo-picker.js',
                // 'resources/js/file-manager.jsx'
            ],
            refresh: true,
        }),
        tailwindcss(),
        // react()
    ],
});
