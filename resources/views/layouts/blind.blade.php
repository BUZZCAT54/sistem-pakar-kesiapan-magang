@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' - Blind Validation Pakar' : 'Blind Validation Pakar - Sistem Pakar Kesiapan Magang' }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        {{-- Quiet mode: strictly CSS only, NO Sakuga VFX scripts, NO 3D classes --}}
        @vite(['resources/css/app.css'])
    </head>
    <body class="blind-mode font-sans antialiased bg-[#FFFFFF] text-[#1D1A4A] min-h-screen flex flex-col">
        <a href="#main-content" class="sk-skip-link">Lewati ke konten utama</a>
        <header class="bg-[#FFFFFF] border-b-[1.5px] border-[#DCDAF0]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 min-h-16 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="sk-chip">
                        Quiet Mode: Blind Validation Pakar
                    </span>
                    <span class="hidden md:inline text-xs text-[#5B5588]">
                        Tanpa Identitas Mahasiswa, Tanpa Efek Visual
                    </span>
                </div>

                <nav aria-label="Navigasi Pakar" class="flex flex-wrap items-center gap-2 text-sm">
                    @if (Route::has('pakar.dashboard'))
                        <a href="{{ route('pakar.dashboard') }}" class="sk-pill {{ request()->routeIs('pakar.dashboard', 'pakar.cases.*') ? 'border-[#1D1A4A] bg-[#F4F3FC]' : '' }}">
                            Daftar Kasus Blind
                        </a>
                    @endif
                    @if (Route::has('pakar.rules.index'))
                        <a href="{{ route('pakar.rules.index') }}" class="sk-pill {{ request()->routeIs('pakar.rules.*') ? 'border-[#1D1A4A] bg-[#F4F3FC]' : '' }}">
                            Tinjauan Aturan
                        </a>
                    @endif
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="sk-pill">
                                Keluar
                            </button>
                        </form>
                    @endauth
                </nav>
            </div>
        </header>

        <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-5">
            <div class="rounded-[18px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] px-4 py-3 text-xs text-[#1D1A4A]">
                <strong>Prinsip Blind Validation:</strong> Nama, NIM, catatan mahasiswa, dan tautan eksternal mentah disembunyikan. Keputusan sistem baru terbuka setelah penilaian pakar dikunci.
            </div>

            @if (session('status'))
                <div class="mt-4 rounded-[18px] border-[1.5px] border-[#1D1A4A] bg-[#F4F3FC] px-4 py-3 text-sm text-[#1D1A4A]" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mt-4 rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                    {{ session('error') }}
                </div>
            @endif
        </div>

        @isset($header)
            <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-6">
                {{ $header }}
            </div>
        @endisset

        <main id="main-content" tabindex="-1" class="max-w-6xl mx-auto w-full flex-1 px-4 sm:px-6 lg:px-8 py-6 focus:outline-none">
            {{ $slot }}
        </main>

        <footer class="border-t-[1.5px] border-[#DCDAF0] mt-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 text-xs text-[#5B5588]">
                Mode Validasi Pakar Statis · Evaluasi Kompetensi Magang v1.0
            </div>
        </footer>
    </body>
</html>
