import { defineConfig } from 'vite';
import path from 'path';
import { fileURLToPath } from 'url';
import { visualizer } from 'rollup-plugin-visualizer';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

export default defineConfig({
  root: __dirname,
  plugins: [
    process.env.ANALYZE === 'true'
      ? visualizer({
          filename: path.resolve(__dirname, '../../storage/framework/cache/bundle-stats.html'),
          open: false,
          gzipSize: true,
          brotliSize: true,
        })
      : null,
  ].filter(Boolean),
  build: {
    outDir: '../../public/build',
    emptyOutDir: false,
    manifest: true,
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'assets/js/core/app.js'),
        header: path.resolve(__dirname, 'assets/js/header.js'),
        postbit: path.resolve(__dirname, 'assets/js/postbit.js'),
        leaderboard: path.resolve(__dirname, 'assets/js/leaderboard.js'),
        'page-builder': path.resolve(__dirname, 'assets/js/builder/page-builder.js'),
        'live-designer': path.resolve(__dirname, 'assets/js/builder/live-designer.js'),
        'discovery-feed': path.resolve(__dirname, 'assets/js/discovery/discovery-feed.js'),
        style: path.resolve(__dirname, 'assets/css/style.css'),
        'auth-style': path.resolve(__dirname, 'assets/css/auth.css'),
        auth: path.resolve(__dirname, 'assets/js/auth.js'),
        'debug-toolbar-style': path.resolve(__dirname, 'assets/css/debug-toolbar.css'),
        'debug-toolbar': path.resolve(__dirname, 'assets/js/debug-toolbar.js'),
      },
    },
  },
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true,
  },
});
