<x-app-layout title="Dashboard Admin Pengetahuan">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">Dashboard Pengelola Sistem &amp; Basis Pengetahuan</h1>
                <p class="text-sm text-[#5B5588] mt-1">
                    Versi Aturan Aktif: <code class="font-bold text-[#1D1A4A]">{{ $activeVersion }}</code>
                    @if ($activeMeta && $activeMeta['is_frozen'])
                        <span class="ms-2 sk-chip bg-[#1D1A4A] text-white border-[#1D1A4A]">Frozen</span>
                    @else
                        <span class="ms-2 sk-chip border-[#D6287C] bg-[#FFF5FA] text-[#B81D68]">Belum Frozen</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.exports.validation-csv') }}" class="sk-pill sk-pill--primary">
                    Ekspor CSV Validasi Pakar
                </a>
                <a href="{{ route('admin.rules.index') }}" class="sk-pill">
                    Kelola Aturan &amp; Freeze
                </a>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        {{-- KPI Summary Strip (Varying structural layout rather than identical cards) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 sakuga-safe-parent">
            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Akun Terdaftar</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ array_sum($userCounts) }}</div>
                <div class="text-xs text-[#5B5588]">
                    {{ $userCounts['mahasiswa'] }} Mhs · {{ $userCounts['penilai'] }} Penilai · {{ $userCounts['pakar'] }} Pakar · {{ $userCounts['admin'] }} Admin
                </div>
            </div>

            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Verifikasi Bukti</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ $verifiedEvidenceCount }}</div>
                <div class="text-xs text-[#5B5588]">Terverifikasi · {{ $pendingEvidenceCount }} menunggu pemeriksaan</div>
            </div>

            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Validasi Pakar (Lapis 2)</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ number_format($agreementRate, 2) }}%</div>
                <div class="text-xs text-[#5B5588]">{{ $totalValidated }} validasi · {{ $borderlineCount }} kasus borderline (67–69)</div>
            </div>

            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Skor SUS (Lapis 3)</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ number_format($susMean, 2) }}</div>
                <div class="text-xs text-[#5B5588]">{{ $susCount }} responden (Target ≥ 68.00)</div>
            </div>
        </section>

        <section class="sk-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1D1A4A]">Distribusi Kategori Kesiapan Mahasiswa Terkini</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($categoryCounts as $cat => $count)
                    <div class="rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] p-4">
                        <div class="text-xs font-bold text-[#5B5588]">{{ $cat }}</div>
                        <div class="text-2xl font-extrabold text-[#1D1A4A] mt-1">{{ $count }}</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-app-layout>
