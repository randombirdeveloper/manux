const registeredModules = new Map();

export function registerPageModule(name, definition) {
  if (!name || !definition || typeof definition !== 'object' || typeof definition.mount !== 'function') {
    return;
  }

  registeredModules.set(name, {
    selector: definition.selector || null,
    mount: definition.mount,
    unmount: typeof definition.unmount === 'function' ? definition.unmount : null,
    mountedRoots: new WeakSet()
  });
}

export function mountModules(root = document) {
  const container = root instanceof Element || root instanceof Document ? root : document;

  registeredModules.forEach((mod, name) => {
    try {
      if (mod.selector) {
        const match = container.querySelector(mod.selector) || (container instanceof Element && container.matches(mod.selector) ? container : null);
        if (match) {
          mod.mount(container);
          mod.mountedRoots.add(container);
        }
      } else {
        mod.mount(container);
        mod.mountedRoots.add(container);
      }
    } catch (e) {
      console.warn(`[PageModuleRegistry] Error mounting module ${name}:`, e);
    }
  });
}

export function unmountModules(root = document) {
  const container = root instanceof Element || root instanceof Document ? root : document;

  registeredModules.forEach((mod, name) => {
    try {
      if (mod.unmount && mod.mountedRoots.has(container)) {
        mod.unmount(container);
        mod.mountedRoots.delete(container);
      }
    } catch (e) {
      console.warn(`[PageModuleRegistry] Error unmounting module ${name}:`, e);
    }
  });
}

export function getRegisteredModules() {
  return registeredModules;
}

export function clearRegisteredModules() {
  registeredModules.clear();
}

if (typeof window !== 'undefined') {
  window.PageModuleRegistry = {
    registerPageModule,
    mountModules,
    unmountModules,
    getRegisteredModules,
    clearRegisteredModules
  };
}
