(function () {
    'use strict';

    var config = window.BIKINSURAT_HISTORY || {};
    var letters = Array.isArray(config.letters) ? config.letters : [];
    var rows = [].slice.call(document.querySelectorAll('[data-history-row]'));
    var searchInput = document.getElementById('historySearch');
    var statusFilter = document.getElementById('historyStatusFilter');
    var countLabel = document.getElementById('historyCount');
    var draftModal = document.getElementById('draftModal');
    var draftPreview = document.getElementById('draftPreview');
    var draftTitle = document.getElementById('draftModalTitle');
    var draftMeta = document.getElementById('draftModalMeta');
    var draftDownload = document.getElementById('draftDownload');
    var currentDraft = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function findLetter(id) {
        return letters.filter(function (item) { return String(item.id) === String(id); })[0] || null;
    }

    function render() {
        var query = (searchInput ? searchInput.value : '').toLowerCase().trim();
        var status = statusFilter ? statusFilter.value : 'all';
        var visible = 0;

        rows.forEach(function (row) {
            var title = (row.getAttribute('data-title') || '').toLowerCase();
            var category = (row.getAttribute('data-category') || '').toLowerCase();
            var itemStatus = row.getAttribute('data-status') || 'draft';
            var match = (!query || title.indexOf(query) !== -1 || category.indexOf(query) !== -1) &&
                (status === 'all' || itemStatus === status);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });

        if (countLabel) countLabel.textContent = visible + ' surat';
    }

    function openDraft(item) {
        if (!item || !draftModal) return;
        currentDraft = item;
        draftTitle.textContent = item.title;
        draftMeta.textContent = (item.category || 'Umum') + ' · ' + window.Bikinsurat.formatDate(item.createdAt) + ' · ' + (item.status === 'paid' ? 'Lunas' : 'Menunggu Pembayaran');
        draftPreview.textContent = item.content || 'Draf tidak tersedia.';
        window.Bikinsurat.openModal(draftModal);
    }

    function downloadPdf(item) {
        if (!item) return;
        if (item.status !== 'paid') {
            window.Bikinsurat.toast('Selesaikan pembayaran QRIS terlebih dahulu.', 'error');
            return;
        }
        if (window.BikinsuratPDF && window.BikinsuratPDF.download(item.title, item.content)) {
            window.Bikinsurat.toast('PDF berhasil diunduh.', 'success');
        } else {
            window.Bikinsurat.toast('Gagal membuat PDF.', 'error');
        }
    }

    document.addEventListener('click', async function (event) {
        var viewButton = event.target.closest('[data-view]');
        var downloadButton = event.target.closest('[data-download]');
        var deleteButton = event.target.closest('[data-delete]');

        if (viewButton) {
            openDraft(findLetter(viewButton.getAttribute('data-view')));
            return;
        }
        if (downloadButton) {
            downloadPdf(findLetter(downloadButton.getAttribute('data-download')));
            return;
        }
        if (!deleteButton) return;
        if (!window.confirm('Hapus surat ini dari riwayat?')) return;

        deleteButton.disabled = true;
        try {
            var response = await fetch(deleteButton.getAttribute('data-url'), {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken || document.querySelector('meta[name="csrf-token"]').content
                }
            });
            var data = await response.json().catch(function () { return {}; });
            if (!response.ok) throw new Error(data.message || 'Gagal menghapus surat.');
            window.location.reload();
        } catch (error) {
            deleteButton.disabled = false;
            window.Bikinsurat.toast(error.message || 'Gagal menghapus surat.', 'error');
        }
    });

    if (draftDownload) {
        draftDownload.addEventListener('click', function () { downloadPdf(currentDraft); });
    }
    if (searchInput) searchInput.addEventListener('input', render);
    if (statusFilter) statusFilter.addEventListener('change', render);

    render();
})();
