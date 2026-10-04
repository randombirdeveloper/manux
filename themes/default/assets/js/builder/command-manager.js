import {
  findNodeById,
  findParentAndIndex,
  isDescendant,
  insertNode,
  removeNodeById,
  findNodeInDocuments,
} from './command-tree-utils.js';

export {
  findNodeById,
  findParentAndIndex,
  isDescendant,
  insertNode,
  removeNodeById,
  findNodeInDocuments,
};

export class AddNodeCommand {
  constructor(nodes, parentId, index, node) {
    this.nodes = nodes;
    this.parentId = parentId;
    this.index = index;
    this.node = node;
  }

  execute() {
    if (this.parentId) {
      const parentNode = findNodeById(this.nodes, this.parentId);
      if (!parentNode || parentNode.accepts_children === false) return false;
    }
    return insertNode(this.nodes, this.parentId, this.index, this.node);
  }

  undo() {
    removeNodeById(this.nodes, this.node.id);
  }
}

export class RemoveNodeCommand {
  constructor(nodes, nodeId) {
    this.nodes = nodes;
    this.nodeId = nodeId;
    this.savedParentId = null;
    this.savedIndex = null;
    this.savedNode = null;
  }

  execute() {
    const info = findParentAndIndex(this.nodes, this.nodeId);
    if (!info) return false;
    this.savedParentId = info.parentId;
    this.savedIndex = info.index;
    this.savedNode = info.list.splice(info.index, 1)[0];
    return true;
  }

  undo() {
    if (!this.savedNode) return;
    insertNode(this.nodes, this.savedParentId, this.savedIndex, this.savedNode);
  }
}

export class MoveNodeCommand {
  constructor(nodes, nodeId, targetParentId, targetIndex) {
    this.nodes = nodes;
    this.nodeId = nodeId;
    this.targetParentId = targetParentId;
    this.targetIndex = targetIndex;
    this.sourceParentId = null;
    this.sourceIndex = null;
    this.movedNode = null;
  }

  execute() {
    if (this.targetParentId === this.nodeId) return false;
    if (this.targetParentId && isDescendant(this.nodes, this.targetParentId, this.nodeId)) {
      return false;
    }
    const info = findParentAndIndex(this.nodes, this.nodeId);
    if (!info) return false;
    this.sourceParentId = info.parentId;
    this.sourceIndex = info.index;
    this.movedNode = info.list.splice(info.index, 1)[0];
    const inserted = insertNode(this.nodes, this.targetParentId, this.targetIndex, this.movedNode);
    if (!inserted) {
      info.list.splice(info.index, 0, this.movedNode);
      return false;
    }
    return true;
  }

  undo() {
    if (!this.movedNode) return;
    removeNodeById(this.nodes, this.nodeId);
    insertNode(this.nodes, this.sourceParentId, this.sourceIndex, this.movedNode);
  }
}

export class DuplicateNodeCommand {
  constructor(nodes, sourceNodeId, newNode) {
    this.nodes = nodes;
    this.sourceNodeId = sourceNodeId;
    this.newNode = newNode;
  }

  execute() {
    const info = findParentAndIndex(this.nodes, this.sourceNodeId);
    if (!info) return false;
    return insertNode(this.nodes, info.parentId, info.index + 1, this.newNode);
  }

  undo() {
    removeNodeById(this.nodes, this.newNode.id);
  }
}

export class UpdatePropsCommand {
  constructor(nodes, nodeId, newProps, oldProps = null) {
    this.nodes = nodes;
    this.nodeId = nodeId;
    this.newProps = newProps;
    this.oldProps = oldProps;
  }

  execute() {
    const node = findNodeById(this.nodes, this.nodeId);
    if (!node) return false;
    if (!this.oldProps) {
      this.oldProps = { ...(node.props || {}) };
    }
    node.props = { ...(node.props || {}), ...this.newProps };
    return true;
  }

  undo() {
    const node = findNodeById(this.nodes, this.nodeId);
    if (!node) return;
    node.props = { ...(this.oldProps || {}) };
  }
}

export class ToggleVisibilityCommand {
  constructor(nodes, nodeId) {
    this.nodes = nodes;
    this.nodeId = nodeId;
    this.previousVisible = null;
  }

  execute() {
    const node = findNodeById(this.nodes, this.nodeId);
    if (!node) return false;
    node.props = node.props || {};
    this.previousVisible = node.props.visible !== false;
    node.props.visible = !this.previousVisible;
    if (typeof document !== 'undefined') {
      const el = document.querySelector(`[data-shell-widget="${this.nodeId}"], [data-widget-id="${this.nodeId}"], [data-node-id="${this.nodeId}"], [data-builder-section="${this.nodeId}"], [data-builder-col="${this.nodeId}"]`);
      if (el) {
        el.classList.toggle('builder-node--hidden', !node.props.visible);
        if (!node.props.visible) el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || '';
        else delete el.dataset.hiddenHint;
        const visIcon = el.querySelector('.builder-toolbar-btn--toggle-visibility i');
        if (visIcon) visIcon.className = `fa-solid ${node.props.visible ? 'fa-eye' : 'fa-eye-slash'}`;
      }
    }
    return true;
  }

  undo() {
    const node = findNodeById(this.nodes, this.nodeId);
    if (!node) return;
    node.props = node.props || {};
    node.props.visible = this.previousVisible;
    if (typeof document !== 'undefined') {
      const el = document.querySelector(`[data-shell-widget="${this.nodeId}"], [data-widget-id="${this.nodeId}"], [data-node-id="${this.nodeId}"], [data-builder-section="${this.nodeId}"], [data-builder-col="${this.nodeId}"]`);
      if (el) {
        el.classList.toggle('builder-node--hidden', !this.previousVisible);
        if (!this.previousVisible) el.dataset.hiddenHint = window.ForumDesignerI18n?.element_hidden_hint || '';
        else delete el.dataset.hiddenHint;
        const visIcon = el.querySelector('.builder-toolbar-btn--toggle-visibility i');
        if (visIcon) visIcon.className = `fa-solid ${this.previousVisible ? 'fa-eye' : 'fa-eye-slash'}`;
      }
    }
  }
}

export class ReorderItemsCommand {
  constructor(target, keyOrNodeId, newOrder, oldOrder = null, propKey = 'manual_order') {
    this.target = target;
    this.keyOrNodeId = keyOrNodeId;
    this.newOrder = Array.isArray(newOrder) ? [...newOrder] : [];
    this.oldOrder = oldOrder !== null && Array.isArray(oldOrder) ? [...oldOrder] : null;
    this.propKey = propKey;
  }

  execute() {
    if (!this.target) return false;
    if (Array.isArray(this.target)) {
      const node = findNodeById(this.target, this.keyOrNodeId);
      if (!node) return false;
      node.props = node.props || {};
      if (this.oldOrder === null) {
        this.oldOrder = Array.isArray(node.props[this.propKey]) ? [...node.props[this.propKey]] : [];
      }
      node.props[this.propKey] = [...this.newOrder];
      return true;
    }
    if (typeof this.target === 'object') {
      const current = this.target[this.keyOrNodeId];
      if (this.oldOrder === null) {
        this.oldOrder = Array.isArray(current) ? [...current] : [];
      }
      this.target[this.keyOrNodeId] = [...this.newOrder];
      return true;
    }
    return false;
  }

  undo() {
    if (!this.target || this.oldOrder === null) return;
    if (Array.isArray(this.target)) {
      const node = findNodeById(this.target, this.keyOrNodeId);
      if (node) {
        node.props = node.props || {};
        node.props[this.propKey] = [...this.oldOrder];
      }
      return;
    }
    if (typeof this.target === 'object') {
      this.target[this.keyOrNodeId] = [...this.oldOrder];
    }
  }
}

export class CommandManager {
  constructor(options = {}) {
    this.maxHistory = options.maxHistory || 50;
    this.undoStack = [];
    this.redoStack = [];
  }

  execute(command) {
    const result = command.execute();
    if (result !== false) {
      this.undoStack.push(command);
      if (this.undoStack.length > this.maxHistory) {
        this.undoStack.shift();
      }
      this.redoStack = [];
      return true;
    }
    return false;
  }

  undo() {
    if (this.undoStack.length === 0) return false;
    const command = this.undoStack.pop();
    command.undo();
    this.redoStack.push(command);
    return true;
  }

  redo() {
    if (this.redoStack.length === 0) return false;
    const command = this.redoStack.pop();
    command.execute();
    this.undoStack.push(command);
    return true;
  }

  canUndo() {
    return this.undoStack.length > 0;
  }

  canRedo() {
    return this.redoStack.length > 0;
  }

  clear() {
    this.undoStack = [];
    this.redoStack = [];
  }
}
