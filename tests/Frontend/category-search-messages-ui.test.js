import { describe, it, expect } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

describe('Category Search and Messages UI Specs', () => {
  it('hides native webkit search cancel button in search.css and categories.css', () => {
    const searchCssPath = path.resolve(__dirname, '../../themes/default/assets/css/forum/search.css');
    const categoriesCssPath = path.resolve(__dirname, '../../themes/default/assets/css/forum/categories.css');

    const searchCss = fs.readFileSync(searchCssPath, 'utf8');
    const categoriesCss = fs.readFileSync(categoriesCssPath, 'utf8');

    expect(searchCss).toContain('::-webkit-search-cancel-button');
    expect(searchCss).toContain('display: none');
    expect(searchCss).toContain('-webkit-appearance: none');

    expect(categoriesCss).toContain('::-webkit-search-cancel-button');
    expect(categoriesCss).toContain('display: none');
    expect(categoriesCss).toContain('-webkit-appearance: none');
  });

  it('verifies messages.css includes header icon card and grid centered empty state icon', () => {
    const messagesCssPath = path.resolve(__dirname, '../../themes/default/assets/css/pages/messages.css');
    const messagesCss = fs.readFileSync(messagesCssPath, 'utf8');

    expect(messagesCss).toContain('.dm-sidebar-title-icon-card');
    expect(messagesCss).toContain('var(--color-primary-subtle)');

    expect(messagesCss).toContain('.dm-empty-icon-wrapper');
    expect(messagesCss).toContain('display: grid');
    expect(messagesCss).toContain('place-items: center');

    expect(messagesCss).toContain('overflow-wrap: anywhere');
    expect(messagesCss).toContain('min-width: 0');
  });

  it('verifies messages index template markup contains icon card and empty icon wrapper', () => {
    const messagesTplPath = path.resolve(__dirname, '../../themes/default/messages/index.php');
    const messagesTpl = fs.readFileSync(messagesTplPath, 'utf8');

    expect(messagesTpl).toContain('class="dm-sidebar-title-icon-card"');
    expect(messagesTpl).toContain('class="dm-empty-icon-wrapper"');
    expect(messagesTpl).toContain('class="dm-empty-icon dm-empty-icon--sm"');
  });
});
