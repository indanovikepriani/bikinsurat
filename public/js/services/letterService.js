window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.letterService = {
  async getTemplates() {
    const res = await fetch('/layanan/templates', { headers: { Accept: 'application/json' } });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Gagal memuat template.');
    return data.templates || [];
  },
  async generate(payload) {
    const res = await fetch('/layanan/generate-letter', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify(payload)
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error((data.errors && Object.values(data.errors)[0][0]) || data.message || 'Gagal menyusun draf surat.');
    return data;
  }
};
