export class MailEditorState {
    constructor(config) {
        this.config = config;
        this.currentLocale = config.currentLocale || 'tr';
        this.layoutId = config.layoutId || 'minimal';
        this.subjectTranslations = Object.assign({ tr: '', en: '', de: '' }, config.subjectTranslations || {});
        this.preheaderTranslations = Object.assign({ tr: '', en: '', de: '' }, config.preheaderTranslations || {});
        this.documents = Object.assign({ tr: [], en: [], de: [] }, config.documents || {});

        if (Array.isArray(config.documents) && config.documents.length > 0) {
            this.documents[this.currentLocale] = config.documents;
        }

        this.selectedBlockIndex = null;
    }

    getCurrentDoc() {
        if (!Array.isArray(this.documents[this.currentLocale])) {
            this.documents[this.currentLocale] = [];
        }
        return this.documents[this.currentLocale];
    }

    addBlock(type) {
        const catalogInfo = this.config.blocksCatalog[type];
        if (!catalogInfo) return false;

        const doc = this.getCurrentDoc();
        const newBlock = {
            id: 'block_' + type + '_' + Date.now(),
            type: type,
            props: JSON.parse(JSON.stringify(catalogInfo.default_props || {})),
        };

        doc.push(newBlock);
        this.selectedBlockIndex = doc.length - 1;
        return true;
    }

    deleteBlock(index) {
        const doc = this.getCurrentDoc();
        doc.splice(index, 1);
        if (this.selectedBlockIndex === index) {
            this.selectedBlockIndex = null;
        } else if (this.selectedBlockIndex > index) {
            this.selectedBlockIndex--;
        }
    }

    duplicateBlock(index) {
        const doc = this.getCurrentDoc();
        const original = doc[index];
        if (!original) return false;

        const clone = {
            id: 'block_' + original.type + '_' + Date.now(),
            type: original.type,
            props: JSON.parse(JSON.stringify(original.props || {})),
        };

        doc.splice(index + 1, 0, clone);
        this.selectedBlockIndex = index + 1;
        return true;
    }

    moveBlock(from, to) {
        const doc = this.getCurrentDoc();
        if (to < 0 || to >= doc.length) return false;

        const item = doc.splice(from, 1)[0];
        doc.splice(to, 0, item);

        if (this.selectedBlockIndex === from) {
            this.selectedBlockIndex = to;
        }
        return true;
    }
}
