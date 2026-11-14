import { TierMediaSearchModal } from './tier-editor/TierMediaSearchModal.js';
import { TierRowManager } from './tier-editor/TierRowManager.js';
import { TierAutoSaver } from './tier-editor/TierAutoSaver.js';

function initTierEditor() {
  const editor = document.querySelector('[data-tier-editor]');
  if (!editor) return;

  const autoSaver = new TierAutoSaver(editor);
  const rowManager = new TierRowManager(editor, () => autoSaver.schedule());
  const searchModal = new TierMediaSearchModal(editor, (item) => rowManager.addItemToPool(item));

  rowManager.setup();
  searchModal.setup();
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTierEditor);
  } else {
    initTierEditor();
  }
  document.addEventListener('htmx:after:swap', initTierEditor);
}

export { initTierEditor };
