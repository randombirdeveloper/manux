import { Extension } from '@tiptap/core';
import { Plugin, PluginKey } from '@tiptap/pm/state';

export const SlashCommandPluginKey = new PluginKey('slashCommand');

export const getSlashCommands = (labels = {}) => [
  {
    id: 'heading1',
    title: labels.heading1 || 'Heading 1',
    description: labels.heading1_desc || 'Big section heading',
    icon: 'H1',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).setHeading({ level: 1 }).run();
    },
  },
  {
    id: 'heading2',
    title: labels.heading2 || 'Heading 2',
    description: labels.heading2_desc || 'Medium section heading',
    icon: 'H2',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).setHeading({ level: 2 }).run();
    },
  },
  {
    id: 'heading3',
    title: labels.heading3 || 'Heading 3',
    description: labels.heading3_desc || 'Small section heading',
    icon: 'H3',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).setHeading({ level: 3 }).run();
    },
  },
  {
    id: 'bullet_list',
    title: labels.bullet_list || 'Bullet List',
    description: labels.bullet_list_desc || 'Create a simple bulleted list',
    icon: '•',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).toggleBulletList().run();
    },
  },
  {
    id: 'ordered_list',
    title: labels.ordered_list || 'Numbered List',
    description: labels.ordered_list_desc || 'Create a list with numbering',
    icon: '1.',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).toggleOrderedList().run();
    },
  },
  {
    id: 'tasklist',
    title: labels.task_list || 'Task List',
    description: labels.task_list_desc || 'Track tasks with a todo list',
    icon: '☑',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).toggleTaskList().run();
    },
  },
  {
    id: 'quote',
    title: labels.quote || 'Quote',
    description: labels.quote_desc || 'Capture a quote or citation',
    icon: '❝',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).toggleBlockquote().run();
    },
  },
  {
    id: 'code',
    title: labels.code || 'Code Block',
    description: labels.code_desc || 'Display a code snippet with syntax highlighting',
    icon: '</>',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).toggleCodeBlock().run();
    },
  },
  {
    id: 'table',
    title: labels.table || 'Table',
    description: labels.table_desc || 'Insert a 3x3 table',
    icon: '⊞',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run();
    },
  },
  {
    id: 'divider',
    title: labels.divider || 'Divider',
    description: labels.divider_desc || 'Visually divide sections',
    icon: '—',
    command: ({ editor, range }) => {
      editor.chain().focus().deleteRange(range).setHorizontalRule().run();
    },
  },
];

export class SlashCommandMenu {
  constructor(editor, container, labels = {}) {
    this.editor = editor;
    this.container = container;
    this.labels = labels;
    this.commands = getSlashCommands(labels);
    this.filteredCommands = [...this.commands];
    this.selectedIndex = 0;
    this.query = '';
    this.range = null;
    this.menuEl = null;
    this.isOpen = false;
  }

  createMenuElement() {
    const el = document.createElement('div');
    el.className = 'slash-command-menu';
    el.setAttribute('data-slash-command-menu', '');
    el.style.position = 'absolute';
    el.style.zIndex = '50';
    el.style.display = 'none';
    this.container.appendChild(el);
    return el;
  }

  show(range, query = '') {
    if (!this.menuEl) {
      this.menuEl = this.createMenuElement();
    }
    this.range = range;
    this.query = query.toLowerCase().trim();
    this.filteredCommands = this.commands.filter(
      (cmd) =>
        cmd.id.toLowerCase().includes(this.query) ||
        cmd.title.toLowerCase().includes(this.query) ||
        cmd.description.toLowerCase().includes(this.query)
    );
    this.selectedIndex = 0;

    if (this.filteredCommands.length === 0) {
      this.hide();
      return;
    }

    this.render();
    this.position();
    this.menuEl.style.display = 'block';
    this.isOpen = true;
  }

  hide() {
    if (this.menuEl) {
      this.menuEl.style.display = 'none';
    }
    this.isOpen = false;
    this.range = null;
  }

  position() {
    if (!this.menuEl) return;
    const { view } = this.editor;
    const { from } = view.state.selection;
    const coords = view.coordsAtPos(from);
    const containerRect = this.container.getBoundingClientRect();

    const top = coords.bottom - containerRect.top + 8;
    const left = Math.max(8, coords.left - containerRect.left);

    this.menuEl.style.top = `${top}px`;
    this.menuEl.style.left = `${left}px`;
  }

  render() {
    if (!this.menuEl) return;
    this.menuEl.innerHTML = '';
    const list = document.createElement('div');
    list.className = 'slash-command-list';

    this.filteredCommands.forEach((cmd, idx) => {
      const item = document.createElement('div');
      item.className = `slash-command-item ${idx === this.selectedIndex ? 'is-selected' : ''}`;
      item.setAttribute('data-index', String(idx));

      const icon = document.createElement('span');
      icon.className = 'slash-command-icon';
      icon.textContent = cmd.icon;

      const info = document.createElement('div');
      info.className = 'slash-command-info';

      const title = document.createElement('div');
      title.className = 'slash-command-title';
      title.textContent = cmd.title;

      const desc = document.createElement('div');
      desc.className = 'slash-command-desc';
      desc.textContent = cmd.description;

      info.appendChild(title);
      info.appendChild(desc);
      item.appendChild(icon);
      item.appendChild(info);

      item.addEventListener('mousedown', (e) => {
        e.preventDefault();
        this.selectCommand(idx);
      });

      list.appendChild(item);
    });

    this.menuEl.appendChild(list);
  }

  selectCommand(index) {
    const cmd = this.filteredCommands[index];
    if (cmd && this.range) {
      cmd.command({ editor: this.editor, range: this.range });
    }
    this.hide();
  }

  onKeyDown(event) {
    if (!this.isOpen) return false;

    if (event.key === 'ArrowDown') {
      event.preventDefault();
      this.selectedIndex = (this.selectedIndex + 1) % this.filteredCommands.length;
      this.render();
      return true;
    }

    if (event.key === 'ArrowUp') {
      event.preventDefault();
      this.selectedIndex = (this.selectedIndex - 1 + this.filteredCommands.length) % this.filteredCommands.length;
      this.render();
      return true;
    }

    if (event.key === 'Enter') {
      event.preventDefault();
      this.selectCommand(this.selectedIndex);
      return true;
    }

    if (event.key === 'Escape') {
      event.preventDefault();
      this.hide();
      return true;
    }

    return false;
  }
}

export const SlashCommandExtension = Extension.create({
  name: 'slashCommand',

  addOptions() {
    return {
      labels: {},
      container: null,
    };
  },

  addProseMirrorPlugins() {
    let menu = null;

    return [
      new Plugin({
        key: SlashCommandPluginKey,
        view: (editorView) => {
          const container = this.options.container || editorView.dom.closest('.rich-editor-container') || editorView.dom.parentElement;
          menu = new SlashCommandMenu(this.editor, container, this.options.labels);
          return {
            update: () => {},
            destroy: () => {
              if (menu) {
                menu.hide();
                if (menu.menuEl && menu.menuEl.parentNode) {
                  menu.menuEl.parentNode.removeChild(menu.menuEl);
                }
              }
            },
          };
        },
        props: {
          handleKeyDown: (view, event) => {
            if (menu && menu.isOpen) {
              return menu.onKeyDown(event);
            }
            return false;
          },
        },
      }),
    ];
  },
});
