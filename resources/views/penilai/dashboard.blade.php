<x-app-layout title="Antrean Verifikasi Penilai">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">Antrean Verifikasi &amp; Penilaian Rubrik</h1>
                <p class="text-sm text-[#5B5588] mt-1">Periksa bukti unjuk kerja mahasiswa (0–100, batas minimum 70) atau kembalikan untuk perbaikan.</p>
            </div>
            <span class="sk-chip">
                {{ $pendingEvidences->count() }} Menunggu Verifikasi
            </span>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        {{-- Antrean Pending --}}
        <section class="sk-card p-6 space-y-4 sakuga-safe-parent">
            <h2 class="text-lg font-bold text-[#1D1A4A]">1. Antrean Bukti Menunggu Pemeriksaan</h2>

            @if ($pendingEvidences->isEmpty())
                <div class="rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] px-4 py-6 text-center text-sm text-[#5B5588]">
                    Tidak ada bukti berstatus <strong>Belum Diverifikasi</strong> saat ini. Bukti baru akan muncul otomatis setelah mahasiswa mengunggah artefak.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                        <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                            <tr>
                                <th class="px-4 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Indikator</th>
                                <th class="px-4 py-3">Bukti Terlampir</th>
                                <th class="px-4 py-3">Diunggah</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCDAF0] bg-white">
                            @foreach ($pendingEvidences as $ev)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#1D1A4A]">{{ $ev->student->name }}</div>
                                        <div class="text-xs text-[#5B5588]">{{ $ev->student->nim_nidn ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-[8px] bg-[#1D1A4A] text-white text-xs font-bold">{{ $ev->indicator->code }}</span>
                                        <span class="ms-1 font-medium">{{ $ev->indicator->name }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs space-y-1">
                                        @if ($ev->file_path)
                                            <div>Berkas: {{ $ev->original_filename ?? 'File privat' }}</div>
                                        @endif
                                        @if ($ev->file_url)
                                            <div class="text-[#5B5588] truncate max-w-xs">{{ $ev->file_url }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-[#5B5588]">{{ $ev->updated_at?->diffForHumans() }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('penilai.evidences.show', $ev) }}" class="sk-pill sk-pill--primary">
                                            Periksa &amp; Nilai
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Rekap Kesiapan Mahasiswa --}}
        <section class="sk-card p-6 space-y-4 sakuga-safe-parent">
            <h2 class="text-lg font-bold text-[#1D1A4A]">2. Rekap Status &amp; Pemicu Evaluasi Ulang Mahasiswa</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                    <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            @foreach ($indicators as $ind)
                                <th class="px-3 py-3 text-center">{{ $ind->code }}</th>
                            @endforeach
                            <th class="px-4 py-3">Status Evaluasi Terkini</th>
                            <th class="px-4 py-3 text-right">Evaluasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCDAF0] bg-white">
                        @forelse ($students as $student)
                            @php
                                $byInd = $student->evidences->keyBy('indicator_id');
                                $latest = $student->evaluations->first();
                            @endphp
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#1D1A4A]">{{ $student->name }}</div>
                                    <div class="text-xs text-[#5B5588]">{{ $student->nim_nidn ?? $student->email }}</div>
                                </td>
                                @foreach ($indicators as $ind)
                                    @php $ev = $byInd->get($ind->id); @endphp
                                    <td class="px-3 py-3 text-center text-xs">
                                        @if (! $ev || $ev->status === \App\Models\Evidence::STATUS_BELUM_TERSEDIA)
                                            <span class="text-[#5B5588]">-</span>
                                        @elseif ($ev->status === \App\Models\Evidence::STATUS_BELUM_DIVERIFIKASI)
                                            <a href="{{ route('penilai.evidences.show', $ev) }}" class="font-bold text-[#1D1A4A] underline">Pending</a>
                                        @else
                                            <a href="{{ route('penilai.evidences.show', $ev) }}" class="font-bold {{ $ev->score >= $ind->min_score ? 'text-[#1D1A4A]' : 'text-[#D6287C]' }} underline">
                                                {{ $ev->score }}
                                            </a>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-4 py-3 text-xs">
                                    @if ($latest)
                                        <span class="font-bold text-[#1D1A4A]">{{ $latest->final_category }}</span>
                                        <div class="text-[#5B5588]">{{ $latest->case_id }} · {{ $latest->rule_version }}</div>
                                    @else
                                        <span class="text-[#5B5588]">Belum dievaluasi</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right sakuga-safe-parent">
                                    <form method="POST" action="{{ route('penilai.students.evaluate', $student) }}" class="inline-block sakuga-safe-parent">
                                        @csrf
                                        <sakuga-button type="submit" variant="secondary">Evaluasi Ulang</sakuga-button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center text-sm text-[#5B5588]">Belum ada akun mahasiswa terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Riwayat Terverifikasi --}}
        @if ($verifiedEvidences->isNotEmpty())
            <section class="sk-card p-6 space-y-4 sakuga-safe-parent">
                <h2 class="text-lg font-bold text-[#1D1A4A]">3. Riwayat Terverifikasi Terbaru</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                        <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                            <tr>
                                <th class="px-4 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">Indikator</th>
                                <th class="px-4 py-3">Skor</th>
                                <th class="px-4 py-3">Penilai</th>
                                <th class="px-4 py-3 text-right">Ubah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCDAF0] bg-white">
                            @foreach ($verifiedEvidences as $ev)
                                <tr>
                                    <td class="px-4 py-3 font-semibold">{{ $ev->student->name }}</td>
                                    <td class="px-4 py-3">{{ $ev->indicator->code }}: {{ $ev->indicator->name }}</td>
                                    <td class="px-4 py-3 font-bold">{{ $ev->score }}</td>
                                    <td class="px-4 py-3 text-xs text-[#5B5588]">{{ $ev->verifier?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('penilai.evidences.show', $ev) }}" class="text-xs font-bold text-[#1D1A4A] underline hover:text-[#D6287C]">
                                            Edit Penilaian
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
