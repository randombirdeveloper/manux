const fs = require('fs');
const path = require('path');

const rootDir = path.resolve(__dirname, '..');
const tokensCssPath = path.join(rootDir, 'themes/default/assets/css/tokens.css');
const outputJsonPath = path.join(rootDir, 'themes/default/assets/tokens.json');

function parseCssTokens(cssContent) {
  const tokens = {
    colors: {},
    spacing: {},
    typography: {},
    radii: {},
    shadows: {},
    transitions: {},
    misc: {},
  };

  const varRegex = /--([a-zA-Z0-9_-]+)\s*:\s*([^;]+);/g;
  let match;

  while ((match = varRegex.exec(cssContent)) !== null) {
    const key = match[1].trim();
    const value = match[2].trim();

    if (key.startsWith('color-') || key.startsWith('brand-') || key.startsWith('surface-') || key.startsWith('text-') || key.startsWith('border-')) {
      tokens.colors[key] = value;
    } else if (key.startsWith('spacing-') || key.startsWith('space-')) {
      tokens.spacing[key] = value;
    } else if (key.startsWith('font-') || key.startsWith('text-size-') || key.startsWith('leading-')) {
      tokens.typography[key] = value;
    } else if (key.startsWith('radius-') || key.startsWith('rounded-')) {
      tokens.radii[key] = value;
    } else if (key.startsWith('shadow-')) {
      tokens.shadows[key] = value;
    } else if (key.startsWith('transition-') || key.startsWith('duration-')) {
      tokens.transitions[key] = value;
    } else {
      tokens.misc[key] = value;
    }
  }

  return tokens;
}

function readCssWithImports(filePath) {
  let content = fs.readFileSync(filePath, 'utf8');
  const importRegex = /@import\s+(?:url\(['"]?|['"])([^'")]+)['"]?\)?;?/g;
  let match;
  while ((match = importRegex.exec(content)) !== null) {
    const importPath = path.resolve(path.dirname(filePath), match[1]);
    if (fs.existsSync(importPath)) {
      content += '\n' + fs.readFileSync(importPath, 'utf8');
    }
  }
  return content;
}

function buildTokens() {
  if (!fs.existsSync(tokensCssPath)) {
    throw new Error(`Tokens CSS file not found at: ${tokensCssPath}`);
  }

  const cssContent = readCssWithImports(tokensCssPath);
  const tokens = parseCssTokens(cssContent);

  fs.writeFileSync(outputJsonPath, JSON.stringify(tokens, null, 2), 'utf8');
  return { outputPath: outputJsonPath, tokenCount: Object.values(tokens).reduce((acc, cat) => acc + Object.keys(cat).length, 0) };
}

if (require.main === module) {
  try {
    const result = buildTokens();
    console.log(`Successfully built ${result.tokenCount} design tokens to ${result.outputPath}`);
  } catch (err) {
    console.error(`Token build failed:`, err);
    process.exit(1);
  }
}

module.exports = { parseCssTokens, buildTokens };
