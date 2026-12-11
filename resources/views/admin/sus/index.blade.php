<x-app-layout title="Laporan Kuesioner SUS">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">Rekapitulasi Pengujian Kegunaan (SUS, Lapis 3)</h1>
                <p class="text-sm text-[#5B5588] mt-1">Target penerimaan PRD: rata-rata SUS ≥ 68.00 (kategori unggul ≥ 80.00).</p>
            </div>
            <a href="{{ route('admin.sus.export') }}" class="sk-pill sk-pill--primary">
                Ekspor CSV SUS
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 sakuga-safe-parent">
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Rata-Rata Keseluruhan</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ number_format($overallMean, 2) }}</div>
                <div class="text-xs font-bold text-[#1D1A4A]">{{ $ratingBadge }} ({{ $totalCount }} responden)</div>
            </div>
            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Responden Mahasiswa</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ number_format($mahasiswaMean, 2) }}</div>
                <div class="text-xs text-[#5B5588]">{{ $mahasiswaCount }} responden</div>
            </div>
            <div class="sk-card p-5 space-y-1">
                <div class="text-xs font-bold uppercase text-[#5B5588]">Responden Penilai</div>
                <div class="text-3xl font-extrabold text-[#1D1A4A]">{{ number_format($penilaiMean, 2) }}</div>
                <div class="text-xs text-[#5B5588]">{{ $penilaiCount }} responden</div>
            </div>
        </section>

        <section class="sk-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1D1A4A]">Daftar Responden Anonim</h2>
            @if ($responses->isEmpty())
                <div class="text-sm text-[#5B5588] py-6 text-center bg-[#F4F3FC] rounded-[12px] border border-[#DCDAF0]">
                    Belum ada responden yang mengisi kuesioner SUS. Mahasiswa dan penilai dapat mengisi di menu <strong>Kuesioner SUS</strong>.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                        <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                            <tr>
                                <th class="px-4 py-3">ID Anonim</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Skor SUS</th>
                                <th class="px-4 py-3">Catatan</th>
                                <th class="px-4 py-3">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCDAF0] bg-white">
                            @foreach ($responses as $r)
                                <tr>
                                    <td class="px-4 py-3 font-mono font-bold">SUS-{{ $r->id }}</td>
                                    <td class="px-4 py-3 uppercase text-xs">{{ $r->respondent_role }}</td>
                                    <td class="px-4 py-3 font-extrabold text-[#1D1A4A]">{{ number_format($r->sus_score, 2) }}</td>
                                    <td class="px-4 py-3 text-xs text-[#5B5588]">{{ $r->notes ?: '-' }}</td>
                                    <td class="px-4 py-3 text-xs text-[#5B5588]">{{ $r->created_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
