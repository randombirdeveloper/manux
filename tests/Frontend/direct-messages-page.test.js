import { describe, it, expect, beforeEach, vi } from 'vitest';
import { initMessagesPage } from '../../themes/default/assets/js/pages/messages.js';

describe('direct messages page', () => {
  beforeEach(() => {
    document.head.innerHTML = '<meta name="csrf-token" content="token-xyz" />';
    document.body.innerHTML = `
      <div id="dm-messenger-app"
           class="dm-container dm-show-chat"
           data-current-user-id="1"
           data-active-cid="10"
           data-recipient-id="2"
           data-csrf="token-xyz"
           data-endpoint-send="/api/v1/dm/send"
           data-endpoint-delete="/api/v1/dm/delete"
           data-endpoint-typing="/api/v1/dm/typing"
           data-endpoint-seen="/api/v1/dm/seen"
           data-endpoint-stream="/api/v1/realtime/stream/dm_"
           data-i18n-delete-confirm="Delete message?"
           data-i18n-deleted="This message was deleted."
           data-i18n-confirm-yes="Yes"
           data-i18n-cancel="Cancel">
        <aside class="dm-sidebar">
          <input type="search" id="dm-search-input" class="dm-search-input" />
          <div id="dm-conversations-list">
            <div class="dm-conv-item is-active" data-cid="10" data-username="alice">
              <span class="dm-conv-username">alice</span>
              <p class="dm-conv-snippet">Hello world</p>
            </div>
            <div class="dm-conv-item" data-cid="20" data-username="bob">
              <span class="dm-conv-username">bob</span>
              <p class="dm-conv-snippet">Hi there</p>
            </div>
          </div>
        </aside>
        <section class="dm-chat-area" id="dm-chat-area">
          <header class="dm-chat-header">
            <button type="button" id="dm-back-btn">Back</button>
            <h2 class="dm-chat-user-name">alice</h2>
            <div id="dm-typing-indicator" class="dm-typing-indicator hidden">
              <span>typing...</span>
            </div>
            <span id="dm-user-status-text">Online</span>
          </header>
          <div id="dm-messages-container" class="dm-messages-container">
            <div class="dm-msg-row is-mine" data-msg-id="101">
              <div class="dm-msg-wrapper">
                <div class="dm-bubble-group">
                  <button type="button" class="dm-delete-btn" data-id="101">Del</button>
                  <div class="dm-msg-bubble">Previous message</div>
                </div>
                <div class="dm-msg-footer">
                  <span class="dm-status-indicator"><i class="fa-solid fa-check dm-check-icon"></i></span>
                </div>
              </div>
            </div>
          </div>
          <footer class="dm-composer">
            <form id="dm-composer-form">
              <input type="hidden" name="conversation_id" id="dm-composer-cid" value="10" />
              <input type="hidden" name="recipient_id" id="dm-composer-recipient-id" value="2" />
              <input type="text" id="dm-composer-input" value="" />
              <button type="submit" id="dm-composer-send-btn">Send</button>
            </form>
          </footer>
        </section>
      </div>
    `;

    global.EventSource = vi.fn().mockImplementation(function () {
      return {
        addEventListener: vi.fn(),
        close: vi.fn(),
      };
    });

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ success: true }),
    });

    initMessagesPage();
  });

  it('filters conversations by username when typing in search input', () => {
    const search = document.getElementById('dm-search-input');
    const items = document.querySelectorAll('.dm-conv-item');

    search.value = 'bob';
    search.dispatchEvent(new Event('input'));

    expect(items[0].classList.contains('hidden')).toBe(true);
    expect(items[1].classList.contains('hidden')).toBe(false);

    search.value = '';
    search.dispatchEvent(new Event('input'));
    expect(items[0].classList.contains('hidden')).toBe(false);
    expect(items[1].classList.contains('hidden')).toBe(false);
  });

  it('removes dm-show-chat class when back button is clicked on mobile', () => {
    const app = document.getElementById('dm-messenger-app');
    const backBtn = document.getElementById('dm-back-btn');

    expect(app.classList.contains('dm-show-chat')).toBe(true);
    backBtn.click();
    expect(app.classList.contains('dm-show-chat')).toBe(false);
  });

  it('sends a message via post and appends it to the container', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        message_id: 102,
        conversation_id: 10,
        content: 'New test message',
      }),
    });

    const input = document.getElementById('dm-composer-input');
    const form = document.getElementById('dm-composer-form');
    const container = document.getElementById('dm-messages-container');

    input.value = 'New test message';
    form.dispatchEvent(new Event('submit', { cancelable: true }));

    await new Promise((r) => setTimeout(r, 20));

    expect(global.fetch).toHaveBeenCalledWith(
      '/api/v1/dm/send',
      expect.objectContaining({
        method: 'POST',
        headers: expect.objectContaining({
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': 'token-xyz',
        }),
        body: JSON.stringify({
          conversation_id: 10,
          recipient_id: 2,
          content: 'New test message',
        }),
      })
    );

    const rows = container.querySelectorAll('.dm-msg-row');
    expect(rows.length).toBe(2);
    expect(rows[1].classList.contains('is-mine')).toBe(true);
    expect(rows[1].querySelector('.dm-msg-bubble').textContent).toBe('New test message');
    expect(input.value).toBe('');
  });

  it('soft-deletes message when delete button is confirmed', async () => {
    window.Swal = {
      fire: vi.fn().mockResolvedValue({ isConfirmed: true }),
    };

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ success: true }),
    });

    const delBtn = document.querySelector('.dm-delete-btn[data-id="101"]');
    delBtn.click();

    await new Promise((r) => setTimeout(r, 20));

    expect(window.Swal.fire).toHaveBeenCalledWith(
      expect.objectContaining({
        title: 'Delete message?',
        icon: 'warning',
      })
    );

    expect(global.fetch).toHaveBeenCalledWith(
      '/api/v1/dm/delete/101',
      expect.objectContaining({ method: 'POST' })
    );

    const row = document.querySelector('.dm-msg-row[data-msg-id="101"]');
    expect(row.querySelector('.dm-delete-btn')).toBeNull();
    const bubble = row.querySelector('.dm-msg-bubble');
    expect(bubble.classList.contains('is-deleted')).toBe(true);
    expect(bubble.textContent).toBe('This message was deleted.');
  });
});
