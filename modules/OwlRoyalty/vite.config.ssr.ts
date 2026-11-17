import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import path from 'path';

/**
 * SSR bundle: src/ssrEntry.tsx → dist-ssr/render.mjs, a single self-contained
 * ESM file Node can import with zero package resolution (react and friends
 * are bundled in, only node: builtins stay external). Run by
 * scripts/ssr-render.mjs, spawned from PHP for hybrid rendering of the
 * storefront pages.
 */
export default defineConfig({
  plugins: [react()],
  define: {
    'process.env.NODE_ENV': '"production"',
    'process.env': '{}',
    global: 'globalThis',
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  ssr: {
    // Bundle every dependency (react, react-dom/server, react-router…)
    // instead of leaving bare imports that would need node_modules at runtime.
    noExternal: true,
  },
  build: {
    ssr: path.resolve(__dirname, './src/ssrEntry.tsx'),
    outDir: path.resolve(__dirname, './dist-ssr'),
    emptyOutDir: true,
    rollupOptions: {
      output: {
        format: 'es',
        entryFileNames: 'render.mjs',
        inlineDynamicImports: true,
      },
    },
  },
});
