import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [vue()],
    publicDir: 'public',
    test: {
        environment: 'jsdom',
        include: ['resources/js/**/*.test.ts'],
        restoreMocks: true,
    },
});
