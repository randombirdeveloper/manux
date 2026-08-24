export class CustomWysiwygEditor {
  constructor(containerElement, options = {}) {
    this.container = containerElement;
    this.options = options;
    this.init();
  }

  init() {
    this.container.classList.add('custom-wysiwyg-wrapper');
    this.container.innerHTML = `
      <div class="wysiwyg-toolbar card flex flex--wrap gap--xs p-2 mb-2">
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="bold" title="Bold"><b>B</b></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="italic" title="Italic"><i>I</i></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="underline" title="Underline"><u>U</u></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="strikeThrough" title="Strike"><s>S</s></button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="h2" title="H2">H2</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="h3" title="H3">H3</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="p" title="Paragraph">P</button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="insertUnorderedList" title="UL">• List</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="insertOrderedList" title="OL">1. List</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="blockquote" title="Quote">“ Quote</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="pre" title="Code">&lt;/&gt;</button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="createLink" title="Link">🔗 Link</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="removeFormat" title="Clear">🧹 Clear</button>
      </div>
      <div class="wysiwyg-content card p-4 input" contenteditable="true" style="min-height: 150px; outline: none;">
        ${this.options.initialValue || '<p></p>'}
      </div>
    `;

    this.editorEl = this.container.querySelector('.wysiwyg-content');
    this.toolbarEl = this.container.querySelector('.wysiwyg-toolbar');

    this.bindEvents();
  }

  bindEvents() {
    this.toolbarEl.addEventListener('click', (e) => {
      const btn = e.target.closest('button');
      if (!btn) return;

      e.preventDefault();
      const cmd = btn.dataset.cmd;
      const val = btn.dataset.val || null;

      if (cmd === 'createLink') {
        const url = prompt('Enter URL:');
        if (url) document.execCommand(cmd, false, url);
      } else if (val) {
        document.execCommand(cmd, false, val);
      } else {
        document.execCommand(cmd, false, null);
      }

      this.editorEl.focus();
      this.onChange();
    });

    this.editorEl.addEventListener('input', () => this.onChange());
  }

  onChange() {
    if (typeof this.options.onChange === 'function') {
      this.options.onChange(this.getContent());
    }
  }

  getContent() {
    return this.editorEl.innerHTML;
  }

  setContent(html) {
    this.editorEl.innerHTML = html;
  }
}
