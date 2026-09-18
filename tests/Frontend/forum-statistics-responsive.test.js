import { describe, it, expect } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('Forum Statistics Responsive Container Queries and Layout', () => {
  it('defines container queries and container-type in community.css', () => {
    const cssPath = path.resolve(__dirname, '../../themes/default/assets/css/community.css');
    const css = fs.readFileSync(cssPath, 'utf8');

    expect(css).toContain('container-type: inline-size');
    expect(css).toContain('container-name: stats-container');
    expect(css).toContain('@container stats-container (max-width: 279px)');
    expect(css).toContain('@container stats-container (min-width: 280px) and (max-width: 440px)');
    expect(css).toContain('@container stats-container (min-width: 441px) and (max-width: 720px)');
    expect(css).toContain('@container stats-container (min-width: 721px)');
  });

  it('defines container queries and container-type in forum.css', () => {
    const cssPath = path.resolve(__dirname, '../../themes/default/assets/css/forum.css');
    const css = fs.readFileSync(cssPath, 'utf8');

    expect(css).toContain('container-type: inline-size');
    expect(css).toContain('container-name: stats-container');
    expect(css).toContain('@container stats-container (max-width: 279px)');
    expect(css).toContain('@container stats-container (min-width: 280px) and (max-width: 440px)');
    expect(css).toContain('@container stats-container (min-width: 441px) and (max-width: 720px)');
    expect(css).toContain('@container stats-container (min-width: 721px)');
  });

  it('contains zero comments in community.css and forum.css', () => {
    const communityCss = fs.readFileSync(path.resolve(__dirname, '../../themes/default/assets/css/community.css'), 'utf8');
    const forumCss = fs.readFileSync(path.resolve(__dirname, '../../themes/default/assets/css/forum.css'), 'utf8');

    expect(/\/\*[\s\S]*?\*\//.test(communityCss)).toBe(false);
    expect(/\/\*[\s\S]*?\*\//.test(forumCss)).toBe(false);
  });
});
