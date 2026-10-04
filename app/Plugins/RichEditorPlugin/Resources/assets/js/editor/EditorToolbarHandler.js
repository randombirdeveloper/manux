import {
  promptLink,
  promptImage,
  promptSpoiler,
  promptVideo,
  openEmojiPicker,
  promptCodeLanguage,
  parseVideoUrl,
} from './EditorPrompts.js';

export class EditorToolbarHandler {
  constructor(instance) {
    this.instance = instance;
  }

  get toolbar() {
    return this.instance.toolbar;
  }

  get editor() {
    return this.instance.editor;
  }

  get sourceTextarea() {
    return this.instance.sourceTextarea;
  }

  get labels() {
    return this.instance.labels;
  }

  get container() {
    return this.instance.container;
  }

  updateToolbarActiveStates() {
    if (!this.toolbar) return;
    if (this.instance.currentMode !== 'visual' || !this.editor) {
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

  executeAction(action) {
    if (this.instance.currentMode === 'visual' && this.editor) {
      this.executeVisualAction(action);
    } else if (this.instance.currentMode === 'markdown' && this.sourceTextarea) {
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
          promptCodeLanguage(this.labels, curLang, chosenLang => {
            this.editor.chain().focus().updateAttributes('codeBlock', { language: chosenLang }).run();
          });
        } else {
          promptCodeLanguage(this.labels, 'php', chosenLang => {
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
        promptSpoiler(this.labels, this.container.dataset, title => {
          this.editor.chain().focus().insertContent({
            type: 'spoiler',
            attrs: { title: title || '', type: 'collapse' },
            content: [{ type: 'paragraph' }],
          }).run();
        });
        break;
      case 'insert-video':
        promptVideo(this.labels, this.container.dataset, url => {
          const parsed = parseVideoUrl(url);
          if (parsed) {
            this.editor.chain().focus().insertContent({
              type: 'embed',
              attrs: { provider: parsed.provider, id: parsed.id, kind: 'video' },
            }).run();
          }
        });
        break;
      case 'upload-image':
        promptImage(this.labels, url => {
          if (url) {
            this.editor.chain().focus().setImage({ src: url }).run();
          }
        });
        break;
      case 'link':
        promptLink(this.labels, this.container.dataset, url => {
          if (url) {
            this.editor.chain().focus().setLink({ href: url }).run();
          }
        });
        break;
      case 'emoji-picker':
        openEmojiPicker(this.labels, emoji => {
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
        promptCodeLanguage(this.labels, 'php', chosenLang => {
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
        promptSpoiler(this.labels, this.container.dataset, title => {
          const tAttr = title ? ' title="' + title + '"' : '';
          this.wrapTextareaSelection('[spoiler' + tAttr + ']\n', '\n[/spoiler]');
        });
        break;
      case 'insert-video':
        promptVideo(this.labels, this.container.dataset, url => {
          const parsed = parseVideoUrl(url);
          if (parsed) {
            this.insertTextarea('[[embed provider="' + parsed.provider + '" id="' + parsed.id + '" kind="video"]]');
          }
        });
        break;
      case 'upload-image':
        promptImage(this.labels, url => {
          if (url) {
            this.insertTextarea('![image](' + url + ')');
          }
        });
        break;
      case 'link':
        promptLink(this.labels, this.container.dataset, url => {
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
        openEmojiPicker(this.labels, emoji => {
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
}
