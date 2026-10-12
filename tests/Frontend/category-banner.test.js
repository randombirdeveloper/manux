import { describe, expect, it } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

describe('Category banner preview', () => {
  it('renders and clears a safe banner URL independently from the thumbnail', () => {
    document.body.innerHTML = `
      <input id="inputCatBannerImage" value="">
      <input id="banner_file" type="file">
      <div id="catBannerPreviewBox" data-placeholder-label="Banner Preview"></div>
    `;

    const sourcePath = path.resolve(__dirname, '../../resources/assets/js/admin-categories.js');
    window.eval(fs.readFileSync(sourcePath, 'utf8'));
    document.dispatchEvent(new Event('DOMContentLoaded'));

    const input = document.getElementById('inputCatBannerImage');
    const preview = document.getElementById('catBannerPreviewBox');
    input.value = '/uploads/categories/naruto-banner.webp';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(preview.querySelector('img')?.src).toBe('http://localhost:3000/uploads/categories/naruto-banner.webp');

    input.value = '';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    expect(preview.querySelector('.admin-cat-banner-placeholder')).not.toBeNull();
    expect(preview.textContent).toContain('Banner Preview');
  });
});
