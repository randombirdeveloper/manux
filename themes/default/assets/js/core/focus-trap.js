export class FocusTrap {
  constructor(element, options = {}) {
    this.element = element;
    this.onClose = options.onClose || null;
    this.returnFocusEl = options.returnFocusEl || (typeof document !== 'undefined' ? document.activeElement : null);
    this.handleKeyDown = this.handleKeyDown.bind(this);
    this.focusableSelector = 'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
  }

  activate() {
    if (!this.element) return;
    document.addEventListener('keydown', this.handleKeyDown);
    const focusable = this.getFocusableElements();
    if (focusable.length > 0) {
      focusable[0].focus();
    } else {
      this.element.setAttribute('tabindex', '-1');
      this.element.focus();
    }
  }

  deactivate() {
    document.removeEventListener('keydown', this.handleKeyDown);
    if (this.returnFocusEl && typeof this.returnFocusEl.focus === 'function') {
      try {
        this.returnFocusEl.focus();
      } catch (err) {}
    }
  }

  getFocusableElements() {
    if (!this.element) return [];
    return Array.from(this.element.querySelectorAll(this.focusableSelector))
      .filter(el => !el.hasAttribute('disabled') && (el.offsetWidth > 0 || el.offsetHeight > 0 || el.getClientRects().length > 0));
  }

  handleKeyDown(e) {
    if (e.key === 'Escape' && this.onClose) {
      e.preventDefault();
      this.onClose();
      return;
    }

    if (e.key === 'Tab') {
      const focusable = this.getFocusableElements();
      if (focusable.length === 0) {
        e.preventDefault();
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];

      if (e.shiftKey) {
        if (document.activeElement === first || !this.element.contains(document.activeElement)) {
          e.preventDefault();
          last.focus();
        }
      } else {
        if (document.activeElement === last || !this.element.contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      }
    }
  }
}
