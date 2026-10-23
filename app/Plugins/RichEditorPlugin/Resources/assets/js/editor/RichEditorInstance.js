import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Markdown } from '@tiptap/markdown';
import { Table } from '@tiptap/extension-table';
import { TableRow } from '@tiptap/extension-table-row';
import { TableHeader } from '@tiptap/extension-table-header';
import { TableCell } from '@tiptap/extension-table-cell';
import { TaskList } from '@tiptap/extension-task-list';
import { TaskItem } from '@tiptap/extension-task-item';
import { Image } from '@tiptap/extension-image';
import Placeholder from '@tiptap/extension-placeholder';
import {
  lowlight,
  ForumParagraph,
  ForumHeading,
  ForumTextAlign,
  ForumCodeBlock,
  ForumUnderline,
  ForumSpoiler,
  ForumEmbed,
  ForumMention,
} from './ForumExtensions.js';
import { SlashCommandExtension } from './SlashCommandExtension.js';
import { DraftManager } from './DraftManager.js';
import { EditorToolbarHandler } from './EditorToolbarHandler.js';
import { EditorUploader } from './EditorUploader.js';
import { EditorPreviewManager } from './EditorPreviewManager.js';

export class RichEditorInstance {
  constructor(container) {
    this.container = container;
    this.visualSurface = container.querySelector('[data-rich-editor-visual]');
    this.sourceTextarea = container.querySelector('[data-rich-editor-source]') || container.querySelector('textarea');
    this.previewSurface = container.querySelector('[data-rich-editor-preview]');
    this.toolbar = container.querySelector('[data-rich-editor-toolbar]');
    this.visualPane = container.querySelector('[data-pane="visual"]');
    this.markdownPane = container.querySelector('[data-pane="markdown"]') || container.querySelector('[data-pane="write"]');
    this.previewPane = container.querySelector('[data-pane="preview"]');
    this.statusBadge = container.querySelector('[data-preview-status]');
    this.statusTextEl = container.querySelector('[data-preview-status-text]');
    this.statusIndicator = container.querySelector('[data-preview-indicator]');
    this.modeLabelEl = container.querySelector('[data-rich-editor-mode-label]');
    this.wordsCountEl = container.querySelector('[data-count-words]');
    this.charsCountEl = container.querySelector('[data-count-chars]');
    this.tabs = container.querySelectorAll('[data-rich-editor-tab]');

    this.previewUrl = container.dataset.previewUrl || window.__appConfig?.api?.markdownPreview || '';
    this.uploadUrl = container.dataset.uploadUrl || window.__appConfig?.api?.attachments || '';
    this.uploadRole = container.dataset.uploadRole || '';
    this.importUrl = container.dataset.importUrl || window.__appConfig?.api?.attachmentsImport || '';
    this.mentionUrl = container.dataset.mentionUrl || window.__appConfig?.api?.mentionSearch || '';
    this.emojiUrl = container.dataset.emojiUrl || window.__appConfig?.api?.emojis || '';

    this.labels = this.parseLabels();
    this.currentMode = this.isMobileViewport() ? 'markdown' : (container.dataset.activeTab || 'visual');
    this.editor = null;

    this.toolbarHandler = new EditorToolbarHandler(this);
    this.uploader = new EditorUploader(this);
    this.previewManager = new EditorPreviewManager(this);
    this.draftManager = new DraftManager(this);

    this.init();
  }

  isMobileViewport() {
    return typeof window.matchMedia === 'function' && window.matchMedia('(max-width: 719px)').matches;
  }

  parseLabels() {
    let parsed = {};
    if (this.container.dataset.i18n) {
      try {
        parsed = JSON.parse(this.container.dataset.i18n);
      } catch (_) {
        parsed = {};
      }
    }
    const keys = [
      'tab_visual', 'tab_markdown', 'tab_preview', 'tab_write',
      'mode_visual', 'mode_markdown', 'mode_preview',
      'synced', 'syncing', 'sync_error', 'parse_error', 'network_error',
      'preview_ready', 'preview_updating', 'preview_empty', 'preview_error',
      'retry', 'words', 'characters',
      'link_prompt', 'image_prompt', 'spoiler_prompt', 'video_prompt',
      'table_rows_prompt', 'table_cols_prompt', 'cancel', 'insert',
      'drag_drop_hint', 'bold', 'italic', 'underline', 'strike',
      'code', 'quote', 'heading', 'bullet_list', 'ordered_list', 'task_list',
      'text_style', 'format_paragraph', 'format_h1', 'format_h2', 'format_h3', 'format_h4',
      'insert_table', 'insert_video', 'insert_spoiler', 'upload_image',
      'emoji_picker', 'source_mode', 'visual_mode', 'format_markdown', 'link',
      'heading1', 'heading2', 'heading3', 'table', 'divider',
      'heading1_desc', 'heading2_desc', 'heading3_desc', 'bullet_list_desc',
      'ordered_list_desc', 'task_list_desc', 'quote_desc', 'code_desc',
      'table_desc', 'divider_desc',
      'draft_found', 'draft_restored', 'draft_discarded', 'draft_confirm_title',
      'draft_confirm_yes', 'draft_confirm_no',
      'upload_failed', 'login_required_to_upload', 'guest_upload_disabled'
    ];
    const labels = {};
    keys.forEach(k => {
      labels[k] = typeof parsed[k] === 'string' ? parsed[k] : '';
    });
    return labels;
  }

  buildEventDetail(extra = {}) {
    const md = this.getMarkdown();
    return {
      editorId: this.container.id || (this.sourceTextarea ? this.sourceTextarea.id : ''),
      markdown: md,
      value: md,
      mode: this.currentMode,
      words: this.getWordCount(),
      characters: this.getCharCount(),
      chars: this.getCharCount(),
      instance: this,
      ...extra,
    };
  }

  init() {
    if (this.container._richEditorInstance) {
      return;
    }
    this.container.dataset.richEditorInit = 'true';
    this.container._richEditorInstance = this;

    this.initTiptap();
    this.bindToolbar();
    this.bindTabs();
    this.bindTextarea();
    this.uploader.bindDragAndDrop();
    this.uploader.bindPaste();
    this.bindFormSubmit();
    this.updateCounters();
    this.switchMode(this.currentMode, true);
    this.draftManager.checkAndRestoreDraft();

    this.dispatchCustomEvent('rich-editor:ready', this.buildEventDetail());
  }

  initTiptap() {
    if (!this.visualSurface) {
      return;
    }
    try {
      this.visualSurface.innerHTML = '';
      let initialContent = this.sourceTextarea ? this.sourceTextarea.value : '';
      initialContent = initialContent.replace(new RegExp('\\[center\\]([\\s\\S]*?)\\[\\/center\\]', 'gi'), '<p style="text-align: center;">$1</p>');
      initialContent = initialContent.replace(new RegExp('\\[align=(left|center|right|justify)\\]([\\s\\S]*?)\\[\\/align\\]', 'gi'), '<p style="text-align: $1;">$2</p>');
      this.editor = new Editor({
        element: this.visualSurface,
        extensions: [
          StarterKit.configure({
            underline: false,
            codeBlock: false,
            paragraph: false,
            heading: false,
          }),
          ForumParagraph,
          ForumHeading,
          ForumTextAlign.configure({
            types: ['heading', 'paragraph'],
            alignments: ['left', 'center', 'right', 'justify'],
            defaultAlignment: 'left',
          }),
          ForumCodeBlock.configure({ lowlight }),
          ForumUnderline,
          ForumSpoiler,
          ForumEmbed,
          ForumMention,
          Table.configure({ resizable: false }),
          TableRow,
          TableHeader,
          TableCell,
          TaskList,
          TaskItem.configure({ nested: true }),
          Image,
          Placeholder.configure({
            placeholder: this.container.dataset.placeholder || '',
          }),
          Markdown,
          SlashCommandExtension.configure({
            labels: this.labels,
            container: this.container,
          }),
        ],
        content: initialContent,
        contentType: 'markdown',
        onUpdate: () => {
          this.onVisualUpdate();
          this.toolbarHandler.updateToolbarActiveStates();
        },
        onSelectionUpdate: () => {
          this.toolbarHandler.updateToolbarActiveStates();
        },
        onTransaction: () => {
          this.toolbarHandler.updateToolbarActiveStates();
        },
      });
    } catch (_) {
      this.editor = null;
    }
  }

  updateToolbarActiveStates() {
    this.toolbarHandler.updateToolbarActiveStates();
  }

  executeAction(action) {
    this.toolbarHandler.executeAction(action);
  }

  refreshPreview(immediate = false) {
    this.previewManager.refreshPreview(immediate);
  }

  debouncedPreview() {
    this.refreshPreview(false);
  }

  isWideLayout() {
    return this.container ? this.container.offsetWidth >= 720 : false;
  }

  onVisualUpdate() {
    if (!this.editor) return;
    const md = this.editor.getMarkdown();
    if (this.sourceTextarea && this.sourceTextarea.value !== md) {
      this.sourceTextarea.value = md;
    }
    this.updateCounters();
    this.setSyncStatus('ready');
    this.draftManager.scheduleSave();
    this.dispatchCustomEvent('rich-editor:change', this.buildEventDetail());
    if (this.currentMode === 'preview' || this.isWideLayout()) {
      this.debouncedPreview();
    }
  }

  getValue() {
    if (this.currentMode === 'visual' && this.editor) {
      return this.editor.getMarkdown();
    }
    return this.sourceTextarea ? this.sourceTextarea.value : '';
  }

  getMarkdown() {
    return this.getValue();
  }

  getPreviewHtml() {
    return this.previewSurface ? this.previewSurface.innerHTML : '';
  }

  setValue(val) {
    const stringVal = String(val);
    if (this.sourceTextarea) {
      this.sourceTextarea.value = stringVal;
    }
    if (this.editor) {
      let stringValParsed = stringVal.replace(new RegExp('\\[center\\]([\\s\\S]*?)\\[\\/center\\]', 'gi'), '<p style="text-align: center;">$1</p>');
      stringValParsed = stringValParsed.replace(new RegExp('\\[align=(left|center|right|justify)\\]([\\s\\S]*?)\\[\\/align\\]', 'gi'), '<p style="text-align: $1;">$2</p>');
      this.editor.commands.setContent(stringValParsed, { contentType: 'markdown' });
    }
    this.updateCounters();
    if (this.currentMode === 'preview' || this.isWideLayout()) {
      this.refreshPreview();
    }
    this.dispatchCustomEvent('rich-editor:change', this.buildEventDetail({
      value: stringVal,
      markdown: stringVal,
    }));
  }

  setMarkdown(val) {
    this.setValue(val);
  }

  focus() {
    try {
      if (this.currentMode === 'visual' && this.editor) {
        this.editor.commands.focus();
      } else if (this.sourceTextarea) {
        this.sourceTextarea.focus();
      }
    } catch (_) {}
  }

  getMode() {
    return this.currentMode;
  }

  setMode(mode) {
    this.switchMode(mode);
  }

  switchTab(tab) {
    this.switchMode(tab);
  }

  switchMode(targetMode, isInitial = false) {
    const normalizedMode = this.normalizeMode(targetMode);

    if (this.currentMode === 'visual' && normalizedMode !== 'visual' && this.editor) {
      const currentMd = this.editor.getMarkdown();
      if (this.sourceTextarea) {
        this.sourceTextarea.value = currentMd;
      }
    } else if (this.currentMode === 'markdown' && normalizedMode === 'visual' && this.editor) {
      let sourceMd = this.sourceTextarea ? this.sourceTextarea.value : '';
      sourceMd = sourceMd.replace(new RegExp('\\[center\\]([\\s\\S]*?)\\[\\/center\\]', 'gi'), '<p style="text-align: center;">$1</p>');
      sourceMd = sourceMd.replace(new RegExp('\\[align=(left|center|right|justify)\\]([\\s\\S]*?)\\[\\/align\\]', 'gi'), '<p style="text-align: $1;">$2</p>');
      try {
        this.editor.commands.setContent(sourceMd, { contentType: 'markdown' });
      } catch (_) {
        this.setSyncStatus('error', this.labels.parse_error || '');
        if (window.Swal && typeof window.Swal.fire === 'function') {
          window.Swal.fire({
            icon: 'error',
            text: this.labels.parse_error || '',
          });
        }
        return;
      }
    }

    this.currentMode = normalizedMode;
    this.container.dataset.activeTab = normalizedMode;

    if (this.visualPane) {
      if (normalizedMode === 'visual') {
        this.visualPane.classList.add('is-active');
        this.visualPane.removeAttribute('hidden');
      } else {
        this.visualPane.classList.remove('is-active');
        this.visualPane.setAttribute('hidden', '');
      }
    }

    if (this.markdownPane) {
      if (normalizedMode === 'markdown') {
        this.markdownPane.classList.add('is-active');
        this.markdownPane.removeAttribute('hidden');
      } else {
        this.markdownPane.classList.remove('is-active');
        this.markdownPane.setAttribute('hidden', '');
      }
    }

    if (this.previewPane) {
      if (normalizedMode === 'preview') {
        this.previewPane.classList.add('is-active');
        this.previewPane.removeAttribute('hidden');
      } else {
        this.previewPane.classList.remove('is-active');
        this.previewPane.setAttribute('hidden', '');
      }
    }

    this.tabs.forEach(tabBtn => {
      const tabName = this.normalizeMode(tabBtn.dataset.richEditorTab);
      if (tabName === normalizedMode) {
        tabBtn.classList.add('is-active');
        tabBtn.setAttribute('aria-selected', 'true');
      } else {
        tabBtn.classList.remove('is-active');
        tabBtn.setAttribute('aria-selected', 'false');
      }
    });

    if (this.modeLabelEl) {
      if (normalizedMode === 'visual') {
        this.modeLabelEl.textContent = this.labels.mode_visual;
      } else if (normalizedMode === 'markdown') {
        this.modeLabelEl.textContent = this.labels.mode_markdown;
      } else {
        this.modeLabelEl.textContent = this.labels.mode_preview;
      }
    }

    if (normalizedMode === 'preview') {
      this.refreshPreview(false);
    } else if (!isInitial) {
      this.focus();
    }

    this.toolbarHandler.updateToolbarActiveStates();
    this.dispatchCustomEvent('rich-editor:mode-change', this.buildEventDetail({
      mode: normalizedMode,
    }));
  }

  normalizeMode(mode) {
    if (mode === 'write' || mode === 'visual') return 'visual';
    if (mode === 'code' || mode === 'markdown' || mode === 'source') return 'markdown';
    if (mode === 'preview') return 'preview';
    return 'visual';
  }

  bindTabs() {
    this.tabs.forEach(tabBtn => {
      tabBtn.addEventListener('click', e => {
        e.preventDefault();
        const tab = tabBtn.dataset.richEditorTab;
        this.switchMode(tab);
      });
    });
  }

  bindToolbar() {
    if (!this.toolbar) return;

    this.toolbar.addEventListener('mousedown', e => {
      const btn = e.target.closest('button, [data-action], [data-dropdown-trigger]');
      if (btn) {
        e.preventDefault();
      }
    });

    this.toolbar.querySelectorAll('[data-dropdown-trigger]').forEach(trigger => {
      trigger.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        const dropdown = trigger.closest('.rich-editor-dropdown');
        if (!dropdown) return;
        const isOpen = dropdown.classList.contains('is-open');
        this.closeAllDropdowns();
        if (!isOpen) {
          dropdown.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
        }
      });
    });

    this.toolbar.addEventListener('click', e => {
      const btn = e.target.closest('[data-action]');
      if (!btn) return;

      const action = btn.dataset.action;
      if (action.startsWith('toggle-')) {
        return;
      }

      e.preventDefault();
      this.closeAllDropdowns();
      this.executeAction(action);
    });

    document.addEventListener('click', e => {
      const openDropdown = this.toolbar ? this.toolbar.querySelector('.rich-editor-dropdown.is-open') : null;
      if (openDropdown && !openDropdown.contains(e.target)) {
        this.closeAllDropdowns();
      }
    });

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') {
        this.closeAllDropdowns();
      }
    });
  }

  closeAllDropdowns() {
    if (!this.toolbar) return;
    this.toolbar.querySelectorAll('.rich-editor-dropdown.is-open').forEach(d => {
      d.classList.remove('is-open');
      const t = d.querySelector('[data-dropdown-trigger]');
      if (t) t.setAttribute('aria-expanded', 'false');
    });
  }

  bindTextarea() {
    if (this.sourceTextarea) {
      this.sourceTextarea.addEventListener('input', () => {
        this.updateCounters();
        this.setSyncStatus('ready');
        this.draftManager.scheduleSave();
        this.dispatchCustomEvent('rich-editor:change', this.buildEventDetail());
        if (this.currentMode === 'preview' || this.isWideLayout()) {
          this.debouncedPreview();
        }
      });
    }

    if (this.markdownPane && this.sourceTextarea) {
      this.markdownPane.addEventListener('click', e => {
        if (e.target !== this.sourceTextarea) {
          this.sourceTextarea.focus();
        }
      });
    }

    if (this.visualSurface) {
      this.visualSurface.addEventListener('click', () => {
        if (this.editor && !this.editor.isFocused) {
          this.editor.commands.focus();
        }
      });
    }

    const bodyEl = this.container.querySelector('.rich-editor-body');
    if (bodyEl) {
      bodyEl.addEventListener('click', e => {
        if (e.target === bodyEl || (e.target && e.target.classList && e.target.classList.contains('rich-editor-split-grid'))) {
          this.focus();
        }
      });
    }
  }

  bindFormSubmit() {
    const form = this.container.closest('form');
    if (!form) return;
    form.addEventListener('submit', () => {
      this.syncToTextarea();
    });
  }

  syncToTextarea() {
    if (this.currentMode === 'visual' && this.editor && this.sourceTextarea) {
      this.sourceTextarea.value = this.editor.getMarkdown();
    }
  }

  updateCounters() {
    const text = this.getValue();
    const chars = text.length;
    const words = this.getWordCount();

    if (this.charsCountEl) {
      this.charsCountEl.dataset.countChars = String(chars);
      this.charsCountEl.textContent = chars + ' ' + this.labels.characters;
    }
    if (this.wordsCountEl) {
      this.wordsCountEl.dataset.countWords = String(words);
      this.wordsCountEl.textContent = words + ' ' + this.labels.words;
    }
  }

  getWordCount() {
    const text = this.getValue().trim();
    if (!text) return 0;
    return text.split(new RegExp('\\s+')).length;
  }

  getCharCount() {
    return this.getValue().length;
  }

  setSyncStatus(status) {
    if (this.statusBadge) {
      this.statusBadge.dataset.previewStatus = status;
    }
    if (this.statusIndicator) {
      this.statusIndicator.dataset.status = status;
    }
    if (this.statusTextEl) {
      if (status === 'syncing') {
        this.statusTextEl.textContent = this.labels.syncing;
      } else if (status === 'error') {
        this.statusTextEl.textContent = this.labels.sync_error;
      } else {
        this.statusTextEl.textContent = this.labels.synced;
      }
    }
  }

  destroy() {
    this.previewManager.destroy();
    if (this.editor) {
      this.editor.destroy();
      this.editor = null;
    }
    delete this.container._richEditorInstance;
    this.container.dataset.richEditorInit = 'false';
  }

  dispatchCustomEvent(name, detail = {}) {
    this.container.dispatchEvent(new CustomEvent(name, {
      bubbles: true,
      composed: true,
      detail: detail,
    }));
  }
}
