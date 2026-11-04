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
  base: '/assets/modules/OwlPress/',
  build: {
    // Must match the module directory basename: SpaController resolves
    // /assets/modules/<dir>/.vite/manifest.json for the screen bundle.
    outDir: '../../public/assets/modules/OwlPress',
    emptyOutDir: true,
    manifest: true,
    sourcemap: true,
    lib: {
      entry: 'src/index.tsx',
      formats: ['iife'],
      name: 'OwlPressScreens',
      fileName: () => 'owlpress-nhanh-screens.[hash].js',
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
