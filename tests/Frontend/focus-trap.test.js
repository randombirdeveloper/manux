import { describe, it, expect, beforeEach, vi } from 'vitest';
import { FocusTrap } from '../../themes/default/assets/js/core/focus-trap.js';

describe('FocusTrap Accessibility Utility', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
  });

  it('traps keyboard focus within container on Tab and Shift+Tab', () => {
    document.body.innerHTML = `
      <button id="triggerBtn">Open Modal</button>
      <div id="modalDialog">
        <button id="firstBtn">First</button>
        <input type="text" id="middleInput" value="Test" />
        <button id="lastBtn">Last</button>
      </div>
    `;

    const triggerBtn = document.querySelector('#triggerBtn');
    const modalDialog = document.querySelector('#modalDialog');
    const firstBtn = document.querySelector('#firstBtn');
    const lastBtn = document.querySelector('#lastBtn');

    triggerBtn.focus();
    expect(document.activeElement).toBe(triggerBtn);

    const trap = new FocusTrap(modalDialog, {
      returnFocusEl: triggerBtn,
    });

    Object.defineProperty(firstBtn, 'offsetWidth', { value: 100, configurable: true });
    Object.defineProperty(document.querySelector('#middleInput'), 'offsetWidth', { value: 100, configurable: true });
    Object.defineProperty(lastBtn, 'offsetWidth', { value: 100, configurable: true });

    trap.activate();
    expect(document.activeElement).toBe(firstBtn);

    lastBtn.focus();
    expect(document.activeElement).toBe(lastBtn);

    const tabEvent = new KeyboardEvent('keydown', { key: 'Tab', bubbles: true, cancelable: true });
    document.dispatchEvent(tabEvent);
    expect(document.activeElement).toBe(firstBtn);

    const shiftTabEvent = new KeyboardEvent('keydown', { key: 'Tab', shiftKey: true, bubbles: true, cancelable: true });
    document.dispatchEvent(shiftTabEvent);
    expect(document.activeElement).toBe(lastBtn);

    trap.deactivate();
    expect(document.activeElement).toBe(triggerBtn);
  });

  it('calls onClose callback when Escape key is pressed', () => {
    document.body.innerHTML = `
      <div id="drawer">
        <button id="closeBtn">Close</button>
      </div>
    `;

    const drawer = document.querySelector('#drawer');
    const closeSpy = vi.fn();

    const trap = new FocusTrap(drawer, {
      onClose: closeSpy,
    });

    trap.activate();

    const escapeEvent = new KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true });
    document.dispatchEvent(escapeEvent);

    expect(closeSpy).toHaveBeenCalledTimes(1);
    expect(escapeEvent.defaultPrevented).toBe(true);

    trap.deactivate();
  });
});
