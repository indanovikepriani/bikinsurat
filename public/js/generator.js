(function () {
  'use strict';
  var cfg = window.BIKINSURAT_GENERATOR || {};
  var S = window.BikinSuratServices || {};
  var letterService = S.letterService, voiceService = S.voiceService, ocrService = S.ocrService, paymentService = S.paymentService, deliveryService = S.deliveryService;

  var form = document.getElementById('letterGeneratorForm');
  if (!form) return;

  var templates = Array.isArray(cfg.templates) ? cfg.templates : [];
  var templateGrid = document.getElementById('templateOptionGrid');
  var templateButtons = templateGrid ? [].slice.call(templateGrid.querySelectorAll('[data-template-id]')) : [];
  var templateSearch = document.getElementById('generatorTemplateSearch');
  var templateIdInput = document.getElementById('templateId');
  var dynamicFields = document.getElementById('dynamicFormFields');
  var generateBtn = document.getElementById('generateBtn');
  var paperPreview = document.getElementById('paperPreview');
  var previewActions = document.getElementById('previewActions');
  var previewStatus = document.getElementById('previewStatus');
  var engineBadge = document.getElementById('engineBadge');
  var toneStyle = document.getElementById('toneStyle');
  var lastFocusedFormField = null;

  var state = {
    templateId: templateIdInput.value || (templates[0] && templates[0].id),
    formData: {},
    kopData: {},
    tone: 'formal',
    letter: null,
    isPaid: false,
    payment: null,
    pollTimer: null,
    activeInputTab: 'manual',
    isAuthenticated: !!cfg.isAuthenticated
  };

  function esc(v){ return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
  function toast(m,t){ window.Bikinsurat && window.Bikinsurat.toast(m,t||'info'); }
  function getTpl(id){ return templates.find(function(t){ return String(t.id)===String(id); }) || null; }
  function currentTpl(){ return getTpl(state.templateId); }

  function persistState(){
    return;
  }
  function restoreState(){
    var draft = cfg.draftLetter;
    if(!draft) return;
    state.templateId = draft.templateId || state.templateId;
    state.formData = draft.formData || {};
    state.kopData = draft.kopData || {};
    state.tone = draft.tone || 'formal';
    state.letter = {
      id: draft.id,
      title: draft.title,
      category: draft.category,
      content: draft.content,
      structured: draft.structured,
      engine: draft.engine || 'database',
      createdAt: new Date().toISOString()
    };
    state.isPaid = !!draft.isPaid;
    state.payment = draft.paymentOrderId ? { order_id: draft.paymentOrderId } : null;
  }

  function collectFormData(){ var d=Object.assign({}, state.formData); [].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).forEach(function(el){ d[el.name]=el.value; }); state.formData=d; return d; }
  function collectKopData(){ var d={}; [].slice.call(document.querySelectorAll('[data-kop]')).forEach(function(el){ var v=el.value.trim(); if(v) d[el.getAttribute('data-kop')]=v; }); state.kopData=d; return d; }
  function applyFormData(){ [].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).forEach(function(el){ if(state.formData[el.name]!=null) el.value=state.formData[el.name]; }); [].slice.call(document.querySelectorAll('[data-kop]')).forEach(function(el){ var k=el.getAttribute('data-kop'); el.value=state.kopData[k]||''; }); if(toneStyle) toneStyle.value=state.tone||'formal'; }

  function fieldHtml(field){
    var name=esc(field.name||''); var label=esc(field.label||name); var type=field.type||'text'; var req=field.required?'required':''; var reqMark=field.required?' <span class="muted">*</span>':' <span class="muted">(opsional)</span>';
    var ph=esc(field.placeholder||''); var val=esc(state.formData[field.name]!=null?state.formData[field.name]:(field.default||''));
    var voiceButton='<button type="button" class="field-voice-button" data-voice-field="'+name+'" aria-label="Rekam untuk kolom '+label+'" title="Rekam untuk '+label+'"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-4 0h8"></path></svg></button>';
    var hasVoiceButton=type==='textarea'||type==='select'||type==='text'||type==='email';
    var header='<div class="field-label-row"><label for="f_'+name+'">'+label+reqMark+'</label>'+(hasVoiceButton?voiceButton:'')+'</div>';
    if(type==='textarea') return '<div class="form-field">'+header+'<textarea id="f_'+name+'" name="'+name+'" data-dynamic="1" placeholder="'+ph+'" '+req+'>'+val+'</textarea></div>';
    if(type==='select'){ var opts=(field.options||[]).map(function(o){ var opt=typeof o==='string'?{value:o,label:o}:o; var sel=String(opt.value)===String(state.formData[field.name]||'')?' selected':''; return '<option value="'+esc(opt.value)+'"'+sel+'>'+esc(opt.label||opt.value)+'</option>'; }).join(''); return '<div class="form-field">'+header+'<select id="f_'+name+'" name="'+name+'" data-dynamic="1" '+req+'><option value="">Pilih...</option>'+opts+'</select></div>'; }
    var it=['text','date','email','number'].indexOf(type)!==-1?type:'text';
    if(!hasVoiceButton) header='<div class="field-label-row"><label for="f_'+name+'">'+label+reqMark+'</label></div>';
    return '<div class="form-field">'+header+'<input id="f_'+name+'" type="'+it+'" name="'+name+'" data-dynamic="1" placeholder="'+ph+'" value="'+val+'" '+req+'></div>';
  }

  function renderDynamicFields(){
    var tpl=currentTpl(); var fields=(tpl&&tpl.form_schema&&tpl.form_schema.fields)||[];
    if(!fields.length){ dynamicFields.innerHTML='<p class="muted">Skema form belum tersedia.</p>'; return; }
    dynamicFields.innerHTML=fields.map(fieldHtml).join('');
    var dateInput=dynamicFields.querySelector('input[type="date"]'); if(dateInput && !dateInput.value) dateInput.value=new Date().toISOString().slice(0,10);
    // track active field
    [].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).forEach(function(el){
      var rememberVoiceTarget=function(){ if(el.matches('textarea, input[type="text"], input[type="email"], select')) handleVoiceTargetInteraction(el); };
      el.addEventListener('focus', rememberVoiceTarget);
      el.addEventListener('click', rememberVoiceTarget);
      el.addEventListener('input', function(){ state.formData[el.name]=el.value; persistState(); });
      el.addEventListener('change', function(){ state.formData[el.name]=el.value; persistState(); });
    });
    [].slice.call(dynamicFields.querySelectorAll('[data-voice-field]')).forEach(function(button){
      button.addEventListener('click', function(){ startVoiceForField(dynamicFields.querySelector('[data-dynamic][name="'+CSS.escape(button.getAttribute('data-voice-field'))+'"]'), button); });
    });
    applyFormData();
    var lastStillPresent=lastFocusedFormField && dynamicFields.contains(lastFocusedFormField);
    if(!lastStillPresent) {
      var textFields=[].slice.call(dynamicFields.querySelectorAll('textarea[data-dynamic], input[data-dynamic][type="text"], input[data-dynamic][type="email"], select[data-dynamic]'));
      var relevantNames=/keperluan|isi|catatan|deskripsi|alasan|tujuan|keterangan|maksud/i;
      lastFocusedFormField=textFields.find(function(el){
        var label=form.querySelector('label[for="'+CSS.escape(el.id)+'"]');
        return relevantNames.test([el.name, el.placeholder, label?label.textContent:''].join(' '));
      }) || textFields[0] || null;
    }
  }

  function selectTemplate(id, opts){
    opts=opts||{}; state.templateId=String(id); templateIdInput.value=state.templateId;
    if(voiceRecording) stopVoiceRecording('Rekaman dihentikan karena template surat berubah.');
    templateButtons.forEach(function(b){ b.classList.toggle('selected', String(b.getAttribute('data-template-id'))===String(id)); });
    if(!opts.keepData) { /* keep formData by default as requested */ }
    renderDynamicFields(); persistState();
  }

  function filterTemplates(){
    var q=(templateSearch.value||'').toLowerCase().trim();
    var fuseOk = window.Fuse && templates.length;
    var matchIds=null;
    if(q && fuseOk){ try{ var fuse=new window.Fuse(templates,{keys:['name','nama_surat','category','kategori','description','deskripsi'],threshold:0.38}); matchIds=fuse.search(q).map(function(r){ return String((r.item||r).id); }); }catch(e){ matchIds=null; } }
    var visible=0;
    templateButtons.forEach(function(b){
      var id=String(b.getAttribute('data-template-id')); var hay=((b.getAttribute('data-template-name')||'')+' '+(b.getAttribute('data-template-category')||'')+' '+(b.getAttribute('data-template-description')||'')).toLowerCase();
      var show=!q || (matchIds? matchIds.indexOf(id)!==-1 : hay.indexOf(q)!==-1);
      b.style.display=show?'':'none'; if(show) visible++;
    });
    var empty=document.getElementById('templatePickerEmpty');
    if(visible===0 && !empty) templateGrid.insertAdjacentHTML('beforeend','<p class="muted" id="templatePickerEmpty" style="padding:12px;grid-column:1/-1;">Template tidak ditemukan. Coba kata kunci lain.</p>');
    if(visible>0 && empty) empty.remove();
  }

  // Template events
  templateGrid.addEventListener('click', function(e){ var b=e.target.closest('[data-template-id]'); if(b) selectTemplate(b.getAttribute('data-template-id')); });
  [].slice.call(document.querySelectorAll('.popular-template-btn')).forEach(function(b){ b.addEventListener('click', function(){ selectTemplate(b.getAttribute('data-template-id')); document.getElementById('letterGeneratorForm').scrollIntoView({behavior:'smooth',block:'start'}); }); });
  if(templateSearch) templateSearch.addEventListener('input', filterTemplates);

  // Input tabs
  [].slice.call(document.querySelectorAll('[data-input-tab]')).forEach(function(btn){
    btn.addEventListener('click', function(){
      state.activeInputTab=btn.getAttribute('data-input-tab');
      [].slice.call(document.querySelectorAll('[data-input-tab]')).forEach(function(b){ b.classList.toggle('active', b===btn); });
      [].slice.call(document.querySelectorAll('.input-tab-panel')).forEach(function(p){ p.hidden=p.getAttribute('data-panel')!==state.activeInputTab; });
    });
  });

  // Voice: target dan buffer sesi hanya dibaca dari ref, tidak pernah digunakan oleh onFocus untuk mengisi teks.
  var voiceStatus=document.getElementById('voiceStatus');
  var voiceTargetFieldRef={current:null}, voiceWriterRef={current:writeVoiceText}, voiceBufferRef={current:''}, voiceAppliedRef={current:false};
  var voiceActiveButton=null, voiceRecording=false, voiceStatusTimer=null;
  var voiceMicIcon='<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3m-4 0h8"></path></svg>';
  function setVoiceStatus(message, isError){
    if(!voiceStatus) return;
    if(voiceStatusTimer){ window.clearTimeout(voiceStatusTimer); voiceStatusTimer=null; }
    voiceStatus.textContent=message;
    voiceStatus.classList.toggle('voice-status-error', !!isError);
    voiceStatus.setAttribute('role', isError?'alert':'status');
    voiceStatus.setAttribute('aria-live', isError?'assertive':'polite');
    voiceStatus.hidden=!message;
  }
  function voiceFieldLabel(field){
    if(!field) return 'kolom terpilih';
    var label=form.querySelector('label[for="'+CSS.escape(field.id)+'"]');
    return label?label.textContent.replace(/\s*\(opsional\)/i,'').replace(/\s*\*/g,'').trim():field.name;
  }
  function voiceMicForField(field){
    return field?dynamicFields.querySelector('[data-voice-field="'+CSS.escape(field.name)+'"]'):null;
  }
  function updateVoiceMicButton(button, isRecording, field){
    if(!button) return;
    button.classList.toggle('recording', !!isRecording);
    button.innerHTML=isRecording?'<span aria-hidden="true">■</span>':voiceMicIcon;
    button.setAttribute('aria-label',(isRecording?'Hentikan rekaman kolom ':'Rekam untuk kolom ')+voiceFieldLabel(field));
    button.title=(isRecording?'Hentikan rekaman · ':'Rekam · ')+voiceFieldLabel(field);
  }
  function setVoiceTarget(field, button){
    if(voiceActiveButton && voiceActiveButton!==button) updateVoiceMicButton(voiceActiveButton,false,voiceTargetFieldRef.current);
    voiceTargetFieldRef.current=field;
    voiceActiveButton=button||voiceMicForField(field);
    updateVoiceMicButton(voiceActiveButton,voiceRecording,field);
  }
  function writeVoiceText(field, text){
    if(!field) return false;
    var spoken=(text||'').trim();
    if(!spoken) return false;
    if(field.tagName==='SELECT'){
      var normalized=spoken.toLocaleLowerCase('id-ID').replace(/[^\p{L}\p{N}]+/gu,' ').trim();
      var options=[].slice.call(field.options).filter(function(option){ return option.value!==''; });
      var match=options.find(function(option){
        var label=(option.textContent||'').toLocaleLowerCase('id-ID').replace(/[^\p{L}\p{N}]+/gu,' ').trim();
        var value=String(option.value).toLocaleLowerCase('id-ID').replace(/[^\p{L}\p{N}]+/gu,' ').trim();
        return normalized===label||normalized===value||normalized.endsWith(' '+label)||normalized.endsWith(' '+value);
      });
      if(!match){ setVoiceStatus('Ucapan tidak cocok dengan pilihan kolom '+voiceFieldLabel(field)+'.', true); return false; }
      field.value=match.value;
    } else field.value=spoken;
    state.formData[field.name]=field.value;
    field.dispatchEvent(new Event('input', {bubbles:true}));
    field.dispatchEvent(new Event('change', {bubbles:true}));
    persistState();
    return true;
  }
  function handleVoiceTargetInteraction(field){
    if(!field) return;
    lastFocusedFormField=field;
    if(voiceTargetFieldRef.current===field) return;
    setVoiceTarget(field, voiceMicForField(field));
    if(voiceRecording){
      voiceBufferRef.current='';
      voiceAppliedRef.current=false;
      if(voiceService.resetBuffer) voiceService.resetBuffer();
      setVoiceStatus('Merekam · '+voiceFieldLabel(field), false);
    }
  }
  function finishVoice(message, isError){
    voiceRecording=false;
    voiceBufferRef.current='';
    voiceAppliedRef.current=false;
    updateVoiceMicButton(voiceActiveButton,false,voiceTargetFieldRef.current);
    setVoiceStatus(message, isError);
    if(!isError){ voiceStatusTimer=window.setTimeout(function(){ voiceStatus.hidden=true; }, 3000); }
  }
  function stopVoiceRecording(message){
    if(!voiceRecording) return;
    voiceRecording=false;
    voiceService.stop();
    finishVoice(message||'Rekaman dihentikan.', false);
  }
  function startVoiceForField(field, button){
    if(!field){ setVoiceStatus('Kolom ini tidak tersedia untuk perekaman.', true); return; }
    if(voiceRecording){
      if(field===voiceTargetFieldRef.current && button===voiceActiveButton){ stopVoiceRecording('Rekaman dihentikan.'); return; }
      setVoiceTarget(field,button);
      voiceBufferRef.current='';
      voiceAppliedRef.current=false;
      if(voiceService.resetBuffer) voiceService.resetBuffer();
      setVoiceStatus('Merekam · '+voiceFieldLabel(field), false);
      return;
    }
    if(!voiceService.isSupported()){
      var unsupported='Browser ini tidak mendukung pengenalan suara. Silakan isi field secara manual atau gunakan browser yang mendukung.';
      setVoiceTarget(field,button); setVoiceStatus(unsupported, true); toast(unsupported, 'error'); return;
    }
    setVoiceTarget(field,button);
    voiceBufferRef.current='';
    voiceAppliedRef.current=false;
    voiceRecording=true;
    updateVoiceMicButton(voiceActiveButton,true,field);
    setVoiceStatus('Merekam · '+voiceFieldLabel(field), false);
    voiceService.start(function(text){
      if(!voiceRecording) return;
      var activeField=voiceTargetFieldRef.current;
      if(!activeField) return;
      voiceBufferRef.current=text;
      voiceAppliedRef.current=voiceWriterRef.current(activeField,text);
      if(voiceAppliedRef.current) setVoiceStatus('Merekam · '+voiceFieldLabel(activeField), false);
    }, function(final){
      if(!voiceRecording) return;
      var activeField=voiceTargetFieldRef.current;
      if(final && activeField){ voiceBufferRef.current=final; voiceAppliedRef.current=voiceWriterRef.current(activeField,final); }
      var success=!!voiceBufferRef.current&&voiceAppliedRef.current;
      finishVoice(success?'Teks masuk ke kolom '+voiceFieldLabel(activeField)+'. Siap diedit.':'Rekaman selesai tanpa teks. Coba lagi atau isi kolom manual.', !success);
    }, function(err){
      voiceService.stop();
      finishVoice(err, true);
      toast(err,'error');
    });
  }
  // OCR
  var ocrFile=document.getElementById('ocrFile'), ocrPreview=document.getElementById('ocrPreview'), ocrScanBtn=document.getElementById('ocrScanBtn'), ocrStatus=document.getElementById('ocrStatus'), ocrResult=document.getElementById('ocrResult');
  var ocrPreviewUrl=null, lastOcrApplied={};
  function validOcrImage(file){ return !!file && ((file.type||'').startsWith('image/') || (!file.type && /\.(png|jpe?g|webp|bmp|gif|tiff?)$/i.test(file.name||''))); }
  function getOcrFieldDefinitions(){
    return [].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).map(function(el){
      var label=form.querySelector('label[for="'+CSS.escape(el.id)+'"]');
      return {name:el.name,label:label?label.textContent.replace(/\s*\(opsional\)/i,'').replace(/\s*\*/g,'').trim():el.name,type:el.tagName==='TEXTAREA'?'textarea':el.tagName==='SELECT'?'select':el.type||'text',options:el.tagName==='SELECT'?[].slice.call(el.options).filter(function(option){return option.value!=='';}).map(function(option){return {value:option.value,label:option.textContent.trim()};}):[]};
    });
  }
  function applyOcrFields(values){
    var applied=[];
    Object.keys(lastOcrApplied).forEach(function(name){
      var previous=lastOcrApplied[name];
      var field=[].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).find(function(el){return el.name===name;});
      if(field && field.value===previous){ field.value=''; field.dispatchEvent(new Event('input',{bubbles:true})); field.dispatchEvent(new Event('change',{bubbles:true})); }
    });
    lastOcrApplied={};
    Object.keys(values||{}).forEach(function(name){
      var field=[].slice.call(dynamicFields.querySelectorAll('[data-dynamic]')).find(function(el){return el.name===name;});
      var value=String(values[name]||'').trim();
      if(!field || !value) return;
      if(field.tagName==='SELECT'){
        var option=[].slice.call(field.options).find(function(item){return item.value===value||item.textContent.trim().toLowerCase()===value.toLowerCase();});
        if(!option) return;
        value=option.value;
      }
      field.value=value;
      state.formData[field.name]=value;
      lastOcrApplied[field.name]=value;
      field.dispatchEvent(new Event('input',{bubbles:true}));
      field.dispatchEvent(new Event('change',{bubbles:true}));
      var label=form.querySelector('label[for="'+CSS.escape(field.id)+'"]');
      applied.push(label?label.textContent.replace(/\s*\(opsional\)/i,'').replace(/\s*\*/g,'').trim():field.name);
    });
    persistState();
    return applied;
  }
  if(ocrFile) ocrFile.addEventListener('change', function(){
    var file=ocrFile.files[0];
    if(ocrPreviewUrl){ URL.revokeObjectURL(ocrPreviewUrl); ocrPreviewUrl=null; }
    ocrResult.value='';
    if(!file){ ocrPreview.textContent='Belum ada gambar.'; ocrStatus.textContent='Pilih gambar'; return; }
    if(!validOcrImage(file)){ ocrPreview.textContent='File bukan gambar yang didukung.'; ocrStatus.textContent='Pilih file gambar yang valid.'; toast('File yang dipilih bukan gambar. Unggah foto JPG, PNG, atau format gambar lain.', 'error'); return; }
    ocrPreviewUrl=URL.createObjectURL(file);
    ocrPreview.innerHTML='<img src="'+ocrPreviewUrl+'" alt="Pratinjau dokumen" style="max-width:100%;max-height:220px;border-radius:8px;">';
    ocrStatus.textContent='Gambar siap dipindai';
  });
  if(ocrScanBtn) ocrScanBtn.addEventListener('click', async function(){
    var file=ocrFile.files[0];
    if(!file){ ocrStatus.textContent='Pilih gambar terlebih dahulu.'; toast('Pilih gambar dokumen terlebih dahulu.', 'error'); return; }
    if(!validOcrImage(file)){ ocrStatus.textContent='File bukan gambar yang didukung.'; toast('File yang dipilih bukan gambar. Unggah foto JPG, PNG, atau format gambar lain.', 'error'); return; }
    ocrScanBtn.disabled=true;
    ocrFile.disabled=true;
    ocrStatus.textContent='Memindai 0%';
    try{
      var recognized=await ocrService.scan(file,function(percent,stage){ ocrStatus.textContent='Memindai '+percent+'%'+(stage==='recognizing text'?' · Membaca teks':''); });
      if(!recognized.raw) throw new Error('Teks tidak ditemukan. Gunakan foto yang lebih terang, jelas, dan tidak terpotong.');
      ocrResult.value=recognized.raw;
      ocrStatus.textContent='Mengekstrak data form…';
      var extracted=await ocrService.extract(recognized.raw,getOcrFieldDefinitions());
      var applied=applyOcrFields(extracted.fields||{});
      if(applied.length){
        ocrStatus.textContent='Selesai · '+applied.length+' kolom terisi';
        toast('OCR mengisi kolom: '+applied.join(', ')+'. Anda dapat mengeditnya sebelum menyusun surat.','success');
      } else {
        ocrStatus.textContent='Teks terbaca, tetapi tidak ada data form yang cocok.';
        toast('Teks terbaca, tetapi data tidak cocok dengan kolom form aktif. Silakan isi manual.','info');
      }
    }catch(error){
      ocrStatus.textContent=error.message||'Gambar gagal dipindai. Coba lagi dengan foto yang lebih jelas.';
      toast(ocrStatus.textContent,'error');
    }finally{ ocrScanBtn.disabled=false; ocrFile.disabled=false; }
  });

  function renderPreview(letter){
    var wm = '<div class="preview-watermark" id="previewWatermark" aria-hidden="true" style="'+(state.isPaid?'display:none':'')+'">PRATINJAU BIKINSURAT</div>';
    var s=letter.structured||{}; var html='<div class="letter-structured">';
    if(s.title) html+='<div class="letter-title">'+esc(s.title)+'</div>';
    var meta=s.header_meta||{};
    if(meta.tempat_tanggal) html+='<div class="letter-meta">'+esc(meta.tempat_tanggal)+'</div>';
    ['hal','lampiran','perihal'].forEach(function(k){ if(meta[k]) html+='<div class="letter-meta"><span class="letter-meta-label">'+esc(k.charAt(0).toUpperCase()+k.slice(1))+'</span>: '+esc(meta[k])+'</div>'; });
    if(s.recipient) html+='<div class="letter-block letter-recipient"><div>Kepada Yth.</div><div>'+esc(s.recipient).replace(/\n/g,'<br>')+'</div></div>';
    if(s.opening) html+='<div class="letter-block">'+esc(s.opening)+'</div>';
    (s.sections||[]).forEach(function(sec){ if(sec.heading) html+='<div class="letter-section-heading">'+esc(sec.heading)+'</div>'; (sec.body||[]).forEach(function(p){ html+='<div class="letter-block">'+esc(p).replace(/\n/g,'<br>')+'</div>'; }); });
    if(s.closing) html+='<div class="letter-block">'+esc(s.closing)+'</div>';
    var sigs=s.signatures||[]; if(sigs.length){ html+='<div class="letter-signatures '+(sigs.length>1?'multi':'single')+'">'; sigs.forEach(function(sig){ html+='<div class="letter-sign"><div class="letter-sign-label">'+esc(sig.label||'')+'</div><div class="letter-sign-space"></div><div class="letter-sign-name">'+esc(sig.name||'')+'</div></div>'; }); html+='</div>'; }
    html+='</div>';
    paperPreview.innerHTML = wm + html;
    previewActions.hidden=false; document.getElementById('postPaymentBox').hidden=false;
    engineBadge.textContent=letter.engine||'AI';
    syncPaidUi();
  }

  function syncPaidUi(){
    var wm=document.getElementById('previewWatermark'); if(wm) wm.style.display=state.isPaid?'none':'';
    var paidText=document.getElementById('paidStatusText'); if(paidText){ paidText.textContent=state.isPaid?'Lunas':'Belum Lunas'; paidText.className='badge '+(state.isPaid?'badge-success':'badge-gold'); }
    ['downloadPdfBtn','sendWaBtn','sendEmailBtn','submitTestiBtn'].forEach(function(id){ var el=document.getElementById(id); if(el) el.disabled=!state.isPaid; });
    document.getElementById('postPaymentInfo').textContent=state.isPaid?'Pembayaran terverifikasi. Watermark dihapus, PDF dan pengiriman tersedia.':'Setelah lunas, watermark hilang dan fitur unduh/kirim aktif.';
  }

  function validateRequired(){
    var missing=[]; [].slice.call(dynamicFields.querySelectorAll('[data-dynamic][required]')).forEach(function(el){ if(!String(el.value||'').trim()){ var lbl=form.querySelector('label[for="'+el.id+'"]'); missing.push(lbl?lbl.textContent.replace('*','').replace('(opsional)','').trim():el.name); } });
    return missing;
  }

  // Generate
  function setPreviewStatus(message, type){
    if(!previewStatus) return;
    previewStatus.hidden=false;
    previewStatus.className='preview-status'+(type?' is-'+type:'');
    previewStatus.textContent=message;
  }
  form.addEventListener('submit', async function(e){
    e.preventDefault(); collectFormData(); collectKopData(); state.tone=toneStyle.value||'formal';
    var missing=validateRequired(); if(missing.length){ toast('Lengkapi field wajib: '+missing.slice(0,4).join(', '), 'error'); setPreviewStatus('Lengkapi field wajib berikut sebelum menyusun draf: '+missing.slice(0,4).join(', ')+'.','error'); return; }
    generateBtn.disabled=true; var old=generateBtn.textContent; generateBtn.textContent='Menyusun draf...';
    if(engineBadge) engineBadge.textContent='Memproses...';
    setPreviewStatus('Sedang menyusun draf surat. Sistem merapikan teks ke kerangka surat resmi standar, mohon tunggu...','loading');
    if(previewStatus && previewStatus.scrollIntoView) previewStatus.scrollIntoView({behavior:'smooth', block:'nearest'});
    try{
      var payload={ template_id: state.templateId, tone_style: state.tone, mode: document.getElementById('generatorMode').value||'ai', form_data: state.formData, kop_data: state.kopData };
      if(state.isAuthenticated && state.letter && state.letter.id) payload.letter_id = state.letter.id;
      var res = await letterService.generate(payload);
      state.letter = { id: res.letter_id || ('draft-'+Date.now()), title: res.title, category: res.category, content: res.content, structured: res.structured, engine: res.engine, createdAt: new Date().toISOString() };
      state.isPaid = !!res.is_paid;
      state.payment = res.is_paid ? state.payment : null;
      persistState();
      renderPreview(state.letter);
      setPreviewStatus(res.is_paid
        ? 'Draf tersimpan dan pembayaran terverifikasi. Watermark telah dihapus.'
        : 'Draf berhasil disusun. Periksa pratinjau ber-watermark, lalu lanjutkan pembayaran QRIS untuk membuka PDF tanpa watermark.', 'success');
      toast(res.saved ? 'Draf surat disimpan ke riwayat Anda.' : 'Draf surat berhasil disusun (mode tamu, tidak disimpan permanen).', 'success');
    }catch(err){
      if(engineBadge) engineBadge.textContent='Gagal';
      setPreviewStatus((err && err.message ? err.message : 'Gagal menyusun surat.')+' Silakan periksa data lalu coba lagi.', 'error');
      toast(err && err.message ? err.message : 'Gagal menyusun surat.', 'error');
    }
    finally{ generateBtn.disabled=false; generateBtn.textContent=old; }
  });

  // Edit Ulang - preserve data, focus form
  document.getElementById('editUlangBtn').addEventListener('click', function(){ collectFormData(); persistState(); form.scrollIntoView({behavior:'smooth',block:'start'}); var first=dynamicFields.querySelector('[data-dynamic]'); if(first) first.focus(); toast('Data tetap tersimpan. Silakan ubah lalu susun ulang draf.', 'info'); });

  // Copy raw text
  document.getElementById('copyLetterBtn').addEventListener('click', async function(){ if(!state.letter) return; try{ await navigator.clipboard.writeText(state.letter.content||''); toast('Teks mentah disalin.', 'success'); }catch(e){ toast('Gagal menyalin teks.', 'error'); } });


  // Payment
  var paymentModal=document.getElementById('paymentModal'), openPaymentBtn=document.getElementById('openPaymentBtn'), createQrisBtn=document.getElementById('createQrisBtn'), simulateBtn=document.getElementById('simulatePaymentBtn');
  var amount=2000;
  [].slice.call(document.querySelectorAll('[data-amount]')).forEach(function(b){ b.addEventListener('click', function(){ amount=Number(b.getAttribute('data-amount')); [].slice.call(document.querySelectorAll('[data-amount]')).forEach(function(x){ x.classList.toggle('active',x===b); }); }); });
  openPaymentBtn.addEventListener('click', function(){ if(!state.letter){ toast('Susun draf surat terlebih dahulu.', 'error'); return; } window.Bikinsurat.openModal(paymentModal); });
  function stopPoll(){ if(state.pollTimer){ clearInterval(state.pollTimer); state.pollTimer=null; } }
  function setPaid(payment){ state.isPaid=true; state.payment=payment||state.payment; persistState(); syncPaidUi(); document.getElementById('paymentFlowStatus').textContent='Lunas'; document.getElementById('paymentStatus').textContent='Pembayaran berhasil diverifikasi.'; toast('Pembayaran QRIS berhasil. PDF siap diunduh.', 'success'); stopPoll(); }
  createQrisBtn.addEventListener('click', async function(){ if(!state.letter){ toast('Susun draf terlebih dahulu.','error'); return; } createQrisBtn.disabled=true; document.getElementById('paymentFlowStatus').textContent='Membuat QRIS...';
    try{
      var p=await paymentService.create({amount:amount, letter_title: state.letter.title, letter_id: state.letter.id});
      state.payment=p; document.getElementById('qrBox').hidden=false; document.getElementById('qrisCanvas').innerHTML=''; document.getElementById('qrPayload').textContent=p.qr_payload||'';
      document.getElementById('paymentStatus').textContent='Menunggu pembayaran Rp '+Number(p.amount).toLocaleString('id-ID')+'...'; document.getElementById('paymentFlowStatus').textContent='Menunggu Pembayaran';
      if(p.qr_payload && window.QRCode) new window.QRCode(document.getElementById('qrisCanvas'), {text:p.qr_payload,width:190,height:190,colorDark:'#3E2723',colorLight:'#FAF7F4'});
      stopPoll(); state.pollTimer=setInterval(async function(){ try{ var st=await paymentService.status(p.status_url); if(st.paid) setPaid(p); }catch(e){} }, 3000);
      persistState();
    }catch(e){ document.getElementById('paymentFlowStatus').textContent='Gagal'; toast(e.message||'Gagal membuat QRIS.', 'error'); }
    finally{ createQrisBtn.disabled=false; }
  });
  simulateBtn.addEventListener('click', async function(){ if(!state.payment) return; simulateBtn.disabled=true; try{ var res=await paymentService.simulate(state.payment.simulate_url); if(res.paid) setPaid(state.payment); }catch(e){ toast(e.message||'Simulasi gagal.','error'); } finally{ simulateBtn.disabled=false; } });
  paymentModal.addEventListener('click', function(e){ if(e.target===paymentModal) stopPoll(); });

  // Post-payment actions
  document.getElementById('downloadPdfBtn').addEventListener('click', function(){ if(!state.isPaid||!state.letter) return; if(window.BikinsuratPDF && window.BikinsuratPDF.download(state.letter.title, state.letter.content)) toast('PDF berhasil diunduh.', 'success'); });
  document.getElementById('sendWaBtn').addEventListener('click', function(){ if(!state.isPaid||!state.letter) return; var n=document.getElementById('waNumber').value.trim(); var r=deliveryService.sendWhatsApp({number:n, message:'Dokumen '+state.letter.title+' dari BikinSurat siap dikirim. Silakan lampirkan PDF yang telah diunduh.'}); document.getElementById('deliveryStatus').textContent=r.status; toast('WhatsApp dibuka.', 'success'); });
  document.getElementById('sendEmailBtn').addEventListener('click', function(){ if(!state.isPaid||!state.letter) return; var email=document.getElementById('emailTarget').value.trim(); var r=deliveryService.sendEmail({email:email, subject:'Dokumen '+state.letter.title, body: state.letter.content+'\n\n--\nDikirim dari BikinSurat.'}); document.getElementById('deliveryStatus').textContent=r.status; toast('Draft email dibuka.', 'success'); });
  function syncGeneratorStars(){
    var checked=document.querySelector('input[name="testi_rating"]:checked');
    var value=checked?Number(checked.value):5;
    [].slice.call(document.querySelectorAll('input[name="testi_rating"]')).forEach(function(radio){
      var label=document.querySelector('label[for="'+radio.id+'"]');
      if(label) label.classList.toggle('is-active', Number(radio.value)<=value);
    });
  }
  [].slice.call(document.querySelectorAll('input[name="testi_rating"]')).forEach(function(radio){ radio.addEventListener('change', syncGeneratorStars); });
  syncGeneratorStars();

  document.getElementById('submitTestiBtn').addEventListener('click', async function(){ if(!state.isPaid) return; var checked=document.querySelector('input[name="testi_rating"]:checked'); var statusEl=document.getElementById('testiStatus'); var btn=this; var payload={nama:document.getElementById('testiName').value.trim(), rating:checked?Number(checked.value):5, ulasan:document.getElementById('testiComment').value.trim(), letter_title: state.letter?state.letter.title:null, letter_id: state.isAuthenticated && state.letter ? state.letter.id : null}; if(!payload.ulasan){ if(statusEl) statusEl.textContent='Isi ulasan singkat terlebih dahulu.'; toast('Isi ulasan singkat terlebih dahulu.','error'); return; }
    btn.disabled=true; if(statusEl) statusEl.textContent='Menyimpan testimoni...';
    try{ var res=await fetch(cfg.testimonialUrl,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':cfg.csrfToken},body:JSON.stringify(payload)}); var data=await res.json().catch(()=>({})); if(!res.ok){ var err=data.message||'Gagal menyimpan testimoni.'; if(data.errors){ var k=Object.keys(data.errors)[0]; if(k && data.errors[k][0]) err=data.errors[k][0]; } throw new Error(err); } if(statusEl) statusEl.textContent=data.message||'Testimoni berhasil disimpan.'; toast(data.message||'Testimoni berhasil disimpan.', 'success'); document.getElementById('testiComment').value=''; }
    catch(e){ if(statusEl) statusEl.textContent=e.message||'Gagal menyimpan testimoni.'; toast(e.message||'Gagal menyimpan testimoni.','error'); }
    finally{ btn.disabled=false; }
  });

  // Chatbot
  var chatToggle=document.getElementById('chatbotToggle'), chatPanel=document.getElementById('chatbotPanel'), chatClose=document.getElementById('chatbotClose'), chatForm=document.getElementById('chatbotForm'), chatInput=document.getElementById('chatbotInput'), chatMsgs=document.getElementById('chatbotMessages');
  function addChat(role,text){ var d=document.createElement('div'); d.className='chat-msg '+role; d.textContent=text; chatMsgs.appendChild(d); chatMsgs.scrollTop=chatMsgs.scrollHeight; }
  function botReply(text){ var t=text.toLowerCase();
    if(t.includes('magang')||t.includes('praktik')||t.includes('magang industri')) return 'Untuk Surat Permohonan Magang Industri Batam, siapkan nama, NIK, kontak, institusi pendidikan, jurusan, semester, perusahaan tujuan (mis. kawasan Batamindo/Kabil), posisi magang, dan durasi. Pilih template Magang Industri Batam lalu isi form.';
    if(t.includes('penawaran')||t.includes('umkm')||t.includes('kerja sama')||t.includes('kerjasama')||t.includes('mitra')) return 'Untuk Surat Penawaran Kerja Sama UMKM Batam, siapkan nama usaha, bidang usaha, alamat usaha Batam, kontak, mitra tujuan, jenis kerja sama, detail penawaran, dan durasi. Pilih template Penawaran Kerja Sama UMKM Batam.';
    if(t.includes('lamaran')||t.includes('ftz')||t.includes('kawasan industri')) return 'Untuk Surat Lamaran Kerja Kawasan Industri Batam, siapkan nama, kontak, perusahaan tujuan di kawasan industri/FTZ Batam, posisi, pendidikan, pengalaman, dan keahlian. Pilih template Lamaran Kerja Kawasan Industri Batam lalu isi form.';
    if(t.includes('sewa')||t.includes('kost')||t.includes('ruko')||t.includes('kontrak')) return 'Untuk Surat Perjanjian Sewa Kost/Ruko Batam, siapkan identitas pemilik dan penyewa, alamat properti di Batam, durasi, harga sewa, tanggal mulai, dan ketentuan tambahan. Anda bisa pakai tab Suara atau OCR untuk mempercepat.';
    if(t.includes('domisili')||t.includes('rt')||t.includes('rw')||t.includes('kependudukan')) return 'Untuk Surat Keterangan Domisili Batam, siapkan nama, NIK e-KTP, alamat domisili, RT/RW, kelurahan, kecamatan (mis. Batam Kota, Bengkong, Sekupang), dan keperluan. Pindai e-KTP lewat tab OCR agar data terisi otomatis.';
    if(t.includes('bayar')||t.includes('qris')||t.includes('harga')) return 'Setelah draf dibuat, klik "Lanjutkan ke Pembayaran QRIS". Pilih nominal Rp2.000-Rp5.000, buat QRIS, lalu simulasi/verifikasi. Setelah lunas, watermark hilang dan PDF aktif.';
    if(t.includes('edit')||t.includes('ubah')) return 'Klik "Edit Ulang / Sesuaikan Data". Data form dan gaya bahasa tetap tersimpan, Anda bisa ubah lalu klik Susun Draf Surat lagi.';
    if(t.includes('ocr')||t.includes('scan')||t.includes('ktp')||t.includes('pindai')) return 'Gunakan tab "Scan OCR", unggah foto e-KTP/dokumen, klik Proses Pindai OCR. Field yang cocok (NIK, nama, alamat) akan terisi otomatis dan tetap bisa diedit.';
    if(t.includes('suara')||t.includes('voice')||t.includes('rekam')) return 'Gunakan tab "Suara", tekan Rekam, ucapkan data dengan jelas, lalu tekan Berhenti dan "Masukkan ke Field Aktif".';
    if(t.includes('batam')||t.includes('apa')||t.includes('bantu')||t.includes('surat')) return 'Saya asisten SuratKilat AI untuk Batam. Saya bisa membantu memilih surat (domisili Batam, magang industri, penawaran UMKM, lamaran FTZ, sewa kost/ruko), menjelaskan data yang dibutuhkan, serta memandu OCR, suara, dan pembayaran QRIS.';
    return 'Saya bisa membantu memilih jenis surat Batam, menjelaskan data yang dibutuhkan, OCR/suara, dan alur pembayaran QRIS. Sebutkan jenis surat yang Anda butuhkan.'; }
  if(chatToggle) chatToggle.addEventListener('click', function(){ var open=chatPanel.hidden; chatPanel.hidden=!open; chatToggle.setAttribute('aria-expanded', open?'true':'false'); if(open && !chatMsgs.children.length) addChat('bot','Halo! Saya asisten SuratKilat AI untuk Batam. Sebutkan jenis surat atau kendala Anda, misalnya domisili Batam, magang industri, penawaran UMKM, lamaran FTZ, atau sewa kost/ruko.'); });
  if(chatClose) chatClose.addEventListener('click', function(){ chatPanel.hidden=true; chatToggle.setAttribute('aria-expanded','false'); });
  if(chatForm) chatForm.addEventListener('submit', function(e){ e.preventDefault(); var msg=chatInput.value.trim(); if(!msg) return; addChat('user',msg); chatInput.value=''; setTimeout(function(){ addChat('bot', botReply(msg)); }, 250); });

  // init
  restoreState();
  if(state.templateId) selectTemplate(state.templateId, {keepData:true}); else if(templateButtons[0]) selectTemplate(templateButtons[0].getAttribute('data-template-id'));
  renderDynamicFields(); applyFormData();
  if(state.letter) renderPreview(state.letter);
  if(state.tone && toneStyle) toneStyle.value=state.tone;
  toneStyle.addEventListener('change', function(){ state.tone=toneStyle.value; persistState(); });
  [].slice.call(document.querySelectorAll('[data-kop]')).forEach(function(el){ el.addEventListener('input', function(){ collectKopData(); persistState(); }); });
})();
