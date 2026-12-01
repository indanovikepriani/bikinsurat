<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\PaymentTransaction;
use App\Models\SystemErrorLog;
use App\Models\TemplateSurat;
use App\Models\Testimonial;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $templates = TemplateSurat::ordered()->get();
        $logs = SystemErrorLog::latest()->limit(100)->get();
        $testimonials = Testimonial::latest()->get();
        $health = $this->healthPayload();

        $paidTransactions = PaymentTransaction::where('status', 'success')->count();
        $totalTestimonials = $testimonials->count();
        $averageRating = $totalTestimonials
            ? round((float) $testimonials->avg('rating'), 1)
            : 0.0;

        return view('admin-dashboard', [
            'templates' => $templates,
            'logs' => $logs,
            'testimonials' => $testimonials,
            'pendingTestimonials' => $testimonials->where('status', Testimonial::STATUS_PENDING)->count(),
            'health' => $health,
            'adminUsername' => session('admin_username', 'admin'),
            'totalTemplates' => $templates->count(),
            'trendingCount' => $templates->filter(fn (TemplateSurat $template) => $template->is_popular || $template->is_pinned)->count(),
            'unresolvedLogs' => $logs->where('resolved', false)->count(),
            'paymentCount' => $paidTransactions,
            'totalLetters' => Letter::count(),
            'paidLetters' => Letter::where('status', 'paid')->count(),
            'totalTransactions' => PaymentTransaction::count(),
            'paidTransactions' => $paidTransactions,
            'paidRevenue' => (int) PaymentTransaction::where('status', 'success')->sum('amount'),
            'totalTestimonials' => $totalTestimonials,
            'averageRating' => $averageRating,
        ]);
    }

    public function health(): \Illuminate\Http\JsonResponse
    {
        return response()->json($this->healthPayload());
    }

    private function healthPayload(): array
    {
        $database = 'down';
        try {
            DB::select('select 1');
            $database = 'operational';
        } catch (\Throwable $error) {
            $database = 'down';
        }

        return [
            'checked_at' => now()->toIso8601String(),
            'checks' => [
                [
                    'key' => 'gemini',
                    'label' => 'Gemini AI',
                    'status' => filled(config('services.gemini.key')) ? 'operational' : 'degraded',
                    'detail' => filled(config('services.gemini.key')) ? 'API key terpasang' : 'Mode fallback lokal aktif',
                ],
                [
                    'key' => 'database',
                    'label' => 'Database',
                    'status' => $database,
                    'detail' => $database === 'operational' ? 'Koneksi normal' : 'Koneksi gagal',
                ],
                [
                    'key' => 'storage',
                    'label' => 'Storage',
                    'status' => is_writable(storage_path()) ? 'operational' : 'down',
                    'detail' => is_writable(storage_path()) ? 'Direktori storage writable' : 'Direktori storage tidak writable',
                ],
                [
                    'key' => 'midtrans',
                    'label' => 'Midtrans QRIS',
                    'status' => filled(config('services.midtrans.server_key')) ? 'operational' : 'degraded',
                    'detail' => filled(config('services.midtrans.server_key')) ? 'Server key terpasang' : 'Mode simulasi QRIS aktif',
                ],
            ],
        ];
    }
}
