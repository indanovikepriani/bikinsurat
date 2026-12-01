<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTestimonialController extends Controller
{
    public function updateStatus(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Testimonial::STATUS_PENDING,
                Testimonial::STATUS_APPROVED,
                Testimonial::STATUS_HIDDEN,
            ])],
        ]);

        $testimonial->update(['status' => $validated['status']]);

        return back()->with('success', 'Status testimoni berhasil diperbarui.');
    }
}
