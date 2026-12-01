<?php

namespace App\Services;

use App\Models\SystemErrorLog;
use App\Models\TemplateSurat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeminiLetterService
{
    public function isConfigured(): bool
    {
        return filled(config('services.gemini.key'));
    }

    public function generate(TemplateSurat $template, array $data, string $toneStyle = 'formal', array $kopData = []): array
    {
        $skeleton = $this->buildSkeleton($template, $data, $toneStyle, $kopData);
        $aiSlots = $this->collectAiSlots($skeleton);

        $apiKey = config('services.gemini.key');
        $model = config('services.gemini.model', 'gemini-2.5-flash');
        $filled = null;

        if (filled($apiKey) && $aiSlots !== []) {
            try {
                $endpoint = rtrim((string) config('services.gemini.endpoint'), '/').'/'.$model.':generateContent';
                $response = Http::timeout(45)
                    ->acceptJson()
                    ->withQueryParameters(['key' => $apiKey])
                    ->post($endpoint, [
                        'contents' => [['parts' => [['text' => $this->buildPrompt($template, $data, $toneStyle, $kopData, $skeleton, $aiSlots)]]]],
                        'generationConfig' => [
                            'temperature' => 0.1,
                            'maxOutputTokens' => 4096,
                            'responseMimeType' => 'application/json',
                            'responseSchema' => $this->slotResponseSchema($aiSlots),
                        ],
                    ]);

                if ($response->successful()) {
                    $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
                    $filled = $this->extractSlotFill(is_string($text) ? $text : '', $aiSlots);
                }

                if ($filled === null) {
                    SystemErrorLog::record('warning', 'Respons Gemini tidak valid untuk slot surat.', 'gemini', [
                        'status' => $response->status(),
                        'body' => Str::limit((string) $response->body(), 1000),
                    ]);
                }
            } catch (\Throwable $error) {
                SystemErrorLog::record('error', 'Gagal menghubungi Gemini API: '.$error->getMessage(), 'gemini');
            }
        }

        $structured = $this->applySlotsToSkeleton($skeleton, $filled ?? []);
        $content = $this->renderStructured($structured, $kopData);

        return [
            'content' => $content,
            'engine' => $filled !== null ? 'gemini-'.$model : 'local-fallback',
            'structured' => $structured,
        ];
    }

    public function generateManual(TemplateSurat $template, array $data, string $toneStyle = 'formal', array $kopData = []): array
    {
        $skeleton = $this->buildSkeleton($template, $data, $toneStyle, $kopData);
        $structured = $this->applySlotsToSkeleton($skeleton, []);
        return [
            'content' => $this->renderStructured($structured, $kopData),
            'engine' => 'template-manual',
            'structured' => $structured,
        ];
    }

    public function fallbackForManual(TemplateSurat $template, array $data, string $toneStyle = 'formal', array $kopData = []): string
    {
        return $this->generateManual($template, $data, $toneStyle, $kopData)['content'];
    }

    public function extractStructured(string $text): ?array
    {
        $text = trim($text);
        if ($text === '') return null;
        $decoded = json_decode($text, true);
        if (!is_array($decoded) && preg_match('/\{.*\}/s', $text, $m)) $decoded = json_decode($m[0], true);
        if (!is_array($decoded)) return null;
        if (isset($decoded['title'], $decoded['sections'])) return $this->normalizeStructured($decoded);
        if (isset($decoded['judul'], $decoded['isi'])) {
            $isi = $decoded['isi'];
            if (is_string($isi)) $isi = preg_split('/\n\s*\n+/', trim($isi)) ?: [trim($isi)];
            $isi = array_values(array_filter(array_map(fn ($p) => trim((string) $p), is_array($isi) ? $isi : [])));
            return $this->normalizeStructured([
                'header_meta' => !empty($decoded['tanggal_kota']) ? ['tempat_tanggal' => $decoded['tanggal_kota']] : [],
                'title' => $decoded['judul'] ?? '',
                'recipient' => $decoded['penerima'] ?? '',
                'opening' => $decoded['pembuka'] ?? '',
                'sections' => [['heading' => '', 'body' => $isi]],
                'closing' => $decoded['penutup'] ?? '',
                'signatures' => [['label' => '', 'name' => $decoded['tanda_tangan'] ?? '']],
            ]);
        }
        return null;
    }

    public function extractFormFields(string $text, array $fields): array
    {
        $fieldMap = [];
        foreach ($fields as $field) {
            if (! is_array($field) || empty($field['name'])) continue;
            $fieldMap[(string) $field['name']] = $field;
        }

        if ($this->isConfigured() && $fieldMap !== []) {
            try {
                $properties = [];
                foreach ($fieldMap as $name => $field) {
                    $description = (string) ($field['label'] ?? $name);
                    $options = collect($field['options'] ?? [])->pluck('label')->filter()->values()->all();
                    if ($options !== []) $description .= '. Pilihan yang tersedia: '.implode(', ', $options);
                    $properties[$name] = ['type' => 'STRING', 'description' => $description];
                }

                $model = config('services.gemini.model', 'gemini-2.5-flash');
                $endpoint = rtrim((string) config('services.gemini.endpoint'), '/').'/'.$model.':generateContent';
                $prompt = "Ekstrak data dari hasil OCR dokumen berikut ke field form yang diberikan. Gunakan hanya informasi yang benar-benar tertulis; jangan menebak atau mengarang. Isi string kosong bila data tidak ditemukan. Untuk field pilihan, keluarkan salah satu nilai/label yang tersedia. Kembalikan JSON saja dengan key yang sama persis.\n\nField: ".json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\nTeks OCR:\n".Str::limit($text, 18000);
                $response = Http::timeout(25)
                    ->acceptJson()
                    ->withQueryParameters(['key' => config('services.gemini.key')])
                    ->post($endpoint, [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                        'generationConfig' => [
                            'temperature' => 0,
                            'maxOutputTokens' => 2048,
                            'responseMimeType' => 'application/json',
                            'responseSchema' => ['type' => 'OBJECT', 'properties' => $properties],
                        ],
                    ]);

                if ($response->successful()) {
                    $output = data_get($response->json(), 'candidates.0.content.parts.0.text');
                    $decoded = is_string($output) ? json_decode($output, true) : null;
                    if (! is_array($decoded) && is_string($output) && preg_match('/\{.*\}/s', $output, $match)) {
                        $decoded = json_decode($match[0], true);
                    }
                    if (is_array($decoded)) {
                        $result = [];
                        foreach ($fieldMap as $name => $field) {
                            $value = $decoded[$name] ?? null;
                            if (! is_string($value) || trim($value) === '') continue;
                            $value = trim($value);
                            if (($field['type'] ?? '') === 'select') {
                                $options = $field['options'] ?? [];
                                $option = collect($options)->first(fn ($item) => is_array($item)
                                    && (strcasecmp((string) ($item['value'] ?? ''), $value) === 0
                                        || strcasecmp((string) ($item['label'] ?? ''), $value) === 0));
                                if ($option) $value = (string) ($option['value'] ?? '');
                                elseif ($options !== []) continue;
                            }
                            if ($value !== '') $result[$name] = $value;
                        }
                        if ($result !== []) return ['fields' => $result, 'engine' => 'gemini'];
                    }
                }

                SystemErrorLog::record('warning', 'Gemini tidak menghasilkan pemetaan field OCR yang valid.', 'gemini', [
                    'status' => $response->status(),
                    'body' => Str::limit((string) $response->body(), 1000),
                ]);
            } catch (\Throwable $error) {
                SystemErrorLog::record('warning', 'Ekstraksi Gemini OCR gagal; fallback regex digunakan: '.$error->getMessage(), 'gemini');
            }
        }

        return ['fields' => $this->fallbackOcrFields($text, $fieldMap), 'engine' => 'regex-fallback'];
    }

    private function fallbackOcrFields(string $text, array $fields): array
    {
        $text = str_replace("\r", '', $text);
        $line = static function (string $pattern) use ($text): string {
            return preg_match($pattern, $text, $match) ? trim(preg_replace('/\s{2,}/', ' ', $match[1])) : '';
        };
        $nik = $line('/\b(?:NIK|Nomor\s+Induk\s+Kependudukan)\s*[:\-]?\s*(\d{16})\b/i');
        if ($nik === '' && preg_match('/\b\d{16}\b/', $text, $match)) $nik = $match[0];
        $name = $line('/\bNama(?:\s+Lengkap)?\s*[:\-]\s*([^\n]+)/i');
        $address = $line('/\bAlamat\s*[:\-]\s*([^\n]+)/i');
        $job = $line('/\bPekerjaan\s*[:\-]\s*([^\n]+)/i');
        $gender = $line('/\bJenis\s+Kelamin\s*[:\-]\s*(Laki[\s-]*laki|Perempuan|L|P)\b/i');
        $birth = $line('/\b(?:Tempat\s*\/\s*Tanggal\s+Lahir|Tempat\s*\/\s*Tgl\.?\s*Lahir|Tempat,?\s*Tanggal\s+Lahir|TTL)\s*[:\-]?\s*([^\n]+)/i');
        $birthParts = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $birth) ?: [])));
        $birthPlace = $line('/\bTempat\s+Lahir\s*[:\-]\s*([^\n]+)/i') ?: ($birthParts[0] ?? '');
        $birthDate = $line('/\bTanggal\s+Lahir\s*[:\-]\s*([^\n]+)/i') ?: ($birthParts[1] ?? '');
        if (preg_match('/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\b/', $birthDate, $match)) {
            $birthDate = sprintf('%04d-%02d-%02d', (int) $match[3], (int) $match[2], (int) $match[1]);
        }
        $sampleLetter = preg_match('/(?:perihal\s*:|kepada\s+yth|dengan\s+ini|mengajukan|surat\s+keterangan)/i', $text) === 1;
        $result = [];

        foreach ($fields as $nameKey => $field) {
            $key = Str::lower(Str::ascii($nameKey.' '.($field['label'] ?? '')));
            $value = '';
            if (preg_match('/\bnik\b|nomor induk kependudukan/', $key)) $value = $nik;
            elseif (preg_match('/jenis.?kelamin|gender/', $key)) $value = $gender;
            elseif (preg_match('/tempat.*(?:tanggal|tgl).*lahir|(^|\s)ttl($|\s)/', $key)) $value = trim($birthPlace.($birthDate !== '' ? ', '.$birthDate : ''));
            elseif (preg_match('/tempat.?lahir/', $key)) $value = $birthPlace;
            elseif (preg_match('/tanggal.?lahir|tgl.?lahir/', $key)) $value = $birthDate;
            elseif (preg_match('/alamat|address/', $key) && ! preg_match('/usaha|instansi|perusahaan|kantor/', $key)) $value = $address;
            elseif (preg_match('/pekerjaan|profesi|occupation/', $key)) $value = $job;
            elseif (preg_match('/nama|name/', $key) && ! preg_match('/instansi|perusahaan|usaha|organisasi|surat|jabatan/', $key)) $value = $name;
            elseif ($sampleLetter && preg_match('/keperluan|isi(?:_surat)?|catatan|deskripsi|maksud/', $key)) $value = trim($text);

            if ($value !== '' && ($field['type'] ?? '') === 'select' && ! empty($field['options'])) {
                $option = collect($field['options'])->first(fn ($item) => is_array($item)
                    && (strcasecmp((string) ($item['label'] ?? ''), $value) === 0
                        || strcasecmp((string) ($item['value'] ?? ''), $value) === 0));
                $value = $option ? (string) ($option['value'] ?? '') : '';
            }
            if ($value !== '') $result[$nameKey] = $value;
        }

        return $result;
    }

    private function normalizeStructured(array $d): ?array
    {
        $sections = [];
        foreach (($d['sections'] ?? []) as $s) {
            if (!is_array($s)) continue;
            $body = $s['body'] ?? $s['paragraphs'] ?? [];
            if (is_string($body)) $body = preg_split('/\n\s*\n+/', trim($body)) ?: [trim($body)];
            $body = array_values(array_filter(array_map(fn ($p) => trim((string) $p), is_array($body) ? $body : []), fn ($p) => $p !== ''));
            if ($body === []) continue;
            $sections[] = ['heading' => trim((string) ($s['heading'] ?? '')), 'body' => $body];
        }
        if ($sections === [] && trim((string) ($d['opening'] ?? '')) === '' && trim((string) ($d['closing'] ?? ''))) return null;

        $sigs = [];
        foreach (($d['signatures'] ?? []) as $sig) {
            if (is_string($sig)) { $sigs[] = ['label' => '', 'name' => trim($sig)]; continue; }
            if (is_array($sig)) {
                $name = trim((string) ($sig['name'] ?? ''));
                $label = trim((string) ($sig['label'] ?? ''));
                if ($name !== '' || $label !== '') $sigs[] = ['label' => $label, 'name' => $name];
            }
        }
        $meta = [];
        foreach (['tempat_tanggal', 'hal', 'lampiran', 'perihal'] as $k) {
            $v = trim((string) (data_get($d, "header_meta.$k") ?? ''));
            if ($v !== '') $meta[$k] = $v;
        }
        return [
            'header_meta' => $meta,
            'title' => trim((string) ($d['title'] ?? 'SURAT')),
            'recipient' => trim((string) ($d['recipient'] ?? '')),
            'opening' => trim((string) ($d['opening'] ?? '')),
            'sections' => $sections,
            'closing' => trim((string) ($d['closing'] ?? '')),
            'signatures' => $sigs,
        ];
    }

    /* ===================== SKELETONS ===================== */

    private function buildSkeleton(TemplateSurat $template, array $data, string $toneStyle, array $kopData): array
    {
        $n = Str::lower($template->nama_surat);
        $isEn = $toneStyle === 'inggris';
        $ctx = $this->ctx($data, $isEn);

        if (str_contains($n, 'lamaran')) return $this->skeletonLamaran($ctx, $isEn);
        if (str_contains($n, 'magang') || str_contains($n, 'praktik kerja')) return $this->skeletonMagang($ctx, $isEn);
        if (str_contains($n, 'penawaran') || str_contains($n, 'kerja sama') || str_contains($n, 'kerjasama') || str_contains($n, 'umkm')) return $this->skeletonPenawaran($ctx, $isEn);
        if (str_contains($n, 'sewa') || str_contains($n, 'perjanjian')) return $this->skeletonSewa($ctx, $isEn);
        if (str_contains($n, 'domisili') || str_contains($n, 'rt') || str_contains($n, 'pengantar')) return $this->skeletonDomisili($ctx, $isEn);
        return $this->skeletonGeneric($template, $ctx, $isEn);
    }

    private function ctx(array $d, bool $en): array
    {
        $kota = $this->v($d, ['kota']);
        $tgl = $this->v($d, ['tanggal']);
        $tglLabel = $tgl !== '' ? ($en ? Carbon::parse($tgl)->format('F d, Y') : Carbon::parse($tgl)->locale('id')->translatedFormat('d F Y')) : '';
        $tempatTanggal = trim($kota !== '' && $tglLabel !== '' ? "{$kota}, {$tglLabel}" : ($tglLabel ?: $kota));
        return [
            'nama' => $this->v($d, ['nama_pengirim', 'nama']),
            'nik' => $this->v($d, ['nik', 'nik_pemilik']),
            'email' => $this->v($d, ['email_pengirim', 'email']),
            'telepon' => $this->v($d, ['telepon_pengirim', 'telepon']),
            'alamat' => $this->v($d, ['alamat_pengirim', 'alamat']),
            'kota' => $kota,
            'tanggal' => $tgl,
            'tempat_tanggal' => $tempatTanggal,
            'tujuan' => $this->v($d, ['penerima_nama', 'tujuan']),
            'perusahaan' => $this->v($d, ['perusahaan_tujuan']),
            'posisi' => $this->v($d, ['posisi_dilamar']),
            'pendidikan' => $this->v($d, ['pendidikan_terakhir']),
            'pengalaman' => $this->v($d, ['pengalaman_kerja']),
            'keahlian' => $this->v($d, ['keahlian_utama']),
            'sumber' => $this->v($d, ['sumber_lowongan']),
            'lampiran_input' => $this->v($d, ['lampiran']),
            // sewa
            'nama_penyewa' => $this->v($d, ['nama_penyewa']),
            'nik_penyewa' => $this->v($d, ['nik_penyewa']),
            'alamat_properti' => $this->v($d, ['alamat_properti', 'objek_sewa']),
            'durasi_sewa' => $this->v($d, ['durasi_sewa']),
            'harga_sewa' => $this->v($d, ['harga_sewa']),
            'tanggal_mulai' => $this->v($d, ['tanggal_mulai']),
            'tujuan_sewa' => $this->v($d, ['tujuan_sewa']),
            'ketentuan_tambahan' => $this->v($d, ['detail_tambahan', 'ketentuan_tambahan']),
            // domisili
            'tempat_lahir' => $this->v($d, ['tempat_lahir']),
            'tanggal_lahir' => $this->v($d, ['tanggal_lahir']),
            'jenis_kelamin' => $this->v($d, ['jenis_kelamin']),
            'pekerjaan' => $this->v($d, ['pekerjaan']),
            'rt_rw' => $this->v($d, ['rt_rw']),
            'kelurahan_desa' => $this->v($d, ['kelurahan_desa']),
            'kecamatan' => $this->v($d, ['kecamatan']),
            'keperluan' => $this->v($d, ['keperluan']),
            // magang
            'institusi' => $this->v($d, ['institusi_pendidikan', 'institusi']),
            'jurusan' => $this->v($d, ['jurusan']),
            'semester' => $this->v($d, ['semester']),
            'posisi_magang' => $this->v($d, ['posisi_magang', 'posisi']),
            'durasi_magang' => $this->v($d, ['durasi_magang', 'durasi']),
            // penawaran / umkm
            'nama_usaha' => $this->v($d, ['nama_usaha', 'usaha']),
            'bidang_usaha' => $this->v($d, ['bidang_usaha', 'bidang']),
            'alamat_usaha' => $this->v($d, ['alamat_usaha']),
            'jenis_kerjasama' => $this->v($d, ['jenis_kerjasama', 'jenis_kerja_sama']),
            'penawaran' => $this->v($d, ['penawaran', 'detail_penawaran']),
            'durasi_kerjasama' => $this->v($d, ['durasi_kerjasama', 'durasi_kerja_sama']),
        ];
    }

    private function skeletonLamaran(array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];
        $meta['perihal'] = $en ? 'Job Application' : 'Lamaran Pekerjaan';
        if ($c['posisi'] !== '') $meta['hal'] = ($en ? 'Application - ' : 'Lamaran - ').$c['posisi'];
        $lampiran = $this->v(['lampiran' => $c['lampiran_input']], ['lampiran']);
        if ($lampiran !== '') $meta['lampiran'] = $lampiran;

        $recipient = trim(implode("\n", array_filter([$c['tujuan'], $c['perusahaan']], fn ($v) => $v !== '')));
        $biodata = [];
        if ($c['nama'] !== '') $biodata[] = ($en ? 'Name' : 'Nama').': '.$c['nama'];
        $contact = implode(' / ', array_filter([$c['email'], $c['telepon']], fn ($v) => $v !== ''));
        if ($contact !== '') $biodata[] = ($en ? 'Contact' : 'Kontak').': '.$contact;
        if ($c['pendidikan'] !== '') $biodata[] = ($en ? 'Latest Education' : 'Pendidikan Terakhir').': '.$c['pendidikan'];
        if ($c['posisi'] !== '') $biodata[] = ($en ? 'Applied Position' : 'Posisi Dilamar').': '.$c['posisi'];

        $sections = [];
        $sections[] = [
            'id' => 'pembuka_isi',
            'heading' => '',
            'body' => [$en
                ? 'I respectfully submit my application'.($c['posisi'] !== '' ? " for the {$c['posisi']} position" : '').($c['perusahaan'] !== '' ? " at {$c['perusahaan']}" : '').'.'
                : 'Saya dengan hormat mengajukan lamaran pekerjaan'.($c['posisi'] !== '' ? " untuk posisi {$c['posisi']}" : '').($c['perusahaan'] !== '' ? " di {$c['perusahaan']}" : '').'.'],
            'ai' => true,
            'ai_instruction' => 'Tuliskan paragraf pembuka lamaran kerja yang ringkas dan profesional. Gunakan hanya data yang ada. Jangan mengarang sumber lowongan jika tidak diberikan.',
        ];
        if ($biodata !== []) {
            $sections[] = ['id' => 'biodata', 'heading' => $en ? 'Applicant Information' : 'Data Pelamar', 'body' => [implode("\n", $biodata)], 'ai' => false];
        }
        $qual = [];
        if ($c['pengalaman'] !== '') $qual[] = ($en ? 'Work Experience: ' : 'Pengalaman Kerja: ').$c['pengalaman'];
        if ($c['keahlian'] !== '') $qual[] = ($en ? 'Key Skills: ' : 'Keahlian Utama: ').$c['keahlian'];
        if ($c['sumber'] !== '') $qual[] = ($en ? 'Vacancy Source: ' : 'Sumber Lowongan: ').$c['sumber'];
        if ($qual !== []) {
            $sections[] = ['id' => 'kualifikasi', 'heading' => $en ? 'Qualifications' : 'Kualifikasi', 'body' => [implode("\n\n", $qual)], 'ai' => true,
                'ai_instruction' => 'Rapikan penyajian kualifikasi berdasarkan data pengalaman/keahlian/sumber yang diberikan. Jangan menambah pengalaman, prestasi, atau sertifikat yang tidak ada.'];
        }
        if ($lampiran !== '') {
            $sections[] = ['id' => 'lampiran', 'heading' => $en ? 'Attachments' : 'Lampiran', 'body' => [$lampiran], 'ai' => false];
        }

        return [
            'header_meta' => $meta,
            'title' => $en ? 'JOB APPLICATION LETTER' : 'SURAT LAMARAN KERJA',
            'recipient' => $recipient,
            'opening' => $en ? 'Dear Sir/Madam,' : 'Dengan hormat,',
            'sections' => $sections,
            'closing' => $en ? 'Thank you for your kind consideration. I am available for further discussion at your convenience.' : 'Demikian surat lamaran ini saya sampaikan. Atas perhatian Bapak/Ibu, saya ucapkan terima kasih.',
            'closing_ai' => true,
            'closing_ai_instruction' => 'Tuliskan penutup lamaran yang sopan dan profesional, singkat. Jangan menjanjikan hal yang tidak ada di data.',
            'signatures' => [['label' => $en ? 'Sincerely,' : 'Hormat saya,', 'name' => $c['nama']]],
        ];
    }

    private function skeletonMagang(array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];
        $meta['perihal'] = $en ? 'Internship Application' : 'Permohonan Magang / Praktik Kerja Industri';

        $recipient = trim(implode("\n", array_filter([$c['tujuan'], $c['perusahaan']], fn ($v) => $v !== '')));

        $identitas = [];
        if ($c['nama'] !== '') $identitas[] = ($en ? 'Name' : 'Nama').': '.$c['nama'];
        if ($c['nik'] !== '') $identitas[] = 'NIK: '.$c['nik'];
        if ($c['institusi'] !== '') $identitas[] = ($en ? 'Institution' : 'Institusi Pendidikan').': '.$c['institusi'];
        if ($c['jurusan'] !== '') $identitas[] = ($en ? 'Study Program' : 'Jurusan/Program Studi').': '.$c['jurusan'];
        if ($c['semester'] !== '') $identitas[] = ($en ? 'Semester' : 'Semester').': '.$c['semester'];
        $kontak = implode(' / ', array_filter([$c['email'], $c['telepon']], fn ($v) => $v !== ''));
        if ($kontak !== '') $identitas[] = ($en ? 'Contact' : 'Kontak').': '.$kontak;

        $sections = [];
        if ($identitas !== []) {
            $sections[] = ['id' => 'identitas', 'heading' => $en ? 'Applicant Information' : 'Data Pemohon', 'body' => [implode("\n", $identitas)], 'ai' => false];
        }

        $maksud = [];
        if ($c['posisi_magang'] !== '' || $c['perusahaan'] !== '') {
            $maksud[] = $en
                ? 'I hereby submit an application for an internship'.($c['posisi_magang'] !== '' ? " in the {$c['posisi_magang']} field" : '').($c['perusahaan'] !== '' ? " at {$c['perusahaan']}" : '').'.'
                : 'Saya mengajukan permohonan magang/praktik kerja industri'.($c['posisi_magang'] !== '' ? " pada bidang {$c['posisi_magang']}" : '').($c['perusahaan'] !== '' ? " di {$c['perusahaan']}" : '').'.';
        }
        if ($c['durasi_magang'] !== '') $maksud[] = ($en ? 'Proposed internship duration: ' : 'Rencana durasi magang: ').$c['durasi_magang'].'.';
        if ($c['tanggal_mulai'] !== '') $maksud[] = ($en ? 'Proposed start date: ' : 'Rencana tanggal mulai: ').$c['tanggal_mulai'].'.';
        if ($maksud !== []) {
            $sections[] = ['id' => 'maksud', 'heading' => $en ? 'Purpose of Application' : 'Maksud Permohonan', 'body' => $maksud, 'ai' => true,
                'ai_instruction' => 'Rapikan paragraf maksud permohonan magang sesuai data. Jangan mengarang fasilitas, tunjangan, atau nama pejabat perusahaan.'];
        }

        $lampiran = $this->v(['lampiran' => $c['lampiran_input']], ['lampiran']);
        if ($lampiran !== '') {
            $sections[] = ['id' => 'lampiran', 'heading' => $en ? 'Attachments' : 'Lampiran', 'body' => [$lampiran], 'ai' => false];
        }

        return [
            'header_meta' => $meta,
            'title' => $en ? 'INTERNSHIP APPLICATION LETTER' : 'SURAT PERMOHONAN MAGANG INDUSTRI',
            'recipient' => $recipient,
            'opening' => $en ? 'Dear Sir/Madam,' : 'Dengan hormat,',
            'sections' => $sections,
            'closing' => $en
                ? 'I sincerely hope for your consideration and the opportunity to learn at your company. Thank you for your attention.'
                : 'Besar harapan saya permohonan ini dapat diterima. Atas perhatian dan kesempatan yang diberikan, saya ucapkan terima kasih.',
            'closing_ai' => true,
            'closing_ai_instruction' => 'Tuliskan penutup permohonan magang yang sopan dan singkat. Jangan menjanjikan hal yang tidak ada pada data.',
            'signatures' => [['label' => $en ? 'Sincerely,' : 'Hormat saya,', 'name' => $c['nama']]],
        ];
    }

    private function skeletonPenawaran(array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];
        $meta['perihal'] = $en ? 'Business Cooperation Offer' : 'Penawaran Kerja Sama';

        $recipient = trim(implode("\n", array_filter([$c['tujuan'], $c['perusahaan']], fn ($v) => $v !== '')));

        $sections = [];

        $profil = [];
        if ($c['nama_usaha'] !== '') $profil[] = ($en ? 'Business Name' : 'Nama Usaha').': '.$c['nama_usaha'];
        if ($c['bidang_usaha'] !== '') $profil[] = ($en ? 'Business Field' : 'Bidang Usaha').': '.$c['bidang_usaha'];
        if ($c['alamat_usaha'] !== '') $profil[] = ($en ? 'Business Address' : 'Alamat Usaha').': '.$c['alamat_usaha'];
        $kontak = implode(' / ', array_filter([$c['telepon'], $c['email']], fn ($v) => $v !== ''));
        if ($kontak !== '') $profil[] = ($en ? 'Contact' : 'Kontak').': '.$kontak;
        if ($c['nama'] !== '') $profil[] = ($en ? 'Person in Charge' : 'Penanggung Jawab').': '.$c['nama'];
        if ($profil !== []) {
            $sections[] = ['id' => 'profil_usaha', 'heading' => $en ? 'Business Profile' : 'Profil Usaha', 'body' => [implode("\n", $profil)], 'ai' => false];
        }

        $penawaran = [];
        if ($c['jenis_kerjasama'] !== '') $penawaran[] = ($en ? 'Type of cooperation: ' : 'Jenis kerja sama: ').$c['jenis_kerjasama'].'.';
        if ($c['penawaran'] !== '') $penawaran[] = $c['penawaran'];
        if ($c['durasi_kerjasama'] !== '') $penawaran[] = ($en ? 'Proposed cooperation duration: ' : 'Rencana durasi kerja sama: ').$c['durasi_kerjasama'].'.';
        if ($penawaran !== []) {
            $sections[] = ['id' => 'penawaran', 'heading' => $en ? 'Cooperation Offer' : 'Penawaran Kerja Sama', 'body' => $penawaran, 'ai' => true,
                'ai_instruction' => 'Rapikan detail penawaran kerja sama berdasarkan data produk/jasa, keunggulan, dan harga yang diberikan. Jangan mengarang harga, diskon, sertifikasi, atau jumlah yang tidak disebutkan.'];
        }

        $lampiran = $this->v(['lampiran' => $c['lampiran_input']], ['lampiran']);
        if ($lampiran !== '') {
            $sections[] = ['id' => 'lampiran', 'heading' => $en ? 'Attachments' : 'Lampiran', 'body' => [$lampiran], 'ai' => false];
        }

        return [
            'header_meta' => $meta,
            'title' => $en ? 'BUSINESS COOPERATION OFFER' : 'SURAT PENAWARAN KERJA SAMA',
            'recipient' => $recipient,
            'opening' => $en
                ? 'We hereby submit a business cooperation offer to your esteemed company.'
                : 'Dengan hormat, kami menyampaikan penawaran kerja sama usaha kepada Bapak/Ibu.',
            'sections' => $sections,
            'closing' => $en
                ? 'We look forward to a mutually beneficial cooperation. Thank you for your attention.'
                : 'Besar harapan kami penawaran ini mendapat tanggapan positif. Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.',
            'closing_ai' => true,
            'closing_ai_instruction' => 'Tuliskan penutup penawaran kerja sama yang persuasif, sopan, dan singkat. Jangan menambah janji atau angka yang tidak ada.',
            'signatures' => [['label' => $en ? 'Sincerely,' : 'Hormat kami,', 'name' => trim($c['nama'].($c['nama_usaha'] !== '' ? "\n".$c['nama_usaha'] : ''))]],
        ];
    }

    private function skeletonSewa(array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];

        $p1 = $c['nama'].($c['nik'] !== '' ? ($en ? " (ID: {$c['nik']})" : " (NIK: {$c['nik']})") : '');
        $p2 = $c['nama_penyewa'].($c['nik_penyewa'] !== '' ? ($en ? " (ID: {$c['nik_penyewa']})" : " (NIK: {$c['nik_penyewa']})") : '');

        $sections = [];
        $pihakBody = [];
        if ($p1 !== '') $pihakBody[] = ($en ? 'Party One (Owner): ' : 'Pihak Pertama (Pemilik): ').$p1;
        if ($p2 !== '') $pihakBody[] = ($en ? 'Party Two (Tenant): ' : 'Pihak Kedua (Penyewa): ').$p2;
        if ($pihakBody !== []) $sections[] = ['id' => 'pihak', 'heading' => $en ? 'Article 1 - Parties' : 'Pasal 1 - Para Pihak', 'body' => $pihakBody, 'ai' => false];

        $objBody = [];
        if ($c['alamat_properti'] !== '') $objBody[] = ($en ? 'Lease object address: ' : 'Alamat objek sewa: ').$c['alamat_properti'];
        if ($c['tujuan_sewa'] !== '') $objBody[] = ($en ? 'Usage purpose: ' : 'Tujuan penggunaan: ').$c['tujuan_sewa'];
        if ($objBody !== []) $sections[] = ['id' => 'objek', 'heading' => $en ? 'Article 2 - Lease Object' : 'Pasal 2 - Objek Sewa', 'body' => $objBody, 'ai' => false];

        $termBody = [];
        if ($c['durasi_sewa'] !== '') $termBody[] = ($en ? 'Lease duration: ' : 'Jangka waktu sewa: ').$c['durasi_sewa'];
        if ($c['tanggal_mulai'] !== '') $termBody[] = ($en ? 'Start date: ' : 'Tanggal mulai: ').$c['tanggal_mulai'];
        if ($c['harga_sewa'] !== '') $termBody[] = ($en ? 'Rental fee: ' : 'Biaya sewa: ').$c['harga_sewa'];
        if ($termBody !== []) $sections[] = ['id' => 'jangka', 'heading' => $en ? 'Article 3 - Duration and Fee' : 'Pasal 3 - Jangka Waktu dan Biaya', 'body' => $termBody, 'ai' => false];

        if ($c['ketentuan_tambahan'] !== '') {
            $sections[] = ['id' => 'ketentuan', 'heading' => $en ? 'Article 4 - Additional Terms' : 'Pasal 4 - Ketentuan Tambahan', 'body' => [$c['ketentuan_tambahan']], 'ai' => true,
                'ai_instruction' => 'Rapikan ketentuan tambahan menjadi kalimat pasal yang jelas. Jangan menambah pasal, denda, saksi, atau ketentuan yang tidak disebutkan pengguna.'];
        }

        return [
            'header_meta' => $meta,
            'title' => $en ? 'LEASE AGREEMENT' : 'SURAT PERJANJIAN SEWA',
            'recipient' => '',
            'opening' => $en ? 'This lease agreement is made by and between the undersigned parties:' : 'Perjanjian sewa ini dibuat oleh para pihak yang bertanda tangan di bawah ini:',
            'sections' => $sections,
            'closing' => $en ? 'This agreement is executed truthfully and agreed upon by both parties.' : 'Demikian perjanjian ini dibuat dengan sebenarnya dan disepakati oleh kedua belah pihak untuk dipatuhi bersama.',
            'closing_ai' => false,
            'signatures' => array_values(array_filter([
                $c['nama'] !== '' ? ['label' => $en ? 'Party One' : 'Pihak Pertama', 'name' => $c['nama']] : null,
                $c['nama_penyewa'] !== '' ? ['label' => $en ? 'Party Two' : 'Pihak Kedua', 'name' => $c['nama_penyewa']] : null,
            ])),
        ];
    }

    private function skeletonDomisili(array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];

        $ident = [];
        if ($c['nama'] !== '') $ident[] = ($en ? 'Name' : 'Nama').': '.$c['nama'];
        if ($c['nik'] !== '') $ident[] = ($en ? 'ID Number (NIK)' : 'NIK').': '.$c['nik'];
        $ttl = trim($c['tempat_lahir'].($c['tanggal_lahir'] !== '' ? ', '.$c['tanggal_lahir'] : ''), ', ');
        if ($ttl !== '') $ident[] = ($en ? 'Place/Date of Birth' : 'Tempat/Tanggal Lahir').': '.$ttl;
        if ($c['jenis_kelamin'] !== '') $ident[] = ($en ? 'Gender' : 'Jenis Kelamin').': '.$c['jenis_kelamin'];
        if ($c['pekerjaan'] !== '') $ident[] = ($en ? 'Occupation' : 'Pekerjaan').': '.$c['pekerjaan'];
        $addr = array_filter([$c['alamat'], $c['rt_rw'] !== '' ? 'RT/RW '.$c['rt_rw'] : '', $c['kelurahan_desa'] !== '' ? ($en ? 'Sub-district ' : 'Kel./Desa ').$c['kelurahan_desa'] : '', $c['kecamatan'] !== '' ? ($en ? 'District ' : 'Kecamatan ').$c['kecamatan'] : '', $c['kota']], fn ($v) => $v !== '');
        if ($addr !== []) $ident[] = ($en ? 'Address' : 'Alamat').': '.implode(', ', $addr);

        $sections = [];
        if ($ident !== []) $sections[] = ['id' => 'identitas', 'heading' => $en ? 'Applicant Identity' : 'Identitas Pemohon', 'body' => [implode("\n", $ident)], 'ai' => false];
        if ($c['keperluan'] !== '' || $c['nama'] !== '') {
            $stmt = $en
                ? 'The above-named person is confirmed to reside at the stated address'.($c['keperluan'] !== '' ? " for the purpose of: {$c['keperluan']}." : '.')
                : 'Nama tersebut di atas benar berdomisili di alamat yang tercantum'.($c['keperluan'] !== '' ? " dan surat ini dibuat untuk keperluan: {$c['keperluan']}." : '.');
            $sections[] = ['id' => 'keterangan', 'heading' => $en ? 'Statement' : 'Keterangan', 'body' => [$stmt], 'ai' => true,
                'ai_instruction' => 'Rapikan kalimat keterangan domisili/pengantar sesuai keperluan yang diinput. Jangan mengarang nama pejabat, nomor surat, atau masa berlaku.'];
        }

        return [
            'header_meta' => $meta,
            'title' => $en ? 'DOMICILE STATEMENT LETTER' : 'SURAT KETERANGAN DOMISILI',
            'recipient' => '',
            'opening' => $en ? 'The undersigned hereby certifies that:' : 'Yang bertanda tangan di bawah ini menerangkan bahwa:',
            'sections' => $sections,
            'closing' => $en ? 'This statement is issued truthfully to be used for its intended purpose.' : 'Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.',
            'closing_ai' => false,
            'signatures' => [['label' => $en ? 'Authorized Official,' : 'Pejabat Berwenang,', 'name' => '(............................)']],
        ];
    }

    private function skeletonGeneric(TemplateSurat $template, array $c, bool $en): array
    {
        $meta = [];
        if ($c['tempat_tanggal'] !== '') $meta['tempat_tanggal'] = $c['tempat_tanggal'];
        $body = [];
        if ($c['keperluan'] !== '') $body[] = ($en ? 'Purpose: ' : 'Keperluan: ').$c['keperluan'];
        return [
            'header_meta' => $meta,
            'title' => mb_strtoupper($template->nama_surat),
            'recipient' => $c['tujuan'],
            'opening' => $en ? 'Dear Sir/Madam,' : 'Dengan hormat,',
            'sections' => $body !== [] ? [['id' => 'isi', 'heading' => '', 'body' => $body, 'ai' => true, 'ai_instruction' => 'Rapikan isi surat berdasarkan keperluan. Jangan mengarang fakta.']] : [],
            'closing' => $en ? 'Thank you for your attention.' : 'Demikian surat ini disampaikan. Atas perhatian Bapak/Ibu, kami ucapkan terima kasih.',
            'closing_ai' => false,
            'signatures' => [['label' => $en ? 'Sincerely,' : 'Hormat saya,', 'name' => $c['nama']]],
        ];
    }

    /* ===================== AI SLOT FILLING ===================== */

    private function collectAiSlots(array $skeleton): array
    {
        $slots = [];
        foreach (($skeleton['sections'] ?? []) as $sec) {
            if (!empty($sec['ai']) && !empty($sec['id'])) {
                $slots[] = ['key' => 'section:'.$sec['id'], 'instruction' => $sec['ai_instruction'] ?? 'Rapikan teks bagian ini.', 'default' => $sec['body'] ?? []];
            }
        }
        if (!empty($skeleton['closing_ai'])) {
            $slots[] = ['key' => 'closing', 'instruction' => $skeleton['closing_ai_instruction'] ?? 'Rapikan kalimat penutup.', 'default' => [$skeleton['closing'] ?? '']];
        }
        return $slots;
    }

    private function slotResponseSchema(array $slots): array
    {
        $props = [];
        $required = [];
        foreach ($slots as $slot) {
            $key = $slot['key'];
            $props[$key] = ['type' => 'ARRAY', 'items' => ['type' => 'STRING']];
            $required[] = $key;
        }
        return ['type' => 'OBJECT', 'properties' => $props, 'required' => $required];
    }

    private function buildPrompt(TemplateSurat $template, array $data, string $toneStyle, array $kopData, array $skeleton, array $aiSlots): string
    {
        $isEn = $toneStyle === 'inggris';
        $tone = match ($toneStyle) {
            'modern' => 'modern, jelas, ramah namun tetap profesional (Bahasa Indonesia)',
            'inggris' => 'formal, clear, professional business English',
            default => 'formal, baku, profesional (Bahasa Indonesia)',
        };
        $dataLines = [];
        foreach ($data as $k => $v) {
            if (is_string($v) && trim($v) !== '') $dataLines[] = "- {$k}: ".trim($v);
        }
        $kopLines = [];
        foreach ($kopData as $k => $v) {
            if (is_string($v) && trim($v) !== '') $kopLines[] = "- {$k}: ".trim($v);
        }
        $slotDesc = [];
        foreach ($aiSlots as $slot) {
            $slotDesc[] = "- {$slot['key']}: {$slot['instruction']} Default/isi saat ini: ".json_encode($slot['default'], JSON_UNESCAPED_UNICODE);
        }

        $lang = $isEn ? 'Write in English. Keep names, NIK, addresses, dates, and amounts exactly as provided.' : 'Tulis dalam Bahasa Indonesia baku yang baik dan benar.';
        $typeRule = $this->typeRuleText($template->nama_surat, $isEn);

        return trim(
            "SYSTEM INSTRUCTION:\n"
            ."Anda adalah asisten pengisi teks surat resmi. Struktur surat SUDAH DITETAPKAN. Anda HANYA mengisi/merapikan teks slot yang diminta.\n\n"
            ."ATURAN KETAT (WAJIB):\n"
            ."- Gunakan HANYA data_pengguna dan kop_data yang diberikan.\n"
            ."- DILARANG mengarang pengalaman kerja, prestasi, nominal, tanggal, NIK, alamat, nomor surat, lampiran, saksi, pejabat, atau fakta lain.\n"
            ."- DILARANG menambah bagian/section baru di luar slot yang diminta.\n"
            ."- Jika data tidak ada, jangan tulis placeholder/keterangan kosong; buat kalimat netral singkat hanya dari data yang ada.\n\n"
            ."FORMAT BAKU JENIS SURAT:\n{$typeRule}\n\n"
            ."Gaya bahasa: {$tone}. {$lang}\n"
            ."Jenis surat: {$template->nama_surat}\n\n"
            ."data_pengguna:\n".($dataLines ? implode("\n", $dataLines) : '- [KOSONG]')."\n\n"
            ."kop_data:\n".($kopLines ? implode("\n", $kopLines) : '- [TIDAK ADA]')."\n\n"
            ."SLOT YANG HARUS DIISI (JSON):\n".implode("\n", $slotDesc)."\n\n"
            ."OUTPUT WAJIB: HANYA JSON valid object dengan key persis slot di atas, setiap value adalah array string paragraf. Tanpa markdown/penjelasan."
        );
    }

    private function typeRuleText(string $nama, bool $en): string
    {
        $n = Str::lower($nama);
        if (str_contains($n, 'lamaran')) return $en
            ? '- Job Application: place/date, Subject, Recipient, opening, applicant biodata & position, attachments only if provided, polite closing, signature. No invented experience/achievements.'
            : '- Surat Lamaran Kerja: tempat/tanggal jika ada, Hal, Kepada Yth., pembuka ringkas, biodata & posisi dilamar, daftar lampiran sesuai input, penutup sopan, tanda tangan. Jangan mengarang pengalaman/prestasi/lampiran.';
        if (str_contains($n, 'magang') || str_contains($n, 'praktik kerja')) return $en
            ? '- Internship Application: place/date, Subject, Recipient, opening, applicant identity & study program, purpose/position/duration, attachments only if provided, polite closing, signature. No invented benefits/officials.'
            : '- Surat Permohonan Magang: tempat/tanggal jika ada, Perihal, Kepada Yth., pembuka, identitas pemohon & program studi, maksud/posisi/durasi magang, lampiran sesuai input, penutup sopan, tanda tangan. Jangan mengarang tunjangan/nama pejabat.';
        if (str_contains($n, 'penawaran') || str_contains($n, 'kerja sama') || str_contains($n, 'kerjasama') || str_contains($n, 'umkm')) return $en
            ? '- Business Cooperation Offer: place/date, Subject, Recipient, opening, business profile, offer details/duration from input, attachments if provided, polite closing, signature. No invented prices/discounts/certifications.'
            : '- Surat Penawaran Kerja Sama UMKM: tempat/tanggal, Perihal, Kepada Yth., pembuka, profil usaha, detail penawaran/jenis/durasi kerja sama sesuai input, lampiran, penutup persuasif, tanda tangan. Jangan mengarang harga/diskon/sertifikasi.';
        if (str_contains($n, 'sewa') || str_contains($n, 'perjanjian')) return $en
            ? '- Lease Agreement: title, Party One & Two identity, structured articles for object/duration/fee/additional terms from input, closing, signature blocks. No invented terms/witnesses.'
            : '- Surat Perjanjian Sewa: judul, identitas Pihak Pertama & Kedua, pasal-pasal objek sewa/jangka waktu/biaya/ketentuan tambahan sesuai input, penutup, blok tanda tangan. Jangan mengarang nominal/pasal/saksi.';
        if (str_contains($n, 'domisili') || str_contains($n, 'rt') || str_contains($n, 'pengantar')) return $en
            ? '- Domicile/RT-RW: title, applicant data, statement per stated purpose, closing, signature block. No invented official names/numbers.'
            : '- Surat Keterangan Domisili/Pengantar RT-RW: judul, data pemohon, isi keterangan sesuai keperluan, penutup, blok tanda tangan. Jangan mengarang nama pejabat/nomor surat.';
        return '- Gunakan format surat resmi baku sesuai jenis surat dan data input.';
    }

    private function extractSlotFill(string $text, array $aiSlots): ?array
    {
        $text = trim($text);
        if ($text === '') return null;
        $decoded = json_decode($text, true);
        if (!is_array($decoded) && preg_match('/\{.*\}/s', $text, $m)) $decoded = json_decode($m[0], true);
        if (!is_array($decoded)) return null;

        $out = [];
        foreach ($aiSlots as $slot) {
            $key = $slot['key'];
            if (!array_key_exists($key, $decoded)) continue;
            $val = $decoded[$key];
            if (is_string($val)) $val = preg_split('/\n\s*\n+/', trim($val)) ?: [trim($val)];
            if (!is_array($val)) continue;
            $val = array_values(array_filter(array_map(fn ($p) => trim((string) $p), $val), fn ($p) => $p !== ''));
            if ($val !== []) $out[$key] = $val;
        }
        return $out !== [] ? $out : null;
    }

    private function applySlotsToSkeleton(array $skeleton, array $filled): array
    {
        $sections = [];
        foreach (($skeleton['sections'] ?? []) as $sec) {
            $id = $sec['id'] ?? '';
            $body = $sec['body'] ?? [];
            if (!empty($sec['ai']) && $id !== '' && isset($filled['section:'.$id])) {
                $body = $filled['section:'.$id];
            }
            $body = array_values(array_filter(array_map(fn ($p) => trim((string) $p), is_array($body) ? $body : []), fn ($p) => $p !== ''));
            if ($body === []) continue; // omit empty sections
            $sections[] = ['heading' => trim((string) ($sec['heading'] ?? '')), 'body' => $body];
        }

        $closing = trim((string) ($skeleton['closing'] ?? ''));
        if (!empty($skeleton['closing_ai']) && isset($filled['closing'])) {
            $closing = trim(implode("\n\n", $filled['closing']));
        }

        $meta = [];
        foreach (($skeleton['header_meta'] ?? []) as $k => $v) {
            $v = trim((string) $v);
            if ($v !== '') $meta[$k] = $v;
        }

        $sigs = [];
        foreach (($skeleton['signatures'] ?? []) as $sig) {
            $name = trim((string) ($sig['name'] ?? ''));
            $label = trim((string) ($sig['label'] ?? ''));
            if ($name !== '' || $label !== '') $sigs[] = ['label' => $label, 'name' => $name];
        }

        return [
            'header_meta' => $meta,
            'title' => trim((string) ($skeleton['title'] ?? 'SURAT')),
            'recipient' => trim((string) ($skeleton['recipient'] ?? '')),
            'opening' => trim((string) ($skeleton['opening'] ?? '')),
            'sections' => $sections,
            'closing' => $closing,
            'signatures' => $sigs,
        ];
    }

    /* ===================== RENDER ===================== */

    public function renderStructured(array $s, array $kopData = []): string
    {
        $lines = [];
        $kop = array_filter($kopData, fn ($v) => is_string($v) && trim($v) !== '');
        if ($kop !== []) {
            foreach (['nama_instansi', 'alamat_instansi', 'telepon', 'email'] as $k) {
                if (!empty($kop[$k])) $lines[] = trim((string) $kop[$k]);
            }
            $lines[] = str_repeat('=', 56);
            $lines[] = '';
        }

        $title = trim((string) ($s['title'] ?? ''));
        if ($title !== '') { $lines[] = mb_strtoupper($title); $lines[] = ''; }

        $meta = $s['header_meta'] ?? [];
        if (!empty($meta['tempat_tanggal'])) $lines[] = $meta['tempat_tanggal'];
        foreach (['hal' => 'Hal', 'lampiran' => 'Lampiran', 'perihal' => 'Perihal'] as $k => $label) {
            if (!empty($meta[$k])) $lines[] = "{$label}: {$meta[$k]}";
        }
        if (!empty($meta)) $lines[] = '';

        $recipient = trim((string) ($s['recipient'] ?? ''));
        if ($recipient !== '') { $lines[] = 'Kepada Yth.'; $lines[] = $recipient; $lines[] = ''; }

        $opening = trim((string) ($s['opening'] ?? ''));
        if ($opening !== '') { $lines[] = $opening; $lines[] = ''; }

        foreach (($s['sections'] ?? []) as $sec) {
            $heading = trim((string) ($sec['heading'] ?? ''));
            if ($heading !== '') $lines[] = $heading;
            foreach (($sec['body'] ?? []) as $p) { $p = trim((string) $p); if ($p !== '') { $lines[] = $p; $lines[] = ''; } }
        }

        $closing = trim((string) ($s['closing'] ?? ''));
        if ($closing !== '') { $lines[] = $closing; $lines[] = ''; }

        $sigs = array_values(array_filter($s['signatures'] ?? [], fn ($s) => trim((string) ($s['name'] ?? '')) !== '' || trim((string) ($s['label'] ?? '')) !== ''));
        if (count($sigs) <= 1) {
            $sig = $sigs[0] ?? null;
            if ($sig) {
                if (!empty($sig['label'])) $lines[] = $sig['label'];
                $lines[] = ''; $lines[] = '';
                $lines[] = $sig['name'] ?? '';
            }
        } elseif (count($sigs) > 1) {
            $labels = []; $names = [];
            foreach ($sigs as $sig) { $labels[] = str_pad((string) ($sig['label'] ?? ''), 32); $names[] = str_pad((string) ($sig['name'] ?? ''), 32); }
            $lines[] = rtrim(implode('  ', $labels));
            $lines[] = ''; $lines[] = '';
            $lines[] = rtrim(implode('  ', $names));
        }

        return trim(implode("\n", array_map(fn ($l) => rtrim((string) $l), $lines)));
    }

    private function v(array $data, array $keys): string
    {
        foreach ($keys as $k) {
            $val = $data[$k] ?? null;
            if (is_string($val) && trim($val) !== '') return trim($val);
        }
        return '';
    }
}
