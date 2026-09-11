import { defineConfig } from 'vite';
import path from 'path';

export default defineConfig({
  root: __dirname,
  build: {
    outDir: '../../public/build',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'assets/js/core/app.js'),
        header: path.resolve(__dirname, 'assets/js/header.js'),
        postbit: path.resolve(__dirname, 'assets/js/postbit.js'),
        leaderboard: path.resolve(__dirname, 'assets/js/leaderboard.js'),
        'page-builder': path.resolve(__dirname, 'assets/js/builder/page-builder.js'),
        style: path.resolve(__dirname, 'assets/css/style.css'),
      },
    },
  },
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true,
  },
});
