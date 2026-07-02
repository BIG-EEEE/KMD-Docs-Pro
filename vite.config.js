import { defineConfig } from 'vite';
import { resolve } from 'node:path';

/**
 * Vite build for KMD Docs Pro.
 *
 * Emits hashed, manifest-driven assets into /dist. PHP reads dist/manifest.json
 * (see inc/services/AssetService) to enqueue the correct hashed filenames.
 */
export default defineConfig({
  root: resolve(__dirname),
  base: '/wp-content/plugins/kmd-docs-pro/dist/',
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    // Vite 5 defaults to dist/.vite/manifest.json; Services\AssetService
    // reads dist/manifest.json directly (an M1 contract), so the path is
    // pinned back to the outDir root.
    manifest: 'manifest.json',
    sourcemap: true,
    rollupOptions: {
      // admin/main.ts, editor/main.ts, and scss/admin/ arrive with M5/M6
      // (ROADMAP.md) — an input entry pointing at a file that doesn't exist
      // yet fails the whole build, so only 'frontend'/'frontend-style' are
      // listed until those directories exist (see AI_MEMORY.md M3 notes,
      // same class of fix as the M2.5 phpcs.xml/phpstan.neon paths issue).
      input: {
        'frontend': resolve(__dirname, 'assets/ts/frontend/main.ts'),
        'frontend-style': resolve(__dirname, 'assets/scss/frontend/index.scss'),
      },
      output: {
        entryFileNames: 'js/[name].[hash].js',
        chunkFileNames: 'js/chunks/[name].[hash].js',
        assetFileNames: (info) =>
          /\.(css)$/.test(info.name ?? '')
            ? 'css/[name].[hash][extname]'
            : 'assets/[name].[hash][extname]',
      },
    },
  },
  css: {
    devSourcemap: true,
    preprocessorOptions: {
      scss: { api: 'modern-compiler' },
    },
  },
  resolve: {
    alias: {
      '@': resolve(__dirname, 'assets/ts'),
      '@scss': resolve(__dirname, 'assets/scss'),
    },
  },
});
