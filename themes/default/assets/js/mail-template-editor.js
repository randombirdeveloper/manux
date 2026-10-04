import { MailEditorState } from './mail-editor/MailEditorState.js';
import { MailCanvasRenderer } from './mail-editor/MailCanvasRenderer.js';
import { MailInspectorRenderer } from './mail-editor/MailInspectorRenderer.js';
import { MailPreviewManager } from './mail-editor/MailPreviewManager.js';
import { MailApiActions } from './mail-editor/MailApiActions.js';

(() => {
    const configEl = document.getElementById('mail-template-config-data');
    const config = configEl ? JSON.parse(configEl.dataset.config || '{}') : (window.__MAIL_TEMPLATE_CONFIG__ || null);
    if (!config || !config.templateId) return;

    const state = new MailEditorState(config);

    const dom = {
        layoutSelect: document.getElementById('editor-layout-select'),
        subjectInput: document.getElementById('editor-subject-input'),
        preheaderInput: document.getElementById('editor-preheader-input'),
        canvasList: document.getElementById('canvas-blocks-list'),
        canvasCount: document.getElementById('canvas-block-count'),
        inspectorPanel: document.getElementById('inspector-panel'),
        inspectorEmpty: document.getElementById('inspector-empty'),
        inspectorForm: document.getElementById('inspector-form'),
        previewPanel: document.getElementById('preview-panel'),
        previewIframe: document.getElementById('preview-iframe'),
        previewPlainText: document.getElementById('preview-plain-text'),
        tabInspectorBtn: document.getElementById('tab-inspector-btn'),
        tabPreviewBtn: document.getElementById('tab-preview-btn'),
        deviceDesktopBtn: document.getElementById('preview-device-desktop'),
        deviceMobileBtn: document.getElementById('preview-device-mobile'),
        modeHtmlBtn: document.getElementById('preview-mode-html'),
        modePlainBtn: document.getElementById('preview-mode-plain'),
        btnSaveDraft: document.getElementById('btn-save-draft'),
        btnPublish: document.getElementById('btn-publish'),
        btnTestSend: document.getElementById('btn-test-send'),
    };

    const previewManager = new MailPreviewManager(dom, state);
    const apiActions = new MailApiActions(state);

    const inspectorRenderer = new MailInspectorRenderer(dom, state, () => {
        canvasRenderer.render();
        previewManager.schedulePreview(250);
    });

    const canvasRenderer = new MailCanvasRenderer(
        dom,
        state,
        () => {
            canvasRenderer.render();
            inspectorRenderer.render();
            switchRightTab('inspector');
        },
        (action, ...args) => {
            if (action === 'move') state.moveBlock(args[0], args[1]);
            else if (action === 'duplicate') state.duplicateBlock(args[0]);
            else if (action === 'delete') state.deleteBlock(args[0]);
            canvasRenderer.render();
            inspectorRenderer.render();
            previewManager.schedulePreview(150);
        }
    );

    function switchRightTab(tab) {
        if (tab === 'inspector') {
            dom.tabInspectorBtn.classList.add('active');
            dom.tabInspectorBtn.style.borderBottom = '2px solid var(--color-primary)';
            dom.tabPreviewBtn.classList.remove('active');
            dom.tabPreviewBtn.style.borderBottom = '0';
            dom.inspectorPanel.style.display = 'block';
            dom.previewPanel.style.display = 'none';
        } else {
            dom.tabPreviewBtn.classList.add('active');
            dom.tabPreviewBtn.style.borderBottom = '2px solid var(--color-primary)';
            dom.tabInspectorBtn.classList.remove('active');
            dom.tabInspectorBtn.style.borderBottom = '0';
            dom.inspectorPanel.style.display = 'none';
            dom.previewPanel.style.display = 'flex';
            previewManager.schedulePreview(0);
        }
    }

    function switchLocale(newLocale) {
        state.currentLocale = newLocale;
        document.querySelectorAll('.locale-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-locale') === newLocale);
            btn.style.background = btn.getAttribute('data-locale') === newLocale ? 'var(--color-surface)' : 'transparent';
        });

        dom.subjectInput.value = state.subjectTranslations[state.currentLocale] || '';
        dom.preheaderInput.value = state.preheaderTranslations[state.currentLocale] || '';
        state.selectedBlockIndex = null;

        canvasRenderer.render();
        inspectorRenderer.render();
        previewManager.schedulePreview(100);
    }

    function addBlock(type) {
        if (state.addBlock(type)) {
            canvasRenderer.render();
            inspectorRenderer.render();
            switchRightTab('inspector');
            previewManager.schedulePreview(150);
        }
    }

    function bindEvents() {
        dom.layoutSelect.addEventListener('change', () => {
            state.layoutId = dom.layoutSelect.value;
            previewManager.schedulePreview(100);
        });

        dom.subjectInput.addEventListener('input', () => {
            state.subjectTranslations[state.currentLocale] = dom.subjectInput.value;
            previewManager.schedulePreview(300);
        });

        dom.preheaderInput.addEventListener('input', () => {
            state.preheaderTranslations[state.currentLocale] = dom.preheaderInput.value;
            previewManager.schedulePreview(300);
        });

        document.querySelectorAll('.locale-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                switchLocale(btn.getAttribute('data-locale'));
            });
        });

        document.querySelectorAll('.btn-add-block, .mail-palette-item').forEach(item => {
            item.addEventListener('click', () => {
                const type = item.getAttribute('data-block-type') || item.getAttribute('data-type');
                if (type) addBlock(type);
            });
        });

        dom.tabInspectorBtn.addEventListener('click', () => switchRightTab('inspector'));
        dom.tabPreviewBtn.addEventListener('click', () => switchRightTab('preview'));

        dom.deviceDesktopBtn.addEventListener('click', () => previewManager.setPreviewDevice('desktop'));
        dom.deviceMobileBtn.addEventListener('click', () => previewManager.setPreviewDevice('mobile'));

        dom.modeHtmlBtn.addEventListener('click', () => previewManager.setPreviewFormat('html'));
        dom.modePlainBtn.addEventListener('click', () => previewManager.setPreviewFormat('plain'));

        dom.btnSaveDraft.addEventListener('click', () => apiActions.saveDraft());
        dom.btnPublish.addEventListener('click', () => apiActions.publishDraft());
        dom.btnTestSend.addEventListener('click', () => apiActions.openTestSendModal());
    }

    function init() {
        dom.layoutSelect.value = state.layoutId;
        dom.subjectInput.value = state.subjectTranslations[state.currentLocale] || '';
        dom.preheaderInput.value = state.preheaderTranslations[state.currentLocale] || '';

        bindEvents();
        canvasRenderer.render();
        previewManager.schedulePreview(0);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
