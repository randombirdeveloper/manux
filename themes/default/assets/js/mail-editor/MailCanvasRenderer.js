export class MailCanvasRenderer {
    constructor(dom, state, onSelectBlock, onAction) {
        this.dom = dom;
        this.state = state;
        this.onSelectBlock = onSelectBlock;
        this.onAction = onAction;
    }

    render() {
        const doc = this.state.getCurrentDoc();
        this.dom.canvasCount.textContent = doc.length + ' blok';
        this.dom.canvasList.innerHTML = '';

        if (doc.length === 0) {
            const emptyEl = document.createElement('div');
            emptyEl.style.cssText = 'text-align: center; padding: 48px 16px; color: var(--color-text-muted); border: 2px dashed var(--color-border); border-radius: 8px; font-size: 13px;';
            emptyEl.innerHTML = `<i class="fa-solid fa-layer-group" style="font-size: 28px; margin-bottom: 8px; display: block; opacity: 0.4;"></i>${this.state.config.translations.emptyCanvas}`;
            this.dom.canvasList.appendChild(emptyEl);
            return;
        }

        doc.forEach((block, index) => {
            const catalog = this.state.config.blocksCatalog[block.type] || { label: block.type, icon: 'fa-cube' };
            const isSelected = this.state.selectedBlockIndex === index;

            const blockCard = document.createElement('div');
            blockCard.className = 'mail-canvas-block' + (isSelected ? ' is-selected' : '');
            blockCard.style.cssText = `display: flex; align-items: center; justify-content: space-between; background: ${isSelected ? 'var(--color-surface-elevated)' : 'var(--color-surface)'}; border: 1px solid ${isSelected ? 'var(--color-primary)' : 'var(--color-border)'}; border-radius: 6px; padding: 10px 14px; cursor: pointer; transition: all 0.15s ease;`;

            const previewSummary = this.getBlockSummaryText(block);

            blockCard.innerHTML = `
                <div style="display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0;">
                    <i class="fa-solid fa-grip-vertical" style="color: var(--color-text-muted); opacity: 0.5; cursor: grab;"></i>
                    <i class="fa-solid ${catalog.icon}" style="color: var(--color-primary); width: 16px; text-align: center;"></i>
                    <div style="min-width: 0; flex: 1;">
                        <div style="font-size: 13px; font-weight: 600;">${catalog.label}</div>
                        <div style="font-size: 11px; color: var(--color-text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${previewSummary}</div>
                    </div>
                </div>
                <div class="mail-canvas-block__actions" style="display: flex; align-items: center; gap: 4px;">
                    <button type="button" class="btn-block-up" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" ${index === 0 ? 'disabled style="opacity:0.3;"' : ''} title="${this.state.config.translations.moveUp}">
                        <i class="fa-solid fa-chevron-up"></i>
                    </button>
                    <button type="button" class="btn-block-down" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" ${index === doc.length - 1 ? 'disabled style="opacity:0.3;"' : ''} title="${this.state.config.translations.moveDown}">
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>
                    <button type="button" class="btn-block-dup" style="background: transparent; border: 0; color: var(--color-text-muted); cursor: pointer; padding: 4px;" title="${this.state.config.translations.duplicate}">
                        <i class="fa-solid fa-copy"></i>
                    </button>
                    <button type="button" class="btn-block-del" style="background: transparent; border: 0; color: var(--color-danger, #EF4444); cursor: pointer; padding: 4px;" title="${this.state.config.translations.delete}">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            `;

            blockCard.addEventListener('click', () => {
                this.state.selectedBlockIndex = index;
                this.onSelectBlock(index);
            });

            blockCard.querySelector('.mail-canvas-block__actions')?.addEventListener('click', (e) => e.stopPropagation());
            blockCard.querySelector('.btn-block-up').addEventListener('click', () => this.onAction('move', index, index - 1));
            blockCard.querySelector('.btn-block-down').addEventListener('click', () => this.onAction('move', index, index + 1));
            blockCard.querySelector('.btn-block-dup').addEventListener('click', () => this.onAction('duplicate', index));
            blockCard.querySelector('.btn-block-del').addEventListener('click', () => this.onAction('delete', index));

            this.dom.canvasList.appendChild(blockCard);
        });
    }

    getBlockSummaryText(block) {
        const props = block.props || {};
        if (block.type === 'heading') return props.text || '';
        if (block.type === 'rich_text') return (props.content || '').replace(/<[^>]*>/g, '').substring(0, 45);
        if (block.type === 'button') return props.text || '';
        if (block.type === 'image') return props.url || '';
        if (block.type === 'divider') return (props.style || 'solid') + ' divider';
        if (block.type === 'spacer') return (props.height || 24) + 'px spacer';
        if (block.type === 'content_list') return (props.items || []).length + ' maddeli liste';
        return '';
    }
}
