/* ============================================================
   bikinsurat — PDF helper
   ============================================================ */
(function () {
    'use strict';

    function safeFilename(value) {
        return String(value || 'surat')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'surat';
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function download(title, content) {
        var filename = safeFilename(title) + '-' + new Date().toISOString().slice(0, 10) + '.pdf';

        if (window.jspdf && window.jspdf.jsPDF) {
            var doc = new window.jspdf.jsPDF({ unit: 'pt', format: 'a4' });
            var margin = 58;
            var pageWidth = doc.internal.pageSize.getWidth();
            var pageHeight = doc.internal.pageSize.getHeight();
            var maxWidth = pageWidth - margin * 2;
            var y = margin;

            doc.setFont('times', 'normal');
            doc.setFontSize(11.5);

            String(content || '').split('\n').forEach(function (line) {
                var wrapped = doc.splitTextToSize(line || ' ', maxWidth);
                wrapped.forEach(function (part) {
                    if (y > pageHeight - margin) {
                        doc.addPage();
                        y = margin;
                    }
                    doc.text(part, margin, y);
                    y += 16;
                });
            });

            doc.save(filename);
            return true;
        }

        var popup = window.open('', '_blank');
        if (!popup) {
            return false;
        }
        popup.document.write('<!doctype html><html><head><title>' + escapeHtml(title) + '</title></head><body style="font-family:Georgia,serif;white-space:pre-wrap;padding:48px;line-height:1.6;">' + escapeHtml(content) + '</body></html>');
        popup.document.close();
        popup.focus();
        popup.print();
        return true;
    }

    window.BikinsuratPDF = { download: download };
})();
