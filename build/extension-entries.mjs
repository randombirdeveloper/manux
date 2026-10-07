import fs from 'fs';
import path from 'path';

export function resolveExtensionEntries(rootDir) {
  const root = rootDir || path.resolve(process.cwd());
  const entries = {};

  const searchDirs = [
    path.join(root, 'extensions', 'platform'),
    path.join(root, 'app', 'Modules'),
    path.join(root, 'app', 'Plugins'),
    path.join(root, 'plugins'),
    path.join(root, 'extensions', 'official'),
    path.join(root, 'extensions'),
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

      if (assets && typeof assets === 'object') {
        if (Array.isArray(assets.js)) {
          for (const relJs of assets.js) {
            const fullJs = path.join(packageDir, relJs);
            if (fs.existsSync(fullJs)) {
              const cleanRel = relJs.replace(/^Resources\/assets\//, '').replace(/\.js$/, '').replace(/[\/\\]/g, '-');
              const name = `${manifest.id}-${cleanRel}`;
              entries[name] = fullJs;
            }
          }
        }
        if (Array.isArray(assets.css)) {
          for (const relCss of assets.css) {
            const fullCss = path.join(packageDir, relCss);
            if (fs.existsSync(fullCss)) {
              const cleanRel = relCss.replace(/^Resources\/assets\//, '').replace(/\.css$/, '').replace(/[\/\\]/g, '-');
              let name = `${manifest.id}-${cleanRel}`;
              if (entries[name]) {
                name = `${name}-style`;
              }
              entries[name] = fullCss;
            }
          }
        }
      }
    }
  }

  return entries;
}
