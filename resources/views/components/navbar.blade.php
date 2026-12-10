@php
    $user = Auth::user();

    $roleLabel = $user->role ?? 'Pengguna';

    if ($user->hasRole('admin') || $user->role === 'admin') {
        $roleLabel = 'Administrator';
        $profileRoute = route('admin.profile');
    } elseif (
        $user->hasRole('teacher') ||
        $user->hasRole('guru') ||
        $user->role === 'guru' ||
        $user->role === 'teacher'
    ) {
        $roleLabel = 'Guru';
        $profileRoute = route('guru.profile');
    } elseif (
        $user->hasRole('principal') ||
        $user->hasRole('kepala-sekolah') ||
        $user->role === 'principal' ||
        $user->role === 'kepala-sekolah'
    ) {
        $roleLabel = 'Kepala Sekolah';
        $profileRoute = route('principal.profile');
    } else {
        $profileRoute = '#';
    }

    $initials = collect(preg_split('/\s+/', trim((string) $user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<nav class="app-navbar" aria-label="Navigasi atas">
    <div class="app-navbar-left">
        {{-- Toggle Sidebar --}}
        <button type="button" id="sidebarToggle" class="navbar-icon-btn" aria-label="Tampilkan atau sembunyikan sidebar"
            aria-controls="sidebar" aria-expanded="true">
            <i class="bx bx-menu"></i>
        </button>

        <div class="navbar-heading">
            <p class="navbar-eyebrow">Portal Absensi Sekolah</p>
            <p class="navbar-school">
                <span class="navbar-school-dot" aria-hidden="true"></span>
                <span>Sistem Absensi Sekolah</span>
            </p>
        </div>
    </div>

    <div class="dropdown navbar-user-wrap">
        <button type="button" class="navbar-user" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="navbar-user-text">
                <span class="navbar-user-name">{{ $user->name }}</span>
                <span class="navbar-user-role">{{ $roleLabel }}</span>
            </span>

            <span class="navbar-avatar" aria-hidden="true">{{ $initials !== '' ? $initials : 'U' }}</span>

            <i class="bx bx-chevron-down navbar-user-chevron" aria-hidden="true"></i>
        </button>

        <ul class="dropdown-menu dropdown-menu-end navbar-user-menu">
            <li>
                <a class="dropdown-item" href="{{ $profileRoute }}">
                    <i class="bx bx-user"></i> Profil
                </a>
            </li>

            <li>
                <hr class="dropdown-divider">
            </li>

            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit" class="dropdown-item text-danger">
                        <i class="bx bx-log-out"></i> Keluar
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>
