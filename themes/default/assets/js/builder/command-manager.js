export function findNodeById(nodes, id) {
  if (!Array.isArray(nodes) || !id) return null;
  for (const node of nodes) {
    if (node && node.id === id) return node;
    if (node && Array.isArray(node.children)) {
      const found = findNodeById(node.children, id);
      if (found) return found;
    }
  }
  return null;
}

export function findParentAndIndex(nodes, id, parent = null) {
  if (!Array.isArray(nodes) || !id) return null;
  for (let i = 0; i < nodes.length; i++) {
    const node = nodes[i];
    if (node && node.id === id) {
      return { parent, parentId: parent ? parent.id : null, index: i, list: nodes, node };
    }
    if (node && Array.isArray(node.children)) {
      const found = findParentAndIndex(node.children, id, node);
      if (found) return found;
    }
  }
  return null;
}

export function isDescendant(nodes, targetParentId, nodeId) {
  if (!targetParentId || !nodeId) return false;
  if (targetParentId === nodeId) return true;
  const targetNode = findNodeById(nodes, nodeId);
  if (!targetNode || !Array.isArray(targetNode.children)) return false;
  return findNodeById(targetNode.children, targetParentId) !== null;
}

export function insertNode(nodes, parentId, index, node) {
  if (!Array.isArray(nodes) || !node) return false;
  if (!parentId) {
    const safeIdx = Math.max(0, Math.min(index !== undefined && index !== null ? index : nodes.length, nodes.length));
    nodes.splice(safeIdx, 0, node);
    return true;
  }
  const parentNode = findNodeById(nodes, parentId);
  if (!parentNode) return false;
  if (!Array.isArray(parentNode.children)) {
    parentNode.children = [];
  }
  const safeIdx = Math.max(0, Math.min(index !== undefined && index !== null ? index : parentNode.children.length, parentNode.children.length));
  parentNode.children.splice(safeIdx, 0, node);
  return true;
}

export function removeNodeById(nodes, id) {
  const info = findParentAndIndex(nodes, id);
  if (!info) return null;
  return info.list.splice(info.index, 1)[0];
}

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
      if (!parentNode) return false;
      if (parentNode.accepts_children === false) return false;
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
    const targetIdx = info.index + 1;
    return insertNode(this.nodes, info.parentId, targetIdx, this.newNode);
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
    return true;
  }

  undo() {
    const node = findNodeById(this.nodes, this.nodeId);
    if (!node) return;
    node.props = node.props || {};
    node.props.visible = this.previousVisible;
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

export function findNodeInDocuments(documents, nodeId) {
  if (!documents || typeof documents !== 'object' || !nodeId) return null;
  for (const [scope, doc] of Object.entries(documents)) {
    const nodes = Array.isArray(doc) ? doc : (doc && Array.isArray(doc.nodes) ? doc.nodes : null);
    if (nodes) {
      const node = findNodeById(nodes, nodeId);
      if (node) {
        return { node, scope };
      }
    }
  }
  return null;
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
