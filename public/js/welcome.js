/* ============================================================
   bikinsurat — homepage template search
   ============================================================ */
(function () {
    'use strict';

    var config = window.BIKINSURAT_HOME || {};
    var searchInput = document.getElementById('templateSearch');
    var grid = document.getElementById('templateGrid');
    var empty = document.getElementById('templateEmpty');
    var filterButtons = Array.prototype.slice.call(document.querySelectorAll('[data-category-filter]'));
    var cards = grid ? Array.prototype.slice.call(grid.querySelectorAll('[data-template-card]')) : [];
    var activeCategory = '';
    var fuse = null;

    if (window.Fuse && Array.isArray(config.templates)) {
        fuse = new window.Fuse(config.templates, {
            keys: ['title', 'category', 'description'],
            threshold: 0.35,
            ignoreLocation: true
        });
    }

    function setVisible(card, visible) {
        card.style.display = visible ? '' : 'none';
    }

    function render() {
        if (!grid) return;

        var query = (searchInput ? searchInput.value : '').trim();
        var matches = null;

        if (fuse && query !== '') {
            matches = fuse.search(query).map(function (result) {
                return result.item;
            });
        }

        var visible = 0;
        cards.forEach(function (card) {
            var title = card.getAttribute('data-title') || '';
            var category = card.getAttribute('data-category') || '';
            var description = card.getAttribute('data-description') || '';

            var categoryMatch = !activeCategory || category === activeCategory;
            var queryMatch = true;

            if (query !== '') {
                if (matches) {
                    queryMatch = matches.some(function (item) {
                        return item.title === title && item.category === category;
                    });
                } else {
                    var haystack = (title + ' ' + category + ' ' + description).toLowerCase();
                    queryMatch = haystack.indexOf(query.toLowerCase()) !== -1;
                }
            }

            var show = categoryMatch && queryMatch;
            setVisible(card, show);
            if (show) visible++;
        });

        if (empty) {
            empty.style.display = visible === 0 ? '' : 'none';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', render);
    }

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activeCategory = button.getAttribute('data-category-filter') || '';
            filterButtons.forEach(function (item) {
                item.classList.toggle('active', item === button);
            });
            render();
        });
    });

    var contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var name = document.getElementById('contactName').value.trim();
            var email = document.getElementById('contactEmail').value.trim();
            var message = document.getElementById('contactMessage').value.trim();

            if (!name || !email || !message) {
                window.Bikinsurat.toast('Lengkapi nama, email, dan pesanmu.', 'error');
                return;
            }

            window.Bikinsurat.toast('Terima kasih, ' + name + '! Pesanmu sudah kami terima.', 'success');
            contactForm.reset();
        });
    }

    render();
})();
