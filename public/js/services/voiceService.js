window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.voiceService = {
  rec: null, active:false,
  isSupported() { return !!(window.SpeechRecognition || window.webkitSpeechRecognition); },
  start(onResult, onEnd, onError) {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) { onError && onError('Browser tidak mendukung perekaman suara. Gunakan input manual.'); return; }
    this.rec = new SR(); this.rec.lang='id-ID'; this.rec.interimResults=true; this.rec.continuous=true; this.active=true;
    let final=''; this.rec.onresult=(e)=>{ let interim=''; for(let i=e.resultIndex;i<e.results.length;i++){ const t=e.results[i][0].transcript; if(e.results[i].isFinal) final+=t+' '; else interim+=t; } onResult && onResult((final+interim).trim(), !!interim); };
    this.rec.onerror=(e)=>{ this.active=false; onError && onError('Perekaman suara gagal: '+(e.error||'unknown')); };
    this.rec.onend=()=>{ this.active=false; onEnd && onEnd(final.trim()); };
    this.rec.start();
  },
  stop(){ try{ this.rec && this.rec.stop(); }catch(e){} this.active=false; }
};
