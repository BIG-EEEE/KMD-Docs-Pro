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
    manifest: true,
    sourcemap: true,
    rollupOptions: {
      input: {
        'admin': resolve(__dirname, 'assets/ts/admin/main.ts'),
        'frontend': resolve(__dirname, 'assets/ts/frontend/main.ts'),
        'editor': resolve(__dirname, 'assets/ts/editor/main.ts'),
        'admin-style': resolve(__dirname, 'assets/scss/admin/index.scss'),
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
