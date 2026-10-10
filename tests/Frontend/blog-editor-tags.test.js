import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createBlogTagPreview } from '../../themes/default/assets/js/blog-editor/BlogEditorTagPreview.js';

function createTagsWidgetMarkup(initialTags = '') {
  return `
    <div data-blog-editor="true">
      <div class="blog-widget blog-widget--editor blog-widget--tags"
           data-blog-tags-widget="true"
           data-remove-label="Etiketi sil"
           data-move-left-label="Sola taşı"
           data-move-right-label="Sağa taşı"
           data-empty-label="Henüz etiket eklenmedi"
           data-count-pattern=":count etiket">
        <div class="blog-widget__header">
          <h3 class="blog-widget__title"><i class="fa-solid fa-tags"></i> Etiketler</h3>
          <span class="blog-tag-count" id="blog-tag-count"></span>
        </div>
        <div class="blog-tag-preview-panel" id="blog-tag-preview-panel">
          <div class="blog-tag-preview-list" id="blog-tag-preview-list" role="list"></div>
          <div class="blog-tag-preview-empty" id="blog-tag-preview-empty">
            <span class="blog-tag-preview-empty-text">Henüz etiket eklenmedi</span>
          </div>
        </div>
        <div class="blog-tag-input-wrap">
          <input type="text" name="tags" id="article-tags" value="${initialTags}" class="blog-form-input" />
        </div>
        <div class="blog-tag-toolbar">
          <p class="blog-form-help blog-tag-help">Virgülle ayırarak etiket ekleyin.</p>
          <button type="button" class="blog-tag-clear-btn" id="blog-tag-clear-btn">Tümünü Temizle</button>
        </div>
      </div>
    </div>
  `;
}

describe('Blog Editor Tag Preview System', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('renders existing tags as interactive chips on initialization', () => {
    document.body.innerHTML = createTagsWidgetMarkup('php, laravel, vue');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    const tagPreview = createBlogTagPreview({ editor, input, onDirty });

    expect(tagPreview).not.toBeNull();
    const chips = document.querySelectorAll('.blog-tag-chip');
    expect(chips.length).toBe(3);
    expect(chips[0].querySelector('.blog-tag-chip__text').textContent).toBe('php');
    expect(chips[1].querySelector('.blog-tag-chip__text').textContent).toBe('laravel');
    expect(chips[2].querySelector('.blog-tag-chip__text').textContent).toBe('vue');

    const countBadge = document.querySelector('#blog-tag-count');
    expect(countBadge.textContent).toBe('3 etiket');
    expect(document.querySelector('#blog-tag-preview-panel').classList.contains('has-tags')).toBe(true);
  });

  it('dynamically updates chips when separated by comma in input', () => {
    document.body.innerHTML = createTagsWidgetMarkup('');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    expect(document.querySelectorAll('.blog-tag-chip').length).toBe(0);
    expect(document.querySelector('#blog-tag-count').textContent).toBe('0 etiket');

    input.value = 's, s, s, s,';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    const chips = document.querySelectorAll('.blog-tag-chip');
    expect(chips.length).toBe(1);
    expect(chips[0].querySelector('.blog-tag-chip__text').textContent).toBe('s');

    input.value = 'technology, science, art';
    input.dispatchEvent(new Event('input', { bubbles: true }));

    const updatedChips = document.querySelectorAll('.blog-tag-chip');
    expect(updatedChips.length).toBe(3);
    expect(updatedChips[0].querySelector('.blog-tag-chip__text').textContent).toBe('technology');
    expect(updatedChips[1].querySelector('.blog-tag-chip__text').textContent).toBe('science');
    expect(updatedChips[2].querySelector('.blog-tag-chip__text').textContent).toBe('art');
    expect(document.querySelector('#blog-tag-count').textContent).toBe('3 etiket');
  });

  it('deletes a tag when clicked from the preview chips', () => {
    document.body.innerHTML = createTagsWidgetMarkup('alpha, beta, gamma');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    const betaRemoveBtn = document.querySelectorAll('.blog-tag-chip')[1].querySelector('[data-action="remove"]');
    betaRemoveBtn.click();

    expect(onDirty).toHaveBeenCalled();
    expect(input.value).toBe('alpha, gamma');

    const chips = document.querySelectorAll('.blog-tag-chip');
    expect(chips.length).toBe(2);
    expect(chips[0].querySelector('.blog-tag-chip__text').textContent).toBe('alpha');
    expect(chips[1].querySelector('.blog-tag-chip__text').textContent).toBe('gamma');
    expect(document.querySelector('#blog-tag-count').textContent).toBe('2 etiket');
  });

  it('deletes a tag when clicking directly on the tag chip body', () => {
    document.body.innerHTML = createTagsWidgetMarkup('first, second');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    const firstChip = document.querySelectorAll('.blog-tag-chip')[0];
    firstChip.click();

    expect(onDirty).toHaveBeenCalled();
    expect(input.value).toBe('second');
    expect(document.querySelectorAll('.blog-tag-chip').length).toBe(1);
  });

  it('reorders tags using move-left and move-right action buttons', () => {
    document.body.innerHTML = createTagsWidgetMarkup('itemA, itemB, itemC');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    const chipB = document.querySelectorAll('.blog-tag-chip')[1];
    const moveLeftBtn = chipB.querySelector('[data-action="move-left"]');
    expect(moveLeftBtn).not.toBeNull();
    moveLeftBtn.click();

    expect(onDirty).toHaveBeenCalled();
    expect(input.value).toBe('itemB, itemA, itemC');

    const reorderedChips = document.querySelectorAll('.blog-tag-chip');
    expect(reorderedChips[0].querySelector('.blog-tag-chip__text').textContent).toBe('itemB');
    expect(reorderedChips[1].querySelector('.blog-tag-chip__text').textContent).toBe('itemA');
    expect(reorderedChips[2].querySelector('.blog-tag-chip__text').textContent).toBe('itemC');

    const chipBNew = document.querySelectorAll('.blog-tag-chip')[0];
    const moveRightBtn = chipBNew.querySelector('[data-action="move-right"]');
    expect(moveRightBtn).not.toBeNull();
    moveRightBtn.click();

    expect(input.value).toBe('itemA, itemB, itemC');
  });

  it('reorders tags using drag and drop events', () => {
    document.body.innerHTML = createTagsWidgetMarkup('tag1, tag2, tag3');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    const chips = document.querySelectorAll('.blog-tag-chip');
    const dragSource = chips[2];
    const dropTarget = chips[0];

    const dataTransfer = {
      effectAllowed: '',
      dropEffect: '',
      setData: vi.fn(),
      getData: vi.fn(),
    };

    const dragStartEvent = new Event('dragstart', { bubbles: true });
    dragStartEvent.dataTransfer = dataTransfer;
    dragSource.dispatchEvent(dragStartEvent);

    expect(dragSource.classList.contains('is-dragging')).toBe(true);

    const dragOverEvent = new Event('dragover', { bubbles: true, cancelable: true });
    dragOverEvent.dataTransfer = dataTransfer;
    dropTarget.dispatchEvent(dragOverEvent);

    expect(dragOverEvent.defaultPrevented).toBe(true);
    expect(dropTarget.classList.contains('is-drag-over')).toBe(true);

    const dropEvent = new Event('drop', { bubbles: true, cancelable: true });
    dropEvent.dataTransfer = dataTransfer;
    dropTarget.dispatchEvent(dropEvent);

    expect(dropEvent.defaultPrevented).toBe(true);
    expect(onDirty).toHaveBeenCalled();
    expect(input.value).toBe('tag3, tag1, tag2');

    const updatedChips = document.querySelectorAll('.blog-tag-chip');
    expect(updatedChips[0].querySelector('.blog-tag-chip__text').textContent).toBe('tag3');
    expect(updatedChips[1].querySelector('.blog-tag-chip__text').textContent).toBe('tag1');
    expect(updatedChips[2].querySelector('.blog-tag-chip__text').textContent).toBe('tag2');
  });

  it('commits a tag on Enter keydown in the input without submitting the form', () => {
    document.body.innerHTML = createTagsWidgetMarkup('apple');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    input.value = 'apple, banana';
    const enterEvent = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
    input.dispatchEvent(enterEvent);

    expect(enterEvent.defaultPrevented).toBe(true);
    expect(input.value).toBe('apple, banana, ');

    const chips = document.querySelectorAll('.blog-tag-chip');
    expect(chips.length).toBe(2);
    expect(chips[1].querySelector('.blog-tag-chip__text').textContent).toBe('banana');
  });

  it('clears all tags when clicking the clear all button', () => {
    document.body.innerHTML = createTagsWidgetMarkup('react, solid, svelte');
    const editor = document.querySelector('[data-blog-editor="true"]');
    const input = document.querySelector('#article-tags');
    const onDirty = vi.fn();

    createBlogTagPreview({ editor, input, onDirty });

    const clearBtn = document.querySelector('#blog-tag-clear-btn');
    clearBtn.click();

    expect(onDirty).toHaveBeenCalled();
    expect(input.value).toBe('');
    expect(document.querySelectorAll('.blog-tag-chip').length).toBe(0);
    expect(document.querySelector('#blog-tag-count').textContent).toBe('0 etiket');
    expect(document.querySelector('#blog-tag-preview-panel').classList.contains('has-tags')).toBe(false);
  });
});
