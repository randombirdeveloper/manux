import { describe, it, expect, beforeEach } from 'vitest';
import {
  findNodeById,
  findParentAndIndex,
  isDescendant,
  insertNode,
  removeNodeById,
  AddNodeCommand,
  RemoveNodeCommand,
  MoveNodeCommand,
  DuplicateNodeCommand,
  UpdatePropsCommand,
  ToggleVisibilityCommand,
  ReorderItemsCommand,
  findNodeInDocuments,
  CommandManager
} from '../../themes/default/assets/js/builder/command-manager.js';

describe('CommandManager and Builder Commands', () => {
  let nodes;
  let manager;

  beforeEach(() => {
    nodes = [
      {
        id: 'sec-1',
        type: 'container',
        role: 'section',
        props: { title: 'Main Section' },
        children: [
          {
            id: 'row-1',
            type: 'container',
            role: 'row',
            props: {},
            children: [
              {
                id: 'col-1',
                type: 'container',
                role: 'column',
                props: {},
                children: [
                  {
                    id: 'w-1',
                    type: 'component',
                    name: 'custom-card',
                    props: { title: 'Card 1', variant: 'default' }
                  },
                  {
                    id: 'w-2',
                    type: 'component',
                    name: 'custom-text',
                    props: { content: 'Text 1' }
                  }
                ]
              }
            ]
          }
        ]
      },
      {
        id: 'sec-2',
        type: 'container',
        role: 'section',
        props: {},
        children: []
      }
    ];

    manager = new CommandManager({ maxHistory: 10 });
  });

  it('findNodeById retrieves deep nodes', () => {
    expect(findNodeById(nodes, 'sec-1')?.id).toBe('sec-1');
    expect(findNodeById(nodes, 'row-1')?.id).toBe('row-1');
    expect(findNodeById(nodes, 'w-1')?.id).toBe('w-1');
    expect(findNodeById(nodes, 'w-2')?.id).toBe('w-2');
    expect(findNodeById(nodes, 'non-existent')).toBeNull();
  });

  it('findParentAndIndex locates node and its parent', () => {
    const info = findParentAndIndex(nodes, 'w-2');
    expect(info).not.toBeNull();
    expect(info.parentId).toBe('col-1');
    expect(info.index).toBe(1);
    expect(info.node.id).toBe('w-2');

    const rootInfo = findParentAndIndex(nodes, 'sec-1');
    expect(rootInfo.parentId).toBeNull();
    expect(rootInfo.index).toBe(0);
  });

  it('isDescendant detects self and child relations', () => {
    expect(isDescendant(nodes, 'sec-1', 'sec-1')).toBe(true);
    expect(isDescendant(nodes, 'row-1', 'sec-1')).toBe(true);
    expect(isDescendant(nodes, 'col-1', 'sec-1')).toBe(true);
    expect(isDescendant(nodes, 'w-1', 'sec-1')).toBe(true);
    expect(isDescendant(nodes, 'sec-1', 'row-1')).toBe(false);
    expect(isDescendant(nodes, 'sec-2', 'sec-1')).toBe(false);
  });

  it('AddNodeCommand adds and undoes node addition', () => {
    const newNode = { id: 'w-3', type: 'component', name: 'custom-alert', props: {} };
    const cmd = new AddNodeCommand(nodes, 'col-1', 2, newNode);

    expect(manager.execute(cmd)).toBe(true);
    expect(findNodeById(nodes, 'w-3')).not.toBeNull();
    expect(findParentAndIndex(nodes, 'w-3').index).toBe(2);

    expect(manager.undo()).toBe(true);
    expect(findNodeById(nodes, 'w-3')).toBeNull();

    expect(manager.redo()).toBe(true);
    expect(findNodeById(nodes, 'w-3')).not.toBeNull();
  });

  it('RemoveNodeCommand removes and restores node', () => {
    const cmd = new RemoveNodeCommand(nodes, 'w-1');

    expect(manager.execute(cmd)).toBe(true);
    expect(findNodeById(nodes, 'w-1')).toBeNull();

    expect(manager.undo()).toBe(true);
    const restored = findNodeById(nodes, 'w-1');
    expect(restored).not.toBeNull();
    expect(findParentAndIndex(nodes, 'w-1').index).toBe(0);

    expect(manager.redo()).toBe(true);
    expect(findNodeById(nodes, 'w-1')).toBeNull();
  });

  it('MoveNodeCommand moves node and prevents cyclic nesting', () => {
    const cyclicCmd = new MoveNodeCommand(nodes, 'sec-1', 'col-1', 0);
    expect(manager.execute(cyclicCmd)).toBe(false);

    const selfCmd = new MoveNodeCommand(nodes, 'col-1', 'col-1', 0);
    expect(manager.execute(selfCmd)).toBe(false);

    const validCmd = new MoveNodeCommand(nodes, 'w-2', 'col-1', 0);
    expect(manager.execute(validCmd)).toBe(true);
    expect(findParentAndIndex(nodes, 'w-2').index).toBe(0);
    expect(findParentAndIndex(nodes, 'w-1').index).toBe(1);

    expect(manager.undo()).toBe(true);
    expect(findParentAndIndex(nodes, 'w-2').index).toBe(1);
    expect(findParentAndIndex(nodes, 'w-1').index).toBe(0);

    expect(manager.redo()).toBe(true);
    expect(findParentAndIndex(nodes, 'w-2').index).toBe(0);
  });

  it('DuplicateNodeCommand duplicates adjacent to source', () => {
    const copyNode = { id: 'w-1-copy', type: 'component', name: 'custom-card', props: { title: 'Card 1 Copy' } };
    const cmd = new DuplicateNodeCommand(nodes, 'w-1', copyNode);

    expect(manager.execute(cmd)).toBe(true);
    const dup = findNodeById(nodes, 'w-1-copy');
    expect(dup).not.toBeNull();
    expect(findParentAndIndex(nodes, 'w-1-copy').index).toBe(1);

    expect(manager.undo()).toBe(true);
    expect(findNodeById(nodes, 'w-1-copy')).toBeNull();
  });

  it('UpdatePropsCommand modifies properties and reverts', () => {
    const cmd = new UpdatePropsCommand(nodes, 'w-1', { title: 'New Title', variant: 'glass' });

    expect(manager.execute(cmd)).toBe(true);
    const node = findNodeById(nodes, 'w-1');
    expect(node.props.title).toBe('New Title');
    expect(node.props.variant).toBe('glass');

    expect(manager.undo()).toBe(true);
    expect(node.props.title).toBe('Card 1');
    expect(node.props.variant).toBe('default');

    expect(manager.redo()).toBe(true);
    expect(node.props.title).toBe('New Title');
  });

  it('CommandManager respects maxHistory and canUndo/canRedo', () => {
    expect(manager.canUndo()).toBe(false);
    expect(manager.canRedo()).toBe(false);

    for (let i = 0; i < 15; i++) {
      const newNode = { id: `item-${i}`, type: 'component', props: {} };
      manager.execute(new AddNodeCommand(nodes, 'col-1', null, newNode));
    }

    expect(manager.undoStack.length).toBe(10);
    expect(manager.canUndo()).toBe(true);
  });

  it('ToggleVisibilityCommand toggles node visibility and reverts', () => {
    const cmd = new ToggleVisibilityCommand(nodes, 'w-1');

    expect(manager.execute(cmd)).toBe(true);
    const node = findNodeById(nodes, 'w-1');
    expect(node.props.visible).toBe(false);

    expect(manager.undo()).toBe(true);
    expect(node.props.visible).toBe(true);

    expect(manager.redo()).toBe(true);
    expect(node.props.visible).toBe(false);
  });

  it('ReorderItemsCommand updates manual_order in node props and reverts', () => {
    const cmd = new ReorderItemsCommand(nodes, 'w-1', ['sub-3', 'sub-1', 'sub-2']);

    expect(manager.execute(cmd)).toBe(true);
    const node = findNodeById(nodes, 'w-1');
    expect(node.props.manual_order).toEqual(['sub-3', 'sub-1', 'sub-2']);

    expect(manager.undo()).toBe(true);
    expect(node.props.manual_order).toEqual([]);

    expect(manager.redo()).toBe(true);
    expect(node.props.manual_order).toEqual(['sub-3', 'sub-1', 'sub-2']);
  });

  it('ReorderItemsCommand updates order in arbitrary target object and reverts', () => {
    const targetObj = { nav_order: ['forum.index', 'threads.index'] };
    const cmd = new ReorderItemsCommand(targetObj, 'nav_order', ['threads.index', 'forum.index']);

    expect(manager.execute(cmd)).toBe(true);
    expect(targetObj.nav_order).toEqual(['threads.index', 'forum.index']);

    expect(manager.undo()).toBe(true);
    expect(targetObj.nav_order).toEqual(['forum.index', 'threads.index']);
  });

  it('findNodeInDocuments locates node across multiple documents', () => {
    const documents = {
      shell: { nodes },
      page: {
        nodes: [
          { id: 'page-col', type: 'container', children: [{ id: 'page-widget', type: 'component', props: {} }] }
        ]
      }
    };

    const foundShell = findNodeInDocuments(documents, 'w-2');
    expect(foundShell).not.toBeNull();
    expect(foundShell.scope).toBe('shell');
    expect(foundShell.node.id).toBe('w-2');

    const foundPage = findNodeInDocuments(documents, 'page-widget');
    expect(foundPage).not.toBeNull();
    expect(foundPage.scope).toBe('page');
    expect(foundPage.node.id).toBe('page-widget');

    expect(findNodeInDocuments(documents, 'unknown-id')).toBeNull();
  });
});
