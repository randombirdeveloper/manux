import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { initBlogEditor } from '../../themes/default/assets/js/blog-editor.js';

function editorMarkup() {
  return `
    <div data-blog-editor="true"
         data-autosave-url="/api/v1/blog/autosave"
         data-upload-url="/api/v1/blog/media/upload"
         data-error-title="İşlem tamamlanamadı"
         data-validation-title="Eksikleri tamamlayın"
         data-title-required="Başlık zorunludur."
         data-content-required="İçerik zorunludur."
         data-save-error="Taslak kaydedilemedi."
         data-upload-error="Görsel yüklenemedi.">
      <form id="blog-editor-form" novalidate>
        <input id="article-title" name="title" value="">
        <div data-rich-editor="true" id="blogContentEditor">
          <textarea id="article-content" name="content"></textarea>
          <button type="button" data-rich-editor-tab="preview"></button>
        </div>
        <textarea id="article-excerpt" name="excerpt"></textarea>
        <input id="article-tags" name="tags">
        <input id="article-is-ai-generated" type="checkbox" name="is_ai_generated">
        <span id="autosave-status"></span>
        <button type="button" id="btn-toggle-preview"></button>
        <button type="submit"></button>
      </form>
      <div class="blog-editor-status hidden" data-blog-editor-status>
        <div class="status-card status-card--danger badge--danger">
          <div class="status-card__icon-wrap"></div>
          <div class="status-card__content">
            <h4 class="status-card__title"></h4>
            <div class="status-card__message"></div>
          </div>
        </div>
      </div>
    </div>
  `;
}

describe('Blog advanced editor', () => {
  let richEditor;
  let instance;

  beforeEach(() => {
    vi.useFakeTimers();
    document.body.innerHTML = editorMarkup();
    richEditor = document.querySelector('[data-rich-editor="true"]');
    instance = {
      getMarkdown: vi.fn(() => document.querySelector('#article-content').value),
      syncToTextarea: vi.fn(),
      setMode: vi.fn(),
      focus: vi.fn(),
    };
    richEditor._richEditorInstance = instance;
  });

  afterEach(() => {
    vi.clearAllTimers();
    vi.useRealTimers();
    vi.restoreAllMocks();
  });

  it('renders validation failures in the existing status card', () => {
    initBlogEditor(document);
    const form = document.querySelector('#blog-editor-form');
    const event = new Event('submit', { bubbles: true, cancelable: true });

    form.dispatchEvent(event);

    const status = document.querySelector('[data-blog-editor-status]');
    expect(event.defaultPrevented).toBe(true);
    expect(status.classList.contains('hidden')).toBe(false);
    expect(status.querySelector('.status-card__title').textContent).toBe('Eksikleri tamamlayın');
    expect(status.querySelector('.status-card__message').textContent).toBe('Başlık zorunludur.');
    expect(document.querySelector('#article-title').getAttribute('aria-invalid')).toBe('true');
  });

  it('opens the rich editor preview mode from the page action', () => {
    initBlogEditor(document);

    document.querySelector('#btn-toggle-preview').click();

    expect(instance.setMode).toHaveBeenCalledWith('preview');
  });

  it('tracks the created draft after a successful autosave', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: vi.fn().mockResolvedValue({ success: true, post_id: 42, version: 1 }),
    });
    document.querySelector('#article-title').value = 'Yeni yazı';
    document.querySelector('#article-content').value = 'Gelişmiş editör içeriği';
    initBlogEditor(document);

    richEditor.dispatchEvent(new CustomEvent('rich-editor:change', { bubbles: true }));
    await vi.advanceTimersByTimeAsync(1500);

    expect(global.fetch).toHaveBeenCalledTimes(1);
    expect(document.querySelector('input[name="post_id"]').value).toBe('42');
    expect(document.querySelector('#blog-editor-version').value).toBe('1');
    expect(document.querySelector('[data-blog-editor="true"]').dataset.postId).toBe('42');
  });

  it('shows rich editor upload failures in the status card', () => {
    initBlogEditor(document);

    richEditor.dispatchEvent(new CustomEvent('rich-editor:error', {
      bubbles: true,
      detail: { source: 'upload', message: 'Yükleme reddedildi.' },
    }));

    const status = document.querySelector('[data-blog-editor-status]');
    expect(status.classList.contains('hidden')).toBe(false);
    expect(status.querySelector('.status-card__message').textContent).toBe('Yükleme reddedildi.');
  });

  it('renders save request failures in the status card', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      redirected: false,
      status: 422,
      json: vi.fn().mockResolvedValue({ error: 'Yazı kaydedilemedi.' }),
    });
    document.querySelector('#article-title').value = 'Yeni yazı';
    document.querySelector('#article-content').value = 'Gelişmiş editör içeriği';
    initBlogEditor(document);
    const form = document.querySelector('#blog-editor-form');

    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    const status = document.querySelector('[data-blog-editor-status]');
    await vi.waitFor(() => expect(status.classList.contains('hidden')).toBe(false));
    expect(global.fetch).toHaveBeenCalledTimes(1);
    expect(status.querySelector('.status-card__message').textContent).toBe('Yazı kaydedilemedi.');
  });
});
