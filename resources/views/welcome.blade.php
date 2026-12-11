@php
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

        <title>Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang</title>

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
        <script defer src="{{ asset('js/sakuga/tooltip.js') }}"></script>
        <script defer src="{{ asset('js/sakuga/toast.js') }}"></script>
        <script defer src="{{ asset('js/sakuga-theme.js') }}"></script>
        <script defer src="{{ asset('js/sakuga-bridge.js') }}"></script>
    </head>
    <body class="font-sans antialiased bg-[#FFFFFF] text-[#1D1A4A] min-h-screen sakuga-safe-parent">
        <a href="#main-content" class="sk-skip-link">Lewati ke konten utama</a>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 sakuga-safe-parent">
            <header class="flex flex-wrap items-end justify-between gap-4 pb-8 border-b-[1.5px] border-[#DCDAF0] sakuga-safe-parent">
                <div class="max-w-2xl space-y-2.5">
                    <h1 class="sk-title text-3xl sm:text-4xl">
                        Sistem Pakar Kesiapan Kompetensi Magang
                    </h1>
                    <p class="text-base text-[#5B5588] leading-relaxed">
                        Evaluasi kesiapan mahasiswa Program Studi Sistem Informasi (FST UIN Imam Bonjol Padang) dengan metode Forward Chaining berbasis bukti terverifikasi dan standar minimum non-kompensatori (<code class="px-1.5 py-0.5 rounded bg-[#F4F3FC] text-[#1D1A4A] text-sm font-semibold">K1–K5 ≥ 70</code>).
                    </p>
                    <nav aria-label="Aksi Utama" class="flex flex-wrap items-center gap-2.5 pt-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="sk-pill sk-pill--primary">Buka Workspace</a>
                        @else
                            <a href="{{ route('login') }}" class="sk-pill sk-pill--primary">Masuk Sistem Pakar</a>
                            <a href="{{ route('register') }}" class="sk-pill">Registrasi Mahasiswa</a>
                        @endauth
                        <a href="#aturan-keputusan" class="sk-pill">Basis Aturan v1.0</a>
                        <a href="#indikator-kompetensi" class="sk-pill">Indikator K1–K5</a>
                    </nav>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-minimal-motion-toggle
                        aria-pressed="{{ $sessionMinimalMotion ? 'true' : 'false' }}"
                        class="sk-pill"
                    >
                        <span class="h-2.5 w-2.5 rounded-full {{ $sessionMinimalMotion ? 'bg-[#FF5FA8]' : 'bg-[#DCDAF0]' }}" data-minimal-motion-dot aria-hidden="true"></span>
                        <span data-minimal-motion-label>Mode Minimal Gerak</span>
                    </button>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="space-y-12 pt-10 sakuga-safe-parent focus:outline-none">
                {{-- Interactive Sakuga VFX Focal Stage + Rule Priority Overview --}}
                <section id="aturan-keputusan" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch sakuga-safe-parent">
                    <div class="lg:col-span-7 sk-card flex flex-col justify-between sakuga-safe-parent">
                        <div class="p-6 space-y-5 sakuga-safe-parent">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-bold text-[#1D1A4A]">Alur Inferensi Forward Chaining (v1.0)</h2>
                                    <p class="text-sm text-[#5B5588] mt-1">Setiap keputusan melewati gerbang kelengkapan sebelum skor rubrik dievaluasi.</p>
                                </div>
                                <span class="sk-chip">Non-Kompensatori</span>
                            </div>

                            <div class="divide-y divide-[#DCDAF0] border-t border-b border-[#DCDAF0] text-sm">
                                <div class="py-3 grid grid-cols-1 sm:grid-cols-[215px_1fr] gap-2 sm:items-center">
                                    <div class="flex items-center gap-2">
                                        <span class="sk-chip font-mono">R1</span>
                                        <strong>Belum Dapat Dinilai</strong>
                                    </div>
                                    <span class="text-[#5B5588]">Completeness Gate bila ada bukti belum diunggah atau belum diverifikasi</span>
                                </div>
                                <div class="py-3 grid grid-cols-1 sm:grid-cols-[215px_1fr] gap-2 sm:items-center">
                                    <div class="flex items-center gap-2">
                                        <span class="sk-chip font-mono">R2</span>
                                        <strong>Siap Magang</strong>
                                    </div>
                                    <span class="text-[#5B5588]">Semua bukti terverifikasi dan seluruh K1–K5 mencapai skor ≥ 70</span>
                                </div>
                                <div class="py-3 grid grid-cols-1 sm:grid-cols-[215px_1fr] gap-2 sm:items-center">
                                    <div class="flex items-center gap-2">
                                        <span class="sk-chip font-mono">R3 / R4</span>
                                        <strong>Siap Bersyarat</strong>
                                    </div>
                                    <span class="text-[#5B5588]">Tepat 1 indikator teknis &lt; 70, atau hanya indikator nonteknis &lt; 70</span>
                                </div>
                                <div class="py-3 grid grid-cols-1 sm:grid-cols-[215px_1fr] gap-2 sm:items-center">
                                    <div class="flex items-center gap-2">
                                        <span class="sk-chip font-mono">R5 / R6</span>
                                        <strong>Belum Siap Magang</strong>
                                    </div>
                                    <span class="text-[#5B5588]">Pembekalan teknis intensif atau pembekalan terpadu + latihan R7</span>
                                </div>
                            </div>
                        </div>

                        <div class="sk-card-acts flex flex-wrap items-center justify-between gap-3 sakuga-safe-parent">
                            <span class="text-xs text-[#5B5588]">Jejak aturan dan snapshot fakta tersimpan per versi aturan.</span>
                            <div class="sakuga-safe-parent">
                                @auth
                                    <sakuga-button onclick="window.location='{{ route('dashboard') }}'">Buka Dashboard</sakuga-button>
                                @else
                                    <sakuga-button onclick="window.location='{{ route('login') }}'">Mulai Evaluasi</sakuga-button>
                                @endauth
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 sk-card flex flex-col justify-between sakuga-safe-parent">
                        <div class="p-6 space-y-4 sakuga-safe-parent">
                            <div class="flex items-center justify-between">
                                <h2 class="text-base font-bold text-[#1D1A4A]">Simulasi Progres Verifikasi</h2>
                                <div class="sakuga-tooltip-clearance -mt-12 sakuga-safe-parent">
                                    <sakuga-tooltip label="Info komponen Sakuga" tip="Klik bar progres di bawah untuk mengulang simulasi alur kelengkapan K1–K5."></sakuga-tooltip>
                                </div>
                            </div>
                            <p class="text-sm text-[#5B5588]">
                                Komponen antarmuka bereaksi lewat pegas dan efek kanvas Sakuga VFX tanpa menghalangi pembacaan data.
                            </p>
                            <div class="py-4 sakuga-progress-clearance sakuga-safe-parent">
                                <sakuga-progress demo label="Simulasi kelengkapan bukti"></sakuga-progress>
                            </div>
                        </div>

                        <div class="sk-card-acts flex items-center justify-between text-xs text-[#5B5588]">
                            <span>Klik bar progres untuk memutar ulang.</span>
                            @guest
                                <a href="{{ route('register') }}" class="font-semibold text-[#1D1A4A] underline">Daftar Akun</a>
                            @endguest
                        </div>
                    </div>
                </section>

                {{-- Indicators + Roles Reference (Structured Asymmetric Split) --}}
                <section id="indikator-kompetensi" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start sakuga-safe-parent">
                    <div class="lg:col-span-7 sk-card overflow-hidden">
                        <div class="p-6 pb-3">
                            <h2 class="text-lg font-bold text-[#1D1A4A]">Lima Indikator Kompetensi Wajib (K1–K5)</h2>
                            <p class="text-sm text-[#5B5588] mt-1">Setiap indikator dinilai melalui rubrik terverifikasi pada rentang 0–100.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                                <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                                    <tr>
                                        <th class="px-5 py-3">Kode</th>
                                        <th class="px-5 py-3">Kompetensi</th>
                                        <th class="px-5 py-3">Kategori</th>
                                        <th class="px-5 py-3">Bukti Utama</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#DCDAF0]">
                                    <tr>
                                        <td class="px-5 py-3 font-bold">K1</td>
                                        <td class="px-5 py-3 font-semibold">Analisis Kebutuhan Sistem</td>
                                        <td class="px-5 py-3 text-xs">Teknis</td>
                                        <td class="px-5 py-3 text-xs text-[#5B5588]">Dokumen SRS, daftar kebutuhan, diagram Use Case</td>
                                    </tr>
                                    <tr>
                                        <td class="px-5 py-3 font-bold">K2</td>
                                        <td class="px-5 py-3 font-semibold">Perancangan &amp; Basis Data</td>
                                        <td class="px-5 py-3 text-xs">Teknis</td>
                                        <td class="px-5 py-3 text-xs text-[#5B5588]">ERD, skema normalisasi, kueri SQL</td>
                                    </tr>
                                    <tr>
                                        <td class="px-5 py-3 font-bold">K3</td>
                                        <td class="px-5 py-3 font-semibold">Pemrograman Web</td>
                                        <td class="px-5 py-3 text-xs">Teknis</td>
                                        <td class="px-5 py-3 text-xs text-[#5B5588]">Repositori kode aplikasi CRUD &amp; DB</td>
                                    </tr>
                                    <tr>
                                        <td class="px-5 py-3 font-bold">K4</td>
                                        <td class="px-5 py-3 font-semibold">Komunikasi Teknis</td>
                                        <td class="px-5 py-3 text-xs">Nonteknis</td>
                                        <td class="px-5 py-3 text-xs text-[#5B5588]">Slide/video presentasi &amp; dokumentasi pengguna</td>
                                    </tr>
                                    <tr>
                                        <td class="px-5 py-3 font-bold">K5</td>
                                        <td class="px-5 py-3 font-semibold">Kerja Sama Tim</td>
                                        <td class="px-5 py-3 text-xs">Nonteknis</td>
                                        <td class="px-5 py-3 text-xs text-[#5B5588]">Log kontribusi Git/kelompok &amp; evaluasi rekan</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="lg:col-span-5 sk-card p-6 space-y-4">
                        <h2 class="text-lg font-bold text-[#1D1A4A]">Empat Peran Pengguna (RBAC)</h2>
                        <dl class="divide-y divide-[#DCDAF0] text-sm">
                            <div class="py-3">
                                <dt class="font-bold text-[#1D1A4A]">1. Mahasiswa</dt>
                                <dd class="text-xs text-[#5B5588] mt-0.5">Mengunggah berkas/tautan K1–K5, memantau status verifikasi, melihat jejak aturan aktif, dan mengerjakan rekomendasi latihan.</dd>
                            </div>
                            <div class="py-3">
                                <dt class="font-bold text-[#1D1A4A]">2. Penilai Rubrik</dt>
                                <dd class="text-xs text-[#5B5588] mt-0.5">Memeriksa artefak bukti, menetapkan skor 0–100, atau mengembalikan bukti yang belum valid untuk perbaikan.</dd>
                            </div>
                            <div class="py-3">
                                <dt class="font-bold text-[#1D1A4A]">3. Pakar Validator</dt>
                                <dd class="text-xs text-[#5B5588] mt-0.5">Menjalankan blind validation berbasis <code class="font-mono">case_id</code> dalam mode tenang bebas identitas serta meninjau aturan.</dd>
                            </div>
                            <div class="pt-3">
                                <dt class="font-bold text-[#1D1A4A]">4. Admin Pengetahuan</dt>
                                <dd class="text-xs text-[#5B5588] mt-0.5">Mengelola akun, aturan IF–THEN, simulasi dry-run, Freeze Version, ekspor CSV validasi, dan rekap SUS.</dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </main>

            <footer class="mt-14 pt-6 border-t-[1.5px] border-[#DCDAF0] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5B5588]">
                <span>Sistem Pakar Kesiapan Kompetensi Mahasiswa Sebelum Magang</span>
                <span>Efek Sakuga VFX mengikuti pengaturan prefers-reduced-motion &amp; Mode Minimal Gerak</span>
            </footer>
        </div>

        <sakuga-toast id="global-toast" class="fixed right-6 bottom-6 z-40"></sakuga-toast>
    </body>
</html>
