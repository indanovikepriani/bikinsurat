window.BikinSuratServices = window.BikinSuratServices || {};
window.BikinSuratServices.ocrService = {
  async scan(file) {
    await new Promise(r=>setTimeout(r, 900));
    const name=(file?.name||'').toLowerCase();
    const today=new Date().toISOString().slice(0,10);
    const nama = name.includes('siti') ? 'Siti Aminah' : 'Budi Santoso';
    const fields = {
      nama: nama,
      nama_pengirim: nama,
      nik: '2171012345670001',
      alamat: 'Perumahan Taman Baloi Blok C No. 10, RT 003/RW 005, Kel. Baloi Permai, Kec. Batam Kota, Batam',
      alamat_pengirim: 'Perumahan Taman Baloi Blok C No. 10, RT 003/RW 005, Kel. Baloi Permai, Kec. Batam Kota, Batam',
      alamat_usaha: 'Pasar Mitra Raya Blok A No. 5, Batam',
      tempat_lahir: 'Batam',
      tanggal_lahir: '1998-05-12',
      jenis_kelamin: 'Laki-laki',
      pekerjaan: 'Karyawan Kawasan Industri Batam',
      rt_rw: '003/005',
      kelurahan_desa: 'Baloi Permai',
      kecamatan: 'Batam Kota',
      kota: 'Batam',
      tanggal: today,
      tanggal_surat: today,
    };
    return { ok:true, fields, confidence:0.91, raw:`Simulasi OCR e-KTP Batam: ${file?.name||'dokumen'}. NIK, nama, dan alamat domisili terdeteksi.` };
  }
};
