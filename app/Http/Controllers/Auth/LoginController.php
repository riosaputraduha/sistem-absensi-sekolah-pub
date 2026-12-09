<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected function redirectTo(): string
    {
        $user = Auth::user();

        // Cek spatie role (data baru) DAN kolom users.role (fallback data legacy).
        // Pola ini konsisten dengan HomeController::redirectByRole().
        if ($user->hasRole('admin') || $user->role === 'admin') {
            return '/admin';
        }

        if ($user->hasRole('principal') || $user->role === 'principal') {
            return '/principal';
        }

        if ($user->hasRole('teacher') || $user->role === 'guru' || $user->role === 'teacher') {
            return '/dashboard';
        }

        return '/login';
    }

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function showLoginForm()
    {
        $angka1 = rand(1, 9);
        $angka2 = rand(1, 9);

        session([
            'login_captcha_answer' => $angka1 + $angka2,
            'login_captcha_question' => "Berapa hasil dari {$angka1} + {$angka2}?"
        ]);

        return view('auth.login', [
            'captchaQuestion' => session('login_captcha_question')
        ]);
    }

    protected function validateLogin(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'captcha_answer' => ['required', 'numeric'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'captcha_answer.required' => 'Jawaban verifikasi wajib diisi.',
            'captcha_answer.numeric' => 'Jawaban verifikasi harus berupa angka.',
        ]);

        if ((int) $request->captcha_answer !== (int) session('login_captcha_answer')) {
            throw ValidationException::withMessages([
                'captcha_answer' => 'Jawaban verifikasi tidak benar.',
            ]);
        }
    }
}