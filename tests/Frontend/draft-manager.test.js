import { describe, it, expect, beforeEach, vi } from 'vitest';
import { DraftManager } from '../../app/Plugins/RichEditorPlugin/Resources/assets/js/editor/DraftManager.js';

describe('DraftManager (Local Offline Auto-Save)', () => {
  let container;
  let mockInstance;
  let draftManager;

  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    document.body.innerHTML = '';

    container = document.createElement('div');
    container.id = 'test-editor';
    container.setAttribute('data-draft-key', 'thread:new');
    document.body.appendChild(container);

    mockInstance = {
      container,
      labels: {
        draft_found: 'Draft found',
        draft_restored: 'Draft restored',
        draft_confirm_title: 'Unsaved Draft',
        draft_confirm_yes: 'Restore',
        draft_confirm_no: 'Discard',
      },
      currentValue: '',
      getValue: vi.fn().mockImplementation(() => mockInstance.currentValue),
      setValue: vi.fn().mockImplementation((val) => {
        mockInstance.currentValue = val;
      }),
    };

    draftManager = new DraftManager(mockInstance);
  });

  it('resolves correct storage key from data-draft-key', () => {
    expect(draftManager.storageKey).toBe('draft:thread:new');
  });

  it('saves draft with timestamp, content, and title', () => {
    mockInstance.currentValue = '# My Saved Draft';
    const titleInput = document.createElement('input');
    titleInput.setAttribute('data-thread-title', '');
    titleInput.value = 'My Draft Title';
    document.body.appendChild(titleInput);

    draftManager.saveNow();

    const saved = draftManager.getSavedDraft();
    expect(saved).not.toBeNull();
    expect(saved?.content).toBe('# My Saved Draft');
    expect(saved?.title).toBe('My Draft Title');
    expect(saved?.timestamp).toBeGreaterThan(0);
  });

  it('clears draft from storage upon clearDraft() or form submit', () => {
    mockInstance.currentValue = 'Test content';
    draftManager.saveNow();
    expect(draftManager.getSavedDraft()).not.toBeNull();

    draftManager.clearDraft();
    expect(draftManager.getSavedDraft()).toBeNull();
  });

  it('restores draft into editor and updates title input', () => {
    const titleInput = document.createElement('input');
    titleInput.setAttribute('data-thread-title', '');
    document.body.appendChild(titleInput);

    const draft = {
      content: 'Restored markdown body',
      title: 'Restored Title',
      timestamp: Date.now(),
    };

    draftManager.restoreDraft(draft);

    expect(mockInstance.setValue).toHaveBeenCalledWith('Restored markdown body');
    expect(titleInput.value).toBe('Restored Title');
  });

  it('discards drafts older than 7 days during cleanup', () => {
    const expiredTimestamp = Date.now() - (8 * 24 * 60 * 60 * 1000);
    localStorage.setItem('draft:old:1', JSON.stringify({
      content: 'Old content',
      timestamp: expiredTimestamp,
    }));

    localStorage.setItem('draft:fresh:1', JSON.stringify({
      content: 'Fresh content',
      timestamp: Date.now(),
    }));

    draftManager.cleanupOldDrafts();

    expect(localStorage.getItem('draft:old:1')).toBeNull();
    expect(localStorage.getItem('draft:fresh:1')).not.toBeNull();
  });
});
