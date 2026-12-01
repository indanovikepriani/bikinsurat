<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestimonialController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan' => ['required', 'string', 'max:1000'],
            'letter_title' => ['nullable', 'string', 'max:160'],
            'letter_id' => ['nullable', 'string', 'max:100'],
        ], [
            'rating.required' => 'Pilih rating bintang terlebih dahulu.',
            'rating.integer' => 'Rating bintang tidak valid.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'ulasan.required' => 'Ulasan wajib diisi.',
            'ulasan.max' => 'Ulasan maksimal 1000 karakter.',
            'nama.max' => 'Nama tampil maksimal 120 karakter.',
        ]);

        $user = auth()->user();
        $letter = null;
        if ($user && ! empty($validated['letter_id'])) {
            $letter = Letter::where('user_id', $user->id)
                ->where('letter_id', $validated['letter_id'])
                ->first();
        }

        try {
            $testimonial = Testimonial::create([
                'user_id' => $user?->id,
                'letter_id' => $letter?->letter_id,
                'nama' => trim((string) (($validated['nama'] ?? null) ?: ($user?->name ?: ''))) ?: null,
                'rating' => (int) $validated['rating'],
                'ulasan' => trim((string) $validated['ulasan']),
                'letter_title' => trim((string) (($validated['letter_title'] ?? null) ?: ($letter?->title ?: ''))) ?: null,
                'status' => Testimonial::STATUS_APPROVED,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan testimoni. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'id' => $testimonial->id,
            'testimonial' => [
                'id' => $testimonial->id,
                'nama' => $testimonial->displayName(),
                'rating' => (int) $testimonial->rating,
                'ulasan' => $testimonial->ulasan,
                'letter_title' => $testimonial->letter_title ?: 'Pengguna BikinSurat',
                'avatar' => mb_strtoupper(mb_substr($testimonial->displayName(), 0, 2)),
                'status' => $testimonial->status,
            ],
            'message' => 'Terima kasih! Testimoni Anda berhasil disimpan dan tampil di halaman utama.',
        ], JsonResponse::HTTP_CREATED);
    }
}
