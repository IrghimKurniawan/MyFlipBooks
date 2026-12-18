import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/guest-support-chat.js',
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/flipbook.js',
                'resources/js/shared-reader.js',
                'resources/js/assigned-book-reader.js',
                'resources/js/teacher-dashboard.js',
                'resources/js/quiz-editor.js',
                'resources/js/flashcard-game.js',
                'resources/js/virtual-keyboard.js',
                'resources/js/support-chat.js',
                'resources/js/quiz-essay-grading.js',
                'resources/js/unified-support-chat.js',
            ],
            refresh: true,
        }),
    ],
});
