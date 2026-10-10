import { describe, it, expect, beforeEach, vi } from 'vitest';
import {
  SlashCommandMenu,
  getSlashCommands,
} from '../../app/Plugins/RichEditorPlugin/Resources/assets/js/editor/SlashCommandExtension.js';

describe('SlashCommandExtension', () => {
  let container;
  let mockEditor;
  let menu;

  beforeEach(() => {
    document.body.innerHTML = '';
    container = document.createElement('div');
    container.className = 'rich-editor-container';
    document.body.appendChild(container);

    mockEditor = {
      view: {
        state: {
          selection: { from: 5, to: 5 },
        },
        coordsAtPos: vi.fn().mockReturnValue({ top: 100, bottom: 120, left: 50, right: 60 }),
      },
      chain: vi.fn().mockReturnValue({
        focus: vi.fn().mockReturnThis(),
        deleteRange: vi.fn().mockReturnThis(),
        setHeading: vi.fn().mockReturnThis(),
        toggleCodeBlock: vi.fn().mockReturnThis(),
        insertTable: vi.fn().mockReturnThis(),
        toggleBlockquote: vi.fn().mockReturnThis(),
        insertSpoiler: vi.fn().mockReturnThis(),
        toggleTaskList: vi.fn().mockReturnThis(),
        toggleBulletList: vi.fn().mockReturnThis(),
        toggleOrderedList: vi.fn().mockReturnThis(),
        setHorizontalRule: vi.fn().mockReturnThis(),
        run: vi.fn().mockReturnValue(true),
      }),
    };

    menu = new SlashCommandMenu(mockEditor, container, {
      heading1: 'Heading 1',
      heading2: 'Heading 2',
      table: 'Table',
    });
  });

  it('provides the complete list of slash commands', () => {
    const commands = getSlashCommands({ heading1: 'Heading 1' });
    expect(commands.length).toBeGreaterThanOrEqual(8);
    const commandIds = commands.map((c) => c.id);
    expect(commandIds).toContain('heading1');
    expect(commandIds).toContain('heading2');
    expect(commandIds).toContain('code');
    expect(commandIds).toContain('table');
    expect(commandIds).toContain('quote');
    expect(commandIds).toContain('tasklist');
    expect(commandIds).toContain('divider');
  });

  it('shows menu and filters commands by query', () => {
    const range = { from: 1, to: 5 };
    menu.show(range, 'table');

    expect(menu.isOpen).toBe(true);
    expect(menu.filteredCommands.length).toBe(1);
    expect(menu.filteredCommands[0].id).toBe('table');
    expect(menu.menuEl?.style.display).toBe('block');
  });

  it('navigates with keyboard up/down and selects on Enter', () => {
    const range = { from: 1, to: 5 };
    menu.show(range, '');

    expect(menu.selectedIndex).toBe(0);

    menu.onKeyDown(new KeyboardEvent('keydown', { key: 'ArrowDown' }));
    expect(menu.selectedIndex).toBe(1);

    menu.onKeyDown(new KeyboardEvent('keydown', { key: 'ArrowUp' }));
    expect(menu.selectedIndex).toBe(0);

    const executed = menu.onKeyDown(new KeyboardEvent('keydown', { key: 'Enter' }));
    expect(executed).toBe(true);
    expect(menu.isOpen).toBe(false);
    expect(mockEditor.chain).toHaveBeenCalled();
  });

  it('hides menu on Escape key', () => {
    const range = { from: 1, to: 5 };
    menu.show(range, '');
    expect(menu.isOpen).toBe(true);

    menu.onKeyDown(new KeyboardEvent('keydown', { key: 'Escape' }));
    expect(menu.isOpen).toBe(false);
  });
});
