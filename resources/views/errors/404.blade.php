<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>404 Halaman Tidak Ditemukan - Sistem Pakar Kesiapan Magang</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css'])
    </head>
    <body class="blind-mode font-sans antialiased bg-[#FFFFFF] text-[#1D1A4A] min-h-screen flex items-center justify-center px-4 py-10">
        <main class="w-full max-w-lg sk-card p-7 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <span class="sk-chip">HTTP 404</span>
                <span class="text-xs font-semibold text-[#5B5588]">Sistem Pakar Kesiapan Magang</span>
            </div>

            <h1 class="sk-title text-2xl">Halaman Tidak Ditemukan</h1>

            <p class="text-sm text-[#5B5588] leading-relaxed">
                Tautan yang Anda tuju tidak tersedia atau kasus belum memenuhi syarat keterbacaan. Gunakan tombol di bawah untuk kembali ke halaman utama sistem.
            </p>

            <div class="pt-3 border-t-[1.5px] border-[#DCDAF0] flex flex-wrap gap-2.5">
                <a href="{{ url('/dashboard') }}" class="sk-pill sk-pill--primary">Kembali ke Workspace</a>
                <a href="{{ url('/') }}" class="sk-pill">Beranda</a>
            </div>
        </main>
    </body>
</html>
