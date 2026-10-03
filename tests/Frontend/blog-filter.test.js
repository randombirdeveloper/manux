import { describe, it, expect, beforeEach } from 'vitest';
import { initBlogFilterToggle } from '../../themes/default/assets/js/blog-view.js';

describe('Blog Filter Toggle Component', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <form id="blog-filter-form" class="blog-filter-form">
        <div class="blog-filter-form__search-wrap">
          <div class="blog-filter-form__input-group">
            <div class="blog-filter-form__search-box">
              <input type="search" name="q" value="" />
            </div>
            <button type="button" class="blog-filter-toggle-btn" id="blog-filter-toggle" aria-expanded="false" aria-controls="blog-filter-fields-panel">
              <span class="blog-filter-toggle-btn__text">Filters</span>
            </button>
            <button type="submit" class="blog-filter-search-submit"></button>
          </div>
        </div>
        <div class="blog-filter-form__fields" id="blog-filter-fields-panel">
          <div class="blog-filter-field">
            <select name="sort">
              <option value="newest">Newest</option>
            </select>
          </div>
        </div>
      </form>
    `;
  });

  it('expands collapsed filter panel when toggle button is clicked', () => {
    initBlogFilterToggle(document);

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');

    expect(fieldsPanel.classList.contains('is-expanded')).toBe(false);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');

    toggleBtn.click();

    expect(fieldsPanel.classList.contains('is-expanded')).toBe(true);
    expect(toggleBtn.classList.contains('is-active')).toBe(true);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');
  });

  it('collapses expanded filter panel on subsequent click', () => {
    initBlogFilterToggle(document);

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');

    toggleBtn.click();
    expect(fieldsPanel.classList.contains('is-expanded')).toBe(true);

    toggleBtn.click();
    expect(fieldsPanel.classList.contains('is-expanded')).toBe(false);
    expect(toggleBtn.classList.contains('is-active')).toBe(false);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
  });

  it('toggles filter panel using Enter key', () => {
    initBlogFilterToggle(document);

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');

    const enterEvent = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true });
    toggleBtn.dispatchEvent(enterEvent);

    expect(fieldsPanel.classList.contains('is-expanded')).toBe(true);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');
  });

  it('toggles filter panel using Space key', () => {
    initBlogFilterToggle(document);

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');

    const spaceEvent = new KeyboardEvent('keydown', { key: ' ', bubbles: true });
    toggleBtn.dispatchEvent(spaceEvent);

    expect(fieldsPanel.classList.contains('is-expanded')).toBe(true);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');
  });

  it('handles already expanded panel gracefully', () => {
    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');
    fieldsPanel.classList.add('is-expanded');
    toggleBtn.classList.add('is-active');
    toggleBtn.setAttribute('aria-expanded', 'true');

    initBlogFilterToggle(document);

    toggleBtn.click();
    expect(fieldsPanel.classList.contains('is-expanded')).toBe(false);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('false');
  });

  it('attaches listener idempotently without double-toggling', () => {
    initBlogFilterToggle(document);
    initBlogFilterToggle(document);

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');

    toggleBtn.click();
    expect(fieldsPanel.classList.contains('is-expanded')).toBe(true);
    expect(toggleBtn.getAttribute('aria-expanded')).toBe('true');
  });

  it('closes all open custom selects when collapsing filter panel', () => {
    let closed = false;
    window.closeAllCustomSelects = () => {
      closed = true;
    };

    const toggleBtn = document.querySelector('#blog-filter-toggle');
    const fieldsPanel = document.querySelector('#blog-filter-fields-panel');
    fieldsPanel.classList.add('is-expanded');
    toggleBtn.classList.add('is-active');
    toggleBtn.setAttribute('aria-expanded', 'true');

    initBlogFilterToggle(document);
    toggleBtn.click();

    expect(fieldsPanel.classList.contains('is-expanded')).toBe(false);
    expect(closed).toBe(true);
  });

  it('returns without error when elements are missing', () => {
    document.body.innerHTML = '<div>No filters here</div>';
    expect(() => initBlogFilterToggle(document)).not.toThrow();
  });
});
