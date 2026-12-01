<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin_authenticated')) {
            return redirect()
                ->route('secret.admin.login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses dashboard.');
        }

        return $next($request);
    }
}
