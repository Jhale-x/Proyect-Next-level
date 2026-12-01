import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/gestionAcademica.js',
                'resources/css/estilos-cursos.css',
                'resources/js/react/main.jsx',
                'resources/js/react/admin.jsx',
                'resources/js/react/institucional.jsx',
                'resources/js/react/admin-institucional.jsx',
                'resources/js/react/admin-users.jsx',
                'resources/js/react/admin-courses.jsx',
                'resources/js/react/utility.jsx',
            ],
            refresh: true,
        }),
        tailwindcss(),
        react(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
