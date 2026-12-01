<?php

namespace App\Http\Controllers;

use App\Models\TemplateSurat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminTemplateController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        TemplateSurat::create($validated);

        return back()->with('success', 'Template surat berhasil ditambahkan.');
    }

    public function update(Request $request, TemplateSurat $template): RedirectResponse
    {
        $validated = $this->validated($request);
        $template->update($validated);

        return back()->with('success', 'Template surat berhasil diperbarui.');
    }

    public function destroy(TemplateSurat $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Template surat berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'nama_surat' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'string', 'max:80'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:40'],
            'prompt_ai' => ['nullable', 'string', 'max:8000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $validated['is_popular'] = $request->boolean('is_popular');
        $validated['is_pinned'] = $request->boolean('is_pinned');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }
}
