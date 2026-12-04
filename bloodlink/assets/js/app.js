/**
 * BloodLink Global Frontend Script
 * Handles:
 *  - Mode switcher (Seeker <-> Donor)
 *  - Notification bell polling every 8 seconds + auto-mode switch on click
 *  - Donor availability toggle button
 *  - Donor Accept / Decline request buttons
 *  - Donor "On the way" / "Arrived" buttons
 *  - Mobile sidebar toggle
 */

document.addEventListener('DOMContentLoaded', () => {
    const topbar = document.querySelector('.topbar');
    if (!topbar) return;

    const baseUrl = topbar.dataset.baseUrl || '/bloodlink';
    const csrfToken = topbar.dataset.csrf || '';

    // 1. Mobile sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('appSidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Mode switcher buttons
    document.querySelectorAll('[data-switch-mode]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetMode = btn.dataset.switchMode;
            const res = await fetch(`${baseUrl}/api/switch_mode.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ mode: targetMode, csrf_token: csrfToken })
            });
            const data = await res.json();
            if (data.redirect) {
                window.location.href = data.redirect;
            }
        });
    });

    // 3. Notification bell dropdown & polling every 8 seconds
    const bellBtn = document.getElementById('notifBellBtn');
    const dropdown = document.getElementById('notifDropdown');
    const notifBadge = document.getElementById('notifBadge');
    const notifList = document.getElementById('notifList');
    const markAllBtn = document.getElementById('notifMarkAllBtn');

    if (bellBtn && dropdown) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdown.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== bellBtn) {
                dropdown.classList.add('hidden');
            }
        });
    }

    if (markAllBtn) {
        markAllBtn.addEventListener('click', async () => {
            await fetch(`${baseUrl}/api/poll_notifications.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ mark_all: 1, csrf_token: csrfToken })
            });
            pollNotifications();
        });
    }

    async function pollNotifications() {
        if (!notifList || !notifBadge) return;
        try {
            const res = await fetch(`${baseUrl}/api/poll_notifications.php`);
            const data = await res.json();
            if (!data.ok) return;

            if (data.unread_count > 0) {
                notifBadge.textContent = data.unread_count;
                notifBadge.classList.remove('hidden');
            } else {
                notifBadge.classList.add('hidden');
            }

            if (!data.notifications || data.notifications.length === 0) {
                notifList.innerHTML = '<div class="notif-empty">No notifications yet.</div>';
                return;
            }

            notifList.innerHTML = '';
            data.notifications.forEach((n) => {
                const item = document.createElement('div');
                item.className = 'notif-item' + (Number(n.is_read) === 0 ? ' unread' : '');
                item.innerHTML = `
                    <strong>${escapeHtml(n.title)}</strong>
                    <div class="muted-sm">${escapeHtml(n.body)}</div>
                `;
                // Clicking a notification marks it read, auto-switches mode, and navigates
                item.addEventListener('click', async () => {
                    await fetch(`${baseUrl}/api/poll_notifications.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ notification_id: n.id, csrf_token: csrfToken })
                    });
                    await fetch(`${baseUrl}/api/switch_mode.php`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ mode: n.target_mode, csrf_token: csrfToken })
                    });
                    window.location.href = n.link_url;
                });
                notifList.appendChild(item);
            });
        } catch (err) {
            // Silently ignore transient polling errors
        }
    }

    pollNotifications();
    setInterval(pollNotifications, 8000);

    // 4. Donor availability toggle
    const availBtn = document.getElementById('availabilityToggleBtn');
    if (availBtn) {
        availBtn.addEventListener('click', async () => {
            const res = await fetch(`${baseUrl}/api/toggle_availability.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: csrfToken })
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Could not update availability.');
                return;
            }
            if (Number(data.is_available) === 1) {
                availBtn.textContent = 'Available to Donate';
                availBtn.classList.remove('btn-outline');
                availBtn.classList.add('btn-success');
            } else {
                availBtn.textContent = 'Currently Unavailable';
                availBtn.classList.remove('btn-success');
                availBtn.classList.add('btn-outline');
            }
        });
    }

    // 5. Donor Accept / Decline buttons on alerts.php
    document.querySelectorAll('.respond-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const requestId = btn.dataset.requestId;
            const decision = btn.dataset.decision;

            const res = await fetch(`${baseUrl}/api/respond_request.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId, decision, csrf_token: csrfToken })
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Action failed.');
                return;
            }
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                const card = document.getElementById(`alert-card-${requestId}`);
                if (card) card.remove();
            }
        });
    });

    // 6. Donor Arrival Status buttons ("On the way" / "Arrived")
    document.querySelectorAll('.arrival-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const responseId = btn.dataset.responseId;
            const status = btn.dataset.status;

            const res = await fetch(`${baseUrl}/api/update_arrival.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ response_id: responseId, status, csrf_token: csrfToken })
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.error || 'Could not update status.');
                return;
            }
            const badge = document.getElementById(`arrival-badge-${responseId}`);
            if (badge) {
                badge.textContent = status.replace('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase());
            }
            btn.disabled = true;
        });
    });
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}
