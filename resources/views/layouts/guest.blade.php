@php
    $sessionMinimalMotion = (bool) session('minimal_motion', false);
    $toastMessage = session('sakuga_toast') ?? session('status');
@endphp
<!DOCTYPE html>
<html lang="id"
      class="{{ $sessionMinimalMotion ? 'minimal-motion' : '' }}"
      data-minimal-motion-session="{{ $sessionMinimalMotion ? '1' : '0' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Masuk atau Daftar - Sistem Pakar Kesiapan Magang</title>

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
        <script defer src="{{ asset('js/sakuga/checkbox.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/input.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/toast.js') }}"></script>
        <script defer src="{{ asset('js/sakuga-theme.js') }}"></script>
        <script defer src="{{ asset('js/sakuga-bridge.js') }}"></script>
    </head>
    <body class="font-sans text-[#1D1A4A] antialiased bg-[#FFFFFF] min-h-screen sakuga-safe-parent">
        <a href="#main-content" class="sk-skip-link">Lewati ke konten utama</a>
        <div class="min-h-screen flex flex-col justify-between px-4 py-6 sakuga-safe-parent">
            <header class="w-full max-w-md mx-auto flex items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="sk-pill">
                    Beranda Sistem Pakar
                </a>

                <button
                    type="button"
                    data-minimal-motion-toggle
                    aria-pressed="{{ $sessionMinimalMotion ? 'true' : 'false' }}"
                    class="sk-pill"
                >
                    <span class="h-2.5 w-2.5 rounded-full {{ $sessionMinimalMotion ? 'bg-[#FF5FA8]' : 'bg-[#DCDAF0]' }}" data-minimal-motion-dot aria-hidden="true"></span>
                    <span data-minimal-motion-label>Minimal Gerak</span>
                </button>
            </header>

            <main id="main-content" tabindex="-1" class="w-full sm:max-w-md mx-auto my-8 card-3d-scene sakuga-safe-parent focus:outline-none">
                <div class="mb-5 text-center">
                    <h1 class="sk-title text-2xl">
                        Sistem Pakar Kesiapan Magang
                    </h1>
                    <p class="text-xs text-[#5B5588] mt-1.5">
                        Prodi Sistem Informasi, FST UIN Imam Bonjol Padang
                    </p>
                </div>

                <div class="card-3d sk-card sakuga-safe-parent w-full px-6 py-6">
                    {{ $slot }}
                </div>
            </main>

            <footer class="w-full max-w-md mx-auto text-center text-xs text-[#5B5588]">
                Evaluasi Kompetensi Berbasis Forward Chaining (v1.0)
            </footer>
        </div>

        <sakuga-toast
            id="global-toast"
            class="fixed right-6 bottom-6 z-40"
            @if($toastMessage)
                message="{{ $toastMessage }}"
                data-sakuga-toast="{{ $toastMessage }}"
            @endif
        ></sakuga-toast>
    </body>
</html>
