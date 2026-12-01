<?php

namespace App\View\Composers;

use App\Models\TemplateSurat;
use Illuminate\View\View;

class NavigationComposer
{
    public function compose(View $view): void
    {
        try {
            $templates = TemplateSurat::ordered()->get();
        } catch (\Throwable $error) {
            $templates = collect();
        }

        $view->with([
            'navTemplates' => $templates,
            'navCategories' => $templates->pluck('kategori')->filter()->unique()->values(),
        ]);
    }
}
