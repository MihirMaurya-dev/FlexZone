import { renderExerciseSvg } from './exercises/svg_library.js';

document.addEventListener('DOMContentLoaded', () => {
    const preview = document.getElementById('hero-svg-preview');
    if (preview) {
        preview.appendChild(renderExerciseSvg('svg:bb_deadlift', { alt: 'Barbell Deadlift anatomical preview' }));
    }
});
