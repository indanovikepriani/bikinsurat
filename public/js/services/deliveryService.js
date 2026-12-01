window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.deliveryService = {
  sendWhatsApp({number,message}){ const n=(number||'').replace(/[^0-9]/g,''); const url=`https://wa.me/${n}?text=${encodeURIComponent(message||'')}`; window.open(url,'_blank','noopener'); return {ok:true,status:'Tautan WhatsApp dibuka. Silakan kirim pesan dari WhatsApp Anda.'}; },
  sendEmail({email,subject,body}){ const url=`mailto:${encodeURIComponent(email||'')}?subject=${encodeURIComponent(subject||'Dokumen BikinSurat')}&body=${encodeURIComponent(body||'')}`; window.location.href=url; return {ok:true,status:'Draft email dibuka di aplikasi email Anda.'}; }
};
