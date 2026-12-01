(function () {
  'use strict';
  var config = window.BIKINSURAT_TESTIMONIAL || {};
  var form = document.getElementById('testimonialForm');
  if (!form) return;

  var radios = [].slice.call(form.querySelectorAll('input[name="rating"]'));
  var status = document.getElementById('testimonialFormStatus');
  var grid = document.getElementById('testimonialGrid');
  var empty = document.getElementById('testimonialEmpty');
  var summary = document.getElementById('testimonialSummary');
  var averageText = document.getElementById('testimonialAverageText');
  var countText = document.getElementById('testimonialCountText');
  var summaryStars = document.getElementById('testimonialSummaryStars');

  var STAR_PATH = 'm12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1L12 2z';

  function toast(message, type) {
    if (window.Bikinsurat && window.Bikinsurat.toast) {
      window.Bikinsurat.toast(message, type);
    }
  }

  function renderStars() {
    var checked = form.querySelector('input[name="rating"]:checked');
    var value = checked ? Number(checked.value) : 5;
    radios.forEach(function (radio) {
      var label = form.querySelector('label[for="' + radio.id + '"]');
      if (label) label.classList.toggle('is-active', Number(radio.value) <= value);
    });
  }

  function renderSummaryStars(average) {
    if (!summaryStars) return;
    [].slice.call(summaryStars.querySelectorAll('svg')).forEach(function (svg, index) {
      svg.classList.toggle('star-off', (index + 1) > Math.round(average));
    });
  }

  function updateSummary(rating) {
    if (!summary) return;
    var count = Number(summary.getAttribute('data-count') || 0);
    var average = Number(summary.getAttribute('data-average') || 0);
    var newCount = count + 1;
    var newAverage = ((average * count) + rating) / newCount;

    summary.setAttribute('data-count', String(newCount));
    summary.setAttribute('data-average', String(newAverage));
    if (countText) countText.textContent = String(newCount);
    if (averageText) {
      averageText.textContent = newAverage.toFixed(1).replace('.', ',') + ' / 5';
    }
    renderSummaryStars(newAverage);
  }

  function buildCard(data) {
    var article = document.createElement('article');
    article.className = 'testimonial-card';

    var stars = document.createElement('div');
    stars.className = 'stars';
    stars.setAttribute('aria-label', 'Rating ' + data.rating + ' dari 5 bintang');
    for (var i = 1; i <= 5; i++) {
      var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      svg.setAttribute('width', '17');
      svg.setAttribute('height', '17');
      svg.setAttribute('viewBox', '0 0 24 24');
      svg.setAttribute('fill', 'currentColor');
      svg.setAttribute('aria-hidden', 'true');
      if (i > data.rating) svg.setAttribute('class', 'star-off');
      var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
      path.setAttribute('d', STAR_PATH);
      svg.appendChild(path);
      stars.appendChild(svg);
    }
    article.appendChild(stars);

    var quote = document.createElement('p');
    quote.className = 'testimonial-quote';
    quote.textContent = '\u201C' + data.ulasan + '\u201D';
    article.appendChild(quote);

    var author = document.createElement('div');
    author.className = 'testimonial-author';

    var avatar = document.createElement('span');
    avatar.className = 'avatar';
    avatar.textContent = data.avatar || '';
    author.appendChild(avatar);

    var meta = document.createElement('span');
    var name = document.createElement('span');
    name.className = 'author-name';
    name.textContent = data.nama || 'Pengguna BikinSurat';
    var role = document.createElement('span');
    role.className = 'author-role';
    role.textContent = data.letter_title || 'Pengguna BikinSurat';
    meta.appendChild(name);
    meta.appendChild(role);
    author.appendChild(meta);

    article.appendChild(author);
    return article;
  }

  function addTestimonial(data) {
    if (!data || !grid) return;
    var card = buildCard(data);
    grid.insertBefore(card, grid.firstChild);
    grid.style.display = '';
    if (empty) empty.style.display = 'none';
    updateSummary(Number(data.rating) || 5);
    if (typeof grid.scrollIntoView === 'function') {
      grid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  radios.forEach(function (radio) {
    radio.addEventListener('change', renderStars);
  });
  renderStars();

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    var checked = form.querySelector('input[name="rating"]:checked');
    var name = document.getElementById('testimonialName');
    var comment = document.getElementById('testimonialComment');
    var payload = {
      nama: name ? name.value.trim() : '',
      rating: checked ? Number(checked.value) : 5,
      ulasan: comment ? comment.value.trim() : ''
    };

    if (!payload.ulasan) {
      if (status) status.textContent = 'Isi ulasan singkat terlebih dahulu.';
      toast('Isi ulasan singkat terlebih dahulu.', 'error');
      return;
    }

    var button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    if (status) status.textContent = 'Mengirim...';

    try {
      var response = await fetch(config.storeUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': config.csrfToken || document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
      });
      var data = await response.json().catch(function () { return {}; });
      if (!response.ok) {
        var errMsg = data.message || 'Gagal menyimpan testimoni.';
        if (data.errors) {
          var firstKey = Object.keys(data.errors)[0];
          if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) errMsg = data.errors[firstKey][0];
        }
        throw new Error(errMsg);
      }
      if (status) status.textContent = data.message || 'Terima kasih! Testimoni Anda berhasil disimpan.';
      comment.value = '';
      if (data.testimonial && data.testimonial.status === 'approved') {
        addTestimonial(data.testimonial);
      }
      toast(data.message || 'Testimoni berhasil disimpan.', 'success');
    } catch (error) {
      if (status) status.textContent = error.message || 'Gagal menyimpan testimoni.';
      toast(error.message || 'Gagal menyimpan testimoni.', 'error');
    } finally {
      if (button) button.disabled = false;
    }
  });
})();
