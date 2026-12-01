/* ============================================================
   bikinsurat — Admin dashboard interactions
   ============================================================ */
(function () {
    'use strict';

    function toast(message, type) {
        if (window.Bikinsurat && window.Bikinsurat.toast) {
            window.Bikinsurat.toast(message, type);
        }
    }

    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('adminOverlay');
    var menuToggle = document.getElementById('adminMenuToggle');

    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('open');
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'false');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (overlay) overlay.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', sidebar.classList.contains('open') ? 'true' : 'false');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-panel]'));
    var pageTitle = document.getElementById('adminPageTitle');
    var pageSubtitle = document.getElementById('adminPageSubtitle');

    function activateTab(name, updateHash) {
        var selected = null;

        tabButtons.forEach(function (button) {
            var isActive = button.getAttribute('data-tab') === name;
            button.classList.toggle('active', isActive);
            if (isActive) selected = button;
        });

        panels.forEach(function (panel) {
            panel.classList.toggle('active', panel.getAttribute('data-panel') === name);
        });

        if (selected) {
            if (pageTitle) pageTitle.textContent = selected.getAttribute('data-title') || 'Dashboard';
            if (pageSubtitle) pageSubtitle.textContent = selected.getAttribute('data-subtitle') || '';
        }

        if (updateHash) {
            window.history.replaceState(null, '', '#' + name);
        }

        closeSidebar();
    }

    tabButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activateTab(button.getAttribute('data-tab'), true);
        });
    });

    var initialTab = window.location.hash.replace('#', '');
    if (initialTab && document.querySelector('[data-panel="' + initialTab + '"]')) {
        activateTab(initialTab, false);
    }

    /* ------------------------------ Template table ------------------------------ */

    var templateBody = document.getElementById('templateTableBody');
    var templateSearch = document.getElementById('templateSearch');
    var templateCount = document.getElementById('templateCount');
    var addTemplateButton = document.getElementById('addTemplateBtn');
    var templateForm = document.getElementById('templateForm');
    var templateMethod = document.getElementById('templateMethod');
    var templateModalTitle = document.getElementById('templateModalTitle');
    var templateName = document.getElementById('templateName');
    var templateCategory = document.getElementById('templateCategory');
    var templateDescription = document.getElementById('templateDescription');
    var templateIcon = document.getElementById('templateIcon');
    var templatePrompt = document.getElementById('templatePrompt');
    var templateSort = document.getElementById('templateSort');
    var templatePopular = document.getElementById('templatePopular');
    var templatePinned = document.getElementById('templatePinned');
    var storeUrl = templateForm ? templateForm.getAttribute('action') : '';

    function templateRows() {
        if (!templateBody) return [];
        return Array.prototype.slice.call(templateBody.querySelectorAll('tr[data-id]'));
    }

    function updateTemplateCount() {
        var rows = templateRows();
        if (templateCount) {
            templateCount.textContent = rows.length + ' template';
        }
    }

    function filterTemplates() {
        if (!templateBody || !templateSearch) return;
        var query = templateSearch.value.toLowerCase().trim();
        var visible = 0;

        templateRows().forEach(function (row) {
            var haystack = (row.getAttribute('data-title') + ' ' + row.getAttribute('data-category') + ' ' + (row.getAttribute('data-description') || '')).toLowerCase();
            var match = !query || haystack.indexOf(query) !== -1;
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (templateCount) {
            templateCount.textContent = visible + ' template';
        }
    }

    if (templateSearch) {
        templateSearch.addEventListener('input', filterTemplates);
    }

    function openTemplateModal(row) {
        if (!templateForm) return;

        if (row) {
            templateModalTitle.textContent = 'Edit Template';
            templateForm.setAttribute('action', row.getAttribute('data-update-url'));
            templateMethod.value = 'PUT';
            templateName.value = row.getAttribute('data-title') || '';
            templateCategory.value = row.getAttribute('data-category') || '';
            templateDescription.value = row.getAttribute('data-description') || '';
            templateIcon.value = row.getAttribute('data-icon') || 'file';
            templatePrompt.value = row.getAttribute('data-prompt') || '';
            templateSort.value = row.getAttribute('data-sort') || '0';
            templatePopular.checked = row.getAttribute('data-popular') === '1';
            templatePinned.checked = row.getAttribute('data-pinned') === '1';
        } else {
            templateModalTitle.textContent = 'Tambah Template';
            templateForm.setAttribute('action', storeUrl);
            templateMethod.value = '';
            templateForm.reset();
            templateSort.value = '0';
            templatePopular.checked = false;
            templatePinned.checked = false;
        }

        window.Bikinsurat.openModal('templateModal');
    }

    if (addTemplateButton) {
        addTemplateButton.addEventListener('click', function () {
            openTemplateModal(null);
        });
    }

    if (templateBody) {
        templateBody.addEventListener('click', function (event) {
            var row = event.target.closest('tr[data-id]');
            if (!row) return;

            if (event.target.closest('[data-edit]')) {
                openTemplateModal(row);
            }
        });
    }

    updateTemplateCount();

    /* ------------------------------ Health check ------------------------------ */

    var healthCheckButton = document.getElementById('runHealthCheck');
    var lastHealthCheck = document.getElementById('lastHealthCheck');
    var healthGrid = document.getElementById('healthGrid');

    function statusLabel(status) {
        if (status === 'operational') return 'Operational';
        if (status === 'down') return 'Down';
        return 'Degraded';
    }

    function statusClass(status) {
        if (status === 'down') return 'down';
        if (status === 'degraded') return 'warn';
        return '';
    }

    if (healthCheckButton && healthGrid) {
        healthCheckButton.addEventListener('click', function () {
            if (healthCheckButton.disabled) return;

            healthCheckButton.disabled = true;
            var original = healthCheckButton.innerHTML;
            healthCheckButton.textContent = 'Memeriksa sistem...';

            fetch(healthCheckButton.getAttribute('data-health-url'), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('Health check gagal.');
                    return response.json();
                })
                .then(function (payload) {
                    (payload.checks || []).forEach(function (check) {
                        var card = healthGrid.querySelector('[data-health-key="' + check.key + '"]');
                        if (!card) return;

                        var dot = card.querySelector('.status-dot');
                        var status = card.querySelector('[data-health-status]');
                        var meta = card.querySelector('.health-meta');

                        if (dot) {
                            dot.classList.remove('warn', 'down');
                            var cls = statusClass(check.status);
                            if (cls) dot.classList.add(cls);
                        }
                        if (status) status.textContent = statusLabel(check.status);
                        if (meta) meta.textContent = check.detail || '';
                    });

                    if (lastHealthCheck) {
                        lastHealthCheck.textContent = new Date(payload.checked_at).toLocaleTimeString('id-ID') + ' WIB';
                    }

                    toast('Health check selesai.', 'success');
                })
                .catch(function (error) {
                    toast(error.message || 'Health check gagal.', 'error');
                })
                .finally(function () {
                    healthCheckButton.disabled = false;
                    healthCheckButton.innerHTML = original;
                });
        });
    }

    /* ------------------------------ Error log ------------------------------ */

    var logFilter = document.getElementById('logFilter');
    var logTableBody = document.getElementById('logTableBody');

    function filterLogs() {
        if (!logTableBody || !logFilter) return;
        var value = logFilter.value;
        var visible = 0;

        Array.prototype.forEach.call(logTableBody.querySelectorAll('tr[data-severity]'), function (row) {
            var match = value === 'all' || row.getAttribute('data-severity') === value;
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        var emptyRow = logTableBody.querySelector('[data-log-filter-empty]');
        if (emptyRow) {
            emptyRow.style.display = visible === 0 ? '' : 'none';
        }
    }

    if (logFilter) {
        logFilter.addEventListener('change', filterLogs);
    }

    filterLogs();
})();
