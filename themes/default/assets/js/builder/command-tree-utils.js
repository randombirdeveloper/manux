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

export function findNodeInDocuments(documents, id) {
  if (!documents || typeof documents !== 'object' || !id) return null;
  for (const [scope, doc] of Object.entries(documents)) {
    if (doc && Array.isArray(doc.nodes)) {
      const found = findNodeById(doc.nodes, id);
      if (found) return { node: found, scope };
    }
  }
  return null;
}
