import { describe, it, expect, beforeEach, vi } from 'vitest';
import '../../resources/assets/js/threads-form.js';

describe('Thread Composer Client-side Interaction & Decoupled Preview', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = `
      <div class="thread-composer">
        <form id="threadForm" class="thread-composer__card">
          <input type="text" id="inputTitle" name="title" value="Test Title" />
          <select id="selectCategory" name="category_id">
            <option value="">Select Category</option>
            <option value="1" selected>General</option>
            <option value="2">Technology</option>
          </select>
          <select id="selectPrefix" name="prefix_id">
            <option value="" selected>(No Prefix)</option>
            <option value="10">Help</option>
          </select>
          <input type="checkbox" id="togglePinned" name="is_pinned" value="1" />
          <input type="checkbox" id="toggleLocked" name="is_locked" value="1" />

          <div class="wysiwyg-toolbar">
            <button type="button" class="wysiwyg-btn" data-cmd="bold">B</button>
          </div>
          <div id="editorVisual" contenteditable="true" class="wysiwyg-editor"><p>Initial content</p></div>
          <textarea id="inputContent" name="content" class="hidden"></textarea>

          <button type="button" id="btnTogglePreview" class="thread-composer__btn--preview" aria-expanded="false" aria-controls="threadPreviewPanel">
            <span id="btnTogglePreviewText">Önizle</span>
          </button>
          <button type="submit" class="thread-composer__btn--submit">Publish</button>
        </form>

        <section id="threadPreviewPanel" class="thread-composer__preview hidden" aria-hidden="true">
          <span id="previewPrefixBadge" class="hidden"><span id="previewPrefixText"></span></span>
          <span id="previewCategoryBadge"><span id="previewCategoryText">...</span></span>
          <span id="previewPinnedBadge" class="hidden">Pinned</span>
          <span id="previewLockedBadge" class="hidden">Locked</span>
          <h2 id="previewTitle">...</h2>
          <div id="previewContent">...</div>
        </section>
      </div>
    `;
  });

  it('initializes cleanly and syncs initial content to textarea without rendering preview', () => {
    window.initThreadsForm(document);

    const form = document.getElementById('threadForm');
    const inputContent = document.getElementById('inputContent');
    const previewPanel = document.getElementById('threadPreviewPanel');
    const btnTogglePreview = document.getElementById('btnTogglePreview');
    const previewContent = document.getElementById('previewContent');

    expect(form.dataset.composerInitialized).toBe('true');
    expect(inputContent.value).toContain('Initial content');
    expect(previewPanel.classList.contains('hidden')).toBe(true);
    expect(btnTogglePreview.getAttribute('aria-expanded')).toBe('false');
    // Preview should not have rendered since panel was hidden
    expect(previewContent.textContent).toBe('...');
  });

  it('toggling preview opens panel, updates aria-expanded and renders preview content', () => {
    window.initThreadsForm(document);

    const btnTogglePreview = document.getElementById('btnTogglePreview');
    const previewPanel = document.getElementById('threadPreviewPanel');
    const previewTitle = document.getElementById('previewTitle');
    const previewCategoryText = document.getElementById('previewCategoryText');
    const previewContent = document.getElementById('previewContent');

    btnTogglePreview.click();

    expect(previewPanel.classList.contains('hidden')).toBe(false);
    expect(previewPanel.getAttribute('aria-hidden')).toBe('false');
    expect(btnTogglePreview.getAttribute('aria-expanded')).toBe('true');
    expect(previewTitle.textContent).toBe('Test Title');
    expect(previewCategoryText.textContent).toBe('General');
    expect(previewContent.innerHTML).toContain('Initial content');

    // Toggle close
    btnTogglePreview.click();
    expect(previewPanel.classList.contains('hidden')).toBe(true);
    expect(previewPanel.getAttribute('aria-hidden')).toBe('true');
    expect(btnTogglePreview.getAttribute('aria-expanded')).toBe('false');
  });

  it('decouples typing when preview is closed vs open', () => {
    window.initThreadsForm(document);

    const editorVisual = document.getElementById('editorVisual');
    const inputContent = document.getElementById('inputContent');
    const previewContent = document.getElementById('previewContent');
    const btnTogglePreview = document.getElementById('btnTogglePreview');

    // Preview is closed
    editorVisual.innerHTML = '<p>Updated text while closed</p>';
    editorVisual.dispatchEvent(new Event('input'));
    vi.advanceTimersByTime(200);

    expect(inputContent.value).toContain('Updated text while closed');
    // Preview DOM still not updated because panel is closed
    expect(previewContent.textContent).toBe('...');

    // Open preview
    btnTogglePreview.click();
    expect(previewContent.innerHTML).toContain('Updated text while closed');

    // Now type while preview is open
    editorVisual.innerHTML = '<p>Live updated text</p>';
    editorVisual.dispatchEvent(new Event('input'));
    vi.advanceTimersByTime(200);

    expect(inputContent.value).toContain('Live updated text');
    expect(previewContent.innerHTML).toContain('Live updated text');
  });

  it('synchronizes textarea immediately on form submit', () => {
    window.initThreadsForm(document);

    const form = document.getElementById('threadForm');
    const editorVisual = document.getElementById('editorVisual');
    const inputContent = document.getElementById('inputContent');

    editorVisual.innerHTML = '<p>Fresh content typed right before submit</p>';
    // Submit without waiting for debounce timer
    form.dispatchEvent(new Event('submit', { cancelable: true }));

    expect(inputContent.value).toContain('Fresh content typed right before submit');
  });

  it('is idempotent: repeated calls to initThreadsForm do not duplicate listeners', () => {
    window.initThreadsForm(document);
    window.initThreadsForm(document);
    window.initThreadsForm(document);

    const btnTogglePreview = document.getElementById('btnTogglePreview');
    const previewPanel = document.getElementById('threadPreviewPanel');

    // Clicking once should open it, not toggle it 3 times (which would leave it open or closed unpredictably if duplicated)
    btnTogglePreview.click();
    expect(previewPanel.classList.contains('hidden')).toBe(false);
    expect(btnTogglePreview.getAttribute('aria-expanded')).toBe('true');
  });
});
