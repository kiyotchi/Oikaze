import { defineConfig } from 'vite';

// Oikaze SPA development companion (vite preset only).
// `npm install && npm run dev` starts the dev server, then the PHP app
// proxies nothing: point the SPA 'devServer' config at this origin.
export default defineConfig({
  server: {
    port: 5173,
    strictPort: true,
  },
  build: {
    // output matches the oikaze 'spa' config manifest path
    outDir: 'public/build',
    manifest: true,
  },
});
