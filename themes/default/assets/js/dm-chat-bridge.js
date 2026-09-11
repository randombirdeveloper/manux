(() => {
    if (window.__dmChatBridgeLoaded) {
        return;
    }
    window.__dmChatBridgeLoaded = true;

    window.openDmChat = (recipientId, username = '') => {
        const id = parseInt(recipientId, 10);
        if (isNaN(id) || id <= 0) {
            return;
        }

        const chatWindow = document.getElementById('dm-chat-window');
        const activeCidInput = document.getElementById('dm-active-cid');
        const inputField = document.getElementById('dm-input-text');

        if (chatWindow) {
            chatWindow.classList.remove('hidden');
            if (activeCidInput) {
                activeCidInput.dataset.recipientId = String(id);
            }
            if (inputField) {
                if (username) {
                    inputField.placeholder = `@${username}...`;
                }
                inputField.focus();
            }
            return;
        }

        window.location.href = `/messages?to=${id}`;
    };
})();
