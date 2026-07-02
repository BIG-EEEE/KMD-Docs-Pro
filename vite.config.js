import { defineConfig } from 'vite';
import { resolve } from 'node:path';

/**
 * Vite build for KMD Docs Pro.
 *
 * Emits hashed, manifest-driven assets into /dist. PHP reads dist/manifest.json
 * (see inc/services/AssetService) to enqueue the correct hashed filenames.
 *
 * `@wordpress/*` packages (used by assets/ts/editor/**) are devDependencies
 * for their TypeScript types only — at runtime the block editor already
 * loads them as `wp-*` script handles exposing `window.wp.blocks`/
 * `window.wp.blockEditor`/etc. globals, so nothing from these packages
 * should actually be bundled (see DEPENDENCIES.md and AI_MEMORY.md D-026).
 *
 * Rollup's `output.globals` only rewrites external imports for
 * iife/umd/system output — this project's `build.rollupOptions.output`
 * stays plain ES modules (matching the existing, working `frontend` entry,
 * which must not change format), so instead `wordpressExternals()` below
 * resolves each `@wordpress/*` specifier to a small virtual module that
 * re-exports exactly the named bindings the editor bundle actually uses,
 * read off the corresponding `window.wp.*` global at runtime. Extend
 * `WORDPRESS_EXPORTS` (never a bare `import * as`) whenever a block needs a
 * symbol not already listed — a missing entry fails loudly at build time
 * (Rollup: "X is not exported by virtual module"), not silently at runtime.
 */
const WORDPRESS_EXPORTS = {
  '@wordpress/element': { global: 'element', names: [ 'createElement', 'Fragment' ] },
  '@wordpress/blocks': { global: 'blocks', names: [ 'registerBlockType' ] },
  '@wordpress/block-editor': {
    global: 'blockEditor',
    names: [ 'useBlockProps', 'useInnerBlocksProps', 'InnerBlocks', 'InspectorControls', 'RichText', 'PlainText' ],
  },
  '@wordpress/components': {
    global: 'components',
    names: [ 'PanelBody', 'TextControl', 'SelectControl', 'ToggleControl', 'RangeControl' ],
  },
  '@wordpress/i18n': { global: 'i18n', names: [ '__' ] },
};

/** @returns {import('vite').Plugin} */
function wordpressExternals() {
  const VIRTUAL_PREFIX = '\0kmd-wp-external:';

  return {
    name: 'kmd-docs-pro-wordpress-externals',
    enforce: 'pre',
    resolveId(id) {
      return Object.prototype.hasOwnProperty.call(WORDPRESS_EXPORTS, id) ? VIRTUAL_PREFIX + id : null;
    },
    load(id) {
      if (!id.startsWith(VIRTUAL_PREFIX)) {
        return null;
      }

      const specifier = id.slice(VIRTUAL_PREFIX.length);
      const { global, names } = WORDPRESS_EXPORTS[specifier];
      const bindings = names
        .map((name) => `export const ${name} = __kmdWp && __kmdWp['${name}'];`)
        .join('\n');

      return `const __kmdWp = (typeof window !== 'undefined' && window.wp && window.wp['${global}']) || undefined;\n${bindings}\n`;
    },
  };
}

export default defineConfig({
  root: resolve(__dirname),
  base: '/wp-content/plugins/kmd-docs-pro/dist/',
  plugins: [ wordpressExternals() ],
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    // Vite 5 defaults to dist/.vite/manifest.json; Services\AssetService
    // reads dist/manifest.json directly (an M1 contract), so the path is
    // pinned back to the outDir root.
    manifest: 'manifest.json',
    sourcemap: true,
    rollupOptions: {
      // frontend/frontend-style (M3), editor/editor-style (M5), and now
      // admin/admin-style (M6, assets/ts/admin + assets/scss/admin) — every
      // entry here must point at a directory that actually exists, or the
      // whole build fails outright (AI_MEMORY.md M3 notes, same class of fix
      // as the M2.5 phpcs.xml/phpstan.neon paths issue).
      input: {
        'frontend': resolve(__dirname, 'assets/ts/frontend/main.ts'),
        'frontend-style': resolve(__dirname, 'assets/scss/frontend/index.scss'),
        'editor': resolve(__dirname, 'assets/ts/editor/main.ts'),
        'editor-style': resolve(__dirname, 'assets/scss/editor/index.scss'),
        'admin': resolve(__dirname, 'assets/ts/admin/main.ts'),
        'admin-style': resolve(__dirname, 'assets/scss/admin/index.scss'),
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
