import { describe, it, expect, beforeEach, vi } from 'vitest';
import {
  registerPageModule,
  mountModules,
  unmountModules,
  getRegisteredModules,
  clearRegisteredModules
} from '../../themes/default/assets/js/core/page-module-registry.js';

describe('PageModuleRegistry', () => {
  beforeEach(() => {
    clearRegisteredModules();
    document.body.innerHTML = '';
  });

  it('registers a module with valid definition', () => {
    const mountFn = vi.fn();
    const unmountFn = vi.fn();

    registerPageModule('test-module', {
      selector: '.test-el',
      mount: mountFn,
      unmount: unmountFn
    });

    const registered = getRegisteredModules();
    expect(registered.has('test-module')).toBe(true);
    expect(registered.get('test-module').selector).toBe('.test-el');
  });

  it('ignores invalid module registrations', () => {
    registerPageModule('', { mount: vi.fn() });
    registerPageModule('bad-module', null);
    registerPageModule('no-mount', { selector: '.x' });

    expect(getRegisteredModules().size).toBe(0);
  });

  it('mounts module when selector matches in root', () => {
    const mountFn = vi.fn();
    document.body.innerHTML = '<div class="test-target"><span>Content</span></div>';

    registerPageModule('target-module', {
      selector: '.test-target',
      mount: mountFn
    });

    mountModules(document.body);

    expect(mountFn).toHaveBeenCalledWith(document.body);
  });

  it('does not mount module when selector does not match', () => {
    const mountFn = vi.fn();
    document.body.innerHTML = '<div class="other-target"></div>';

    registerPageModule('missing-module', {
      selector: '.expected-class',
      mount: mountFn
    });

    mountModules(document.body);

    expect(mountFn).not.toHaveBeenCalled();
  });

  it('unmounts module when unmount is called on mounted root', () => {
    const mountFn = vi.fn();
    const unmountFn = vi.fn();
    document.body.innerHTML = '<div class="unmount-target"></div>';

    registerPageModule('lifecycle-module', {
      selector: '.unmount-target',
      mount: mountFn,
      unmount: unmountFn
    });

    mountModules(document.body);
    expect(mountFn).toHaveBeenCalled();

    unmountModules(document.body);
    expect(unmountFn).toHaveBeenCalledWith(document.body);
  });

  it('supports dynamic async loader for lazy module loading', async () => {
    const asyncMount = vi.fn();
    const asyncLoader = vi.fn().mockResolvedValue({
      mount: asyncMount
    });

    document.body.innerHTML = '<div class="lazy-widget"></div>';

    registerPageModule('lazy-module', {
      selector: '.lazy-widget',
      loader: asyncLoader
    });

    mountModules(document.body);
    expect(asyncLoader).toHaveBeenCalled();

    await Promise.resolve();
    expect(asyncMount).toHaveBeenCalledWith(document.body);
  });
});
