export class CustomWysiwygEditor {
  constructor(containerElement, options = {}) {
    this.container = containerElement;
    this.options = options;
    this.init();
  }

  init() {
    const labels = this.options.labels || {};
    this.container.classList.add('custom-wysiwyg-wrapper');
    this.container.innerHTML = `
      <div class="wysiwyg-toolbar card flex flex--wrap gap--xs p-2 mb-2">
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="bold" title="${labels.bold || ''}"><b>B</b></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="italic" title="${labels.italic || ''}"><i>I</i></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="underline" title="${labels.underline || ''}"><u>U</u></button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="strikeThrough" title="${labels.strike || ''}"><s>S</s></button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="h2" title="${labels.headingTwo || ''}">H2</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="h3" title="${labels.headingThree || ''}">H3</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="p" title="${labels.paragraph || ''}">P</button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="insertUnorderedList" title="${labels.unorderedList || ''}">${labels.unorderedList || ''}</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="insertOrderedList" title="${labels.orderedList || ''}">${labels.orderedList || ''}</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="blockquote" title="${labels.quote || ''}">${labels.quote || ''}</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="formatBlock" data-val="pre" title="${labels.code || ''}">${labels.code || ''}</button>
        <span class="border-right mx-1"></span>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="createLink" title="${labels.link || ''}">${labels.link || ''}</button>
        <button type="button" class="btn btn--ghost btn--sm" data-cmd="removeFormat" title="${labels.clear || ''}">${labels.clear || ''}</button>
      </div>
      <div class="wysiwyg-content wysiwyg-content--editable card p-4 input" contenteditable="true">
        ${this.options.initialValue || '<p></p>'}
      </div>
    `;

    this.editorElement = this.container.querySelector('.wysiwyg-content');
    this.toolbarElement = this.container.querySelector('.wysiwyg-toolbar');
    this.setSafeContent(this.options.initialValue || '<p></p>');
    this.bindEvents();
  }

  setSafeContent(html) {
    if (!this.editorElement) return;
    if (!html) {
      const p = document.createElement('p');
      this.editorElement.replaceChildren(p);
      return;
    }
    const parsed = new DOMParser().parseFromString(html, 'text/html');
    parsed.querySelectorAll('script, iframe, object, embed, style, link, meta, base').forEach(el => el.remove());
    parsed.querySelectorAll('*').forEach(el => {
      Array.from(el.attributes).forEach(attr => {
        if (attr.name.startsWith('on') || attr.value.trim().toLowerCase().startsWith('javascript:')) {
          el.removeAttribute(attr.name);
        }
      });
    });
    this.editorElement.replaceChildren(...Array.from(parsed.body.childNodes).map(node => document.importNode(node, true)));
  }

  bindEvents() {
    this.toolbarElement.addEventListener('click', async event => {
      const button = event.target.closest('button');
      if (!button) return;

      event.preventDefault();
      const command = button.dataset.cmd;
      const value = button.dataset.val || null;

      if (command === 'createLink') {
        if (typeof Swal === 'undefined') return;
        const swal = window.getSwalDark ? window.getSwalDark() : Swal;
        const result = await swal.fire({
          title: this.options.labels?.enterUrl || '',
          input: 'url',
          showCancelButton: true
        });
        if (result.isConfirmed && result.value) document.execCommand(command, false, result.value);
      } else if (value) {
        document.execCommand(command, false, value);
      } else {
        document.execCommand(command, false, null);
      }

      this.editorElement.focus();
      this.onChange();
    });

    let inputDebounceTimer = null;
    this.editorElement.addEventListener('input', () => {
      clearTimeout(inputDebounceTimer);
      inputDebounceTimer = setTimeout(() => this.onChange(), 150);
    });
  }

  onChange() {
    if (typeof this.options.onChange === 'function') {
      this.options.onChange(this.getContent());
    }
  }

  getContent() {
    return this.editorElement ? this.editorElement.innerHTML : '';
  }

  setContent(html) {
    this.setSafeContent(html);
  }
}
