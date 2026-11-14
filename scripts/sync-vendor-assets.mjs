import { copyFileSync, mkdirSync } from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const target = path.join(root, 'public/assets/vendor');

const copies = [
  ['node_modules/htmx.org/dist/htmx.min.js', 'htmx/htmx.min.js'],
  ['node_modules/htmx.org/dist/ext/hx-head.min.js', 'htmx/hx-head.min.js'],
  ['node_modules/htmx.org/dist/ext/hx-preload.min.js', 'htmx/hx-preload.min.js'],
  ['node_modules/sweetalert2/dist/sweetalert2.min.js', 'sweetalert2/sweetalert2.min.js'],
  ['node_modules/sweetalert2/dist/sweetalert2.min.css', 'sweetalert2/sweetalert2.min.css'],
  ['node_modules/@fortawesome/fontawesome-free/css/all.min.css', 'fontawesome/css/all.min.css'],
  ['node_modules/@fortawesome/fontawesome-free/webfonts/fa-solid-900.woff2', 'fontawesome/webfonts/fa-solid-900.woff2'],
  ['node_modules/@fortawesome/fontawesome-free/webfonts/fa-regular-400.woff2', 'fontawesome/webfonts/fa-regular-400.woff2'],
  ['node_modules/@fortawesome/fontawesome-free/webfonts/fa-brands-400.woff2', 'fontawesome/webfonts/fa-brands-400.woff2'],
  ['node_modules/@fortawesome/fontawesome-free/webfonts/fa-v4compatibility.woff2', 'fontawesome/webfonts/fa-v4compatibility.woff2'],
];

for (const [source, destination] of copies) {
  const destinationPath = path.join(target, destination);
  mkdirSync(path.dirname(destinationPath), { recursive: true });
  copyFileSync(path.join(root, source), destinationPath);
}
