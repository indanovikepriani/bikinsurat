/* ============================================================
   bikinsurat — shared frontend helpers
   ============================================================ */
(function () {
    'use strict';

    var HISTORY_KEY = 'bikinsurat_history';

    var icons = {
        check: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
        alert: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5h.01"/></svg>',
        info: '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 7.5h.01"/></svg>'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toast(message, type) {
        type = type || 'info';
        var stack = document.getElementById('toastStack');

        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'toastStack';
            stack.className = 'toast-stack';
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }

        var el = document.createElement('div');
        el.className = 'toast ' + type;
        el.setAttribute('role', 'status');
        el.innerHTML = (type === 'success' ? icons.check : type === 'error' ? icons.alert : icons.info) +
            '<span>' + escapeHtml(message) + '</span>';
        stack.appendChild(el);

        window.setTimeout(function () {
            el.classList.add('leaving');
            window.setTimeout(function () {
                el.remove();
            }, 260);
        }, 3800);
    }

    function readHistory() {
        try {
            var raw = window.localStorage.getItem(HISTORY_KEY);
            var parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            return [];
        }
    }

    function writeHistory(items) {
        try {
            window.localStorage.setItem(HISTORY_KEY, JSON.stringify(items));
            return true;
        } catch (error) {
            toast('Penyimpanan browser penuh. Hapus beberapa riwayat lama.', 'error');
            return false;
        }
    }

    function addHistory(item) {
        var items = readHistory();
        items.unshift(item);
        return writeHistory(items);
    }

    function updateHistory(id, patch) {
        var items = readHistory();
        var changed = false;

        items = items.map(function (item) {
            if (String(item.id) !== String(id)) {
                return item;
            }
            changed = true;
            return Object.assign({}, item, patch || {});
        });

        return changed ? writeHistory(items) : false;
    }

    function removeHistory(id) {
        var items = readHistory().filter(function (item) {
            return String(item.id) !== String(id);
        });

        return writeHistory(items);
    }

    function formatDate(value) {
        var date = value ? new Date(value) : new Date();
        if (isNaN(date.getTime())) {
            date = new Date();
        }
        try {
            return new Intl.DateTimeFormat('id-ID', {
                day: '2-digit',
                month: 'long',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }).format(date);
        } catch (error) {
            return date.toLocaleString();
        }
    }

    function openModal(target) {
        var modal = typeof target === 'string' ? document.getElementById(target) : target;
        if (!modal) {
            return;
        }
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var focusable = modal.querySelector('input, select, textarea, button, a[href]');
        if (focusable) {
            window.setTimeout(function () {
                focusable.focus();
            }, 80);
        }
    }

    function closeModal(target) {
        var modal = typeof target === 'string' ? document.getElementById(target) : target;
        if (!modal) {
            return;
        }
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        if (!document.querySelector('.modal-overlay.open')) {
            document.body.style.overflow = '';
        }
    }

    function initNavigation() {
        var toggle = document.getElementById('navToggle');
        var menu = document.getElementById('navMenu');

        if (toggle && menu) {
            toggle.addEventListener('click', function () {
                var open = menu.classList.toggle('open');
                toggle.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            });

            menu.querySelectorAll('.dropdown-toggle').forEach(function (item) {
                item.addEventListener('click', function (event) {
                    if (window.innerWidth <= 992) {
                        event.preventDefault();
                        item.closest('.dropdown').classList.toggle('open');
                    }
                });
            });

            menu.querySelectorAll('a').forEach(function (link) {
                if (!link.classList.contains('dropdown-toggle')) {
                    link.addEventListener('click', function () {
                        menu.classList.remove('open');
                        toggle.classList.remove('open');
                        toggle.setAttribute('aria-expanded', 'false');
                    });
                }
            });
        }

        document.querySelectorAll('.dropdown').forEach(function (dropdown) {
            dropdown.addEventListener('mouseenter', function () {
                if (window.innerWidth > 992) {
                    dropdown.classList.add('open');
                }
            });
            dropdown.addEventListener('mouseleave', function () {
                dropdown.classList.remove('open');
            });
        });
    }

    function initModals() {
        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-modal-open]');
            if (opener) {
                event.preventDefault();
                openModal(opener.getAttribute('data-modal-open'));
            }

            var closer = event.target.closest('[data-modal-close]');
            if (closer) {
                event.preventDefault();
                closeModal(closer.closest('.modal-overlay'));
            }

            if (event.target.classList.contains('modal-overlay')) {
                closeModal(event.target);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                var open = document.querySelector('.modal-overlay.open');
                if (open) {
                    closeModal(open);
                }
            }
        });
    }

    window.Bikinsurat = {
        HISTORY_KEY: HISTORY_KEY,
        toast: toast,
        readHistory: readHistory,
        writeHistory: writeHistory,
        addHistory: addHistory,
        updateHistory: updateHistory,
        removeHistory: removeHistory,
        formatDate: formatDate,
        openModal: openModal,
        closeModal: closeModal
    };

    document.addEventListener('DOMContentLoaded', function () {
        initNavigation();
        initModals();
    });
})();
