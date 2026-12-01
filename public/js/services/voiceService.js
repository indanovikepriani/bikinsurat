window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.voiceService = {
  rec: null, active:false,
  isSupported() { return !!(window.SpeechRecognition || window.webkitSpeechRecognition); },
  start(onResult, onEnd, onError) {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) { onError && onError('Browser ini tidak mendukung pengenalan suara. Silakan isi field secara manual atau gunakan browser yang mendukung.'); return; }
    let final='', hadError=false;
    try {
      this.rec = new SR();
      this.rec.lang='id-ID';
      this.rec.interimResults=true;
      this.rec.continuous=true;
      this.active=true;
      this.rec.onresult=(e)=>{
        let interim='';
        for(let i=e.resultIndex;i<e.results.length;i++){
          const t=e.results[i][0].transcript;
          if(e.results[i].isFinal) final += (final ? ' ' : '') + t.trim();
          else interim += t;
        }
        onResult && onResult((final + (interim ? (final ? ' ' : '') + interim : '')).trim(), !!interim);
      };
      this.rec.onerror=(e)=>{
        hadError=true;
        this.active=false;
        const messages={
          'not-allowed':'Izin mikrofon ditolak. Izinkan akses mikrofon untuk situs ini melalui pengaturan browser, lalu coba lagi.',
          'service-not-allowed':'Browser tidak mengizinkan layanan pengenalan suara. Periksa izin mikrofon atau gunakan browser lain.',
          'audio-capture':'Mikrofon tidak ditemukan. Sambungkan atau aktifkan mikrofon, lalu coba lagi.',
          'no-speech':'Suara belum terdeteksi. Periksa mikrofon dan coba berbicara lagi.',
          'network':'Koneksi ke layanan pengenalan suara bermasalah. Periksa internet lalu coba lagi.'
        };
        if (e.error !== 'aborted') onError && onError(messages[e.error] || 'Perekaman suara gagal. Periksa izin dan mikrofon, lalu coba lagi.');
      };
      this.rec.onend=()=>{ this.active=false; if(!hadError && onEnd) onEnd(final.trim()); };
      this.rec.start();
    } catch (e) {
      this.active=false;
      onError && onError('Perekaman tidak dapat dimulai. Pastikan izin mikrofon aktif dan halaman dibuka melalui koneksi aman (HTTPS).');
    }
  },
  stop(){ try{ if(this.rec && this.active) this.rec.stop(); }catch(e){} }
};
