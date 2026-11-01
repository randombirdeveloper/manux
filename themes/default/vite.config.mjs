import { defineConfig } from 'vite';
import path from 'path';
import { fileURLToPath } from 'url';
import { visualizer } from 'rollup-plugin-visualizer';
import { resolveExtensionEntries } from '../../build/extension-entries.mjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '../../');
const extensionEntries = resolveExtensionEntries(rootDir);

export default defineConfig({
  root: __dirname,
  base: '/build/',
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
    chunkSizeWarningLimit: 500,
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'assets/js/core/app.js'),
        'asset-manager': path.resolve(__dirname, 'assets/js/core/asset-manager.js'),
        header: path.resolve(__dirname, 'assets/js/header.js'),
        'mobile-bottom-bar': path.resolve(__dirname, 'assets/js/mobile-bottom-bar.js'),
        postbit: path.resolve(__dirname, 'assets/js/postbit.js'),
        leaderboard: path.resolve(__dirname, 'assets/js/leaderboard.js'),
        'page-builder': path.resolve(__dirname, 'assets/js/builder/page-builder.js'),
        'live-designer': path.resolve(__dirname, 'assets/js/builder/live-designer.js'),
        'discovery-feed': path.resolve(__dirname, 'assets/js/discovery/discovery-feed.js'),
        style: path.resolve(__dirname, 'assets/css/style.css'),
        'critical-style': path.resolve(__dirname, 'assets/css/critical.css'),
        'auth-style': path.resolve(__dirname, 'assets/css/auth.css'),
        auth: path.resolve(__dirname, 'assets/js/auth.js'),
        'debug-toolbar-style': path.resolve(__dirname, 'assets/css/debug-toolbar.css'),
        'debug-toolbar': path.resolve(__dirname, 'assets/js/debug-toolbar.js'),
        'blog-slider': path.resolve(__dirname, 'assets/js/blog-slider.js'),
        'blog-hero': path.resolve(__dirname, 'assets/js/blog-hero.js'),
        'blog-comments': path.resolve(__dirname, 'assets/js/blog-comments.js'),
        'blog-style': path.resolve(__dirname, 'assets/css/blog.css'),
        messages: path.resolve(__dirname, 'assets/js/pages/messages.js'),
        'live-designer-style': path.resolve(__dirname, 'assets/css/live-designer.css'),
        'discovery-feed-style': path.resolve(__dirname, 'assets/css/discovery-feed.css'),
        'profile-style': path.resolve(__dirname, 'assets/css/profile.css'),
        'messages-style': path.resolve(__dirname, 'assets/css/pages/messages.css'),
        'leaderboard-style': path.resolve(__dirname, 'assets/css/pages/leaderboard.css'),
        'shop-style': path.resolve(__dirname, 'assets/css/pages/shop.css'),
        'errors-style': path.resolve(__dirname, 'assets/css/pages/errors.css'),
        'admin-style': path.resolve(__dirname, 'assets/css/admin.css'),
        'admin-login-style': path.resolve(__dirname, 'assets/css/admin/login.css'),
        ...extensionEntries,
      },
      output: {
        manualChunks(id) {
          if (id.includes('node_modules')) {
            if (id.includes('lowlight') || id.includes('highlight.js')) {
              return 'vendor-syntax-highlighting';
            }
            if (id.includes('prosemirror')) {
              return 'vendor-prosemirror';
            }
            if (id.includes('@tiptap')) {
              return 'vendor-tiptap';
            }
            if (id.includes('sortablejs')) {
              return 'vendor-sortable';
            }
            if (id.includes('swiper')) {
              return 'vendor-swiper';
            }
            if (id.includes('sweetalert2')) {
              return 'vendor-sweetalert2';
            }
          }
        },
      },
    },
  },
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true,
  },
});
