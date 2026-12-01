<?php

namespace App\Http\Controllers;

use App\Models\TemplateSurat;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $templates = TemplateSurat::ordered()->get();
        $trendingTemplates = $templates
            ->filter(fn (TemplateSurat $template) => $template->is_popular || $template->is_pinned)
            ->take(6)
            ->values();

        $categories = $templates
            ->groupBy('kategori')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'count' => $items->count(),
                'icon' => $items->first()->icon,
            ])
            ->values();

        return view('welcome', compact('templates', 'trendingTemplates', 'categories'));
    }
}
