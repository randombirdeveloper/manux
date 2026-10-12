import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import {
  RichEditorInstance,
  initRichEditors,
  ForumUnderline,
  ForumSpoiler,
  ForumEmbed,
  ForumMention,
} from '../../app/Plugins/RichEditorPlugin/Resources/assets/js/rich-editor.js';

if (typeof Range !== 'undefined') {
  Range.prototype.getClientRects = Range.prototype.getClientRects || (() => []);
  Range.prototype.getBoundingClientRect = Range.prototype.getBoundingClientRect || (() => ({
    top: 0, bottom: 0, left: 0, right: 0, width: 0, height: 0, x: 0, y: 0,
  }));
}
if (typeof Element !== 'undefined') {
  Element.prototype.getClientRects = Element.prototype.getClientRects || (() => []);
}

describe('RichEditor V2 Frontend Component', () => {
  beforeEach(() => {
    document.head.innerHTML = '<meta name="csrf-token" content="test-token">';
    document.body.innerHTML = '';
    window.Swal = undefined;
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.clearAllTimers();
    vi.useRealTimers();
    vi.restoreAllMocks();
  });

  function createEditorMarkup(id, initialContent = '', props = {}) {
    const minHeight = props.minHeight || '220px';
    const previewUrl = props.previewUrl || '/api/v1/markdown/preview';
    return `
      <div class="rich-editor-container"
        data-rich-editor="true"
        id="${id}"
        data-preview-url="${previewUrl}"
        data-upload-url="/api/v1/attachments"
        data-import-url="/api/v1/attachments/import"
        data-mention-url="/api/v1/users/mention-search"
        data-emoji-url="/api/v1/emojis"
        data-active-tab="visual"
        data-i18n='{"bold":"Bold","italic":"Italic","heading":"Heading","format_paragraph":"Paragraph (Normal)","preview_ready":"Ready","synced":"Synced","syncing":"Syncing","mode_visual":"Visual","mode_markdown":"Markdown","mode_preview":"Preview","words":"words","characters":"chars"}'>
        <input type="hidden" name="content_format" value="markdown_v1" data-rich-editor-format="true">
        <div class="rich-editor-toolbar" data-rich-editor-toolbar="true">
          <div class="rich-editor-toolbar-left">
            <button type="button" class="rich-editor-tool-btn" data-action="bold">B</button>
            <button type="button" class="rich-editor-tool-btn" data-action="italic">I</button>
            <button type="button" class="rich-editor-tool-btn" data-action="underline">U</button>
            <div class="rich-editor-dropdown" data-rich-editor-dropdown="heading">
              <button type="button" class="rich-editor-dropdown-btn" data-dropdown-trigger="heading">
                <span data-heading-label="true">Paragraph (Normal)</span>
              </button>
              <div class="rich-editor-dropdown-menu" data-dropdown-menu="heading">
                <button type="button" class="rich-editor-dropdown-item" data-action="format-p">P</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="format-h1">H1</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="format-h2">H2</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="format-h3">H3</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="format-h4">H4</button>
              </div>
            </div>
            <button type="button" class="rich-editor-tool-btn" data-action="heading-2">H2</button>
            <button type="button" class="rich-editor-tool-btn" data-action="quote">Quote</button>
            <button type="button" class="rich-editor-tool-btn" data-action="code">Code</button>
            <button type="button" class="rich-editor-tool-btn" data-action="bullet-list">UL</button>
            <button type="button" class="rich-editor-tool-btn" data-action="ordered-list">OL</button>
            <button type="button" class="rich-editor-tool-btn" data-action="task-list">Tasks</button>
            <div class="rich-editor-dropdown" data-rich-editor-dropdown="align">
              <button type="button" class="rich-editor-tool-btn" data-dropdown-trigger="align">
                <i class="fa-solid fa-align-left" data-align-icon="true"></i>
              </button>
              <div class="rich-editor-dropdown-menu rich-editor-dropdown-menu--compact" data-dropdown-menu="align">
                <button type="button" class="rich-editor-dropdown-item" data-action="align-left">Left</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="align-center">Center</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="align-right">Right</button>
                <button type="button" class="rich-editor-dropdown-item" data-action="align-justify">Justify</button>
              </div>
            </div>
          </div>
          <div class="rich-editor-toolbar-right">
            <div class="rich-editor-tabs" role="tablist">
              <button type="button" class="rich-editor-tab-btn is-active" data-rich-editor-tab="visual" role="tab" aria-selected="true">Visual</button>
              <button type="button" class="rich-editor-tab-btn" data-rich-editor-tab="markdown" role="tab" aria-selected="false">Markdown</button>
              <button type="button" class="rich-editor-tab-btn" data-rich-editor-tab="preview" role="tab" aria-selected="false">Preview</button>
            </div>
          </div>
        </div>
        <div class="rich-editor-body">
          <div class="rich-editor-split-grid" data-rich-editor-grid="true">
            <div class="rich-editor-pane rich-editor-pane--visual is-active" data-pane="visual" data-rich-editor-pane="visual">
              <div class="rich-editor-visual-surface" style="min-height: ${minHeight};" data-rich-editor-visual="true" data-rich-editor-surface="true" tabindex="0"></div>
            </div>
            <div class="rich-editor-pane rich-editor-pane--markdown hidden" data-pane="markdown" data-rich-editor-pane="markdown">
              <textarea name="content" class="rich-editor-source-textarea" style="min-height: ${minHeight};" data-rich-editor-source="true" data-rich-editor-surface="true">${initialContent}</textarea>
            </div>
            <div class="rich-editor-pane rich-editor-pane--preview hidden" data-pane="preview" data-rich-editor-pane="preview">
              <div class="rich-editor-preview-surface" style="min-height: ${minHeight};" data-rich-editor-preview="true">
                <div class="rich-editor-preview-placeholder"><span>Preview Empty</span></div>
              </div>
            </div>
          </div>
        </div>
        <div class="rich-editor-footer">
          <div class="rich-editor-footer-left">
            <span class="rich-editor-chip rich-editor-chip--mode"><span data-rich-editor-mode-label="true">Visual</span></span>
            <span class="rich-editor-chip rich-editor-chip--status" data-preview-status="ready">
              <span class="rich-editor-indicator" data-status="ready" data-preview-indicator="true"></span>
              <span data-preview-status-text="true">Synced</span>
            </span>
          </div>
          <div class="rich-editor-footer-right">
            <span class="rich-editor-chip rich-editor-chip--counter" data-count-words="0">0 words</span>
            <span class="rich-editor-chip rich-editor-chip--counter" data-count-chars="0">0 chars</span>
          </div>
        </div>
      </div>
    `;
  }

  it('initializes multiple editor instances independently and exposes public API', () => {
    document.body.innerHTML = `
      ${createEditorMarkup('editor-1', 'Initial **first** content')}
      ${createEditorMarkup('editor-2', 'Initial *second* content')}
    `;

    initRichEditors(document);

    const ed1Container = document.querySelector('#editor-1');
    const ed2Container = document.querySelector('#editor-2');

    const inst1 = ed1Container._richEditorInstance;
    const inst2 = ed2Container._richEditorInstance;

    expect(inst1).toBeDefined();
    expect(inst2).toBeDefined();

    expect(inst1.getValue()).toContain('Initial **first** content');
    expect(inst2.getValue()).toContain('Initial *second* content');

    inst1.setValue('Updated Content 1');
    expect(inst1.getValue()).toBe('Updated Content 1');
    expect(inst2.getValue()).toContain('Initial *second* content');

    expect(inst1.getWordCount()).toBe(3);
    expect(inst1.getCharCount()).toBe(17);
  });

  it('switches between visual, markdown, and preview tabs with synchronization', () => {
    document.body.innerHTML = createEditorMarkup('editor-tabs', 'Hello **World**');

    initRichEditors(document);

    const container = document.querySelector('#editor-tabs');
    const inst = container._richEditorInstance;

    const visualPane = container.querySelector('[data-pane="visual"]');
    const markdownPane = container.querySelector('[data-pane="markdown"]');
    const previewPane = container.querySelector('[data-pane="preview"]');

    const visualTab = container.querySelector('[data-rich-editor-tab="visual"]');
    const markdownTab = container.querySelector('[data-rich-editor-tab="markdown"]');
    const previewTab = container.querySelector('[data-rich-editor-tab="preview"]');

    const recordedModes = [];
    container.addEventListener('rich-editor:mode-change', (e) => {
      recordedModes.push(e.detail.mode);
    });

    expect(inst.getMode()).toBe('visual');
    expect(visualPane.classList.contains('is-active')).toBe(true);
    expect(markdownPane.classList.contains('is-active')).toBe(false);

    markdownTab.click();
    expect(inst.getMode()).toBe('markdown');
    expect(container.dataset.activeTab).toBe('markdown');
    expect(markdownPane.classList.contains('is-active')).toBe(true);
    expect(visualPane.classList.contains('is-active')).toBe(false);

    const textarea = container.querySelector('textarea');
    expect(textarea.value).toContain('Hello **World**');

    textarea.value = 'Changed in markdown mode';
    textarea.dispatchEvent(new Event('input', { bubbles: true }));

    visualTab.click();
    expect(inst.getMode()).toBe('visual');
    expect(inst.getValue()).toBe('Changed in markdown mode');

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        success: true,
        data: { html: '<p>Rendered preview paragraph</p>' },
      }),
    });

    previewTab.click();
    expect(inst.getMode()).toBe('preview');
    expect(previewPane.classList.contains('is-active')).toBe(true);

    vi.advanceTimersByTime(350);
    expect(global.fetch).toHaveBeenCalledWith('/api/v1/markdown/preview', expect.objectContaining({
      method: 'POST',
      body: JSON.stringify({
        content: 'Changed in markdown mode',
        content_format: 'markdown_v1',
      }),
    }));

    expect(recordedModes).toEqual(['markdown', 'visual', 'preview']);
  });

  it('updates counters and dispatches rich-editor:change event', () => {
    document.body.innerHTML = createEditorMarkup('editor-events', '');

    initRichEditors(document);

    const container = document.querySelector('#editor-events');
    const inst = container._richEditorInstance;

    const wordsEl = container.querySelector('[data-count-words]');
    const charsEl = container.querySelector('[data-count-chars]');

    let changeEventFired = false;
    let detailPayload = null;

    container.addEventListener('rich-editor:change', (e) => {
      changeEventFired = true;
      detailPayload = e.detail;
    });

    inst.setValue('One two three four');

    expect(changeEventFired).toBe(true);
    expect(detailPayload.words).toBe(4);
    expect(detailPayload.chars).toBe(18);

    expect(wordsEl.textContent).toContain('4');
    expect(charsEl.textContent).toContain('18');
  });

  it('handles custom underline, spoiler, embed, and mention extensions in Tiptap', () => {
    document.body.innerHTML = createEditorMarkup(
      'editor-custom-syntax',
      'Underline: [u]important text[/u]\n\n[spoiler title="Secret" type="collapse"]Hidden plot[/spoiler]\n\n[[embed provider="youtube" id="xyz123" kind="video"]]\n\nHello @admin'
    );

    initRichEditors(document);

    const container = document.querySelector('#editor-custom-syntax');
    const inst = container._richEditorInstance;

    const markdown = inst.getValue();
    expect(markdown).toContain('[u]important text[/u]');
    expect(markdown).toContain('[spoiler title="Secret"]');
    expect(markdown).toContain('Hidden plot');
    expect(markdown).toContain('[/spoiler]');
    expect(markdown).toContain('[[embed provider="youtube" id="xyz123" kind="video"]]');
    expect(markdown).toContain('@admin');
  });

  it('handles server preview error with retry button', async () => {
    document.body.innerHTML = createEditorMarkup('editor-preview-error', 'Text to preview');

    global.fetch = vi.fn().mockRejectedValue(new Error('Network error'));

    initRichEditors(document);

    const container = document.querySelector('#editor-preview-error');
    const inst = container._richEditorInstance;
    const previewTab = container.querySelector('[data-rich-editor-tab="preview"]');
    const previewSurface = container.querySelector('[data-rich-editor-preview="true"]');

    previewTab.click();
    vi.advanceTimersByTime(350);
    await vi.advanceTimersByTimeAsync(10);

    const retryBtn = previewSurface.querySelector('.rich-editor-retry-btn');
    expect(retryBtn).toBeDefined();
    expect(previewSurface.querySelector('.fa-triangle-exclamation')).not.toBeNull();
    expect(previewSurface.querySelector('.fa-rotate-right')).not.toBeNull();
    expect(previewSurface.querySelector('[role="alert"]')).not.toBeNull();

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ html: '<p>Recovered</p>' }),
    });

    retryBtn.click();
    await vi.advanceTimersByTimeAsync(10);

    expect(inst.getPreviewHtml()).toContain('Recovered');
  });

  it('provides getPreviewHtml method compatible with threads-form.js', async () => {
    document.body.innerHTML = createEditorMarkup('editor-threads-sync', 'Thread content');

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ html: '<p>Thread preview synced</p>' }),
    });

    initRichEditors(document);

    const container = document.querySelector('#editor-threads-sync');
    const inst = container._richEditorInstance;

    inst.switchMode('preview');
    vi.advanceTimersByTime(350);
    await vi.advanceTimersByTimeAsync(10);

    expect(inst.getPreviewHtml()).toContain('Thread preview synced');
  });

  it('exposes full public API and event detail schema', () => {
    document.body.innerHTML = createEditorMarkup('editor-api-test', 'Initial text');

    let readyDetail = null;
    let changeDetail = null;
    let modeDetail = null;

    document.addEventListener('rich-editor:ready', (e) => {
      readyDetail = e.detail;
    });

    initRichEditors(document);

    const container = document.querySelector('#editor-api-test');
    const inst = container._richEditorInstance;

    container.addEventListener('rich-editor:change', (e) => {
      changeDetail = e.detail;
    });
    container.addEventListener('rich-editor:mode-change', (e) => {
      modeDetail = e.detail;
    });

    expect(readyDetail).toBeDefined();
    expect(readyDetail.editorId).toBe('editor-api-test');
    expect(readyDetail.markdown).toContain('Initial text');
    expect(readyDetail.mode).toBe('visual');
    expect(typeof readyDetail.words).toBe('number');
    expect(typeof readyDetail.characters).toBe('number');

    expect(typeof inst.getMarkdown).toBe('function');
    expect(typeof inst.setMarkdown).toBe('function');
    expect(typeof inst.setMode).toBe('function');
    expect(typeof inst.refreshPreview).toBe('function');
    expect(typeof inst.debouncedPreview).toBe('function');
    expect(typeof inst.destroy).toBe('function');

    const previewSpy = vi.spyOn(inst, 'refreshPreview');
    inst.debouncedPreview();
    expect(previewSpy).toHaveBeenCalledWith(false);

    inst.setMarkdown('Updated markdown content');
    expect(inst.getMarkdown()).toBe('Updated markdown content');
    expect(changeDetail.markdown).toBe('Updated markdown content');
    expect(changeDetail.words).toBe(3);
    expect(changeDetail.characters).toBe(24);

    inst.setMode('markdown');
    expect(inst.getMode()).toBe('markdown');
    expect(modeDetail.mode).toBe('markdown');
    expect(modeDetail.editorId).toBe('editor-api-test');

    const boldBtn = container.querySelector('[data-action="bold"]');
    inst.setMode('visual');
    inst.editor.chain().focus().selectAll().toggleBold().run();
    expect(boldBtn.classList.contains('is-active')).toBe(true);
    expect(boldBtn.getAttribute('aria-pressed')).toBe('true');

    inst.destroy();
    expect(inst.editor).toBeNull();
    expect(container._richEditorInstance).toBeUndefined();
  });

  it('cleans up instance on htmx:beforeCleanupElement', () => {
    document.body.innerHTML = `
      <div id="parent-container">
        ${createEditorMarkup('editor-htmx', 'Cleanup content')}
      </div>
    `;

    initRichEditors(document);

    const parent = document.querySelector('#parent-container');
    const container = document.querySelector('#editor-htmx');
    const inst = container._richEditorInstance;

    expect(inst).toBeDefined();
    expect(inst.editor).not.toBeNull();

    window.dispatchEvent(new CustomEvent('htmx:beforeCleanupElement', {
      detail: { elt: parent },
    }));

    expect(inst.editor).toBeNull();
    expect(container._richEditorInstance).toBeUndefined();
  });

  it('executes toggleUnderline without errors in visual mode and serializes correctly', () => {
    document.body.innerHTML = createEditorMarkup('editor-underline', 'Sample text');

    initRichEditors(document);

    const container = document.querySelector('#editor-underline');
    const inst = container._richEditorInstance;

    expect(inst).toBeDefined();
    expect(inst.editor).not.toBeNull();

    inst.editor.chain().focus().selectAll().toggleUnderline().run();

    const markdown = inst.getValue();
    expect(markdown).toContain('[u]Sample text[/u]');

    const uBtn = container.querySelector('[data-action="underline"]');
    expect(uBtn.classList.contains('is-active')).toBe(true);

    uBtn.click();
    expect(inst.getValue()).not.toContain('[u]');
  });

  it('handles heading dropdown toggle and formatting in visual and markdown modes', () => {
    document.body.innerHTML = createEditorMarkup('editor-heading-dropdown', 'My Title');

    initRichEditors(document);

    const container = document.querySelector('#editor-heading-dropdown');
    const inst = container._richEditorInstance;
    const dropdown = container.querySelector('[data-rich-editor-dropdown="heading"]');
    const trigger = container.querySelector('[data-dropdown-trigger="heading"]');
    const label = container.querySelector('[data-heading-label="true"]');
    const h1Item = container.querySelector('[data-action="format-h1"]');
    const pItem = container.querySelector('[data-action="format-p"]');

    expect(trigger).toBeDefined();
    trigger.click();
    expect(dropdown.classList.contains('is-open')).toBe(true);

    h1Item.click();
    expect(dropdown.classList.contains('is-open')).toBe(false);
    expect(label.textContent).toBe('H1');
    expect(inst.getValue()).toContain('# My Title');

    trigger.click();
    expect(dropdown.classList.contains('is-open')).toBe(true);
    document.body.click();
    expect(dropdown.classList.contains('is-open')).toBe(false);

    trigger.click();
    expect(dropdown.classList.contains('is-open')).toBe(true);
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    expect(dropdown.classList.contains('is-open')).toBe(false);

    trigger.click();
    pItem.click();
    expect(label.textContent).toBe('Paragraph (Normal)');
    expect(inst.getValue().trim()).toBe('My Title');

    inst.setMode('markdown');
    const textarea = container.querySelector('textarea');
    textarea.value = 'Markdown Line';
    textarea.selectionStart = 0;
    textarea.selectionEnd = 13;

    inst.executeAction('format-h2');
    expect(textarea.value).toBe('## Markdown Line');

    inst.executeAction('format-p');
    expect(textarea.value).toBe('Markdown Line');
  });

  it('handles language-based code block structure and syntax highlighting with lowlight', async () => {
    document.body.innerHTML = createEditorMarkup('editor-code-lang', '');

    initRichEditors(document);

    const container = document.querySelector('#editor-code-lang');
    const inst = container._richEditorInstance;

    inst.editor.chain().focus().insertContent('echo "Hello World";').selectAll().run();

    window.Swal = {
      fire: vi.fn().mockResolvedValue({ isConfirmed: true, value: 'php' }),
    };

    const codeBtn = container.querySelector('[data-action="code"]');
    codeBtn.click();
    await Promise.resolve();
    await vi.advanceTimersByTimeAsync(10);

    expect(window.Swal.fire).toHaveBeenCalled();
    const markdown = inst.getValue();
    expect(markdown).toContain('```php');
    expect(markdown).toContain('echo "Hello World";');

    const pre = container.querySelector('pre');
    expect(pre).toBeDefined();
    expect(pre.getAttribute('data-language')).toBe('php');
    const code = pre.querySelector('code');
    expect(code.className).toContain('language-php');
    expect(code.className).toContain('hljs');
  });

  it('handles bullet list, ordered list, and task list toggles in visual and markdown modes', async () => {
    document.body.innerHTML = createEditorMarkup('editor-lists', '');
    initRichEditors(document);
    const container = document.querySelector('#editor-lists');
    const inst = container._richEditorInstance;

    inst.editor.chain().focus().insertContent('Item 1').run();

    const bulletBtn = container.querySelector('[data-action="bullet-list"]');
    bulletBtn.click();
    expect(inst.editor.isActive('bulletList')).toBe(true);
    expect(bulletBtn.classList.contains('is-active')).toBe(true);
    expect(inst.getValue()).toContain('- Item 1');

    const orderedBtn = container.querySelector('[data-action="ordered-list"]');
    orderedBtn.click();
    expect(inst.editor.isActive('orderedList')).toBe(true);
    expect(orderedBtn.classList.contains('is-active')).toBe(true);
    expect(inst.editor.isActive('bulletList')).toBe(false);
    expect(inst.getValue()).toContain('1. Item 1');

    const taskBtn = container.querySelector('[data-action="task-list"]');
    taskBtn.click();
    expect(inst.editor.isActive('taskList')).toBe(true);
    expect(taskBtn.classList.contains('is-active')).toBe(true);
    expect(inst.getValue()).toContain('- [ ] Item 1');

    inst.setMode('markdown');
    const textarea = container.querySelector('textarea');
    textarea.value = 'Markdown item';
    textarea.selectionStart = 0;
    textarea.selectionEnd = 13;

    inst.executeAction('bullet-list');
    expect(textarea.value).toBe('- Markdown item');

    inst.executeAction('bullet-list');
    expect(textarea.value).toBe('Markdown item');

    inst.executeAction('ordered-list');
    expect(textarea.value).toBe('1. Markdown item');

    inst.executeAction('task-list');
    expect(textarea.value).toBe('- [ ] Markdown item');

    inst.executeAction('task-list');
    expect(textarea.value).toBe('Markdown item');
  });

  it('handles text alignment in visual and markdown modes with round-trip markdown persistence', async () => {
    document.body.innerHTML = createEditorMarkup('editor-align', '');
    initRichEditors(document);
    const container = document.querySelector('#editor-align');
    const inst = container._richEditorInstance;

    inst.editor.chain().focus().insertContent('Centered Text').selectAll().run();

    const alignTrigger = container.querySelector('[data-dropdown-trigger="align"]');
    const alignMenu = container.querySelector('[data-dropdown-menu="align"]');
    expect(alignMenu).toBeDefined();

    alignTrigger.click();
    const dropdown = container.querySelector('[data-rich-editor-dropdown="align"]');
    expect(dropdown.classList.contains('is-open')).toBe(true);

    const centerBtn = container.querySelector('[data-action="align-center"]');
    centerBtn.click();
    expect(dropdown.classList.contains('is-open')).toBe(false);

    expect(inst.editor.isActive({ textAlign: 'center' })).toBe(true);
    const alignIcon = container.querySelector('[data-align-icon]');
    expect(alignIcon.className).toBe('fa-solid fa-align-center');

    const serializedMd = inst.getValue();
    expect(serializedMd).toContain('<p style="text-align: center;">Centered Text</p>');

    inst.setMode('markdown');
    const textarea = container.querySelector('textarea');
    textarea.value = 'Custom Line';
    textarea.selectionStart = 0;
    textarea.selectionEnd = 11;
    inst.executeAction('align-right');
    expect(textarea.value).toContain('<p align="right">');
    expect(textarea.value).toContain('Custom Line');

    inst.setValue('[center]BBCode centered[/center]\n\n[align=right]BBCode right[/align]');
    inst.setMode('visual');
    expect(inst.editor.getHTML()).toContain('style="text-align: center;"');
    expect(inst.editor.getHTML()).toContain('style="text-align: right;"');
  });

  it('prevents mousedown on toolbar buttons to maintain focus and selection in the editor', () => {
    document.body.innerHTML = createEditorMarkup('editor-focus', 'Focused Content');
    initRichEditors(document);
    const container = document.querySelector('#editor-focus');
    const toolbar = container.querySelector('[data-rich-editor-toolbar="true"]');
    const btn = toolbar.querySelector('[data-action="bold"]');

    const mousedownEvent = new MouseEvent('mousedown', { bubbles: true, cancelable: true });
    btn.dispatchEvent(mousedownEvent);
    expect(mousedownEvent.defaultPrevented).toBe(true);
  });
});
