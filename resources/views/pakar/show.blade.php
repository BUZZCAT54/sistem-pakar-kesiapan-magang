<x-blind-layout :title="'Blind Review ' . $caseId">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl">Kasus Anonim <span class="font-mono">{{ $caseId }}</span></h1>
                <p class="text-sm text-[#5B5588] mt-1">
                    Versi Aturan: <code class="font-bold text-[#1D1A4A]">{{ $ruleVersion }}</code> · Dievaluasi {{ $evaluatedAt?->format('d M Y, H:i') }}
                </p>
            </div>
            <a href="{{ route('pakar.dashboard') }}" class="sk-pill">
                Kembali ke Daftar Kasus
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($errors->any())
            <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="sk-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1D1A4A]">Ringkasan Bukti &amp; Skor Rubrik Terverifikasi (K1–K5)</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                    <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Indikator</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Skor Rubrik</th>
                            <th class="px-4 py-3">Catatan Penilai</th>
                            <th class="px-4 py-3">Artefak Anonim</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCDAF0] bg-white">
                        @foreach ($indicators as $item)
                            <tr>
                                <td class="px-4 py-3 font-bold">{{ $item['code'] }}</td>
                                <td class="px-4 py-3">{{ $item['name'] }}</td>
                                <td class="px-4 py-3 text-xs uppercase">{{ $item['category'] }}</td>
                                <td class="px-4 py-3 font-bold">
                                    {{ $item['score'] ?? '-' }} / 100
                                    <span class="text-xs font-normal text-[#5B5588]">(min {{ $item['min_score'] }})</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#5B5588]">{{ $item['notes'] ?: '-' }}</td>
                                <td class="px-4 py-3 text-xs space-y-1">
                                    @if ($item['has_snapshot_file'])
                                        <a href="{{ route('pakar.cases.download', [$caseId, $item['code']]) }}" class="sk-pill">
                                            Unduh {{ $caseId }}_{{ $item['code'] }}
                                        </a>
                                    @endif
                                    @if ($item['has_url'] && ! $item['has_snapshot_file'])
                                        <span class="sk-chip">
                                            Bukti berupa tautan eksternal terverifikasi oleh Penilai
                                        </span>
                                    @elseif ($item['has_url'])
                                        <div class="text-[#5B5588]">+ Tautan eksternal terverifikasi oleh Penilai</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if (! $revealed)
            <section class="sk-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-[#1D1A4A]">Tahap 1: Keputusan Kesiapan Pakar (Independen)</h2>
                    <p class="text-xs text-[#5B5588] mt-1">
                        Keputusan sistem sengaja disembunyikan. Setelah Anda menyimpan pilihan ini, keputusan pakar akan dikunci permanen lalu hasil sistem dibuka untuk perbandingan.
                    </p>
                </div>

                <form method="POST" action="{{ route('pakar.cases.judgment', $caseId) }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach (\App\Models\Evaluation::EXPERT_CATEGORIES as $category)
                            <label class="flex items-center gap-3 p-4 min-h-[44px] rounded-[15px] border-[1.5px] border-[#DCDAF0] cursor-pointer hover:border-[#1D1A4A]">
                                <input type="radio"
                                       name="expert_category"
                                       value="{{ $category }}"
                                       required
                                       class="text-[#1D1A4A] focus:ring-[#D6287C]">
                                <span class="text-sm font-bold text-[#1D1A4A]">{{ $category }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div>
                        <button type="submit" class="sk-pill sk-pill--primary">
                            Kunci &amp; Simpan Keputusan Pakar
                        </button>
                    </div>
                </form>
            </section>
        @else
            <section class="sk-card p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-[15px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] p-4">
                        <div class="text-xs font-bold uppercase text-[#5B5588]">Keputusan Pakar (Terkunci)</div>
                        <div class="text-xl font-extrabold text-[#1D1A4A] mt-1">{{ $validation->expert_category }}</div>
                    </div>

                    <div class="rounded-[15px] border-[1.5px] border-[#1D1A4A] bg-white p-4">
                        <div class="text-xs font-bold uppercase text-[#5B5588]">Keputusan Sistem ({{ $ruleVersion }})</div>
                        <div class="text-xl font-extrabold text-[#1D1A4A] mt-1">{{ $systemCategory }}</div>
                        @if ($systemDetail)
                            <div class="text-xs text-[#5B5588] mt-1">{{ $systemDetail }}</div>
                        @endif
                    </div>
                </div>

                @if ($validation->expert_category === $systemCategory)
                    <div class="rounded-[12px] border-[1.5px] border-[#1D1A4A] bg-[#F4F3FC] px-4 py-3 text-sm text-[#1D1A4A] font-semibold">
                        Hasil pakar sesuai dengan keputusan sistem (Agreement). Validasi selesai.
                    </div>
                @else
                    <div class="rounded-[15px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] p-5 space-y-3">
                        <h3 class="text-sm font-bold text-[#1D1A4A]">
                            Terdeteksi Perbedaan Keputusan: Catatan Alasan Ketidaksesuaian
                        </h3>

                        <form method="POST" action="{{ route('pakar.cases.discrepancy', $caseId) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="discrepancy_notes" class="block text-xs font-bold text-[#1D1A4A] mb-1">
                                    Alasan Ilmiah / Pertimbangan Pakar (Wajib diisi)
                                </label>
                                <textarea id="discrepancy_notes"
                                          name="discrepancy_notes"
                                          rows="3"
                                          required
                                          placeholder="Contoh: Skor K2=68 berada di batas borderline, namun kualitas relasi skema masih layak magang."
                                          class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-white text-sm text-[#1D1A4A] focus:border-[#1D1A4A]">{{ old('discrepancy_notes', $validation->discrepancy_notes) }}</textarea>
                            </div>

                            <button type="submit" class="sk-pill sk-pill--primary">
                                Simpan Catatan Ketidaksesuaian
                            </button>
                        </form>
                    </div>
                @endif

                <div class="pt-3 border-t-[1.5px] border-[#DCDAF0] space-y-2">
                    <h3 class="text-sm font-bold text-[#1D1A4A]">Jejak Inferensi Sistem ({{ $caseId }})</h3>
                    <div class="space-y-2">
                        @foreach ($traces as $trace)
                            <div class="text-xs rounded-[12px] border border-[#DCDAF0] bg-[#F4F3FC] px-3.5 py-2.5">
                                <span class="font-bold text-[#1D1A4A]">{{ $trace->rule?->rule_code }}</span>:
                                {{ $trace->rule?->conclusion_category }}
                                @if ($trace->rule?->conclusion_detail)
                                    ({{ $trace->rule->conclusion_detail }})
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-blind-layout>
