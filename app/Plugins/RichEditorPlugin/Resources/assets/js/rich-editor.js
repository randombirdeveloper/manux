import { Editor, Mark, Node } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Paragraph } from '@tiptap/extension-paragraph';
import { Heading } from '@tiptap/extension-heading';
import TextAlign from '@tiptap/extension-text-align';
import { Markdown } from '@tiptap/markdown';
import { Table } from '@tiptap/extension-table';
import { TableRow } from '@tiptap/extension-table-row';
import { TableHeader } from '@tiptap/extension-table-header';
import { TableCell } from '@tiptap/extension-table-cell';
import { TaskList } from '@tiptap/extension-task-list';
import { TaskItem } from '@tiptap/extension-task-item';
import { Image } from '@tiptap/extension-image';
import { Mention } from '@tiptap/extension-mention';
import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';
import { common, createLowlight } from 'lowlight';

export const lowlight = createLowlight(common);

export const ForumParagraph = Paragraph.extend({
  renderMarkdown(node, h, ctx) {
    const rendered = this.parent ? this.parent(node, h, ctx) : '';
    const align = node?.attrs?.textAlign;
    if (align && align !== 'left') {
      return '<p style="text-align: ' + align + ';">' + rendered + '</p>';
    }
    return rendered;
  },
});

export const ForumHeading = Heading.extend({
  renderMarkdown(node, h, ctx) {
    const rendered = this.parent ? this.parent(node, h, ctx) : '';
    const align = node?.attrs?.textAlign;
    if (align && align !== 'left') {
      const level = node?.attrs?.level || 1;
      const text = rendered.replace(new RegExp('^#{1,6}\\s*'), '');
      return '<h' + level + ' style="text-align: ' + align + ';">' + text + '</h' + level + '>';
    }
    return rendered;
  },
});

export const ForumTextAlign = TextAlign.extend({
  addGlobalAttributes() {
    return [{
      types: this.options.types,
      attributes: {
        textAlign: {
          default: this.options.defaultAlignment,
          parseHTML: element => {
            const styleAlign = element && element.style ? element.style['textAlign'] : null;
            const attrAlign = element && typeof element.getAttribute === 'function' ? element.getAttribute('align') : null;
            const classAlign = element && element.classList ? (
              element.classList.contains('text-center') ? 'center' :
              element.classList.contains('text-right') ? 'right' :
              element.classList.contains('text-justify') ? 'justify' : null
            ) : null;
            const align = styleAlign || attrAlign || classAlign;
            return this.options.alignments.includes(align) ? align : this.options.defaultAlignment;
          },
          renderHTML: attributes => {
            if (!attributes.textAlign || attributes.textAlign === 'left') return {};
            return {
              style: 'text-align: ' + attributes.textAlign + ';',
              class: 'text-' + attributes.textAlign,
            };
          },
        },
      },
    }];
  },
});

export const ForumCodeBlock = CodeBlockLowlight.extend({
  addAttributes() {
    return {
      ...this.parent?.(),
      language: {
        default: 'plaintext',
        parseHTML: element => {
          const code = element.querySelector('code') || element;
          const match = new RegExp('(?:language-|lang-)(\\\\w+)').exec(code.className || '');
          return match ? match[1] : (element.getAttribute('data-language') || 'plaintext');
        },
        renderHTML: attributes => {
          return {
            'data-language': attributes.language || 'plaintext',
          };
        },
      },
    };
  },
  renderHTML({ node, HTMLAttributes }) {
    const lang = node.attrs.language || 'plaintext';
    return [
      'pre',
      {
        'class': 'rich-editor-code-block',
        'data-language': lang,
      },
      [
        'code',
        {
          ...HTMLAttributes,
          'class': 'hljs language-' + lang,
        },
        0,
      ],
    ];
  },
});

export const ForumUnderline = Mark.create({
  name: 'underline',
  addCommands() {
    return {
      setUnderline: () => ({ commands }) => commands.setMark(this.name),
      toggleUnderline: () => ({ commands }) => commands.toggleMark(this.name),
      unsetUnderline: () => ({ commands }) => commands.unsetMark(this.name),
    };
  },
  parseHTML() {
    return [{ tag: 'u' }];
  },
  renderHTML() {
    return ['u', 0];
  },
  renderMarkdown(node, helpers) {
    return '[u]' + helpers.renderChildren(node) + '[/u]';
  },
  parseMarkdown(token, helpers) {
    return {
      mark: 'underline',
      content: helpers.parseInline(token.tokens),
    };
  },
  markdownTokenizer: {
    name: 'underline',
    level: 'inline',
    start(src) {
      const match = new RegExp('\\\[u\\\]', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src, _tokens, helper) {
      const match = new RegExp('^\\\[u\\\]([\\s\\S]*?)\\\[\\\/u\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'underline',
        raw: match[0],
        text: match[1],
        tokens: helper.inlineTokens(match[1]),
      };
    },
  },
});

export const ForumSpoiler = Node.create({
  name: 'spoiler',
  group: 'block',
  content: 'block+',
  defining: true,
  addAttributes() {
    return {
      title: { default: '' },
      type: { default: 'collapse' },
    };
  },
  parseHTML() {
    return [
      {
        tag: 'div[data-spoiler]',
        getAttrs: el => ({
          title: el.getAttribute('data-title') || '',
          type: el.getAttribute('data-type') || 'collapse',
        }),
      },
    ];
  },
  renderHTML({ node, HTMLAttributes }) {
    return ['div', { 'class': 'rich-editor-spoiler', 'data-spoiler': 'true', 'data-title': node.attrs.title, 'data-type': node.attrs.type, ...HTMLAttributes }, 0];
  },
  renderMarkdown(node, helpers) {
    const titleAttr = node.attrs.title ? ' title="' + node.attrs.title + '"' : '';
    const typeAttr = node.attrs.type && node.attrs.type !== 'collapse' ? ' type="' + node.attrs.type + '"' : '';
    return '[spoiler' + titleAttr + typeAttr + ']\n' + helpers.renderChildren(node, '\n') + '\n[/spoiler]';
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode(
      'spoiler',
      { title: token.title || '', type: token.spoilerType || 'collapse' },
      helpers.parseBlockChildren(token.tokens)
    );
  },
  markdownTokenizer: {
    name: 'spoiler',
    level: 'block',
    start(src) {
      const match = new RegExp('\\\[spoiler', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src, _tokens, helper) {
      const match = new RegExp('^\\\[spoiler(?:\\s+title="([^"]*)")?(?:\\s+type="([^"]*)")?\\\]([\\s\\S]*?)\\\[\\\/spoiler\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'spoiler',
        raw: match[0],
        title: match[1] || '',
        spoilerType: match[2] || 'collapse',
        tokens: helper.blockTokens(match[3].trim()),
      };
    },
  },
});

export const ForumEmbed = Node.create({
  name: 'embed',
  group: 'block',
  atom: true,
  addAttributes() {
    return {
      provider: { default: 'youtube' },
      id: { default: '' },
      kind: { default: 'video' },
    };
  },
  parseHTML() {
    return [
      {
        tag: 'div[data-embed-provider]',
        getAttrs: el => ({
          provider: el.getAttribute('data-embed-provider') || 'youtube',
          id: el.getAttribute('data-embed-id') || '',
          kind: el.getAttribute('data-embed-kind') || 'video',
        }),
      },
    ];
  },
  renderHTML({ node, HTMLAttributes }) {
    return ['div', {
      'class': 'rich-editor-embed-card',
      'data-embed-provider': node.attrs.provider,
      'data-embed-id': node.attrs.id,
      'data-embed-kind': node.attrs.kind,
      ...HTMLAttributes,
    }, [
      'div',
      { 'class': 'rich-editor-embed-preview' },
      node.attrs.provider.toUpperCase() + ': ' + node.attrs.id,
    ]];
  },
  renderMarkdown(node) {
    return '[[embed provider="' + node.attrs.provider + '" id="' + node.attrs.id + '" kind="' + node.attrs.kind + '"]]';
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode('embed', {
      provider: token.provider,
      id: token.id,
      kind: token.kind,
    });
  },
  markdownTokenizer: {
    name: 'embed',
    level: 'block',
    start(src) {
      const match = new RegExp('\\\[\\\[embed', 'i').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src) {
      const match = new RegExp('^\\\[\\\[embed\\s+provider="([^"]+)"\\s+id="([^"]+)"(?:\\s+kind="([^"]+)")?\\\]\\\]', 'i').exec(src);
      if (!match) return;
      return {
        type: 'embed',
        raw: match[0],
        provider: match[1],
        id: match[2],
        kind: match[3] || 'video',
      };
    },
  },
});

export const ForumMention = Mention.extend({
  renderMarkdown(node) {
    return '@' + (node.attrs.label || node.attrs.id);
  },
  parseMarkdown(token, helpers) {
    return helpers.createNode('mention', {
      id: token.username,
      label: token.username,
    });
  },
  markdownTokenizer: {
    name: 'mention',
    level: 'inline',
    start(src) {
      const match = new RegExp('@[a-zA-Z0-9_-]+').exec(src);
      return match ? match.index : undefined;
    },
    tokenize(src) {
      const match = new RegExp('^@([a-zA-Z0-9_-]+)').exec(src);
      if (!match) return;
      return {
        type: 'mention',
        raw: match[0],
        username: match[1],
      };
    },
  },
});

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

    this.previewUrl = container.dataset.previewUrl || '/api/v1/markdown/preview';
    this.uploadUrl = container.dataset.uploadUrl || '/api/v1/attachments';
    this.importUrl = container.dataset.importUrl || '/api/v1/attachments/import';
    this.mentionUrl = container.dataset.mentionUrl || '/api/v1/users/mention-search';
    this.emojiUrl = container.dataset.emojiUrl || '/api/v1/emojis';

    this.labels = this.parseLabels();
    this.currentMode = container.dataset.activeTab || 'visual';
    this.previewAbortController = null;
    this.previewDebounceTimer = null;
    this.editor = null;

    this.init();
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
      'insert_table', 'insert_video', 'insert_spoiler', 'upload_image',
      'emoji_picker', 'source_mode', 'visual_mode', 'format_markdown', 'link'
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
    if (this.container.dataset.richEditorInit === 'true') {
      return;
    }
    this.container.dataset.richEditorInit = 'true';
    this.container._richEditorInstance = this;

    this.initTiptap();
    this.bindToolbar();
    this.bindTabs();
    this.bindTextarea();
    this.bindDragAndDrop();
    this.bindPaste();
    this.bindFormSubmit();
    this.updateCounters();
    this.switchMode(this.currentMode, true);

    this.dispatchCustomEvent('rich-editor:ready', this.buildEventDetail());
  }

  initTiptap() {
    if (!this.visualSurface) {
      return;
    }
    try {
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
          Markdown,
        ],
        content: initialContent,
        contentType: 'markdown',
        onUpdate: () => {
          this.onVisualUpdate();
          this.updateToolbarActiveStates();
        },
        onSelectionUpdate: () => {
          this.updateToolbarActiveStates();
        },
        onTransaction: () => {
          this.updateToolbarActiveStates();
        },
      });
    } catch (_) {
      this.editor = null;
    }
  }

  updateToolbarActiveStates() {
    if (!this.toolbar) return;
    if (this.currentMode !== 'visual' || !this.editor) {
      this.toolbar.querySelectorAll('.rich-editor-tool-btn.is-active, .rich-editor-dropdown-item.is-active').forEach(b => {
        b.classList.remove('is-active');
        b.removeAttribute('aria-pressed');
      });
      return;
    }
    const checks = {
      'bold': () => this.editor.isActive('bold'),
      'italic': () => this.editor.isActive('italic'),
      'underline': () => this.editor.isActive('underline'),
      'strike': () => this.editor.isActive('strike'),
      'heading-2': () => this.editor.isActive('heading', { level: 2 }),
      'heading-3': () => this.editor.isActive('heading', { level: 3 }),
      'format-h1': () => this.editor.isActive('heading', { level: 1 }),
      'format-h2': () => this.editor.isActive('heading', { level: 2 }),
      'format-h3': () => this.editor.isActive('heading', { level: 3 }),
      'format-h4': () => this.editor.isActive('heading', { level: 4 }),
      'format-p': () => !this.editor.isActive('heading'),
      'quote': () => this.editor.isActive('blockquote'),
      'code': () => this.editor.isActive('codeBlock'),
      'bullet-list': () => this.editor.isActive('bulletList'),
      'ordered-list': () => this.editor.isActive('orderedList'),
      'task-list': () => this.editor.isActive('taskList'),
      'insert-table': () => this.editor.isActive('table'),
      'insert-spoiler': () => this.editor.isActive('spoiler'),
      'link': () => this.editor.isActive('link'),
      'align-left': () => this.editor.isActive({ textAlign: 'left' }) || (!this.editor.isActive({ textAlign: 'center' }) && !this.editor.isActive({ textAlign: 'right' }) && !this.editor.isActive({ textAlign: 'justify' })),
      'align-center': () => this.editor.isActive({ textAlign: 'center' }),
      'align-right': () => this.editor.isActive({ textAlign: 'right' }),
      'align-justify': () => this.editor.isActive({ textAlign: 'justify' }),
    };
    Object.keys(checks).forEach(action => {
      const btn = this.toolbar.querySelector('[data-action="' + action + '"]');
      if (btn) {
        let active = false;
        try {
          active = checks[action]();
        } catch (_) {}
        btn.classList.toggle('is-active', !!active);
        if (active) {
          btn.setAttribute('aria-pressed', 'true');
        } else {
          btn.removeAttribute('aria-pressed');
        }
      }
    });

    const alignIcon = this.toolbar.querySelector('[data-align-icon]');
    if (alignIcon) {
      let currentAlign = 'left';
      if (this.editor.isActive({ textAlign: 'center' })) currentAlign = 'center';
      else if (this.editor.isActive({ textAlign: 'right' })) currentAlign = 'right';
      else if (this.editor.isActive({ textAlign: 'justify' })) currentAlign = 'justify';
      alignIcon.className = 'fa-solid fa-align-' + currentAlign;
    }

    const headingLabel = this.toolbar.querySelector('[data-heading-label]');
    if (headingLabel) {
      let activeLevel = 0;
      for (let lvl = 1; lvl <= 4; lvl++) {
        if (this.editor.isActive('heading', { level: lvl })) {
          activeLevel = lvl;
          break;
        }
      }
      if (activeLevel > 0) {
        headingLabel.textContent = 'H' + activeLevel;
      } else {
        headingLabel.textContent = this.labels.format_paragraph || 'Paragraph';
      }
    }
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

    this.updateToolbarActiveStates();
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

  executeAction(action) {
    if (this.currentMode === 'visual' && this.editor) {
      this.executeVisualAction(action);
    } else if (this.currentMode === 'markdown' && this.sourceTextarea) {
      this.executeMarkdownAction(action);
    }
  }

  executeVisualAction(action) {
    const chain = this.editor.chain().focus();
    switch (action) {
      case 'bold':
        chain.toggleBold().run();
        break;
      case 'italic':
        chain.toggleItalic().run();
        break;
      case 'underline':
        chain.toggleUnderline().run();
        break;
      case 'strike':
        chain.toggleStrike().run();
        break;
      case 'format-p':
        chain.setParagraph().run();
        break;
      case 'format-h1':
        chain.toggleHeading({ level: 1 }).run();
        break;
      case 'format-h2':
      case 'heading-2':
        chain.toggleHeading({ level: 2 }).run();
        break;
      case 'format-h3':
      case 'heading-3':
        chain.toggleHeading({ level: 3 }).run();
        break;
      case 'format-h4':
        chain.toggleHeading({ level: 4 }).run();
        break;
      case 'quote':
        chain.toggleBlockquote().run();
        break;
      case 'code':
        if (this.editor.isActive('codeBlock')) {
          const curLang = this.editor.getAttributes('codeBlock').language || 'plaintext';
          this.promptCodeLanguage(curLang, chosenLang => {
            this.editor.chain().focus().updateAttributes('codeBlock', { language: chosenLang }).run();
          });
        } else {
          this.promptCodeLanguage('php', chosenLang => {
            this.editor.chain().focus().toggleCodeBlock({ language: chosenLang }).run();
          });
        }
        break;
      case 'bullet-list':
        chain.toggleBulletList().run();
        break;
      case 'ordered-list':
        chain.toggleOrderedList().run();
        break;
      case 'task-list':
        chain.toggleTaskList().run();
        break;
      case 'align-left':
        chain.setTextAlign('left').run();
        break;
      case 'align-center':
        chain.setTextAlign('center').run();
        break;
      case 'align-right':
        chain.setTextAlign('right').run();
        break;
      case 'align-justify':
        chain.setTextAlign('justify').run();
        break;
      case 'insert-table':
        chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run();
        break;
      case 'insert-spoiler':
        this.promptSpoiler(title => {
          this.editor.chain().focus().insertContent({
            type: 'spoiler',
            attrs: { title: title || '', type: 'collapse' },
            content: [{ type: 'paragraph' }],
          }).run();
        });
        break;
      case 'insert-video':
        this.promptVideo(url => {
          const parsed = this.parseVideoUrl(url);
          if (parsed) {
            this.editor.chain().focus().insertContent({
              type: 'embed',
              attrs: { provider: parsed.provider, id: parsed.id, kind: 'video' },
            }).run();
          }
        });
        break;
      case 'upload-image':
        this.promptImage(url => {
          if (url) {
            this.editor.chain().focus().setImage({ src: url }).run();
          }
        });
        break;
      case 'link':
        this.promptLink(url => {
          if (url) {
            this.editor.chain().focus().setLink({ href: url }).run();
          }
        });
        break;
      case 'emoji-picker':
        this.openEmojiPicker(emoji => {
          if (emoji) {
            this.editor.chain().focus().insertContent(emoji).run();
          }
        });
        break;
    }
  }

  executeMarkdownAction(action) {
    if (!this.sourceTextarea) return;
    const start = this.sourceTextarea.selectionStart;
    const end = this.sourceTextarea.selectionEnd;
    const val = this.sourceTextarea.value;
    const selected = val.substring(start, end);

    switch (action) {
      case 'bold':
        this.wrapTextareaSelection('**', '**');
        break;
      case 'italic':
        this.wrapTextareaSelection('*', '*');
        break;
      case 'underline':
        this.wrapTextareaSelection('[u]', '[/u]');
        break;
      case 'strike':
        this.wrapTextareaSelection('~~', '~~');
        break;
      case 'format-p':
        this.replaceHeadingLines(0);
        break;
      case 'format-h1':
        this.replaceHeadingLines(1);
        break;
      case 'format-h2':
      case 'heading-2':
        this.replaceHeadingLines(2);
        break;
      case 'format-h3':
      case 'heading-3':
        this.replaceHeadingLines(3);
        break;
      case 'format-h4':
        this.replaceHeadingLines(4);
        break;
      case 'quote':
        this.prefixTextareaLines('> ');
        break;
      case 'code':
        this.promptCodeLanguage('php', chosenLang => {
          this.wrapTextareaSelection('```' + chosenLang + '\n', '\n```');
        });
        break;
      case 'bullet-list':
        this.prefixTextareaLines('- ');
        break;
      case 'ordered-list':
        this.prefixTextareaLines('1. ');
        break;
      case 'task-list':
        this.prefixTextareaLines('- [ ] ');
        break;
      case 'align-left':
        this.wrapTextareaSelection('<p align="left">\n', '\n</p>');
        break;
      case 'align-center':
        this.wrapTextareaSelection('<p align="center">\n', '\n</p>');
        break;
      case 'align-right':
        this.wrapTextareaSelection('<p align="right">\n', '\n</p>');
        break;
      case 'align-justify':
        this.wrapTextareaSelection('<p align="justify">\n', '\n</p>');
        break;
      case 'insert-table':
        this.insertTextarea('\n| Header 1 | Header 2 |\n| --- | --- |\n| Cell 1 | Cell 2 |\n');
        break;
      case 'insert-spoiler':
        this.promptSpoiler(title => {
          const tAttr = title ? ' title="' + title + '"' : '';
          this.wrapTextareaSelection('[spoiler' + tAttr + ']\n', '\n[/spoiler]');
        });
        break;
      case 'insert-video':
        this.promptVideo(url => {
          const parsed = this.parseVideoUrl(url);
          if (parsed) {
            this.insertTextarea('[[embed provider="' + parsed.provider + '" id="' + parsed.id + '" kind="video"]]');
          }
        });
        break;
      case 'upload-image':
        this.promptImage(url => {
          if (url) {
            this.insertTextarea('![image](' + url + ')');
          }
        });
        break;
      case 'link':
        this.promptLink(url => {
          if (url) {
            if (selected) {
              this.insertTextarea('[' + selected + '](' + url + ')');
            } else {
              this.insertTextarea('[' + url + '](' + url + ')');
            }
          }
        });
        break;
      case 'emoji-picker':
        this.openEmojiPicker(emoji => {
          if (emoji) {
            this.insertTextarea(emoji);
          }
        });
        break;
    }
  }

  wrapTextareaSelection(before, after) {
    if (!this.sourceTextarea) return;
    const start = this.sourceTextarea.selectionStart;
    const end = this.sourceTextarea.selectionEnd;
    const val = this.sourceTextarea.value;
    const selected = val.substring(start, end);
    const replacement = before + selected + after;
    this.sourceTextarea.setRangeText(replacement, start, end, 'select');
    this.sourceTextarea.dispatchEvent(new Event('input', { bubbles: true }));
    this.sourceTextarea.focus();
  }

  prefixTextareaLines(prefix) {
    if (!this.sourceTextarea) return;
    const start = this.sourceTextarea.selectionStart;
    const end = this.sourceTextarea.selectionEnd;
    const val = this.sourceTextarea.value;
    const lineStart = val.lastIndexOf('\n', start - 1) + 1;
    let lineEnd = val.indexOf('\n', end);
    if (lineEnd === -1) lineEnd = val.length;

    const selectedLines = val.substring(lineStart, lineEnd);
    const lines = selectedLines.split('\n');
    const allPrefixed = lines.length > 0 && lines.every(line => line.startsWith(prefix));
    const transformed = lines.map(line => {
      if (allPrefixed) {
        return line.substring(prefix.length);
      }
      const cleaned = line.replace(new RegExp('^([*+-]\\s+(\\[[ xX]\\]\\s+)?|\\d+\\.\\s+)'), '');
      return prefix + cleaned;
    }).join('\n');

    this.sourceTextarea.setRangeText(transformed, lineStart, lineEnd, 'select');
    this.sourceTextarea.dispatchEvent(new Event('input', { bubbles: true }));
    this.sourceTextarea.focus();
  }

  replaceHeadingLines(level) {
    if (!this.sourceTextarea) return;
    const start = this.sourceTextarea.selectionStart;
    const end = this.sourceTextarea.selectionEnd;
    const val = this.sourceTextarea.value;
    const lineStart = val.lastIndexOf('\n', start - 1) + 1;
    let lineEnd = val.indexOf('\n', end);
    if (lineEnd === -1) lineEnd = val.length;

    const selectedLines = val.substring(lineStart, lineEnd);
    const prefix = level > 0 ? '#'.repeat(level) + ' ' : '';
    const transformed = selectedLines
      .split('\n')
      .map(line => prefix + line.replace(new RegExp('^#{1,6}[ \\t]*'), ''))
      .join('\n');

    this.sourceTextarea.setRangeText(transformed, lineStart, lineEnd, 'select');
    this.sourceTextarea.dispatchEvent(new Event('input', { bubbles: true }));
    this.sourceTextarea.focus();
  }

  insertTextarea(text) {
    if (!this.sourceTextarea) return;
    const start = this.sourceTextarea.selectionStart;
    const end = this.sourceTextarea.selectionEnd;
    this.sourceTextarea.setRangeText(text, start, end, 'end');
    this.sourceTextarea.dispatchEvent(new Event('input', { bubbles: true }));
    this.sourceTextarea.focus();
  }

  promptLink(callback) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: this.container.dataset.swalLinkTitle || this.labels.link_prompt,
        input: 'url',
        inputPlaceholder: this.container.dataset.swalLinkPlaceholder || 'https://',
        showCancelButton: true,
        confirmButtonText: this.labels.insert,
        cancelButtonText: this.labels.cancel,
      }).then(result => {
        if (result.isConfirmed && result.value) {
          callback(result.value);
        }
      });
    } else {
      callback('https://');
    }
  }

  promptImage(callback) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: this.labels.image_prompt,
        input: 'url',
        inputPlaceholder: 'https://',
        showCancelButton: true,
        confirmButtonText: this.labels.insert,
        cancelButtonText: this.labels.cancel,
      }).then(result => {
        if (result.isConfirmed && result.value) {
          callback(result.value);
        }
      });
    } else {
      callback('https://');
    }
  }

  promptSpoiler(callback) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: this.container.dataset.swalSpoilerTitle || this.labels.spoiler_prompt,
        input: 'text',
        inputPlaceholder: this.labels.spoiler_prompt,
        showCancelButton: true,
        confirmButtonText: this.labels.insert,
        cancelButtonText: this.labels.cancel,
      }).then(result => {
        if (result.isConfirmed) {
          callback(result.value || '');
        }
      });
    } else {
      callback('');
    }
  }

  promptVideo(callback) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: this.container.dataset.swalVideoTitle || this.labels.video_prompt,
        input: 'url',
        inputPlaceholder: 'https://www.youtube.com/watch?v=...',
        showCancelButton: true,
        confirmButtonText: this.labels.insert,
        cancelButtonText: this.labels.cancel,
      }).then(result => {
        if (result.isConfirmed && result.value) {
          callback(result.value);
        }
      });
    } else {
      callback('');
    }
  }

  parseVideoUrl(url) {
    if (!url) return null;
    const ytMatch = url.match(new RegExp('(?:youtube\\.com\\/(?:[^\\/]+\\/.+\\/|(?:v|e(?:mbed)?)\\/|.*[?&]v=)|youtu\\.be\\/)([^\"&?\\/\\s]{11})', 'i'));
    if (ytMatch) {
      return { provider: 'youtube', id: ytMatch[1] };
    }
    const vmMatch = url.match(new RegExp('(?:vimeo\\.com\\/)(\\d+)', 'i'));
    if (vmMatch) {
      return { provider: 'vimeo', id: vmMatch[1] };
    }
    const twMatch = url.match(new RegExp('(?:twitch\\.tv\\/)([a-zA-Z0-9_]+)', 'i'));
    if (twMatch) {
      return { provider: 'twitch', id: twMatch[1] };
    }
    return null;
  }

  openEmojiPicker(callback) {
    const defaultEmojis = ['😀', '😂', '😍', '👍', '🎉', '🔥', '🚀', '❤️', '💡', '✨'];
    if (window.Swal && typeof window.Swal.fire === 'function') {
      const html = defaultEmojis.map(e => '<button type="button" class="rich-editor-emoji-option" data-emoji="' + e + '">' + e + '</button>').join(' ');
      window.Swal.fire({
        title: this.labels.emoji || '',
        html: '<div class="rich-editor-emoji-grid">' + html + '</div>',
        showConfirmButton: false,
        didOpen: popup => {
          popup.querySelectorAll('[data-emoji]').forEach(btn => {
            btn.addEventListener('click', () => {
              callback(btn.dataset.emoji);
              window.Swal.close();
            });
          });
        },
      });
    } else {
      callback(defaultEmojis[0] || '😀');
    }
  }

  promptCodeLanguage(currentLang, callback) {
    const defaultLang = currentLang || 'php';
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        title: this.labels.code_select_language || '',
        input: 'select',
        inputOptions: {
          'php': 'PHP',
          'javascript': 'JavaScript',
          'typescript': 'TypeScript',
          'python': 'Python',
          'html': 'HTML',
          'css': 'CSS',
          'sql': 'SQL',
          'bash': 'Bash / Shell',
          'json': 'JSON',
          'java': 'Java',
          'cpp': 'C++',
          'csharp': 'C#',
          'rust': 'Rust',
          'go': 'Go',
          'markdown': 'Markdown',
          'plaintext': 'Plain Text',
        },
        inputValue: defaultLang,
        showCancelButton: true,
        confirmButtonText: this.labels.insert || '',
        cancelButtonText: this.labels.cancel || '',
      }).then(result => {
        if (result.isConfirmed && result.value) {
          callback(result.value);
        }
      });
    } else {
      callback(defaultLang);
    }
  }

  bindTextarea() {
    if (this.sourceTextarea) {
      this.sourceTextarea.addEventListener('input', () => {
        this.updateCounters();
        this.setSyncStatus('ready');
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

  bindDragAndDrop() {
    const surfaces = [this.visualSurface, this.sourceTextarea].filter(Boolean);
    surfaces.forEach(el => {
      el.addEventListener('dragover', e => {
        e.preventDefault();
        this.container.classList.add('is-dragover');
      });
      el.addEventListener('dragleave', e => {
        if (!this.container.contains(e.relatedTarget)) {
          this.container.classList.remove('is-dragover');
        }
      });
      el.addEventListener('drop', e => {
        e.preventDefault();
        this.container.classList.remove('is-dragover');
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        if (files && files.length > 0 && files[0].type.startsWith('image/')) {
          this.uploadFile(files[0]);
        }
      });
    });
  }

  bindPaste() {
    const surfaces = [this.visualSurface, this.sourceTextarea].filter(Boolean);
    surfaces.forEach(el => {
      el.addEventListener('paste', e => {
        const items = e.clipboardData ? e.clipboardData.items : null;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
          if (items[i].type.startsWith('image/')) {
            const file = items[i].getAsFile();
            if (file) {
              e.preventDefault();
              this.uploadFile(file);
              break;
            }
          }
        }
      });
    });
  }

  uploadFile(file) {
    this.setSyncStatus('syncing');
    const formData = new FormData();
    formData.append('file', file);
    formData.append('image', file);

    const csrf = document.querySelector('meta[name="csrf-token"]');
    const headers = {};
    if (csrf && csrf.content) {
      headers['X-CSRF-TOKEN'] = csrf.content;
    }

    fetch(this.uploadUrl, {
      method: 'POST',
      body: formData,
      headers: headers,
    })
      .then(res => res.json())
      .then(data => {
        const url = (data && data.data && data.data.url) || (data && data.url) || '';
        if (url) {
          if (this.currentMode === 'visual' && this.editor) {
            this.editor.chain().focus().setImage({ src: url }).run();
          } else {
            this.insertTextarea('![' + file.name + '](' + url + ')');
          }
          this.setSyncStatus('ready');
        } else {
          this.setSyncStatus('error');
        }
      })
      .catch(() => {
        this.setSyncStatus('error');
      });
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

  refreshPreview(immediate = false) {
    if (!this.previewSurface) return;

    if (this.previewAbortController) {
      this.previewAbortController.abort();
    }
    clearTimeout(this.previewDebounceTimer);

    const content = this.getValue();
    if (!content.trim()) {
      const doc = new DOMParser().parseFromString(
        '<div class="rich-editor-preview-placeholder"><i class="fa-solid fa-eye-slash"></i><span>' + this.labels.preview_empty + '</span></div>',
        'text/html'
      );
      this.previewSurface.replaceChildren(...doc.body.childNodes);
      this.setSyncStatus('ready');
      return;
    }

    const runFetch = () => {
      this.previewAbortController = new AbortController();
      this.setSyncStatus('syncing');

      const csrf = document.querySelector('meta[name="csrf-token"]');
      const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      };
      if (csrf && csrf.content) {
        headers['X-CSRF-TOKEN'] = csrf.content;
      }

      fetch(this.previewUrl, {
        method: 'POST',
        headers: headers,
        body: JSON.stringify({
          content: content,
          content_format: 'markdown_v1',
        }),
        signal: this.previewAbortController.signal,
      })
        .then(res => {
          if (!res.ok) throw new Error('Preview error');
          return res.json();
        })
        .then(data => {
          const html = (data && data.data && data.data.html) || (data && data.html) || '';
          const doc = new DOMParser().parseFromString(html, 'text/html');
          this.previewSurface.replaceChildren(...doc.body.childNodes);
          this.setSyncStatus('ready');
        })
        .catch(err => {
          if (err.name === 'AbortError') return;
          const errorDoc = new DOMParser().parseFromString(
            '<div class="rich-editor-preview-error"><p>' + this.labels.preview_error + '</p><button type="button" class="rich-editor-retry-btn">' + this.labels.retry + '</button></div>',
            'text/html'
          );
          this.previewSurface.replaceChildren(...errorDoc.body.childNodes);
          const retryBtn = this.previewSurface.querySelector('.rich-editor-retry-btn');
          if (retryBtn) {
            retryBtn.addEventListener('click', () => this.refreshPreview(true));
          }
          this.setSyncStatus('error');
        });
    };

    if (immediate) {
      runFetch();
    } else {
      this.previewDebounceTimer = setTimeout(runFetch, 300);
    }
  }

  debouncedPreview() {
    this.refreshPreview(false);
  }

  destroy() {
    if (this.previewAbortController) {
      this.previewAbortController.abort();
    }
    clearTimeout(this.previewDebounceTimer);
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

export function initRichEditors(root = document) {
  const containers = root.querySelectorAll('[data-rich-editor="true"]');
  containers.forEach(el => {
    if (!el._richEditorInstance) {
      new RichEditorInstance(el);
    }
  });
}

if (typeof window !== 'undefined') {
  window.RichEditorInstance = RichEditorInstance;
  window.initRichEditors = initRichEditors;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initRichEditors());
  } else {
    initRichEditors();
  }

  window.addEventListener('htmx:afterSwap', e => {
    const target = (e && e.detail && e.detail.target) || document;
    initRichEditors(target);
  });

  window.addEventListener('htmx:beforeCleanupElement', e => {
    const el = e && e.detail && e.detail.elt;
    if (el && el.querySelectorAll) {
      el.querySelectorAll('[data-rich-editor="true"]').forEach(c => {
        if (c._richEditorInstance && typeof c._richEditorInstance.destroy === 'function') {
          c._richEditorInstance.destroy();
        }
      });
    }
  });
}
