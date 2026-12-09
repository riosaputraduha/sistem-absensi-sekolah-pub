<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->hasRole('admin')) {
            return $next($request);
        }

        // Arahkan ke pemilah dashboard per peran, bukan ke login: login memakai
        // middleware guest yang mengembalikan pengguna yang sudah login ke
        // /dashboard, sehingga admin bisa terjebak loop redirect.
        return redirect()->route('dashboard.redirect');
    }
}
