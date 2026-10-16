import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { QuoteManager } from '../../themes/default/assets/js/forum/quote-manager.js';
import { InlineModerationBar } from '../../themes/default/assets/js/forum/inline-moderation.js';

describe('XenForo QuoteManager (Select-to-Quote & Multi-Quote) and InlineModerationBar', () => {
  let quoteManager;
  let inlineModBar;

  beforeEach(() => {
    localStorage.clear();
    sessionStorage.clear();
    document.body.innerHTML = `
      <div class="thread-list">
        <input type="checkbox" data-inline-mod-select-all="thread" />
        <div class="thread-row" data-thread-id="10">
          <input type="checkbox" data-inline-mod-checkbox data-mod-type="thread" data-mod-id="10" />
        </div>
        <div class="thread-row" data-thread-id="11">
          <input type="checkbox" data-inline-mod-checkbox data-mod-type="thread" data-mod-id="11" />
        </div>
      </div>

      <article class="post-card" data-post-id="42" data-post-author="Syrox">
        <div class="post-card__body">XenForo seviyesinde seçerek alıntılama testi</div>
        <button type="button" data-multiquote-toggle data-post-id="42" data-post-author="Syrox">
          + Çoklu Alıntı
        </button>
      </article>

      <article class="post-card" data-post-id="43" data-post-author="Ahmet">
        <div class="post-card__body">İkinci mesajın içeriği</div>
        <button type="button" data-multiquote-toggle data-post-id="43" data-post-author="Ahmet">
          + Çoklu Alıntı
        </button>
      </article>

      <div class="reply-box">
        <button type="button" class="hidden" data-insert-multiquotes>
          Alıntıları Ekle (<span data-multiquote-count>0</span>)
        </button>
        <textarea id="reply-content-textarea" name="content"></textarea>
      </div>
    `;
  });

  afterEach(() => {
    if (quoteManager) quoteManager.destroy();
    if (inlineModBar) inlineModBar.destroy();
    vi.restoreAllMocks();
  });

  it('inserts formatted quote directly and manages cross-page Multi-Quote queue with reordering', () => {
    quoteManager = new QuoteManager();

    quoteManager.insertQuoteIntoEditor({
      postId: '42',
      author: 'Syrox',
      text: 'Seçilen önemli cümle',
    });

    const editor = document.getElementById('reply-content-textarea');
    expect(editor.value).toContain('[quote="Syrox, post: 42"]');
    expect(editor.value).toContain('Seçilen önemli cümle');

    editor.value = '';

    const mqBtn1 = document.querySelector('[data-multiquote-toggle][data-post-id="42"]');
    const mqBtn2 = document.querySelector('[data-multiquote-toggle][data-post-id="43"]');
    mqBtn1.click();
    mqBtn2.click();

    expect(quoteManager.getQueue().length).toBe(2);
    expect(mqBtn1.classList.contains('is-active')).toBe(true);

    const insertBtn = document.querySelector('[data-insert-multiquotes]');
    expect(insertBtn.classList.contains('hidden')).toBe(false);
    expect(insertBtn.querySelector('[data-multiquote-count]').textContent).toBe('2');

    quoteManager.reorderQueue(0, 1);
    expect(quoteManager.getQueue()[0].postId).toBe('43');
    expect(quoteManager.getQueue()[1].postId).toBe('42');

    insertBtn.click();
    expect(editor.value.indexOf('post: 43')).toBeLessThan(editor.value.indexOf('post: 42'));
    expect(quoteManager.getQueue().length).toBe(0);
  });

  it('tracks inline moderation selections, toggles floating bar, and executes merge/batch actions', async () => {
    const executedPayloads = [];
    inlineModBar = new InlineModerationBar({
      onExecute: async (payload) => {
        executedPayloads.push(payload);
        return payload;
      },
    });

    const barEl = document.getElementById('inline-moderation-bar');
    expect(barEl.classList.contains('hidden')).toBe(true);

    const cb10 = document.querySelector('[data-inline-mod-checkbox][data-mod-id="10"]');
    cb10.checked = true;
    cb10.dispatchEvent(new Event('change', { bubbles: true }));

    expect(barEl.classList.contains('hidden')).toBe(false);
    expect(barEl.querySelector('[data-inline-mod-count]').textContent).toBe('1');

    const selectAll = document.querySelector('[data-inline-mod-select-all="thread"]');
    selectAll.checked = true;
    selectAll.dispatchEvent(new Event('change', { bubbles: true }));

    expect(barEl.querySelector('[data-inline-mod-count]').textContent).toBe('2');

    const actionSelect = barEl.querySelector('[data-inline-mod-action-select]');
    actionSelect.value = 'merge';

    const execBtn = barEl.querySelector('[data-inline-mod-execute]');
    execBtn.click();
    await new Promise((r) => setTimeout(r, 10));

    expect(executedPayloads.length).toBe(1);
    expect(executedPayloads[0].action).toBe('merge');
    expect(executedPayloads[0].thread_ids).toEqual([10, 11]);
    expect(barEl.classList.contains('hidden')).toBe(true);
  });
});
