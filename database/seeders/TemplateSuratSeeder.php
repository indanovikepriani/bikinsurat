<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TemplateSuratSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $templates = [
            [
                'nama_surat' => 'Surat Lamaran Kerja',
                'kategori' => 'Pekerjaan',
                'deskripsi' => 'Lamaran kerja profesional berdasarkan data terstruktur.',
                'icon' => 'briefcase',
                'sort_order' => 90,
                'is_popular' => false,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten HR profesional. Susun surat lamaran kerja yang persuasif, jelas, dan siap kirim berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama sesuai KTP'],
                        ['name' => 'email_pengirim', 'label' => 'Email', 'type' => 'email', 'required' => true, 'placeholder' => 'nama@email.com'],
                        ['name' => 'telepon_pengirim', 'label' => 'Nomor Telepon', 'type' => 'text', 'required' => true, 'placeholder' => '08xxxxxxxxxx'],
                        ['name' => 'kota', 'label' => 'Kota Penulisan', 'type' => 'text', 'required' => true, 'placeholder' => 'Jakarta'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'perusahaan_tujuan', 'label' => 'Nama Perusahaan', 'type' => 'text', 'required' => true, 'placeholder' => 'PT Contoh Sejahtera'],
                        ['name' => 'penerima_nama', 'label' => 'Nama/Bagian Penerima', 'type' => 'text', 'required' => true, 'placeholder' => 'HRD Manager'],
                        ['name' => 'posisi_dilamar', 'label' => 'Posisi Dilamar', 'type' => 'text', 'required' => true, 'placeholder' => 'Staff Administrasi'],
                        ['name' => 'pendidikan_terakhir', 'label' => 'Pendidikan Terakhir', 'type' => 'text', 'required' => true, 'placeholder' => 'S1 Manajemen'],
                        ['name' => 'pengalaman_kerja', 'label' => 'Pengalaman Kerja', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Ringkas pengalaman relevan'],
                        ['name' => 'keahlian_utama', 'label' => 'Keahlian Utama', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Keahlian yang relevan'],
                        ['name' => 'sumber_lowongan', 'label' => 'Sumber Lowongan', 'type' => 'text', 'required' => false, 'placeholder' => 'LinkedIn/Jobstreet/dll'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Perjanjian Sewa',
                'kategori' => 'Perjanjian',
                'deskripsi' => 'Perjanjian sewa properti dengan poin penting yang jelas.',
                'icon' => 'file',
                'sort_order' => 91,
                'is_popular' => false,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten legal drafting. Susun surat perjanjian sewa yang jelas, terstruktur, dan mudah dipahami berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Pihak Pertama (Pemilik)', 'type' => 'text', 'required' => true],
                        ['name' => 'nik_pemilik', 'label' => 'NIK Pemilik', 'type' => 'text', 'required' => false],
                        ['name' => 'nama_penyewa', 'label' => 'Nama Pihak Kedua (Penyewa)', 'type' => 'text', 'required' => true],
                        ['name' => 'nik_penyewa', 'label' => 'NIK Penyewa', 'type' => 'text', 'required' => false],
                        ['name' => 'alamat_properti', 'label' => 'Alamat Properti', 'type' => 'textarea', 'required' => true],
                        ['name' => 'durasi_sewa', 'label' => 'Durasi Sewa', 'type' => 'text', 'required' => true, 'placeholder' => '12 bulan'],
                        ['name' => 'harga_sewa', 'label' => 'Harga Sewa', 'type' => 'text', 'required' => true, 'placeholder' => 'Rp 24.000.000 / tahun'],
                        ['name' => 'tanggal_mulai', 'label' => 'Tanggal Mulai Sewa', 'type' => 'date', 'required' => true],
                        ['name' => 'tujuan_sewa', 'label' => 'Tujuan Penggunaan', 'type' => 'text', 'required' => true, 'placeholder' => 'Tempat tinggal/usaha'],
                        ['name' => 'kota', 'label' => 'Kota Penandatanganan', 'type' => 'text', 'required' => true],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'detail_tambahan', 'label' => 'Ketentuan Tambahan', 'type' => 'textarea', 'required' => false],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Keterangan Domisili',
                'kategori' => 'Kependudukan',
                'deskripsi' => 'Keterangan domisili untuk keperluan administrasi warga.',
                'icon' => 'map',
                'sort_order' => 92,
                'is_popular' => false,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten administrasi pemerintahan. Susun surat keterangan domisili/pengantar RT-RW yang sopan, jelas, dan sesuai data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Warga', 'type' => 'text', 'required' => true],
                        ['name' => 'nik', 'label' => 'NIK', 'type' => 'text', 'required' => true],
                        ['name' => 'tempat_lahir', 'label' => 'Tempat Lahir', 'type' => 'text', 'required' => false],
                        ['name' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'type' => 'date', 'required' => false],
                        ['name' => 'jenis_kelamin', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true, 'options' => ['Laki-laki', 'Perempuan']],
                        ['name' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text', 'required' => false],
                        ['name' => 'alamat_pengirim', 'label' => 'Alamat Domisili', 'type' => 'textarea', 'required' => true],
                        ['name' => 'rt_rw', 'label' => 'RT/RW', 'type' => 'text', 'required' => true, 'placeholder' => '001/002'],
                        ['name' => 'kelurahan_desa', 'label' => 'Kelurahan/Desa', 'type' => 'text', 'required' => true],
                        ['name' => 'kecamatan', 'label' => 'Kecamatan', 'type' => 'text', 'required' => true],
                        ['name' => 'kota', 'label' => 'Kota/Kabupaten', 'type' => 'text', 'required' => true],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'keperluan', 'label' => 'Keperluan', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Keperluan administrasi...'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Keterangan Domisili Batam',
                'kategori' => 'Kependudukan Batam',
                'deskripsi' => 'Keterangan domisili warga Batam untuk administrasi RT/RW, bank, sekolah, dan instansi.',
                'icon' => 'map',
                'sort_order' => 10,
                'is_popular' => true,
                'is_pinned' => true,
                'prompt_ai' => 'Kamu adalah asisten administrasi kependudukan Kota Batam. Susun surat keterangan domisili yang sopan, jelas, dan sesuai data terstruktur warga Batam.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Lengkap Warga', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Budi Santoso'],
                        ['name' => 'nik', 'label' => 'NIK (e-KTP)', 'type' => 'text', 'required' => true, 'placeholder' => '2171xxxxxxxxxxxx'],
                        ['name' => 'tempat_lahir', 'label' => 'Tempat Lahir', 'type' => 'text', 'required' => false, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'type' => 'date', 'required' => false],
                        ['name' => 'jenis_kelamin', 'label' => 'Jenis Kelamin', 'type' => 'select', 'required' => true, 'options' => ['Laki-laki', 'Perempuan']],
                        ['name' => 'pekerjaan', 'label' => 'Pekerjaan', 'type' => 'text', 'required' => false, 'placeholder' => 'Karyawan kawasan industri / Wirausaha'],
                        ['name' => 'alamat_pengirim', 'label' => 'Alamat Domisili', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Perumahan Taman Baloi Blok C No. 10, Batam'],
                        ['name' => 'rt_rw', 'label' => 'RT/RW', 'type' => 'text', 'required' => true, 'placeholder' => '003/005'],
                        ['name' => 'kelurahan_desa', 'label' => 'Kelurahan', 'type' => 'text', 'required' => true, 'placeholder' => 'Baloi Permai'],
                        ['name' => 'kecamatan', 'label' => 'Kecamatan', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam Kota'],
                        ['name' => 'kota', 'label' => 'Kota/Kabupaten', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'keperluan', 'label' => 'Keperluan', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Pembuatan rekening bank / pendaftaran sekolah'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Permohonan Magang Industri Batam',
                'kategori' => 'Pendidikan & Karier',
                'deskripsi' => 'Permohonan magang/praktik kerja industri di kawasan FTZ Batam untuk pelajar dan mahasiswa.',
                'icon' => 'briefcase',
                'sort_order' => 11,
                'is_popular' => true,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten karier untuk mahasiswa Batam. Susun surat permohonan magang industri yang sopan dan profesional berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Rina Maharani'],
                        ['name' => 'nik', 'label' => 'NIK', 'type' => 'text', 'required' => false, 'placeholder' => '2171xxxxxxxxxxxx'],
                        ['name' => 'email_pengirim', 'label' => 'Email', 'type' => 'email', 'required' => true, 'placeholder' => 'nama@email.com'],
                        ['name' => 'telepon_pengirim', 'label' => 'Nomor WhatsApp', 'type' => 'text', 'required' => true, 'placeholder' => '08xxxxxxxxxx'],
                        ['name' => 'institusi_pendidikan', 'label' => 'Institusi Pendidikan', 'type' => 'text', 'required' => true, 'placeholder' => 'Universitas / Politeknik di Batam'],
                        ['name' => 'jurusan', 'label' => 'Jurusan/Program Studi', 'type' => 'text', 'required' => true, 'placeholder' => 'Teknik Elektro'],
                        ['name' => 'semester', 'label' => 'Semester', 'type' => 'text', 'required' => false, 'placeholder' => 'Semester 6'],
                        ['name' => 'perusahaan_tujuan', 'label' => 'Perusahaan Tujuan', 'type' => 'text', 'required' => true, 'placeholder' => 'PT di Kawasan Industri Batamindo / Kabil'],
                        ['name' => 'penerima_nama', 'label' => 'Bagian Penerima', 'type' => 'text', 'required' => true, 'placeholder' => 'HRD / Manajer Personalia'],
                        ['name' => 'posisi_magang', 'label' => 'Posisi/Bidang Magang', 'type' => 'text', 'required' => true, 'placeholder' => 'Teknisi Maintenance'],
                        ['name' => 'durasi_magang', 'label' => 'Durasi Magang', 'type' => 'text', 'required' => true, 'placeholder' => '3 bulan'],
                        ['name' => 'tanggal_mulai', 'label' => 'Rencana Tanggal Mulai', 'type' => 'date', 'required' => false],
                        ['name' => 'kota', 'label' => 'Kota Penulisan', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'lampiran', 'label' => 'Lampiran', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Curriculum Vitae, transkrip nilai, surat pengantar kampus'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Penawaran Kerja Sama UMKM Batam',
                'kategori' => 'Usaha & UMKM',
                'deskripsi' => 'Penawaran kerja sama bagi UMKM Batam kepada mitra usaha, hotel, kafe, atau perusahaan.',
                'icon' => 'store',
                'sort_order' => 12,
                'is_popular' => true,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten bisnis UMKM Batam. Susun surat penawaran kerja sama yang persuasif, sopan, dan profesional berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Pemilik/Penanggung Jawab', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Andi Pratama'],
                        ['name' => 'nama_usaha', 'label' => 'Nama Usaha (UMKM)', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Batam Snack Nusantara'],
                        ['name' => 'bidang_usaha', 'label' => 'Bidang Usaha', 'type' => 'text', 'required' => true, 'placeholder' => 'Makanan ringan / Katering / Kerajinan'],
                        ['name' => 'alamat_usaha', 'label' => 'Alamat Usaha', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Pasar Mitra Raya Blok A No. 5, Batam'],
                        ['name' => 'telepon_pengirim', 'label' => 'Nomor WhatsApp', 'type' => 'text', 'required' => true, 'placeholder' => '08xxxxxxxxxx'],
                        ['name' => 'email_pengirim', 'label' => 'Email', 'type' => 'email', 'required' => false, 'placeholder' => 'nama@email.com'],
                        ['name' => 'penerima_nama', 'label' => 'Nama/Bagian Penerima', 'type' => 'text', 'required' => true, 'placeholder' => 'Manajer Pengadaan'],
                        ['name' => 'perusahaan_tujuan', 'label' => 'Nama Mitra/Perusahaan', 'type' => 'text', 'required' => true, 'placeholder' => 'Hotel / Kafe / PT di Batam'],
                        ['name' => 'jenis_kerjasama', 'label' => 'Jenis Kerja Sama', 'type' => 'text', 'required' => true, 'placeholder' => 'Pemasok rutin / Reseller / Kemitraan'],
                        ['name' => 'penawaran', 'label' => 'Detail Penawaran', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Jelaskan produk/jasa, keunggulan, dan harga penawaran'],
                        ['name' => 'durasi_kerjasama', 'label' => 'Durasi Kerja Sama', 'type' => 'text', 'required' => false, 'placeholder' => '6 bulan / 1 tahun'],
                        ['name' => 'kota', 'label' => 'Kota Penulisan', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'lampiran', 'label' => 'Lampiran', 'type' => 'textarea', 'required' => false, 'placeholder' => 'Company profile, daftar harga, foto produk'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Lamaran Kerja Kawasan Industri Batam',
                'kategori' => 'Pekerjaan',
                'deskripsi' => 'Lamaran kerja untuk perusahaan di kawasan industri/FTZ Batam seperti Batamindo, Kabil, dan Bintang Industrial Park.',
                'icon' => 'briefcase',
                'sort_order' => 13,
                'is_popular' => true,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten HR profesional untuk pelamar kerja di kawasan industri Batam. Susun surat lamaran kerja yang persuasif dan siap kirim berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true, 'placeholder' => 'Nama sesuai e-KTP'],
                        ['name' => 'email_pengirim', 'label' => 'Email', 'type' => 'email', 'required' => true, 'placeholder' => 'nama@email.com'],
                        ['name' => 'telepon_pengirim', 'label' => 'Nomor Telepon', 'type' => 'text', 'required' => true, 'placeholder' => '08xxxxxxxxxx'],
                        ['name' => 'kota', 'label' => 'Kota Penulisan', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'perusahaan_tujuan', 'label' => 'Nama Perusahaan di Batam', 'type' => 'text', 'required' => true, 'placeholder' => 'PT di Kawasan Industri Batamindo'],
                        ['name' => 'penerima_nama', 'label' => 'Nama/Bagian Penerima', 'type' => 'text', 'required' => true, 'placeholder' => 'HRD Manager'],
                        ['name' => 'posisi_dilamar', 'label' => 'Posisi Dilamar', 'type' => 'text', 'required' => true, 'placeholder' => 'Operator Produksi / Staff Administrasi'],
                        ['name' => 'pendidikan_terakhir', 'label' => 'Pendidikan Terakhir', 'type' => 'text', 'required' => true, 'placeholder' => 'SMK Teknik Mesin / S1 Manajemen'],
                        ['name' => 'pengalaman_kerja', 'label' => 'Pengalaman Kerja', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Ringkas pengalaman relevan di Batam'],
                        ['name' => 'keahlian_utama', 'label' => 'Keahlian Utama', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Keahlian yang relevan'],
                        ['name' => 'sumber_lowongan', 'label' => 'Sumber Lowongan', 'type' => 'text', 'required' => false, 'placeholder' => 'Jobstreet / info kawasan / referral'],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'nama_surat' => 'Surat Perjanjian Sewa Kost/Ruko Batam',
                'kategori' => 'Perjanjian',
                'deskripsi' => 'Perjanjian sewa kost, kontrakan, atau ruko di Batam dengan pasal penting yang jelas.',
                'icon' => 'file',
                'sort_order' => 14,
                'is_popular' => true,
                'is_pinned' => false,
                'prompt_ai' => 'Kamu adalah asisten legal drafting untuk masyarakat Batam. Susun surat perjanjian sewa kost/ruko yang jelas, terstruktur, dan mudah dipahami berdasarkan data terstruktur.',
                'form_schema' => json_encode([
                    'fields' => [
                        ['name' => 'nama_pengirim', 'label' => 'Nama Pemilik (Pihak Pertama)', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: H. Ahmad'],
                        ['name' => 'nik_pemilik', 'label' => 'NIK Pemilik', 'type' => 'text', 'required' => false],
                        ['name' => 'nama_penyewa', 'label' => 'Nama Penyewa (Pihak Kedua)', 'type' => 'text', 'required' => true, 'placeholder' => 'Contoh: Siti Aminah'],
                        ['name' => 'nik_penyewa', 'label' => 'NIK Penyewa', 'type' => 'text', 'required' => false],
                        ['name' => 'alamat_properti', 'label' => 'Alamat Kost/Ruko', 'type' => 'textarea', 'required' => true, 'placeholder' => 'Ruko Bengkong Indah Blok B No. 8, Batam'],
                        ['name' => 'durasi_sewa', 'label' => 'Durasi Sewa', 'type' => 'text', 'required' => true, 'placeholder' => '12 bulan'],
                        ['name' => 'harga_sewa', 'label' => 'Harga Sewa', 'type' => 'text', 'required' => true, 'placeholder' => 'Rp 24.000.000 / tahun'],
                        ['name' => 'tanggal_mulai', 'label' => 'Tanggal Mulai Sewa', 'type' => 'date', 'required' => true],
                        ['name' => 'tujuan_sewa', 'label' => 'Tujuan Penggunaan', 'type' => 'text', 'required' => true, 'placeholder' => 'Tempat tinggal / usaha'],
                        ['name' => 'kota', 'label' => 'Kota Penandatanganan', 'type' => 'text', 'required' => true, 'placeholder' => 'Batam'],
                        ['name' => 'tanggal', 'label' => 'Tanggal Surat', 'type' => 'date', 'required' => true],
                        ['name' => 'detail_tambahan', 'label' => 'Ketentuan Tambahan', 'type' => 'textarea', 'required' => false],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ],
        ];

        foreach ($templates as $template) {
            DB::table('templates_surat')->updateOrInsert(
                ['nama_surat' => $template['nama_surat']],
                array_merge($template, ['created_at' => now(), 'updated_at' => now()])
            );
        }
    }
}
