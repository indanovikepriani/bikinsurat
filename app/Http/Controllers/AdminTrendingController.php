<?php

namespace App\Http\Controllers;

use App\Models\TemplateSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminTrendingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'templates' => ['required', 'array'],
            'templates.*.is_popular' => ['nullable', 'boolean'],
            'templates.*.is_pinned' => ['nullable', 'boolean'],
            'templates.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        foreach ($validated['templates'] as $id => $settings) {
            TemplateSurat::whereKey($id)->update([
                'is_popular' => (bool) ($settings['is_popular'] ?? false),
                'is_pinned' => (bool) ($settings['is_pinned'] ?? false),
                'sort_order' => (int) ($settings['sort_order'] ?? 0),
            ]);
        }

        return back()->with('success', 'Pengaturan trending berhasil disimpan.');
    }
}
