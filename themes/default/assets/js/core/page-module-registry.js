const registeredModules = new Map();

export function registerPageModule(name, definition) {
  if (!name || !definition || typeof definition !== 'object' || (typeof definition.mount !== 'function' && typeof definition.loader !== 'function')) {
    return;
  }

  registeredModules.set(name, {
    selector: definition.selector || null,
    mount: definition.mount || null,
    loader: typeof definition.loader === 'function' ? definition.loader : null,
    unmount: typeof definition.unmount === 'function' ? definition.unmount : null,
    mountedRoots: new WeakSet(),
    loadedModule: null,
    loaderPromise: null
  });
}

export async function mountModules(root = document) {
  const container = root instanceof Element || root instanceof Document ? root : document;
  const mounts = [];

  registeredModules.forEach((mod, name) => {
    const mountModule = async () => {
      try {
        if (mod.mountedRoots.has(container)) return;
        const match = !mod.selector || container.querySelector(mod.selector) || (container instanceof Element && container.matches(mod.selector));
        if (!match) return;
        if (mod.loader && !mod.loadedModule) {
          mod.loaderPromise = mod.loaderPromise || Promise.resolve(mod.loader());
          mod.loadedModule = await mod.loaderPromise;
          mod.loaderPromise = null;
        }
        const mountFn = mod.mount || (mod.loadedModule && (mod.loadedModule.mount || mod.loadedModule.default || mod.loadedModule.init));
        if (typeof mountFn === 'function') {
          await Promise.resolve(mountFn(container));
          mod.mountedRoots.add(container);
        }
      } catch (e) {
        console.warn(`[PageModuleRegistry] Error mounting module ${name}:`, e);
        throw e;
      }
    };
    mounts.push(mountModule());
  });

  await Promise.all(mounts);
}

export function unmountModules(root = document) {
  const container = root instanceof Element || root instanceof Document ? root : document;

  registeredModules.forEach((mod, name) => {
    try {
      const unmountFn = mod.unmount || (mod.loadedModule && (mod.loadedModule.unmount || mod.loadedModule.destroy));
      if (unmountFn && mod.mountedRoots.has(container)) {
        unmountFn(container);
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
