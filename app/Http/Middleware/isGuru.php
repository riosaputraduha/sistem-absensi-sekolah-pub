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

        return redirect()->route('login');
    }
}