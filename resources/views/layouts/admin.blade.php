<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Absensi Sekolah' }} | ABSENSI SEKOLAH</title>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])

    {{-- Boxicons --}}
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
</head>
<body>
    <div id="app-layout">
        @include('components.sidebar')

        <div id="sidebarBackdrop"></div>

        <div id="main-content">
            @include('components.navbar')

            <main class="content-wrapper">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>