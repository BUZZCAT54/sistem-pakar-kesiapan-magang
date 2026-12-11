<x-app-layout title="Hasil Evaluasi & Jejak Inferensi">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">Hasil Evaluasi &amp; Jejak Inferensi</h1>
                <p class="text-sm text-[#5B5588] mt-1">
                    ID Kasus: <code class="font-bold text-[#1D1A4A]">{{ $evaluation->case_id }}</code> · Versi Aturan: <code class="font-bold text-[#1D1A4A]">{{ $evaluation->rule_version }}</code>
                </p>
            </div>

            <a href="{{ route('mahasiswa.dashboard') }}" class="sk-pill">
                Kembali ke Portofolio
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 sakuga-safe-parent">
        <section class="sk-card p-6 sakuga-safe-parent">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-xs font-bold uppercase text-[#5B5588]">Kategori Kesiapan Sistem</div>
                    <h2 class="text-2xl font-extrabold text-[#1D1A4A] mt-1">{{ $evaluation->final_category }}</h2>
                    @if ($evaluation->final_detail)
                        <p class="text-sm text-[#5B5588] mt-1">{{ $evaluation->final_detail }}</p>
                    @endif
                </div>
                <span class="sk-chip">
                    Dievaluasi {{ $evaluation->created_at?->format('d M Y, H:i') }}
                </span>
            </div>
        </section>

        <section class="sk-card p-6 sakuga-safe-parent">
            <div class="sakuga-tabs-clearance sakuga-safe-parent mb-6">
                <sakuga-tabs label="Panel Hasil Evaluasi" data-tabs-target="#eval-tabs-container" data-sync-query="tab">
                    <option value="ringkasan" selected>1. Ringkasan Kesiapan</option>
                    <option value="jejak">2. Jejak Aturan Aktif</option>
                    <option value="rekomendasi">3. Rekomendasi Perbaikan</option>
                </sakuga-tabs>
            </div>

            <div id="eval-tabs-container" class="space-y-6">
                <div data-sakuga-panel="ringkasan">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                            <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                                <tr>
                                    <th class="px-4 py-3">Kode</th>
                                    <th class="px-4 py-3">Indikator</th>
                                    <th class="px-4 py-3">Kategori</th>
                                    <th class="px-4 py-3">Status Bukti</th>
                                    <th class="px-4 py-3">Skor</th>
                                    <th class="px-4 py-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#DCDAF0] bg-white">
                                @foreach (($evaluation->evidence_snapshot_json ?? []) as $fact)
                                    @php
                                        $score = $fact['score'] ?? null;
                                        $minScore = $fact['min_score'] ?? 70;
                                        $status = $fact['status'] ?? 'belum_tersedia';
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-[#1D1A4A]">{{ $fact['code'] ?? '' }}</td>
                                        <td class="px-4 py-3">{{ $fact['name'] ?? '' }}</td>
                                        <td class="px-4 py-3 uppercase text-xs">{{ $fact['category'] ?? '' }}</td>
                                        <td class="px-4 py-3">{{ str_replace('_', ' ', ucfirst($status)) }}</td>
                                        <td class="px-4 py-3 font-bold">{{ $score !== null ? "{$score} / 100" : '-' }}</td>
                                        <td class="px-4 py-3">
                                            @if ($status !== 'terverifikasi')
                                                <span class="text-[#D6287C] font-semibold">Menunggu kelengkapan atau verifikasi (Gate R1)</span>
                                            @elseif ($score >= $minScore)
                                                <span class="text-[#1D1A4A] font-bold">Terpenuhi (≥ {{ $minScore }})</span>
                                            @else
                                                <span class="text-[#D6287C] font-bold">Belum Terpenuhi (&lt; {{ $minScore }})</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div data-sakuga-panel="jejak" class="hidden" hidden>
                    <h3 class="text-base font-bold text-[#1D1A4A] mb-3">Jejak Aturan Forward Chaining ({{ $evaluation->rule_version }})</h3>
                    <div class="space-y-3">
                        @forelse ($evaluation->traces as $trace)
                            <div class="rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] p-4 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-[8px] bg-[#1D1A4A] text-white text-xs font-bold">
                                            {{ $trace->rule?->rule_code ?? 'RULE' }}
                                        </span>
                                        <span class="font-bold text-sm text-[#1D1A4A]">
                                            {{ $trace->rule?->conclusion_category }}
                                        </span>
                                    </div>
                                    <span class="sk-chip uppercase">{{ $trace->rule?->rule_type }} · Prioritas {{ $trace->rule?->priority }}</span>
                                </div>
                                @if ($trace->rule?->conclusion_detail)
                                    <p class="text-xs text-[#5B5588]">{{ $trace->rule->conclusion_detail }}</p>
                                @endif
                                <pre class="text-xs bg-white border border-[#DCDAF0] rounded-[10px] p-3 overflow-x-auto text-[#1D1A4A]">{{ json_encode($trace->matched_facts_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        @empty
                            <p class="text-sm text-[#5B5588]">Belum ada jejak aturan yang tercatat untuk evaluasi ini.</p>
                        @endforelse
                    </div>
                </div>

                <div data-sakuga-panel="rekomendasi" class="hidden" hidden>
                    <h3 class="text-base font-bold text-[#1D1A4A] mb-3">Rekomendasi Latihan Terarah</h3>
                    @if ($evaluation->final_category === \App\Models\Evaluation::CATEGORY_BELUM_DAPAT_DINILAI)
                        <div class="rounded-[12px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] p-4 text-sm text-[#1D1A4A]">
                            Evaluasi tertahan di <strong>Completeness Gate (R1)</strong>. Lengkapi unggahan bukti dan tunggu verifikasi penilai agar rekomendasi berbasis skor dapat ditampilkan.
                        </div>
                    @elseif ($recommendations->isEmpty())
                        <div class="rounded-[12px] border-[1.5px] border-[#1D1A4A] bg-[#F4F3FC] p-4 text-sm text-[#1D1A4A]">
                            Seluruh indikator telah memenuhi batas minimum (≥ 70). Tidak ada rekomendasi perbaikan yang diperlukan.
                        </div>
                    @else
                        <div class="space-y-4">
                            @foreach ($recommendations as $rec)
                                <div class="rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-white p-4 space-y-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-[8px] bg-[#8F8DF7] text-[#1D1A4A] text-xs font-bold">{{ $rec->indicator?->code }}</span>
                                        <h4 class="font-bold text-sm text-[#1D1A4A]">{{ $rec->title }}</h4>
                                    </div>
                                    <div class="text-sm text-[#5B5588] whitespace-pre-line">{{ $rec->action_steps }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
