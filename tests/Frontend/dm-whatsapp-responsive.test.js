import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { initMessagesPage, destroyMessagesPage } from '../../themes/default/assets/js/pages/messages.js';

describe('dm whatsapp responsive and tabbed experience', () => {
  beforeEach(() => {
    global.EventSource = vi.fn().mockImplementation(function (url) {
      this.url = url;
      this.listeners = {};
      this.addEventListener = vi.fn((event, callback) => {
        this.listeners[event] = callback;
      });
      this.close = vi.fn();
    });

    document.head.innerHTML = '<meta name="csrf-token" content="csrf-xyz" />';
    document.body.innerHTML = `
      <div id="dm-messenger-app"
           class="dm-container"
           data-current-user-id="1"
           data-active-cid="0"
           data-recipient-id="0"
           data-csrf="csrf-xyz"
           data-endpoint-send="/api/v1/dm/send"
           data-endpoint-delete="/api/v1/dm/delete"
           data-endpoint-typing="/api/v1/dm/typing"
           data-endpoint-seen="/api/v1/dm/seen"
           data-endpoint-stream="/api/v1/realtime/stream/dm_"
           data-endpoint-recipients="/api/v1/dm/recipients"
           data-endpoint-messages="/api/v1/dm/messages"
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
            <div class="dm-sidebar-title-row">
              <span id="dm-total-unread-badge" class="badge">3</span>
              <button type="button" id="dm-new-chat-btn" data-action="new-chat">New</button>
            </div>
            <input type="search" id="dm-search-input" class="dm-search-input" />
            <div class="dm-tabs-nav" role="tablist">
              <button type="button" class="dm-tab-btn is-active" data-tab="all">All</button>
              <button type="button" class="dm-tab-btn" data-tab="unread">
                <span>Unread</span>
                <span id="dm-tab-unread-count" class="dm-tab-count">3</span>
              </button>
              <button type="button" class="dm-tab-btn" data-tab="new" data-action="new-chat">New Chat</button>
            </div>
          </div>
          <div id="dm-conversations-list">
            <a href="?c=10"
               class="dm-conv-item is-unread"
               data-cid="10"
               data-username="ahmet_yilmaz"
               data-unread="2"
               data-avatar="/assets/avatars/ahmet_yilmaz.png"
               data-initials="AY"
               data-user-id="5"
               data-profile-url="/u/ahmet_yilmaz/5">
              <span class="dm-conv-username">ahmet_yilmaz</span>
              <span class="dm-unread-badge">2</span>
            </a>
            <a href="?c=20"
               class="dm-conv-item"
               data-cid="20"
               data-username="mehmet"
               data-unread="0"
               data-avatar=""
               data-initials="M"
               data-user-id="8"
               data-profile-url="/u/mehmet/8">
              <span class="dm-conv-username">mehmet</span>
            </a>
            <a href="?c=30"
               class="dm-conv-item is-unread"
               data-cid="30"
               data-username="ayse"
               data-unread="1"
               data-avatar=""
               data-initials="A"
               data-user-id="12"
               data-profile-url="/u/ayse/12">
              <span class="dm-conv-username">ayse</span>
              <span class="dm-unread-badge">1</span>
            </a>
          </div>
          <button type="button" id="dm-fab-new-chat" class="dm-fab-new-chat" data-action="new-chat">FAB</button>
        </aside>
        <section class="dm-chat-area" id="dm-chat-area">
          <div id="dm-no-chat-selected" class="dm-empty-state">No chat</div>
          <div id="dm-new-chat-view" class="dm-new-chat-view hidden">
            <button type="button" id="dm-new-chat-back-btn">Back</button>
            <input type="text" id="dm-recipient-search-input" />
            <div id="dm-recipient-results" class="dm-recipient-results hidden"></div>
          </div>
          <div id="dm-active-chat-wrapper" class="dm-active-chat-wrapper hidden">
            <header class="dm-chat-header" id="dm-chat-header">
              <button type="button" id="dm-back-btn" class="dm-back-btn">Back</button>
              <div class="dm-avatar-wrap">
                <div id="dm-header-avatar-initials">U</div>
                <img id="dm-header-avatar-img" class="hidden" src="" alt="" />
              </div>
              <h2 class="dm-chat-user-name" id="dm-header-user-name">User</h2>
              <a href="#" id="dm-header-profile-link" class="hidden">Profile</a>
            </header>
            <div id="dm-messages-skeleton" class="dm-skeleton-list hidden"></div>
            <div id="dm-messages-container" class="dm-messages-container"></div>
            <footer class="dm-composer">
              <form id="dm-composer-form">
                <input type="hidden" name="conversation_id" id="dm-composer-cid" value="0" />
                <input type="hidden" name="recipient_id" id="dm-composer-recipient-id" value="0" />
                <textarea id="dm-composer-input" rows="1"></textarea>
                <button type="submit" id="dm-composer-send-btn">Send</button>
              </form>
            </footer>
          </div>
        </section>
      </div>
    `;

    global.fetch = vi.fn().mockImplementation((url) => {
      if (url.includes('/api/v1/dm/messages/10')) {
        return Promise.resolve({
          ok: true,
          json: async () => ({
            conversation_id: 10,
            messages: [
              {
                id: 501,
                sender_id: 5,
                body: 'Selam!',
                created_at: '2026-10-10 14:00:00',
                is_mine: false,
                is_read: true,
                status: 'read',
              },
              {
                id: 502,
                sender_id: 1,
                body: 'Aleykum selam nasılsın?',
                created_at: '2026-10-10 14:01:00',
                is_mine: true,
                is_read: true,
                status: 'read',
              },
            ],
          }),
        });
      }
      return Promise.resolve({ ok: true, json: async () => ({ success: true }) });
    });

    initMessagesPage();
  });

  afterEach(() => {
    destroyMessagesPage();
    vi.clearAllMocks();
  });

  it('filters conversation list when switching between WhatsApp tabs', () => {
    const unreadTab = document.querySelector('.dm-tab-btn[data-tab="unread"]');
    const allTab = document.querySelector('.dm-tab-btn[data-tab="all"]');
    const items = document.querySelectorAll('.dm-conv-item');

    expect(items[0].classList.contains('hidden')).toBe(false);
    expect(items[1].classList.contains('hidden')).toBe(false);
    expect(items[2].classList.contains('hidden')).toBe(false);

    unreadTab.click();

    expect(unreadTab.classList.contains('is-active')).toBe(true);
    expect(allTab.classList.contains('is-active')).toBe(false);
    expect(items[0].classList.contains('hidden')).toBe(false);
    expect(items[1].classList.contains('hidden')).toBe(true);
    expect(items[2].classList.contains('hidden')).toBe(false);

    allTab.click();

    expect(allTab.classList.contains('is-active')).toBe(true);
    expect(items[0].classList.contains('hidden')).toBe(false);
    expect(items[1].classList.contains('hidden')).toBe(false);
    expect(items[2].classList.contains('hidden')).toBe(false);
  });

  it('opens conversation dynamically without full page reload when clicked', async () => {
    const app = document.getElementById('dm-messenger-app');
    const firstItem = document.querySelector('.dm-conv-item[data-cid="10"]');
    const messagesContainer = document.getElementById('dm-messages-container');

    expect(app.classList.contains('dm-show-chat')).toBe(false);

    firstItem.click();

    await new Promise((r) => setTimeout(r, 20));

    expect(app.classList.contains('dm-show-chat')).toBe(true);
    expect(document.getElementById('dm-active-chat-wrapper').classList.contains('hidden')).toBe(false);
    expect(document.getElementById('dm-header-user-name').textContent).toBe('ahmet_yilmaz');
    expect(document.getElementById('dm-header-avatar-initials').textContent).toBe('AY');
    expect(document.getElementById('dm-header-profile-link').getAttribute('href')).toBe('/u/ahmet_yilmaz/5');

    expect(firstItem.classList.contains('is-active')).toBe(true);
    expect(firstItem.classList.contains('is-unread')).toBe(false);
    expect(firstItem.querySelector('.dm-unread-badge')).toBeNull();

    const totalBadge = document.getElementById('dm-total-unread-badge');
    expect(totalBadge.textContent).toBe('1');

    const renderedRows = messagesContainer.querySelectorAll('.dm-msg-row');
    expect(renderedRows.length).toBe(2);
    expect(renderedRows[0].classList.contains('is-other')).toBe(true);
    expect(renderedRows[0].textContent).toContain('Selam!');
    expect(renderedRows[1].classList.contains('is-mine')).toBe(true);
    expect(renderedRows[1].textContent).toContain('Aleykum selam nasılsın?');
  });

  it('returns to conversations list when back button is clicked and cleans URL', async () => {
    const app = document.getElementById('dm-messenger-app');
    const firstItem = document.querySelector('.dm-conv-item[data-cid="10"]');
    const backBtn = document.getElementById('dm-back-btn');

    firstItem.click();
    await new Promise((r) => setTimeout(r, 20));

    expect(app.classList.contains('dm-show-chat')).toBe(true);

    backBtn.click();

    expect(app.classList.contains('dm-show-chat')).toBe(false);
    expect(document.getElementById('dm-active-chat-wrapper').classList.contains('hidden')).toBe(true);
  });

  it('opens new chat view when mobile FAB button is clicked', () => {
    const app = document.getElementById('dm-messenger-app');
    const fab = document.getElementById('dm-fab-new-chat');
    const newChatView = document.getElementById('dm-new-chat-view');

    expect(newChatView.classList.contains('hidden')).toBe(true);

    fab.click();

    expect(newChatView.classList.contains('hidden')).toBe(false);
    expect(app.classList.contains('dm-show-chat')).toBe(true);
  });

  it('handles popstate browser back navigation smoothly', async () => {
    const app = document.getElementById('dm-messenger-app');
    const firstItem = document.querySelector('.dm-conv-item[data-cid="10"]');

    firstItem.click();
    await new Promise((r) => setTimeout(r, 20));
    expect(app.classList.contains('dm-show-chat')).toBe(true);

    delete window.location;
    window.location = new URL('http://localhost:8080/mesajlar');

    window.dispatchEvent(new PopStateEvent('popstate'));

    expect(app.classList.contains('dm-show-chat')).toBe(false);
  });
});
