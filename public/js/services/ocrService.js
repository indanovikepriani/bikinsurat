window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.ocrService = {
  async scan(file, onProgress) {
    const isImage = file && (file.type ? file.type.startsWith('image/') : /\.(png|jpe?g|webp|bmp|gif|tiff?)$/i.test(file.name || ''));
    if (!isImage) {
      throw new Error('File yang dipilih bukan gambar. Unggah foto JPG, PNG, atau format gambar lain.');
    }
    const Tesseract = window.Tesseract;
    if (!Tesseract || typeof Tesseract.recognize !== 'function') {
      throw new Error('Mesin OCR belum siap. Muat ulang halaman lalu coba pindai kembali.');
    }

    let currentProgress = 0;
    const logger = message => {
      if (!message || typeof message.progress !== 'number') return;
      let percent;
      if (message.status === 'recognizing text') {
        percent = 45 + Math.round(Math.max(0, Math.min(1, message.progress)) * 55);
      } else {
        percent = Math.round(Math.max(0, Math.min(1, message.progress)) * 40);
      }
      currentProgress = Math.max(currentProgress, Math.min(99, percent));
      if (onProgress) onProgress(currentProgress, message.status || 'Memproses gambar');
    };

    if (onProgress) onProgress(0, 'Menyiapkan mesin OCR');
    try {
      const result = await Tesseract.recognize(file, 'ind', { logger });
      if (onProgress) onProgress(100, 'Pemindaian selesai');
      return {
        raw: (result.data && result.data.text || '').trim(),
        confidence: result.data && Number(result.data.confidence) || 0
      };
    } catch (error) {
      throw new Error('Gambar gagal dipindai. Pastikan foto jelas, koneksi internet tersedia, lalu coba lagi.');
    }
  },

  async extract(rawText, fields) {
    try {
      const response = await fetch('/layanan/extract-document-fields', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ raw_text: rawText, fields })
      });
      if (!response.ok) throw new Error('Ekstraksi server tidak tersedia.');
      const data = await response.json();
      if (!data || !data.fields) throw new Error('Hasil ekstraksi server tidak valid.');
      return data;
    } catch (error) {
      return { fields: this.extractWithRegex(rawText, fields), engine: 'regex-fallback' };
    }
  },

  extractWithRegex(rawText, fields) {
    const text = String(rawText || '').replace(/\r/g, '');
    const lineValue = pattern => {
      const match = text.match(pattern);
      return match ? String(match[1] || '').trim().replace(/\s{2,}/g, ' ') : '';
    };
    const nik = lineValue(/\b(?:NIK|Nomor\s+Induk\s+Kependudukan)\s*[:\-]?\s*(\d{16})\b/i) || ((text.match(/\b\d{16}\b/) || [])[0] || '');
    const name = lineValue(/\bNama(?:\s+Lengkap)?\s*[:\-]\s*([^\n]+)/i);
    const address = lineValue(/\bAlamat\s*[:\-]\s*([^\n]+)/i);
    const job = lineValue(/\bPekerjaan\s*[:\-]\s*([^\n]+)/i);
    const gender = lineValue(/\bJenis\s+Kelamin\s*[:\-]\s*(Laki[\s-]*laki|Perempuan|L|P)\b/i);
    const birth = lineValue(/\b(?:Tempat\s*\/\s*Tgl?\.?\s*Lahir|Tempat,?\s*Tanggal\s*Lahir|TTL)\s*[:\-]?\s*([^\n]+)/i);
    const birthParts = birth.split(/[,;]+/).map(value => value.trim()).filter(Boolean);
    const bornPlace = lineValue(/\bTempat\s+Lahir\s*[:\-]\s*([^\n]+)/i) || birthParts[0] || '';
    const bornDateRaw = lineValue(/\bTanggal\s+Lahir\s*[:\-]\s*([^\n]+)/i) || birthParts[1] || '';
    const parsedDate = bornDateRaw.match(/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\b/);
    const bornDate = parsedDate ? parsedDate[3]+'-'+String(parsedDate[2]).padStart(2,'0')+'-'+String(parsedDate[1]).padStart(2,'0') : bornDateRaw;
    const sampleLetter = /(?:perihal\s*:|kepada\s+yth|dengan\s+ini|mengajukan|surat\s+keterangan)/i.test(text);
    const result = {};

    (fields || []).forEach(field => {
      const nameKey = String(field.name || '').toLowerCase();
      const labelKey = String(field.label || '').toLowerCase();
      const key = nameKey+' '+labelKey;
      let value = '';
      if (/\bnik\b|nomor induk kependudukan/.test(key)) value = nik;
      else if (/jenis.?kelamin|gender/.test(key)) value = gender;
      else if (/tempat.*(?:tanggal|tgl).*lahir|(^|\s)ttl($|\s)/.test(key)) value = [bornPlace, bornDate].filter(Boolean).join(', ');
      else if (/tempat.?lahir/.test(key)) value = bornPlace;
      else if (/tanggal.?lahir|tgl.?lahir/.test(key)) value = bornDate;
      else if (/alamat|address/.test(key) && !/usaha|instansi|perusahaan|kantor/.test(key)) value = address;
      else if (/pekerjaan|profesi|occupation/.test(key)) value = job;
      else if (/nama|name/.test(key) && !/instansi|perusahaan|usaha|organisasi|surat|jabatan/.test(key)) value = name;
      else if (sampleLetter && /keperluan|isi(?:_surat)?|catatan|deskripsi|maksud/.test(key)) value = text.trim();

      if (value && field.type === 'select' && Array.isArray(field.options)) {
        const normalized = value.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
        const option = field.options.find(item => {
          const optionValue = String(item.value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
          const optionLabel = String(item.label || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
          return normalized === optionValue || normalized === optionLabel;
        });
        value = option ? String(option.value) : '';
      }
      if (value) result[field.name] = value;
    });
    return result;
  }
};
