window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.voiceService = {
  rec: null,
  active: false,
  resetBuffer: null,

  isSupported() {
    return !!(window.SpeechRecognition || window.webkitSpeechRecognition);
  },

  start(onResult, onEnd, onError) {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) {
      onError && onError('Browser ini tidak mendukung pengenalan suara. Silakan isi field secara manual atau gunakan browser yang mendukung.');
      return null;
    }

    let recognition;
    let finalTranscript = '';
    let segmentStartIndex = 0;
    let latestResultCount = 0;
    let hadError = false;

    try {
      recognition = new SR();
      recognition.lang = 'id-ID';
      recognition.interimResults = true;
      recognition.continuous = true;
      this.rec = recognition;
      this.active = true;
      this.resetBuffer = () => {
        finalTranscript = '';
        segmentStartIndex = latestResultCount;
      };

      recognition.onresult = event => {
        if (this.rec !== recognition || !this.active) return;
        latestResultCount = event.results.length;
        let interimTranscript = '';
        const startAt = Math.max(event.resultIndex, segmentStartIndex);
        for (let i = startAt; i < event.results.length; i++) {
          const result = event.results[i];
          const text = (result[0] && result[0].transcript || '').trim();
          if (!text) continue;
          if (result.isFinal) finalTranscript += (finalTranscript ? ' ' : '') + text;
          else interimTranscript += (interimTranscript ? ' ' : '') + text;
        }
        const currentText = (finalTranscript + (interimTranscript ? (finalTranscript ? ' ' : '') + interimTranscript : '')).trim();
        if (currentText) onResult && onResult(currentText);
      };

      recognition.onerror = event => {
        if (this.rec !== recognition) return;
        hadError = true;
        this.active = false;
        const messages = {
          'not-allowed': 'Izin mikrofon ditolak. Izinkan akses mikrofon untuk situs ini melalui pengaturan browser, lalu coba lagi.',
          'service-not-allowed': 'Browser tidak mengizinkan layanan pengenalan suara. Periksa izin mikrofon atau gunakan browser lain.',
          'audio-capture': 'Mikrofon tidak ditemukan. Sambungkan atau aktifkan mikrofon, lalu coba lagi.',
          'no-speech': 'Suara belum terdeteksi. Periksa mikrofon dan coba berbicara lagi.',
          'network': 'Koneksi ke layanan pengenalan suara bermasalah. Periksa internet lalu coba lagi.'
        };
        if (event.error !== 'aborted' && onError) {
          onError(messages[event.error] || 'Perekaman suara gagal. Periksa izin dan mikrofon, lalu coba lagi.');
        }
      };

      recognition.onend = () => {
        if (this.rec !== recognition) return;
        this.active = false;
        this.rec = null;
        this.resetBuffer = null;
        if (!hadError && onEnd) onEnd(finalTranscript.trim());
      };

      recognition.start();
      return recognition;
    } catch (error) {
      if (this.rec === recognition) this.rec = null;
      this.active = false;
      this.resetBuffer = null;
      onError && onError('Perekaman tidak dapat dimulai. Pastikan izin mikrofon aktif dan halaman dibuka melalui koneksi aman (HTTPS).');
      return null;
    }
  },

  stop() {
    const recognition = this.rec;
    if (!recognition) {
      this.active = false;
      this.resetBuffer = null;
      return;
    }

    // Lepaskan referensi dan callback lebih dulu agar event lama tidak menulis ulang field.
    this.active = false;
    this.rec = null;
    this.resetBuffer = null;
    recognition.onresult = null;
    recognition.onerror = null;
    recognition.onend = null;
    try {
      if (typeof recognition.abort === 'function') recognition.abort();
      else recognition.stop();
    } catch (error) {
      try { recognition.stop(); } catch (ignored) { /* sesi sudah berhenti */ }
    }
  }
};
