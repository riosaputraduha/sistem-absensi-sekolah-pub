<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Absensi Sekolah</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>

<body class="mybest-login-page">
    <main class="mybest-login-wrapper">
        <section class="mybest-left-panel">
            <div class="mybest-circle circle-one"></div>
            <div class="mybest-circle circle-two"></div>
            <div class="mybest-circle circle-three"></div>

            <div class="mybest-brand-content">
                <div class="mybest-logo-row">
                    <div class="mybest-logo-box">
                        <img src="{{ asset('images/Logo-Sekolah.jpeg') }}" alt="Logo Sekolah">
                    </div>
                </div>

                <h1>Sistem Absensi</h1>
                <h1>Sekolah</h1>

                <h2>Sekolah Demo Nusantara</h2>
                <p class="school-location">Jakarta</p>

                <div class="mybest-info">
                    <p>{{ now()->translatedFormat('d F Y') }}</p>
                    <p>IP: {{ request()->ip() }}</p>
                </div>

                <!-- <div class="mybest-feature-pills">
                    <span>Absensi Mengajar Guru</span>
                    <span>Input Absensi Siswa oleh Guru</span>
                    <span>SPK Guru Terbaik</span>
                </div> -->
            </div>
        </section>

        <section class="mybest-right-panel">
            <div class="mybest-login-card">
                <div class="mybest-card-header">
                    <img src="{{ asset('images/Logo-Sekolah.jpeg') }}" alt="Logo Sekolah" class="mybest-card-logo">
                    <h3>{{ \App\Support\Greeting::forTime() }}</h3>
                    <p>Masuk untuk mengakses Sistem Absensi Sekolah</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger mybest-alert">
                        Email atau password tidak sesuai.
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" id="loginForm">
                    @csrf

                    <div class="mybest-form-group">
                        <label for="email">Email</label>
                        <input type="email"
                            name="email"
                            id="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="Masukkan email"
                            required
                            autofocus>

                        @error('email')
                            <span class="invalid-feedback d-block">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="mybest-form-group">
                        <label for="password">Password</label>

                        <div class="mybest-password-field">
                            <input type="password"
                                name="password"
                                id="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Masukkan password"
                                required>

                            <button type="button" id="togglePassword">
                                Tampilkan
                            </button>
                        </div>

                        @error('password')
                            <span class="invalid-feedback d-block">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="mybest-form-group">
                        <label for="captcha_answer">Verifikasi</label>

                        <div class="mybest-captcha-question">
                            {{ $captchaQuestion ?? 'Berapa hasil dari 1 + 1?' }}
                        </div>

                        <input type="number"
                            name="captcha_answer"
                            id="captcha_answer"
                            class="form-control @error('captcha_answer') is-invalid @enderror"
                            placeholder="Jawaban"
                            required>

                        @error('captcha_answer')
                            <span class="invalid-feedback d-block">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <!-- <div class="mybest-forgot-row">
                        <span></span>
                        <a href="{{ route('password.request') }}">Lupa Password?</a>
                    </div> -->

                    <button type="submit" class="mybest-login-button">
                        Masuk
                    </button>
                </form>

                <p class="mybest-footer">
                    © {{ date('Y') }} Sekolah Demo Nusantara
                </p>
            </div>
        </section>
    </main>
</body>

</html>