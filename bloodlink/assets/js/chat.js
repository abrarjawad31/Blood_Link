/**
 * BloodLink Peer-to-Peer Chat Script
 * Polls api/chat.php every 5 seconds for each active .chat-box on the page.
 */

document.addEventListener('DOMContentLoaded', () => {
    const topbar = document.querySelector('.topbar');
    const baseUrl = topbar ? (topbar.dataset.baseUrl || '/bloodlink') : '/bloodlink';
    const csrfToken = topbar ? (topbar.dataset.csrf || '') : '';

    const chatBoxes = document.querySelectorAll('.chat-box');
    if (chatBoxes.length === 0) return;

    chatBoxes.forEach((box) => {
        const responseId = box.dataset.responseId;
        const currentUserId = Number(box.dataset.currentUserId);
        const messagesEl = box.querySelector('.chat-messages');
        const form = box.querySelector('.chat-form');
        const input = box.querySelector('.chat-input');

        async function loadMessages() {
            try {
                const res = await fetch(`${baseUrl}/api/chat.php?response_id=${encodeURIComponent(responseId)}`);
                const data = await res.json();
                if (!data.ok) return;

                if (!data.messages || data.messages.length === 0) {
                    messagesEl.innerHTML = '<div class="muted-sm">No messages yet. Say hello to coordinate meetup.</div>';
                    return;
                }

                messagesEl.innerHTML = '';
                data.messages.forEach((m) => {
                    const msgDiv = document.createElement('div');
                    const isMine = Number(m.sender_id) === currentUserId;
                    msgDiv.className = 'chat-msg' + (isMine ? ' mine' : '');
                    msgDiv.innerHTML = `
                        <div class="chat-msg-meta">${escapeChatHtml(m.sender_name)}</div>
                        <div>${escapeChatHtml(m.message_text)}</div>
                    `;
                    messagesEl.appendChild(msgDiv);
                });
                messagesEl.scrollTop = messagesEl.scrollHeight;
            } catch (err) {
                // Ignore transient fetch errors
            }
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;

            input.value = '';
            const res = await fetch(`${baseUrl}/api/chat.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    response_id: responseId,
                    message_text: text,
                    csrf_token: csrfToken
                })
            });
            const data = await res.json();
            if (data.ok) {
                loadMessages();
            } else {
                alert(data.error || 'Could not send message.');
            }
        });

        loadMessages();
        setInterval(loadMessages, 5000);
    });
});

function escapeChatHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}
