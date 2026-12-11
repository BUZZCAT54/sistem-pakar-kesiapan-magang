<x-blind-layout title="Daftar Kasus Blind Validation">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl">Validasi Kasus Anonim (Blind Validation)</h1>
            <p class="text-sm text-[#5B5588] mt-1">Pilih <code class="font-semibold text-[#1D1A4A]">case_id</code> untuk menilai kesiapan magang mahasiswa secara objektif tanpa identitas.</p>
        </div>
    </x-slot>

    <div class="sk-card overflow-hidden">
        @if ($cases->isEmpty())
            <div class="p-8 text-center text-sm text-[#5B5588]">
                Belum ada kasus evaluasi lengkap (lolos gate kelengkapan) yang tersedia untuk validasi pakar.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                    <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                        <tr>
                            <th class="px-5 py-3">Case ID Anonim</th>
                            <th class="px-5 py-3">Versi Aturan</th>
                            <th class="px-5 py-3">Tanggal Evaluasi</th>
                            <th class="px-5 py-3">Status Validasi Anda</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCDAF0] bg-white">
                        @foreach ($cases as $case)
                            <tr>
                                <td class="px-5 py-3 font-mono font-bold text-[#1D1A4A]">{{ $case['case_id'] }}</td>
                                <td class="px-5 py-3 text-xs">{{ $case['rule_version'] }}</td>
                                <td class="px-5 py-3 text-xs text-[#5B5588]">{{ $case['created_at']?->format('d M Y, H:i') }}</td>
                                <td class="px-5 py-3">
                                    @if ($case['validation_status'] === \App\Models\ExpertValidation::STATUS_COMPLETED)
                                        <span class="sk-chip border-[#1D1A4A]">
                                            Selesai ({{ $case['expert_category'] }})
                                        </span>
                                    @elseif ($case['validation_status'] === \App\Models\ExpertValidation::STATUS_PENDING_NOTES)
                                        <span class="sk-chip border-[#D6287C] bg-[#FFF5FA] text-[#B81D68]">
                                            Menunggu Catatan Ketidaksesuaian
                                        </span>
                                    @else
                                        <span class="sk-chip bg-white text-[#5B5588]">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('pakar.cases.show', $case['case_id']) }}" class="sk-pill sk-pill--primary">
                                        {{ $case['validation_status'] === 'unvalidated' ? 'Mulai Nilai Kasus' : 'Buka Kasus' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-blind-layout>
