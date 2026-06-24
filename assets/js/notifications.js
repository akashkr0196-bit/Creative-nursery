/**
 * Creative Nursery - Modern Notification System
 * Toast, Confirm Dialogs, Spinners, Counters, Bell Notifications
 */

(function() {
'use strict';

// ========== TOAST CONTAINER ==========
let toastContainer = null;

function ensureToastContainer() {
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        toastContainer.id = 'toast-container';
        document.body.appendChild(toastContainer);
    }
    return toastContainer;
}

const TOAST_ICONS = {
    success: 'fa-solid fa-circle-check',
    error:   'fa-solid fa-circle-xmark',
    warning: 'fa-solid fa-triangle-exclamation',
    info:    'fa-solid fa-circle-info'
};

const TOAST_TITLES = {
    success: 'Success',
    error:   'Error',
    warning: 'Warning',
    info:    'Info'
};

/**
 * Show a toast notification
 * @param {string} message - The message to display
 * @param {string} type - success|error|warning|info
 * @param {object} options - {title, duration, closable}
 */
window.showToast = function(message, type = 'info', options = {}) {
    const container = ensureToastContainer();
    const title = options.title || TOAST_TITLES[type] || 'Notification';
    const duration = options.duration || 4500;
    const closable = options.closable !== false;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="${TOAST_ICONS[type] || TOAST_ICONS.info}"></i>
        </div>
        <div class="toast-body">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        ${closable ? '<button class="toast-close" aria-label="Close">&times;</button>' : ''}
        <div class="toast-progress" style="animation-duration: ${duration}ms;"></div>
    `;

    // Close button
    if (closable) {
        toast.querySelector('.toast-close').addEventListener('click', () => dismissToast(toast));
    }

    container.appendChild(toast);

    // Auto dismiss
    const timer = setTimeout(() => dismissToast(toast), duration);
    toast._timer = timer;

    // Limit to 5 toasts
    const toasts = container.querySelectorAll('.toast');
    if (toasts.length > 5) {
        dismissToast(toasts[0]);
    }

    return toast;
};

function dismissToast(toast) {
    if (!toast || toast._dismissed) return;
    toast._dismissed = true;
    clearTimeout(toast._timer);
    toast.classList.add('toast-exit');
    setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 350);
}

// ========== CONFIRMATION DIALOG ==========

/**
 * Show a custom confirmation dialog
 * @param {object} options - {title, message, icon, confirmText, cancelText, type, onConfirm, onCancel}
 * @returns {Promise<boolean>}
 */
window.showConfirm = function(options = {}) {
    return new Promise((resolve) => {
        const title = options.title || 'Are you sure?';
        const message = options.message || 'This action cannot be undone.';
        const icon = options.icon || 'fa-solid fa-trash-can';
        const iconType = options.type || 'danger';
        const confirmText = options.confirmText || 'Yes, Delete';
        const cancelText = options.cancelText || 'Cancel';
        const btnClass = options.btnClass || '';

        const overlay = document.createElement('div');
        overlay.className = 'confirm-overlay';
        overlay.innerHTML = `
            <div class="confirm-dialog">
                <div class="confirm-icon ${iconType}">
                    <i class="${icon}"></i>
                </div>
                <div class="confirm-title">${title}</div>
                <div class="confirm-message">${message}</div>
                <div class="confirm-actions">
                    <button class="confirm-btn confirm-btn-cancel">${cancelText}</button>
                    <button class="confirm-btn confirm-btn-confirm ${btnClass}">${confirmText}</button>
                </div>
            </div>
        `;

        const close = (result) => {
            overlay.style.opacity = '0';
            setTimeout(() => {
                if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
            }, 200);
            resolve(result);
        };

        overlay.querySelector('.confirm-btn-cancel').addEventListener('click', () => close(false));
        overlay.querySelector('.confirm-btn-confirm').addEventListener('click', () => close(true));
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) close(false);
        });

        // ESC key to close
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                close(false);
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);

        document.body.appendChild(overlay);

        // Focus the cancel button for keyboard accessibility
        overlay.querySelector('.confirm-btn-cancel').focus();
    });
};

/**
 * Enhanced delete confirmation with styled dialog
 * Works with existing onclick="return confirmDelete('msg')" pattern
 * Captures the calling <a> element's href automatically
 */
window.confirmDelete = function(message, href) {
    // Try to get href from the calling element if not provided
    if (!href) {
        const event = window.event;
        if (event) {
            event.preventDefault();
            event.stopPropagation();
            const link = event.target.closest('a');
            if (link) href = link.getAttribute('href');
        }
    }

    showConfirm({
        title: 'Confirm Deletion',
        message: message || 'Are you sure you want to delete this record? This action cannot be undone.',
        icon: 'fa-solid fa-trash-can',
        type: 'danger',
        confirmText: 'Yes, Delete',
        cancelText: 'Cancel'
    }).then(confirmed => {
        if (confirmed && href) {
            window.location.href = href;
        }
    });
    return false; // Prevent default navigation
};

// ========== LOADING SPINNER ==========

let activeSpinner = null;

/**
 * Show a fullscreen loading spinner
 * @param {string} text - Loading text
 */
window.showLoading = function(text = 'Processing...') {
    hideLoading();
    const overlay = document.createElement('div');
    overlay.className = 'loading-overlay';
    overlay.id = 'loading-overlay';
    overlay.innerHTML = `
        <div class="loading-spinner"></div>
        <div class="loading-text">${text}</div>
    `;
    document.body.appendChild(overlay);
    activeSpinner = overlay;
};

/**
 * Hide the fullscreen loading spinner
 */
window.hideLoading = function() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.style.opacity = '0';
        setTimeout(() => {
            if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, 200);
    }
    activeSpinner = null;
};

// ========== ANIMATED COUNTERS ==========

/**
 * Animate a number counter from 0 to target
 * @param {HTMLElement} el - The element containing the number
 * @param {number} target - The target number
 * @param {number} duration - Animation duration in ms
 */
window.animateCounter = function(el, target, duration = 1200) {
    if (!el) return;
    target = parseInt(target) || 0;
    if (target === 0) { el.textContent = '0'; return; }

    let start = 0;
    const startTime = performance.now();

    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        // Ease out cubic
        const eased = 1 - Math.pow(1 - progress, 3);
        const current = Math.round(eased * target);
        
        el.textContent = current.toLocaleString();
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }

    requestAnimationFrame(update);
};

/**
 * Initialize all counter animations on page
 */
function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    if (counters.length === 0) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const target = parseInt(el.getAttribute('data-counter'));
                animateCounter(el, target);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.3 });

    counters.forEach(counter => observer.observe(counter));
}

// ========== NOTIFICATION BELL ==========

let notifDropdownOpen = false;

function initNotificationBell() {
    const bellBtn = document.getElementById('notif-bell-btn');
    const dropdown = document.getElementById('notif-dropdown');
    if (!bellBtn || !dropdown) return;

    bellBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        notifDropdownOpen = !notifDropdownOpen;
        dropdown.classList.toggle('active', notifDropdownOpen);
        if (notifDropdownOpen) {
            loadNotifications();
        }
    });

    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && e.target !== bellBtn) {
            dropdown.classList.remove('active');
            notifDropdownOpen = false;
        }
    });

    // Mark all read button
    const markBtn = document.getElementById('notif-mark-all-read');
    if (markBtn) {
        markBtn.addEventListener('click', (e) => {
            e.preventDefault();
            markAllRead();
        });
    }

    // Load unread count on page load
    loadUnreadCount();
}

function loadUnreadCount() {
    fetch('api/notifications.php?action=unread_count')
        .then(r => r.json())
        .then(data => {
            updateBellBadge(data.count || 0);
        })
        .catch(() => {});
}

function updateBellBadge(count) {
    const badge = document.getElementById('notif-badge');
    const bellBtn = document.getElementById('notif-bell-btn');
    if (!badge) return;

    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.remove('hidden');
        if (bellBtn) bellBtn.classList.add('has-unread');
    } else {
        badge.textContent = '';
        badge.classList.add('hidden');
        if (bellBtn) bellBtn.classList.remove('has-unread');
    }
}

function loadNotifications() {
    const body = document.getElementById('notif-dropdown-body');
    if (!body) return;

    body.innerHTML = `
        <div style="padding: 20px; text-align: center;">
            <div class="loading-spinner spinner-sm" style="margin: 0 auto 10px;"></div>
            <div style="font-size: 0.8rem; color: #94a3b8;">Loading...</div>
        </div>
    `;

    fetch('api/notifications.php?action=list&limit=15')
        .then(r => r.json())
        .then(data => {
            if (!data.notifications || data.notifications.length === 0) {
                body.innerHTML = `
                    <div class="notif-empty">
                        <i class="fa-regular fa-bell-slash"></i>
                        No notifications yet
                    </div>
                `;
                return;
            }

            body.innerHTML = data.notifications.map(n => `
                <div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" 
                     data-id="${n.id}" 
                     onclick="handleNotifClick(${n.id}, '${escapeAttr(n.link || '')}')">
                    <div class="notif-item-icon ${n.type || 'general'}">
                        <i class="${getNotifIcon(n.type)}"></i>
                    </div>
                    <div class="notif-item-body">
                        <div class="notif-item-text">${escapeHtml(n.message)}</div>
                        <div class="notif-item-time">${timeAgo(n.created_at)}</div>
                    </div>
                    <div class="notif-item-dot"></div>
                </div>
            `).join('');
        })
        .catch(() => {
            body.innerHTML = '<div class="notif-empty"><i class="fa-solid fa-circle-exclamation"></i>Failed to load</div>';
        });
}

window.handleNotifClick = function(id, link) {
    // Mark as read
    fetch('api/notifications.php?action=mark_read&id=' + id).catch(() => {});

    // Update UI
    const item = document.querySelector(`.notif-item[data-id="${id}"]`);
    if (item) item.classList.remove('unread');

    // Decrease badge count
    const badge = document.getElementById('notif-badge');
    if (badge && badge.textContent) {
        const count = parseInt(badge.textContent) - 1;
        updateBellBadge(Math.max(0, count));
    }

    // Navigate
    if (link) {
        window.location.href = link;
    }
};

function markAllRead() {
    fetch('api/notifications.php?action=mark_all_read')
        .then(r => r.json())
        .then(() => {
            updateBellBadge(0);
            const items = document.querySelectorAll('.notif-item.unread');
            items.forEach(i => i.classList.remove('unread'));
            showToast('All notifications marked as read', 'success');
        })
        .catch(() => {});
}

function getNotifIcon(type) {
    const icons = {
        admission: 'fa-solid fa-file-signature',
        fee:       'fa-solid fa-file-invoice-dollar',
        result:    'fa-solid fa-chart-simple',
        homework:  'fa-solid fa-clipboard-list',
        notice:    'fa-solid fa-bullhorn',
        general:   'fa-solid fa-bell'
    };
    return icons[type] || icons.general;
}

function timeAgo(dateStr) {
    const date = new Date(dateStr);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);

    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
    if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
    return date.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' });
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

function escapeAttr(str) {
    return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

// ========== SKELETON HELPERS ==========

/**
 * Create skeleton loading HTML for a stat card
 */
window.createSkeletonStat = function() {
    return `
        <div class="skeleton-stat">
            <div class="skeleton-stat-info">
                <div class="skeleton skeleton-text short"></div>
                <div class="skeleton skeleton-title" style="width: 60px; height: 28px;"></div>
            </div>
            <div class="skeleton skeleton-circle"></div>
        </div>
    `;
};

/**
 * Create skeleton loading HTML for a table row
 */
window.createSkeletonRow = function(cols = 5) {
    return `
        <tr>
            ${Array(cols).fill(0).map(() => '<td><div class="skeleton skeleton-text"></div></td>').join('')}
        </tr>
    `;
};

// ========== AUTO CONVERT PHP FLASH MESSAGES TO TOASTS ==========

function convertFlashAlerts() {
    const alerts = document.querySelectorAll('.alert-success, .alert-danger, .alert');
    alerts.forEach(alert => {
        const text = alert.textContent.trim();
        if (!text) return;

        // Determine type
        let type = 'info';
        if (alert.classList.contains('alert-success')) type = 'success';
        else if (alert.classList.contains('alert-danger')) type = 'error';

        // Show toast
        showToast(text, type);

        // Hide original alert (keep it in DOM for screen readers but visually hide)
        alert.style.display = 'none';
    });
}

// ========== INITIALIZATION ==========

document.addEventListener('DOMContentLoaded', () => {
    initCounters();
    initNotificationBell();

    // Convert flash alerts to toasts after a tiny delay to ensure DOM is settled
    setTimeout(convertFlashAlerts, 100);
});

})();
