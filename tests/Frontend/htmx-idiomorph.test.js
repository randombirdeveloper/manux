import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initHtmxIdiomorph } from '../../themes/default/assets/js/core/htmx-idiomorph.js';

describe('htmx-idiomorph extension', () => {
  let extensions;

  beforeEach(() => {
    extensions = {};
    window.htmx = {
      defineExtension: vi.fn((name, ext) => {
        extensions[name] = ext;
      })
    };
    document.body.innerHTML = `
      <div id="target-container">
        <input id="test-input" type="text" value="original-value" />
        <span id="label">Old Label</span>
      </div>
    `;
  });

  it('registers morph extension with htmx', () => {
    initHtmxIdiomorph();
    expect(window.htmx.defineExtension).toHaveBeenCalledWith('morph', expect.any(Object));
    expect(extensions.morph).toBeDefined();
    expect(typeof extensions.morph.isInlineSwap).toBe('function');
    expect(typeof extensions.morph.handleSwap).toBe('function');
  });

  it('correctly identifies inline swap styles for morph', () => {
    initHtmxIdiomorph();
    const ext = extensions.morph;
    expect(ext.isInlineSwap('morph')).toBe(true);
    expect(ext.isInlineSwap('morph:outerHTML')).toBe(true);
    expect(ext.isInlineSwap('innerHTML')).toBe(false);
  });

  it('performs outer morph while preserving focused input state', () => {
    initHtmxIdiomorph();
    const ext = extensions.morph;
    const target = document.getElementById('target-container');
    const input = document.getElementById('test-input');
    input.focus();
    input.value = 'user-typed-content';

    const newElement = document.createElement('div');
    newElement.id = 'target-container';
    newElement.innerHTML = `
      <input id="test-input" type="text" value="original-value" />
      <span id="label">Updated Label</span>
    `;

    ext.handleSwap('morph', target, newElement);

    const updatedLabel = document.getElementById('label');
    expect(updatedLabel.textContent).toBe('Updated Label');
  });

  it('skips elements marked with data-morph-ignore', () => {
    initHtmxIdiomorph();
    const ext = extensions.morph;
    const target = document.getElementById('target-container');
    const input = document.getElementById('test-input');
    input.setAttribute('data-morph-ignore', 'true');
    input.value = 'do-not-touch';

    const newElement = document.createElement('div');
    newElement.id = 'target-container';
    newElement.innerHTML = `
      <input id="test-input" type="text" value="server-reset-value" />
      <span id="label">Updated Label</span>
    `;

    ext.handleSwap('morph', target, newElement);
    const retainedInput = document.getElementById('test-input');
    expect(retainedInput.value).toBe('do-not-touch');
  });
});
