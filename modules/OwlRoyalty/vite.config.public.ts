import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import path from 'path';

/**
 * Standalone storefront bundle (public pages at /owlroyalty/{slug}…).
 *
 * Unlike the admin bundle (vite.config.ts) this one does NOT externalise
 * react/react-query: the public shell is served without the dashboard SPA,
 * so no ReactJSXRuntime/ReactQuery globals exist there — externalising them
 * crashed the page ("ReactJSXRuntime is not defined"). Everything is bundled
 * in; the output is a plain IIFE the shell loads with a <script> tag.
 */
export default defineConfig({
  plugins: [react(), tailwindcss()],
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
  build: {
    outDir: path.resolve(__dirname, '../../public/assets/modules/OwlRoyalty/public'),
    emptyOutDir: true,
    manifest: true,
    lib: {
      entry: 'src/publicEntry.tsx',
      formats: ['iife'],
      name: 'OwlRoyaltyPublic',
      fileName: () => 'public.js',
    },
    rollupOptions: {
      output: {
        entryFileNames: 'js/public-[hash].js',
        assetFileNames: (assetInfo) => {
          if (/\.css$/.test(assetInfo.name ?? '')) {
            return 'css/public-[hash].css';
          }
          return 'assets/[name]-[hash][extname]';
        },
      },
    },
  },
});
