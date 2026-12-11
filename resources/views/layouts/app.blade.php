@props(['title' => null])
@php
    $statusMap = [
        'profile-updated' => 'Profil akun berhasil diperbarui.',
        'password-updated' => 'Kata sandi berhasil diperbarui.',
        'verification-link-sent' => 'Tautan verifikasi email dikirim.',
    ];
    $rawStatus = session('status');
    $toastMessage = session('sakuga_toast') ?? ($rawStatus ? ($statusMap[$rawStatus] ?? $rawStatus) : null);
    $sakugaDoneTarget = session('sakuga_done');
    $sessionMinimalMotion = (bool) session('minimal_motion', false);
@endphp
<!DOCTYPE html>
<html lang="id"
      class="{{ $sessionMinimalMotion ? 'minimal-motion' : '' }}"
      data-minimal-motion-session="{{ $sessionMinimalMotion ? '1' : '0' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' - Sistem Pakar Kesiapan Magang' : 'Sistem Pakar Kesiapan Magang' }}</title>

        <script>
            (function () {
                try {
                    var sessionPref = @json($sessionMinimalMotion);
                    var localPref = localStorage.getItem('sk_minimal_motion');
                    var minimal = localPref !== null ? (localPref === '1') : sessionPref;
                    document.documentElement.classList.toggle('minimal-motion', minimal);
                } catch (e) {}
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script defer src="{{ asset('js/sakuga/button.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/progress.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/tabs.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/radio.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/checkbox.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/input.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/slider.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/toast.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/tooltip.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/rating.js') }}"></script>
        @stack('sakuga_extra')
        <script defer src="{{ asset('js/sakuga-theme.js') }}"></script>
        <script defer src="{{ asset('js/sakuga-bridge.js') }}"></script>

        @stack('head')
    </head>
    <body class="font-sans antialiased bg-[#FFFFFF] text-[#1D1A4A] min-h-screen sakuga-safe-parent">
        <a href="#main-content" class="sk-skip-link">Lewati ke konten utama</a>
        <div class="min-h-screen flex flex-col sakuga-safe-parent">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-[#FFFFFF] border-b-[1.5px] border-[#DCDAF0]">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="main-content" tabindex="-1" class="flex-1 sakuga-safe-parent focus:outline-none">
                @if (session('error'))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                        <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                            <strong>Perhatian:</strong> {{ session('error') }}
                        </div>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t-[1.5px] border-[#DCDAF0] mt-12">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#5B5588]">
                    <span>Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang</span>
                    <span>Prodi Sistem Informasi, FST UIN Imam Bonjol Padang</span>
                </div>
            </footer>
        </div>

        <sakuga-toast
            id="global-toast"
            class="fixed right-6 bottom-6 z-40"
            @if($toastMessage)
                message="{{ $toastMessage }}"
                data-sakuga-toast="{{ $toastMessage }}"
            @endif
            @if($sakugaDoneTarget)
                data-sakuga-done="{{ $sakugaDoneTarget }}"
            @endif
        ></sakuga-toast>

        @stack('scripts')
    </body>
</html>
