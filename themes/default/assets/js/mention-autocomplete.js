export class MentionAutocomplete {
  constructor(textarea, options = {}) {
    this.textarea = textarea;
    this.options = Object.assign({
      minChars: 1,
      maxSuggestions: 6,
      searchEndpoint: window.__appConfig?.api?.searchInstant || '',
    }, options);

    this.dropdown = null;
    this.candidates = [];
    this.selectedIndex = -1;
    this.mentionMatch = null;
    this.abortController = null;

    this.init();
  }

  init() {
    if (!this.textarea) return;

    this.dropdown = document.createElement('div');
    this.dropdown.className = 'mention-dropdown hidden';
    this.dropdown.setAttribute('role', 'listbox');
    this.dropdown.setAttribute('aria-label', 'User Mentions');
    document.body.appendChild(this.dropdown);

    this.onInput = this.handleInput.bind(this);
    this.onKeyDown = this.handleKeyDown.bind(this);
    this.onBlur = this.handleBlur.bind(this);

    this.textarea.addEventListener('input', this.onInput);
    this.textarea.addEventListener('keydown', this.onKeyDown);
    this.textarea.addEventListener('blur', this.onBlur);
  }

  destroy() {
    if (this.textarea) {
      this.textarea.removeEventListener('input', this.onInput);
      this.textarea.removeEventListener('keydown', this.onKeyDown);
      this.textarea.removeEventListener('blur', this.onBlur);
    }
    if (this.dropdown && this.dropdown.parentNode) {
      this.dropdown.parentNode.removeChild(this.dropdown);
    }
  }

  getMentionMatch() {
    const text = this.textarea.value;
    const cursor = this.textarea.selectionStart;
    const beforeCursor = text.substring(0, cursor);
    const match = beforeCursor.match(/(?:^|\s)@([a-zA-Z0-9_\-\.]{1,30})$/);

    if (!match) return null;

    const query = match[1];
    const startIndex = beforeCursor.lastIndexOf('@' + query);
    return {
      query: query.toLowerCase(),
      startIndex,
      endIndex: cursor,
    };
  }

  async handleInput() {
    this.mentionMatch = this.getMentionMatch();
    if (!this.mentionMatch || this.mentionMatch.query.length < this.options.minChars) {
      this.hide();
      return;
    }

    const query = this.mentionMatch.query;
    const localUsers = this.extractLocalUsers();
    const filtered = localUsers.filter((u) => u.toLowerCase().startsWith(query));

    if (filtered.length > 0) {
      this.candidates = filtered.slice(0, this.options.maxSuggestions);
      this.render();
      this.show();
      return;
    }

    if (this.options.searchEndpoint) {
      try {
        if (this.abortController) {
          this.abortController.abort();
        }
        this.abortController = new AbortController();
        const res = await fetch(`${this.options.searchEndpoint}?q=${encodeURIComponent(query)}&type=members`, {
          signal: this.abortController.signal,
          headers: { Accept: 'application/json' },
        });
        if (res.ok) {
          const data = await res.json();
          const items = Array.isArray(data.items) ? data.items : (Array.isArray(data) ? data : []);
          const usernames = items.map((i) => i.username || i.title || '').filter(Boolean);
          if (usernames.length > 0) {
            this.candidates = usernames.slice(0, this.options.maxSuggestions);
            this.render();
            this.show();
            return;
          }
        }
      } catch (_) {}
    }

    this.hide();
  }

  extractLocalUsers() {
    const set = new Set();
    document.querySelectorAll('[data-author-username], .post-author-name, .postbit__author-name, .author-name').forEach((el) => {
      const name = (el.dataset.authorUsername || el.textContent || '').trim();
      if (name) set.add(name);
    });
    return Array.from(set);
  }

  render() {
    this.dropdown.innerHTML = '';
    this.selectedIndex = 0;

    this.candidates.forEach((name, idx) => {
      const item = document.createElement('div');
      item.className = 'mention-item' + (idx === 0 ? ' is-active' : '');
      item.setAttribute('role', 'option');
      item.setAttribute('data-username', name);

      const icon = document.createElement('i');
      icon.className = 'fa-solid fa-at mention-item__icon';

      const label = document.createElement('span');
      label.className = 'mention-item__name';
      label.textContent = name;

      item.appendChild(icon);
      item.appendChild(label);

      item.addEventListener('mousedown', (e) => {
        e.preventDefault();
        this.insertMention(name);
      });

      this.dropdown.appendChild(item);
    });
  }

  show() {
    if (!this.candidates.length) return;
    this.positionDropdown();
    this.dropdown.classList.remove('hidden');
  }

  hide() {
    if (this.dropdown) {
      this.dropdown.classList.add('hidden');
    }
    this.candidates = [];
    this.selectedIndex = -1;
  }

  positionDropdown() {
    const rect = this.textarea.getBoundingClientRect();
    const dropdownHeight = 180;
    const spaceBelow = window.innerHeight - rect.bottom;

    if (spaceBelow < dropdownHeight && rect.top > dropdownHeight) {
      this.dropdown.style.top = `${window.scrollY + rect.top - dropdownHeight - 8}px`;
    } else {
      this.dropdown.style.top = `${window.scrollY + rect.bottom + 4}px`;
    }
    this.dropdown.style.left = `${window.scrollX + rect.left}px`;
    this.dropdown.style.width = `${Math.min(280, rect.width)}px`;
  }

  handleKeyDown(e) {
    if (this.dropdown.classList.contains('hidden') || !this.candidates.length) {
      return;
    }

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      this.selectedIndex = (this.selectedIndex + 1) % this.candidates.length;
      this.updateActiveItem();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      this.selectedIndex = (this.selectedIndex - 1 + this.candidates.length) % this.candidates.length;
      this.updateActiveItem();
    } else if (e.key === 'Enter' || e.key === 'Tab') {
      if (this.selectedIndex >= 0 && this.selectedIndex < this.candidates.length) {
        e.preventDefault();
        this.insertMention(this.candidates[this.selectedIndex]);
      }
    } else if (e.key === 'Escape') {
      this.hide();
    }
  }

  updateActiveItem() {
    const items = this.dropdown.querySelectorAll('.mention-item');
    items.forEach((it, idx) => {
      it.classList.toggle('is-active', idx === this.selectedIndex);
    });
  }

  insertMention(username) {
    if (!this.mentionMatch) return;
    const text = this.textarea.value;
    const before = text.substring(0, this.mentionMatch.startIndex);
    const after = text.substring(this.mentionMatch.endIndex);
    const insertion = `@${username} `;

    this.textarea.value = before + insertion + after;
    const newPos = before.length + insertion.length;
    this.textarea.setSelectionRange(newPos, newPos);
    this.textarea.focus();
    this.textarea.dispatchEvent(new Event('input', { bubbles: true }));
    this.hide();
  }

  handleBlur() {
    setTimeout(() => {
      this.hide();
    }, 150);
  }
}

export function initMentionAutocomplete(selector = '#thread-reply-textarea') {
  const textarea = document.querySelector(selector);
  if (!textarea || textarea.__mentionInitialized) return null;
  textarea.__mentionInitialized = true;
  return new MentionAutocomplete(textarea);
}
