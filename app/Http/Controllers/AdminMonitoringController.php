<?php

namespace App\Http\Controllers;

use App\Models\SystemErrorLog;
use Illuminate\Http\RedirectResponse;

class AdminMonitoringController extends Controller
{
    public function clearLogs(): RedirectResponse
    {
        SystemErrorLog::query()->delete();

        return back()->with('success', 'Semua log error berhasil dibersihkan.');
    }

    public function resolveLog(SystemErrorLog $log): RedirectResponse
    {
        $log->update(['resolved' => true]);

        return back()->with('success', 'Log ditandai sebagai selesai.');
    }
}
