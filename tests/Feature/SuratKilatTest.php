<?php

namespace Tests\Feature;

use App\Models\Letter;
use App\Models\TemplateSurat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuratKilatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_are_available(): void
    {
        $this->get('/')->assertOk();
        $this->get(route('generator'))->assertOk()->assertSee('Buat Surat');
        $this->get(route('history'))->assertOk()->assertSee('Riwayat Surat');
    }

    public function test_generator_contains_zero_prompt_elements(): void
    {
        $response = $this->get(route('generator'));
        $response->assertOk()
            ->assertSee('PRATINJAU BIKINSURAT')
            ->assertSee('Sesuaikan Data')
            ->assertSee('Salin Teks Mentah')
            ->assertSee('Lanjutkan ke Pembayaran QRIS')
            ->assertSee('Gaya Bahasa');
    }

    public function test_manual_letter_generation_uses_dynamic_form_schema(): void
    {
        $template = TemplateSurat::where('nama_surat', 'Surat Lamaran Kerja')->firstOrFail();

        $response = $this->postJson(route('api.letter.generate'), [
            'template_id' => $template->id,
            'tone_style' => 'formal',
            'mode' => 'manual',
            'form_data' => [
                'nama_pengirim' => 'Budi Santoso',
                'email_pengirim' => 'budi@example.com',
                'telepon_pengirim' => '08123456789',
                'kota' => 'Jakarta',
                'tanggal' => now()->toDateString(),
                'perusahaan_tujuan' => 'PT Maju Bersama',
                'penerima_nama' => 'HRD Manager',
                'posisi_dilamar' => 'Staff Administrasi',
                'pendidikan_terakhir' => 'S1 Manajemen',
                'pengalaman_kerja' => '2 tahun administrasi',
                'keahlian_utama' => 'Excel, komunikasi',
                'sumber_lowongan' => 'LinkedIn',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('engine', 'template-manual')
            ->assertJsonStructure(['content', 'title', 'category', 'structured' => ['title', 'recipient', 'opening', 'sections', 'closing', 'signatures']]);

        $this->assertStringContainsString('Budi Santoso', $response->json('content'));
        $this->assertStringContainsString('PT Maju Bersama', $response->json('content'));
        $this->assertIsArray($response->json('structured.sections'));
        $this->assertNotEmpty($response->json('structured.sections.0.body'));
    }

    public function test_ai_mode_generate_falls_back_gracefully_without_api_key(): void
    {
        config(['services.gemini.key' => null]);
        $template = TemplateSurat::where('nama_surat', 'Surat Keterangan Domisili Batam')->firstOrFail();

        $response = $this->postJson(route('api.letter.generate'), [
            'template_id' => $template->id,
            'tone_style' => 'formal',
            'mode' => 'ai',
            'form_data' => [
                'nama_pengirim' => 'Budi Santoso',
                'nik' => '2171012345670001',
                'jenis_kelamin' => 'Laki-laki',
                'alamat_pengirim' => 'Perumahan Taman Baloi Blok C No. 10',
                'rt_rw' => '003/005',
                'kelurahan_desa' => 'Baloi Permai',
                'kecamatan' => 'Batam Kota',
                'kota' => 'Batam',
                'tanggal' => now()->toDateString(),
                'keperluan' => 'Pembuatan rekening bank',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('engine', 'template-manual')
            ->assertJsonPath('saved', false);
        $this->assertStringContainsString('Budi Santoso', $response->json('content'));
        $this->assertDatabaseCount('letters', 0);
    }

    public function test_logged_in_user_generation_is_saved_to_history_as_draft(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $template = TemplateSurat::where('nama_surat', 'Surat Lamaran Kerja')->firstOrFail();

        $response = $this->actingAs($user)->postJson(route('api.letter.generate'), [
            'template_id' => $template->id,
            'tone_style' => 'modern',
            'mode' => 'manual',
            'form_data' => [
                'nama_pengirim' => 'Dedi Kurniawan',
                'email_pengirim' => 'dedi@example.com',
                'telepon_pengirim' => '081212345678',
                'kota' => 'Batam',
                'tanggal' => now()->toDateString(),
                'perusahaan_tujuan' => 'PT Kabil Industrial',
                'penerima_nama' => 'HRD',
                'posisi_dilamar' => 'Operator Produksi',
                'pendidikan_terakhir' => 'SMK Teknik Mesin',
                'pengalaman_kerja' => '2 tahun',
                'keahlian_utama' => 'Mesin produksi',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('saved', true)
            ->assertJsonPath('is_paid', false);

        $this->assertDatabaseHas('letters', [
            'user_id' => $user->id,
            'status' => 'draft',
            'title' => 'SURAT LAMARAN KERJA',
        ]);
        $this->assertSame(1, Letter::where('user_id', $user->id)->count());
    }

    public function test_generate_uses_gemini_flash_with_low_temperature_when_configured(): void
    {
        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'section:pembuka_isi' => ['Paragraf pembuka yang dirapikan oleh AI.'],
                            'closing' => ['Penutup surat yang dirapikan oleh AI.'],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $template = TemplateSurat::where('nama_surat', 'Surat Lamaran Kerja')->firstOrFail();

        $response = $this->postJson(route('api.letter.generate'), [
            'template_id' => $template->id,
            'tone_style' => 'formal',
            'mode' => 'ai',
            'form_data' => [
                'nama_pengirim' => 'Dedi Kurniawan',
                'email_pengirim' => 'dedi@example.com',
                'telepon_pengirim' => '081212345678',
                'kota' => 'Batam',
                'tanggal' => now()->toDateString(),
                'perusahaan_tujuan' => 'PT Kabil Industrial',
                'penerima_nama' => 'HRD',
                'posisi_dilamar' => 'Operator Produksi',
                'pendidikan_terakhir' => 'SMK Teknik Mesin',
                'pengalaman_kerja' => '2 tahun',
                'keahlian_utama' => 'Mesin produksi',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('engine', 'gemini-gemini-2.5-flash');
        $this->assertStringContainsString('Paragraf pembuka yang dirapikan oleh AI.', $response->json('content'));

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return str_contains($request->url(), 'gemini-2.5-flash:generateContent')
                && data_get($payload, 'generationConfig.temperature') === 0.1
                && str_contains($request->url(), 'key=test-gemini-key');
        });
    }

    public function test_generate_accepts_legacy_payload(): void
    {
        $template = TemplateSurat::where('nama_surat', 'Surat Keterangan Domisili')->firstOrFail();

        $response = $this->postJson(route('api.letter.generate'), [
            'template_id' => $template->id,
            'mode' => 'manual',
            'tone' => 'formal',
            'nama' => 'Siti Aminah',
            'nik' => '3171234567890001',
            'alamat' => 'Jl. Melati 1',
            'tujuan' => 'Ketua RT 01',
            'kota' => 'Bandung',
            'tanggal' => now()->toDateString(),
            'keperluan' => 'Administrasi bank',
            'form_data' => [
                'jenis_kelamin' => 'Perempuan',
                'rt_rw' => '001/002',
                'kelurahan_desa' => 'Sukamaju',
                'kecamatan' => 'Coblong',
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString('Siti Aminah', $response->json('content'));
    }

    public function test_qris_payment_can_be_simulated_until_paid(): void
    {
        $response = $this->postJson(route('api.payment.qris'), [
            'amount' => 2000,
            'letter_title' => 'Surat Lamaran Kerja',
            'letter_id' => 'local-test-letter',
        ]);

        $response->assertOk()->assertJsonPath('success', true)->assertJsonPath('provider', 'simulated');
        $orderId = $response->json('order_id');
        $this->postJson(route('api.payment.simulate', $orderId))->assertOk()->assertJsonPath('paid', true);
        $this->getJson(route('api.payment.status', $orderId))->assertOk()->assertJsonPath('paid', true)->assertJsonPath('status', 'success');
    }

    public function test_login_form_uses_username_instead_of_email(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Username')
            ->assertSee('name="username"', false)
            ->assertDontSee('name="email"', false)
            ->assertSee('Ingat saya')
            ->assertSee('Lanjut tanpa login');
    }

    public function test_user_can_login_with_username_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'andi',
            'password' => Hash::make('rahasia123'),
        ]);

        $this->post(route('login.store'), [
            'username' => 'ANDI',
            'password' => 'rahasia123',
        ])->assertRedirect(route('generator'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_invalid_credentials_with_indonesian_message(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'username' => 'tidak-ada',
            'password' => 'salah',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Username atau kata sandi yang Anda masukkan belum sesuai. Silakan coba lagi.',
            ]);
    }

    public function test_registration_rejects_duplicate_username_case_insensitively(): void
    {
        User::factory()->create(['username' => 'andi']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Andi Lain',
            'username' => 'ANDI',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('username');
    }
}
