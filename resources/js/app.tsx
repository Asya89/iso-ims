import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';

const appName = import.meta.env.VITE_APP_NAME || 'ISO IMS';

createInertiaApp({
    strictMode: true,
    pages: {
        path: './pages',
        extension: '.tsx',
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#0f4c5c',
    },
});
