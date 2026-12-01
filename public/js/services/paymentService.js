window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.paymentService = {
  async create(payload){
    const res=await fetch('/layanan/payment/qris',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},body:JSON.stringify(payload)});
    const data=await res.json().catch(()=>({})); if(!res.ok) throw new Error(data.message||'Gagal membuat QRIS.'); return data;
  },
  async status(url){ const res=await fetch(url,{headers:{Accept:'application/json'}}); const data=await res.json().catch(()=>({})); if(!res.ok) throw new Error(data.message||'Gagal cek status.'); return data; },
  async simulate(url){ const res=await fetch(url,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''}}); const data=await res.json().catch(()=>({})); if(!res.ok) throw new Error(data.message||'Simulasi gagal.'); return data; }
};
