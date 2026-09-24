import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { initMessagesPage, destroyMessagesPage } from '../../themes/default/assets/js/pages/messages.js';

describe('dm dynamic messaging, new chat, and lifecycle', () => {
  let mockEventSourceInstances = [];

  beforeEach(() => {
    mockEventSourceInstances = [];
    global.EventSource = vi.fn().mockImplementation(function (url) {
      this.url = url;
      this.listeners = {};
      this.addEventListener = vi.fn((event, callback) => {
        this.listeners[event] = callback;
      });
      this.close = vi.fn();
      mockEventSourceInstances.push(this);
    });

    document.head.innerHTML = '<meta name="csrf-token" content="test-csrf-token" />';
    document.body.innerHTML = `
      <div id="dm-messenger-app"
           class="dm-container"
           data-current-user-id="1"
           data-active-cid="10"
           data-recipient-id="2"
           data-csrf="test-csrf-token"
           data-endpoint-send="/api/v1/dm/send"
           data-endpoint-delete="/api/v1/dm/delete"
           data-endpoint-typing="/api/v1/dm/typing"
           data-endpoint-seen="/api/v1/dm/seen"
           data-endpoint-stream="/api/v1/realtime/stream/dm_"
           data-endpoint-recipients="/api/v1/dm/recipients"
           data-i18n-delete-confirm="Delete message?"
           data-i18n-deleted="This message was deleted."
           data-i18n-confirm-yes="Yes"
           data-i18n-cancel="Cancel"
           data-i18n-new-messages="New messages"
           data-i18n-search-no-results="No users found."
           data-i18n-send-failed="Failed to send message."
           data-i18n-sending="Sending...">
        <aside class="dm-sidebar">
          <div class="dm-sidebar-header">
            <button type="button" id="dm-new-chat-btn" data-action="new-chat">New</button>
            <input type="search" id="dm-search-input" class="dm-search-input" />
          </div>
          <div id="dm-conversations-list">
            <a href="?c=10" class="dm-conv-item is-active" data-cid="10" data-username="alice">
              <span class="dm-conv-username">alice</span>
              <span class="dm-conv-time">10:00</span>
              <p class="dm-conv-snippet">Hello</p>
            </a>
          </div>
        </aside>
        <section class="dm-chat-area" id="dm-chat-area">
          <div id="dm-no-chat-selected" class="dm-empty-state hidden"></div>
          <div id="dm-new-chat-view" class="dm-new-chat-view hidden">
            <button type="button" id="dm-new-chat-back-btn">Back</button>
            <input type="text" id="dm-recipient-search-input" />
            <div id="dm-recipient-results" class="dm-recipient-results hidden"></div>
            <div id="dm-selected-recipient-card" class="dm-selected-recipient-card hidden">
              <strong id="dm-selected-recipient-name"></strong>
              <div id="dm-selected-recipient-initials"></div>
              <button type="button" id="dm-remove-recipient-btn">X</button>
            </div>
          </div>
          <div id="dm-active-chat-wrapper" class="dm-active-chat-wrapper">
            <header class="dm-chat-header" id="dm-chat-header">
              <button type="button" id="dm-back-btn">Back</button>
              <h2 class="dm-chat-user-name" id="dm-header-user-name">alice</h2>
              <div id="dm-header-avatar-initials">AL</div>
              <div id="dm-typing-indicator" class="dm-typing-indicator hidden">Typing...</div>
              <span id="dm-user-status-text">Online</span>
            </header>
            <div id="dm-messages-container" class="dm-messages-container" style="height: 400px; overflow-y: auto;">
              <div class="dm-msg-row is-mine" data-msg-id="101">
                <div class="dm-msg-wrapper">
                  <div class="dm-bubble-group">
                    <div class="dm-msg-bubble">First message</div>
                  </div>
                  <div class="dm-msg-footer">
                    <time>10:00</time>
                    <span class="dm-status-indicator" data-status="read"></span>
                  </div>
                </div>
              </div>
            </div>
            <button type="button" id="dm-scroll-bottom-btn" class="dm-scroll-bottom-btn hidden">
              <span>New messages</span>
              <span id="dm-scroll-bottom-badge" class="hidden">0</span>
            </button>
            <footer class="dm-composer">
              <form id="dm-composer-form" class="dm-composer-form">
                <input type="hidden" name="conversation_id" id="dm-composer-cid" value="10" />
                <input type="hidden" name="recipient_id" id="dm-composer-recipient-id" value="2" />
                <textarea id="dm-composer-input" class="dm-composer-input dm-composer-textarea" rows="1"></textarea>
                <button type="submit" id="dm-composer-send-btn">Send</button>
              </form>
            </footer>
          </div>
        </section>
      </div>
    `;

    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({ success: true }),
    });

    initMessagesPage();
  });

  afterEach(() => {
    destroyMessagesPage();
    vi.clearAllMocks();
  });

  it('handles Enter to submit, Shift+Enter for newline, and ignores IME isComposing Enter', () => {
    const textarea = document.getElementById('dm-composer-input');
    const form = document.getElementById('dm-composer-form');
    const submitSpy = vi.spyOn(form, 'requestSubmit').mockImplementation(() => {});

    textarea.value = 'Test Line';

    const imeEvent = new KeyboardEvent('keydown', { key: 'Enter', shiftKey: false, bubbles: true, cancelable: true });
    Object.defineProperty(imeEvent, 'isComposing', { value: true });
    textarea.dispatchEvent(imeEvent);
    expect(submitSpy).not.toHaveBeenCalled();

    const shiftEnterEvent = new KeyboardEvent('keydown', { key: 'Enter', shiftKey: true, bubbles: true, cancelable: true });
    textarea.dispatchEvent(shiftEnterEvent);
    expect(submitSpy).not.toHaveBeenCalled();

    const normalEnterEvent = new KeyboardEvent('keydown', { key: 'Enter', shiftKey: false, bubbles: true, cancelable: true });
    textarea.dispatchEvent(normalEnterEvent);
    expect(submitSpy).toHaveBeenCalledTimes(1);
    expect(normalEnterEvent.defaultPrevented).toBe(true);
  });

  it('optimistically appends sending row, locks composer, and updates in-place on response', async () => {
    let resolveSend;
    const sendPromise = new Promise((resolve) => {
      resolveSend = resolve;
    });
    global.fetch = vi.fn().mockImplementation((url) => {
      if (url === '/api/v1/dm/send') {
        return sendPromise.then(() => ({
          ok: true,
          json: async () => ({
            message_id: 202,
            conversation_id: 10,
            content: 'Optimistic message',
          }),
        }));
      }
      return Promise.resolve({ ok: true, json: async () => ({}) });
    });

    const textarea = document.getElementById('dm-composer-input');
    const form = document.getElementById('dm-composer-form');
    const sendBtn = document.getElementById('dm-composer-send-btn');
    const container = document.getElementById('dm-messages-container');

    textarea.value = 'Optimistic message';
    form.dispatchEvent(new Event('submit', { cancelable: true }));

    const sendingRow = container.querySelector('.dm-msg-row.is-sending');
    expect(sendingRow).not.toBeNull();
    expect(sendingRow.querySelector('.dm-msg-bubble').textContent).toBe('Optimistic message');
    expect(sendingRow.querySelector('.dm-status-label').textContent).toBe('Sending...');
    expect(sendBtn.disabled).toBe(true);
    expect(textarea.disabled).toBe(true);
    expect(textarea.value).toBe('');

    resolveSend();
    await new Promise((r) => setTimeout(r, 20));

    expect(sendingRow.classList.contains('is-sending')).toBe(false);
    expect(sendingRow.getAttribute('data-msg-id')).toBe('202');
    expect(sendingRow.querySelector('.dm-delete-btn')).not.toBeNull();
    expect(sendingRow.querySelector('.dm-status-indicator').getAttribute('data-status')).toBe('sent');
    expect(sendBtn.disabled).toBe(false);
    expect(textarea.disabled).toBe(false);
  });

  it('retains typed text and removes temporary row when send fails', async () => {
    window.Swal = { fire: vi.fn() };
    global.fetch = vi.fn().mockResolvedValue({
      ok: false,
      json: async () => ({ error: 'Network error' }),
    });

    const textarea = document.getElementById('dm-composer-input');
    const form = document.getElementById('dm-composer-form');
    const container = document.getElementById('dm-messages-container');

    textarea.value = 'Failed message text';
    form.dispatchEvent(new Event('submit', { cancelable: true }));

    await new Promise((r) => setTimeout(r, 20));

    expect(container.querySelector('.dm-msg-row.is-sending')).toBeNull();
    expect(textarea.value).toBe('Failed message text');
    expect(window.Swal.fire).toHaveBeenCalled();
  });

  it('deduplicates SSE new_dm and reveals floating indicator when scrolled up', () => {
    const sse = mockEventSourceInstances[0];
    expect(sse).toBeDefined();

    const container = document.getElementById('dm-messages-container');
    const initialRowsCount = container.querySelectorAll('.dm-msg-row').length;

    sse.listeners['new_dm']({
      data: JSON.stringify({
        message_id: 101,
        sender_id: 2,
        body: 'Duplicate message',
      }),
    });
    expect(container.querySelectorAll('.dm-msg-row').length).toBe(initialRowsCount);

    Object.defineProperty(container, 'scrollHeight', { value: 1000, configurable: true });
    Object.defineProperty(container, 'scrollTop', { value: 100, configurable: true, writable: true });
    Object.defineProperty(container, 'clientHeight', { value: 400, configurable: true });

    sse.listeners['new_dm']({
      data: JSON.stringify({
        message_id: 303,
        sender_id: 2,
        body: 'Incoming message from alice',
      }),
    });

    expect(container.querySelectorAll('.dm-msg-row').length).toBe(initialRowsCount + 1);

    const scrollBtn = document.getElementById('dm-scroll-bottom-btn');
    const scrollBadge = document.getElementById('dm-scroll-bottom-badge');
    expect(scrollBtn.classList.contains('hidden')).toBe(false);
    expect(scrollBadge.textContent).toBe('1');

    scrollBtn.click();
    expect(scrollBtn.classList.contains('hidden')).toBe(true);
  });

  it('debounces recipient search and selects a recipient to start conversation', async () => {
    global.fetch = vi.fn().mockResolvedValue({
      ok: true,
      json: async () => ({
        users: [
          { id: 99, username: 'charlie', avatar_url: '' },
        ],
      }),
    });

    const newChatBtn = document.getElementById('dm-new-chat-btn');
    newChatBtn.click();

    const newChatView = document.getElementById('dm-new-chat-view');
    expect(newChatView.classList.contains('hidden')).toBe(false);

    const searchInput = document.getElementById('dm-recipient-search-input');
    searchInput.value = 'ch';
    searchInput.dispatchEvent(new Event('input'));

    await new Promise((r) => setTimeout(r, 280));

    expect(global.fetch).toHaveBeenCalledWith(
      '/api/v1/dm/recipients?q=ch',
      expect.objectContaining({
        headers: expect.objectContaining({
          'X-CSRF-TOKEN': 'test-csrf-token',
        }),
      })
    );

    const results = document.getElementById('dm-recipient-results');
    const itemBtn = results.querySelector('.dm-recipient-item');
    expect(itemBtn).not.toBeNull();
    expect(itemBtn.textContent).toContain('charlie');

    itemBtn.click();

    const recipientIdInput = document.getElementById('dm-composer-recipient-id');
    expect(recipientIdInput.value).toBe('99');
    expect(document.getElementById('dm-header-user-name').textContent).toBe('charlie');
    expect(newChatView.classList.contains('hidden')).toBe(true);
    expect(document.getElementById('dm-active-chat-wrapper').classList.contains('hidden')).toBe(false);
  });

  it('cleans up stream on htmx beforeCleanupElement event', () => {
    const sse = mockEventSourceInstances[0];
    const appEl = document.getElementById('dm-messenger-app');

    document.dispatchEvent(new CustomEvent('htmx:beforeCleanupElement', {
      detail: { target: appEl },
    }));

    expect(sse.close).toHaveBeenCalled();
    expect(appEl.__messagesInitialized).toBe(false);
  });
});
