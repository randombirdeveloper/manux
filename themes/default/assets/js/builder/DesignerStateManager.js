import {
  ToggleVisibilityCommand,
  RemoveNodeCommand,
  findNodeById as commandFindNodeById,
} from './command-manager.js';

export class DesignerStateManager {
  constructor(options = {}) {
    this.maxHistory = options.maxHistory || 100;
    this.undoStack = [];
    this.redoStack = [];
    this.selectedNodeId = null;
    this.selectedScope = 'shell';
    this.hasChanges = false;
  }

  findNodeById(list, id) {
    if (!Array.isArray(list)) return null;
    return commandFindNodeById(list, id);
  }

  findNode(draft, id, preferredScope = null) {
    const docs = draft?.documents || {};
    const scopes = preferredScope ? [preferredScope, ...Object.keys(docs).filter((s) => s !== preferredScope)] : Object.keys(docs);
    for (const scope of scopes) {
      const doc = docs[scope];
      if (doc && Array.isArray(doc.nodes)) {
        const found = this.findNodeById(doc.nodes, id);
        if (found) return { node: found, scope };
      }
    }
    return { node: null, scope: null };
  }

  getAllDraftWidgets(draft) {
    const widgets = [];
    const traverse = (item) => {
      if (!item) return;
      if (item.type !== 'container' && item.type !== 'section' && item.type !== 'column' && item.type !== 'row') {
        widgets.push(item);
      }
      if (Array.isArray(item.children)) {
        item.children.forEach(traverse);
      }
    };
    Object.values(draft?.documents || {}).forEach((documentData) => {
      (documentData?.nodes || []).forEach(traverse);
    });
    return widgets;
  }

  recordHistory(draft) {
    if (!draft) return;
    this.undoStack.push(JSON.parse(JSON.stringify(draft)));
    if (this.undoStack.length > this.maxHistory) {
      this.undoStack.shift();
    }
    this.redoStack = [];
  }

  undo(commandManager, draft) {
    if (commandManager?.canUndo()) {
      commandManager.undo();
      return { success: true, draft };
    }
    if (this.undoStack.length === 0) return { success: false, draft };
    this.redoStack.push(JSON.parse(JSON.stringify(draft)));
    const prev = this.undoStack.pop();
    return { success: true, draft: prev };
  }

  redo(commandManager, draft) {
    if (commandManager?.canRedo()) {
      commandManager.redo();
      return { success: true, draft };
    }
    if (this.redoStack.length === 0) return { success: false, draft };
    this.undoStack.push(JSON.parse(JSON.stringify(draft)));
    const next = this.redoStack.pop();
    return { success: true, draft: next };
  }

  updateUndoRedoButtons(panel, commandManager) {
    if (!panel) return;
    const undoBtn = panel.querySelector('#btn-designer-undo');
    const redoBtn = panel.querySelector('#btn-designer-redo');
    const canUndo = commandManager?.canUndo() || this.undoStack.length > 0;
    const canRedo = commandManager?.canRedo() || this.redoStack.length > 0;
    if (undoBtn) undoBtn.disabled = !canUndo;
    if (redoBtn) redoBtn.disabled = !canRedo;
  }

  toggleNodeVisibility(draft, nodeId, commandManager) {
    const { node, scope } = this.findNode(draft, nodeId);
    if (!node) return null;

    const targetDoc = draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes) && commandManager) {
      const cmd = new ToggleVisibilityCommand(targetDoc.nodes, nodeId);
      commandManager.execute(cmd);
    } else {
      node.props = node.props || {};
      node.props.visible = node.props.visible === false;
    }

    const isVisible = node.props?.visible !== false;
    const canvasEl = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`);
    if (canvasEl) {
      canvasEl.classList.toggle('builder-node--hidden', !isVisible);
      if (!isVisible) {
        canvasEl.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || '';
      } else {
        delete canvasEl.dataset.hiddenHint;
      }
      const visIcon = canvasEl.querySelector('.builder-toolbar-btn--toggle-visibility i');
      if (visIcon) {
        visIcon.className = `fa-solid ${isVisible ? 'fa-eye' : 'fa-eye-slash'}`;
      }
    }

    this.hasChanges = true;
    return node;
  }

  async confirmAndDeleteNode(draft, nodeId, commandManager, treeRenderer) {
    const { node, scope } = this.findNode(draft, nodeId);
    if (!node) return false;

    const i18n = window.ForumDesignerI18n || {};
    const info = treeRenderer?.getNodeDisplayInfo(node) || {};
    const title = info.label || node.name || node.id;
    const childCount = Array.isArray(node.children) ? node.children.length : 0;

    const confirmText = childCount > 0
      ? (i18n.delete_with_children_text || '').replace(':name', title).replace(':count', String(childCount))
      : (i18n.delete_element_text || '').replace(':name', title);

    if (window.Swal) {
      const res = await window.Swal.fire({
        icon: 'warning',
        title: i18n.delete_element_title || '',
        text: confirmText,
        showCancelButton: true,
        confirmButtonText: i18n.delete_btn || '',
        cancelButtonText: i18n.cancel_btn || '',
        confirmButtonColor: '#ef4444',
      });
      if (!res.isConfirmed) return false;
    }

    const targetDoc = draft?.documents?.[scope || 'shell'];
    if (targetDoc && Array.isArray(targetDoc.nodes) && commandManager) {
      const cmd = new RemoveNodeCommand(targetDoc.nodes, nodeId);
      commandManager.execute(cmd);
    } else {
      const removeRecursive = (list, id) => {
        for (let i = 0; i < list.length; i++) {
          if (list[i].id === id) return list.splice(i, 1)[0];
          if (Array.isArray(list[i].children)) {
            const f = removeRecursive(list[i].children, id);
            if (f) return f;
          }
        }
        return null;
      };
      const fallbackDocument = draft?.documents?.[scope || this.selectedScope || 'shell'];
      if (fallbackDocument?.nodes) {
        removeRecursive(fallbackDocument.nodes, nodeId);
      }
    }

    const el = document.querySelector(`[data-shell-widget="${nodeId}"], [data-widget-id="${nodeId}"], [data-node-id="${nodeId}"], [data-builder-section="${nodeId}"], [data-builder-col="${nodeId}"]`);
    if (el) el.remove();

    if (this.selectedNodeId === nodeId) {
      this.selectedNodeId = null;
    }

    this.recordHistory(draft);
    this.hasChanges = true;
    return true;
  }

  reorderNodesBySectionKeys(draft, keys) {
    if (!draft?.documents?.shell?.nodes || !Array.isArray(keys)) return;
    const nodes = draft.documents.shell.nodes;
    const sorted = [];
    for (const key of keys) {
      const idx = nodes.findIndex((n) => n.id === key || n.role === key || n.name === key);
      if (idx !== -1) {
        sorted.push(nodes.splice(idx, 1)[0]);
      }
    }
    draft.documents.shell.nodes = [...sorted, ...nodes];
  }

  updateNodeProp(draft, nodeId, propKey, value, currentViewport) {
    const { node, scope } = this.findNode(draft, nodeId, this.selectedScope);
    if (!node) return null;

    const targetDocument = draft?.documents?.[scope || this.selectedScope || 'shell'];
    if (!targetDocument) return null;

    if (currentViewport !== 'desktop') {
      targetDocument.responsive_overrides = targetDocument.responsive_overrides || {};
      targetDocument.responsive_overrides[currentViewport] = targetDocument.responsive_overrides[currentViewport] || {};
      targetDocument.responsive_overrides[currentViewport][nodeId] = targetDocument.responsive_overrides[currentViewport][nodeId] || {};
      targetDocument.responsive_overrides[currentViewport][nodeId][propKey] = value;
    } else {
      node.props = node.props || {};
      node.props[propKey] = value;
    }

    this.hasChanges = true;
    return node;
  }
}
