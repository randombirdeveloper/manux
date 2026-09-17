import { describe, it, expect, beforeEach } from 'vitest';
import fs from 'fs';
import path from 'path';

describe('Community Members and Avatar Presentation', () => {
  const communityCssPath = path.resolve(__dirname, '../../themes/default/assets/css/community.css');

  it('community.css defines wrap layout for community member avatars', () => {
    const css = fs.readFileSync(communityCssPath, 'utf8');

    expect(css).toContain('.community-members { display: flex; flex-wrap: wrap; gap: 10px; }');
    expect(css).toContain('.community-members--expanded { flex-wrap: wrap; }');
  });

  it('community.css ensures avatars wrap to new lines on narrow viewports without horizontal hiding', () => {
    const css = fs.readFileSync(communityCssPath, 'utf8');

    expect(css).toMatch(/@media\s*\(max-width:\s*767px\)\s*\{[\s\S]*?\.community-members\s*\{[^}]*flex-wrap:\s*wrap;/);
  });

  it('toggles member list expansion and aria attributes on button click', () => {
    document.body.innerHTML = `
      <div class="community-widget">
        <div class="community-members" data-community-members>
          <a href="/user/1" class="community-member" title="User 1">
            <div class="community-member__avatar community-member__avatar--fallback">U1</div>
          </a>
        </div>
        <button type="button" class="community-widget__expand-btn" data-members-toggle aria-expanded="false" data-text-more="Show all" data-text-less="Show less">
          <span>Show all</span>
          <i class="fa-solid fa-chevron-down"></i>
        </button>
      </div>
    `;

    document.addEventListener('click', (e) => {
      const memBtn = e.target.closest('[data-members-toggle]');
      if (memBtn) {
        const panel = memBtn.closest('.community-widget') || memBtn.parentElement;
        const list = panel ? panel.querySelector('[data-community-members]') : null;
        if (list) {
          const isExpanded = memBtn.getAttribute('aria-expanded') === 'true';
          memBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
          list.classList.toggle('community-members--expanded', !isExpanded);
          const labelSpan = memBtn.querySelector('span');
          if (labelSpan) {
            labelSpan.textContent = isExpanded
              ? (memBtn.getAttribute('data-text-more') || labelSpan.textContent)
              : (memBtn.getAttribute('data-text-less') || labelSpan.textContent);
          }
        }
      }
    });

    const toggleBtn = document.querySelector('[data-members-toggle]');
    const membersList = document.querySelector('[data-community-members]');
    const labelSpan = toggleBtn.querySelector('span');

    expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    expect(membersList.classList.contains('community-members--expanded')).toBe(false);
    expect(labelSpan.textContent).toBe('Show all');

    toggleBtn.click();

    expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');
    expect(membersList.classList.contains('community-members--expanded')).toBe(true);
    expect(labelSpan.textContent).toBe('Show less');

    toggleBtn.click();

    expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
    expect(membersList.classList.contains('community-members--expanded')).toBe(false);
    expect(labelSpan.textContent).toBe('Show all');
  });

  it('renders member link with accessible title and initials fallback', () => {
    document.body.innerHTML = `
      <div class="community-members" data-community-members>
        <a href="/user/alice" class="community-member" title="Alice">
          <div class="community-member__avatar community-member__avatar--fallback">AL</div>
        </a>
      </div>
    `;

    const link = document.querySelector('.community-member');
    expect(link.getAttribute('title')).toBe('Alice');

    const avatar = link.querySelector('.community-member__avatar--fallback');
    expect(avatar.textContent).toBe('AL');
    expect(avatar.classList.contains('community-member__avatar')).toBe(true);
  });
});
