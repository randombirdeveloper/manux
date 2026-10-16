import fs from 'fs';
import path from 'path';

export function resolveExtensionEntries(rootDir) {
  const root = rootDir || path.resolve(process.cwd());
  const entries = {};

  const searchDirs = [
    path.join(root, 'extensions', 'platform'),
    path.join(root, 'app', 'Modules'),
    path.join(root, 'app', 'Plugins'),
    path.join(root, 'extensions', 'official'),
    path.join(root, 'extensions', 'local'),
    path.join(root, 'extensions', 'installed'),
    path.join(root, 'themes'),
  ];

  for (const baseDir of searchDirs) {
    if (!fs.existsSync(baseDir)) {
      continue;
    }

    const items = fs.readdirSync(baseDir);
    for (const item of items) {
      const packageDir = path.join(baseDir, item);
      if (!fs.statSync(packageDir).isDirectory()) {
        continue;
      }

      const manifestPath = path.join(packageDir, 'extension.json');
      if (!fs.existsSync(manifestPath)) {
        continue;
      }

      const raw = fs.readFileSync(manifestPath, 'utf-8');
      const manifest = JSON.parse(raw);
      const assets = manifest.resources?.assets;

      if (Array.isArray(assets)) {
        for (const asset of assets) {
          if (!asset || typeof asset.path !== 'string') {
            continue;
          }
          const fullPath = path.join(packageDir, asset.path);
          if (!fs.existsSync(fullPath) || !fs.statSync(fullPath).isFile()) {
            continue;
          }
          const kind = ['style', 'css'].includes(String(asset.type).toLowerCase()) ? 'css' : 'js';
          const basename = path.basename(asset.path).replace(/\.(css|js)$/i, '');
          const name = `${manifest.id}-${kind}-${basename}`.replace(/[^a-zA-Z0-9_-]/g, '-');
          if (entries[name]) {
            throw new Error(`Duplicate extension asset handle: ${name}`);
          }
          entries[name] = fullPath;
        }
      }
    }
  }

  return entries;
}
