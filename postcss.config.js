import autoprefixer from 'autoprefixer';
import tailwindcss from 'tailwindcss';
import legacyFallbacks from './postcss-legacy-fallbacks.js';

export default {
    plugins: [tailwindcss(), legacyFallbacks(), autoprefixer()],
};
