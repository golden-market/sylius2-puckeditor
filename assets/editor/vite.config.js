import { resolve } from 'node:path';
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

// The built files are committed: a shop installing the plugin needs neither Node nor React.
export default defineConfig(({ command }) => ({
  plugins: [react()],
  // vite-node (the parity test) does not run the React plugin's JSX transform.
  esbuild: { jsx: 'automatic' },
  oxc: { jsx: { runtime: 'automatic' } },
  define: command === 'build' ? { 'process.env.NODE_ENV': '"production"' } : {},
  build: {
    outDir: resolve(import.meta.dirname, '../../public/editor'),
    emptyOutDir: true,
    lib: {
      entry: resolve(import.meta.dirname, 'src/main.jsx'),
      name: 'GoldenMarketPuckEditorBundle',
      formats: ['iife'],
      fileName: () => 'puck-editor.js',
      cssFileName: 'puck-editor',
    },
  },
}));
