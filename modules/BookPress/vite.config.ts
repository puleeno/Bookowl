import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
  root: fileURLToPath(new URL('.', import.meta.url)),
  define: {
    'process.env.NODE_ENV': JSON.stringify('production'),
  },
  esbuild: {
    jsx: 'automatic',
    jsxImportSource: 'react',
  },
  base: '/assets/modules/BookPress/',
  build: {
    // Must match the module directory basename: SpaController resolves
    // /assets/modules/<dir>/.vite/manifest.json for the screen bundle.
    outDir: '../../public/assets/modules/BookPress',
    emptyOutDir: true,
    manifest: true,
    sourcemap: true,
    lib: {
      entry: 'src/index.tsx',
      formats: ['iife'],
      name: 'BookPressScreens',
      fileName: () => 'bookpress-nhanh-screens.[hash].js',
    },
    rollupOptions: {
      external: [
        'react',
        'react-dom',
        'react-dom/client',
        'react/jsx-runtime',
        'react/jsx-dev-runtime',
      ],
      output: {
        globals: {
          react: 'React',
          'react-dom': 'ReactDOM',
          'react-dom/client': 'ReactDOMClient',
          'react/jsx-runtime': 'ReactJSXRuntime',
          'react/jsx-dev-runtime': 'ReactJSXRuntime',
        },
      },
    },
  },
});
