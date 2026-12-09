<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class isGuru
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && (
            Auth::user()->role === 'guru' ||
            Auth::user()->role === 'teacher' ||
            Auth::user()->hasRole('guru') ||
            Auth::user()->hasRole('teacher')
        )) {
            return $next($request);
        }

        // Arahkan ke pemilah dashboard per peran, bukan ke login: login memakai
        // middleware guest yang mengembalikan pengguna yang sudah login ke
        // /dashboard, sehingga peran lain bisa terjebak loop redirect.
        return redirect()->route('dashboard.redirect');
    }
}