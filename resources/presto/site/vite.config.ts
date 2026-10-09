import { defineConfig } from 'vite'
import solidPlugin from 'vite-plugin-solid'

export default defineConfig({
  plugins: [solidPlugin()],
  build: {
    lib: {
      entry: './src/islands/index.ts',
      formats: ['iife'],
      name: 'BookOwlIslands',
      fileName: 'bookowl-islands.js'
    },
    rollupOptions: {
      // Externalize solid-js if we want to keep it separate, or leave it blank to bundle
      external: [],
      output: {
        // In IIFE format, we define the global variable name
        globals: {}
      }
    },
    target: 'esnext',
    outDir: '../../public/site/js/islands',
    emptyOutDir: true
  },
  server: {
    port: 3000,
    proxy: {
      '/api': {
        target: 'http://localhost:8000',
        changeOrigin: true,
        rewrite: (path) => path.replace(/^\/api/, ''),
      },
    },
  },
})