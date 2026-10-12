import { describe, it, expect } from 'vitest';
import fs from 'fs';
import path from 'path';

function readResolvedCss(filePath) {
  const content = fs.readFileSync(filePath, 'utf8');
  const dir = path.dirname(filePath);
  return content.replace(/@import\s+(?:url\(['"]?([^'")]+)['"]?\)|['"]([^'"]+)['"]);?/g, (match, url1, url2) => {
    const target = url1 || url2;
    const importPath = path.resolve(dir, target);
    if (fs.existsSync(importPath)) {
      return readResolvedCss(importPath);
    }
    return '';
  });
}

describe('Status Card Width and Layout Policy', () => {
  const componentsCssPath = path.resolve(__dirname, '../../themes/default/assets/css/components.css');
  const postbitCssPath = path.resolve(__dirname, '../../themes/default/assets/css/postbit.css');
  const blogCssPath = path.resolve(__dirname, '../../themes/default/assets/css/blog.css');
  const searchCssPath = path.resolve(__dirname, '../../themes/default/assets/css/search.css');

  it('components.css defines full-width rules for .status-card without restricting max-width', () => {
    const css = readResolvedCss(componentsCssPath);

    expect(css).toContain('.status-card {');
    expect(css).toMatch(/\.status-card\s*\{[^}]*width:\s*100%;/);
    expect(css).toMatch(/\.status-card\s*\{[^}]*max-width:\s*none;/);
    expect(css).toMatch(/\.status-card\s*\{[^}]*box-sizing:\s*border-box;/);
  });

  it('postbit.css does not contain redundant .status-card declarations that conflict with components.css', () => {
    const postbitCss = fs.readFileSync(postbitCssPath, 'utf8');

    expect(postbitCss.includes('.status-card {')).toBe(false);
    expect(postbitCss.includes('.status-card--danger {')).toBe(false);
    expect(postbitCss.includes('.status-card--success {')).toBe(false);
  });

  it('components.css enforces grid-column: 1 / -1 for status cards in grids', () => {
    const css = readResolvedCss(componentsCssPath);

    expect(css).toContain('.blog-cards-grid > .status-card');
    expect(css).toContain('.results-grid > .status-card');
    expect(css).toMatch(/grid-column:\s*1\s*\/\s*-1;/);
  });

  it('.status-card--compact only modifies padding and maintains full width', () => {
    const css = readResolvedCss(componentsCssPath);

    expect(css).toMatch(/\.status-card--compact\s*\{[^}]*padding:\s*10px\s*16px;/);
    expect(css).not.toMatch(/\.status-card--compact\s*\{[^}]*max-width:\s*\d+px/);
  });

  it('.status-card--minimal provides minimal padding, compact icon wrap and maintains full width', () => {
    const css = readResolvedCss(componentsCssPath);

    expect(css).toMatch(/\.status-card--minimal\s*\{[^}]*padding:\s*6px\s*12px;/);
    expect(css).toMatch(/\.status-card--minimal\s*\{[^}]*width:\s*100%;/);
    expect(css).not.toMatch(/\.status-card--minimal\s*\{[^}]*max-width:\s*\d+px/);
  });

  it('status-card responsive styles wrap actions cleanly on small screens', () => {
    const css = readResolvedCss(componentsCssPath);

    expect(css).toMatch(/@media\s*\(max-width:\s*640px\)\s*\{[\s\S]*?\.status-card\s*\{[\s\S]*?flex-wrap:\s*wrap;/);
    expect(css).toMatch(/\.status-card__actions\s*\{[\s\S]*?flex-wrap:\s*wrap;/);
  });

  it('search.css enforces full width and box-sizing on .search-status-card', () => {
    const searchCss = readResolvedCss(searchCssPath);

    expect(searchCss).toMatch(/\.search-status-card\s*\{[^}]*width:\s*100%;/);
    expect(searchCss).toMatch(/\.search-status-card\s*\{[^}]*box-sizing:\s*border-box;/);
  });

  it('renders status card elements with correct classes and DOM hierarchy', () => {
    document.body.innerHTML = `
      <div class="blog-cards-grid">
        <div class="status-card status-card--neutral" role="status">
          <div class="status-card__icon-wrap">
            <i class="fa-solid fa-newspaper" aria-hidden="true"></i>
          </div>
          <div class="status-card__content">
            <h3 class="status-card__title">No Records Found</h3>
            <p class="status-card__message">There are no articles published yet.</p>
          </div>
          <div class="status-card__actions">
            <a href="/blog/create" class="btn btn--primary">Write First</a>
          </div>
        </div>
      </div>
    `;

    const card = document.querySelector('.status-card');
    expect(card).not.toBeNull();
    expect(card.classList.contains('status-card--neutral')).toBe(true);
    expect(card.parentElement.classList.contains('blog-cards-grid')).toBe(true);

    const title = card.querySelector('.status-card__title');
    expect(title.textContent).toBe('No Records Found');

    const actions = card.querySelector('.status-card__actions');
    expect(actions.children.length).toBe(1);
  });
});
