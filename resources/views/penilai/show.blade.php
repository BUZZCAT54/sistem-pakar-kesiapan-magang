<x-app-layout title="Verifikasi Bukti Mahasiswa">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">
                    Pemeriksaan Bukti {{ $evidence->indicator->code }}: {{ $evidence->indicator->name }}
                </h1>
                <p class="text-sm text-[#5B5588] mt-1">
                    Mahasiswa: <strong class="text-[#1D1A4A]">{{ $evidence->student->name }}</strong> ({{ $evidence->student->nim_nidn ?? $evidence->student->email }})
                </p>
            </div>
            <a href="{{ route('penilai.dashboard') }}" class="sk-pill">
                Kembali ke Antrean
            </a>
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 sakuga-safe-parent">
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
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#1D1A4A]">Artefak Bukti Terlampir</h2>
                <span class="sk-chip">Kriteria Minimum: Skor ≥ {{ $evidence->indicator->min_score }}</span>
            </div>

            <div class="text-xs bg-[#F4F3FC] border border-[#DCDAF0] rounded-[12px] p-3.5 text-[#1D1A4A]">
                <strong>Bukti Diterima:</strong> {{ $evidence->indicator->accepted_evidence }}
            </div>

            <div class="flex flex-wrap items-center gap-3 text-sm">
                @if ($evidence->file_path)
                    <a href="{{ route('evidences.download', $evidence) }}" class="sk-pill sk-pill--primary">
                        Unduh Berkas ({{ $evidence->original_filename ?? 'Berkas' }})
                    </a>
                @endif
                @if ($evidence->file_url)
                    <a href="{{ $evidence->file_url }}" target="_blank" rel="noopener noreferrer" class="sk-pill">
                        Buka Tautan Eksternal
                    </a>
                @endif
            </div>

            @if ($evidence->student_notes)
                <div class="text-sm text-[#1D1A4A] border-t-[1.5px] border-[#DCDAF0] pt-3">
                    <span class="text-xs font-bold text-[#5B5588] block mb-1">Catatan Mahasiswa:</span>
                    {{ $evidence->student_notes }}
                </div>
            @endif
        </section>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 sakuga-safe-parent">
            <section class="sk-card flex flex-col justify-between sakuga-safe-parent">
                <div class="p-6 space-y-4 sakuga-safe-parent">
                    <h2 class="text-base font-bold text-[#1D1A4A]">Verifikasi &amp; Tetapkan Skor Rubrik</h2>

                    <form id="verify-form" method="POST" action="{{ route('penilai.evidences.verify', $evidence) }}" class="space-y-4 sakuga-safe-parent">
                        @csrf
                        @php $initialScore = (int) old('score', $evidence->score ?? 75); @endphp

                        <div class="space-y-2 sakuga-safe-parent">
                            <div class="flex items-center justify-between gap-2">
                                <label for="score" class="text-sm font-bold text-[#1D1A4A]">Skor Rubrik (0–100)</label>
                                <input id="score"
                                       name="score"
                                       type="number"
                                       min="0"
                                       max="100"
                                       required
                                       value="{{ $initialScore }}"
                                       class="w-24 rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm font-bold text-center text-[#1D1A4A] focus:border-[#1D1A4A] focus:ring-[#8F8DF7]">
                            </div>

                            <div class="pt-2 sakuga-safe-parent">
                                <sakuga-slider
                                    id="score-slider"
                                    min="0"
                                    max="100"
                                    step="1"
                                    unit=""
                                    value="{{ $initialScore }}"
                                    label="Slider Skor Rubrik"
                                ></sakuga-slider>
                            </div>
                        </div>

                        <div>
                            <label for="verify_notes" class="block text-sm font-bold text-[#1D1A4A] mb-1">Catatan Penilai (Rubrik)</label>
                            <textarea id="verify_notes"
                                      name="notes"
                                      rows="3"
                                      placeholder="Jelaskan kesesuaian artefak terhadap rubrik..."
                                      class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A] focus:border-[#1D1A4A] focus:ring-[#8F8DF7]">{{ old('notes', $evidence->notes) }}</textarea>
                        </div>
                    </form>
                </div>

                <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                    <sakuga-button type="submit" form="verify-form" data-sakuga-key="verify-{{ $evidence->id }}">
                        Verifikasi &amp; Simpan Skor
                    </sakuga-button>
                </div>
            </section>

            <section class="sk-card flex flex-col justify-between sakuga-safe-parent">
                <div class="p-6 space-y-4 sakuga-safe-parent">
                    <div>
                        <h2 class="text-base font-bold text-[#D6287C]">Kembalikan untuk Perbaikan</h2>
                        <p class="text-xs text-[#5B5588] mt-1">
                            Gunakan apabila berkas rusak, tautan tidak dapat diakses, atau bukti tidak sesuai indikator. Status kembali menjadi Belum Tersedia.
                        </p>
                    </div>

                    <form id="return-form" method="POST" action="{{ route('penilai.evidences.return', $evidence) }}" class="space-y-4 sakuga-safe-parent">
                        @csrf

                        <div>
                            <label for="return_notes" class="block text-sm font-bold text-[#1D1A4A] mb-1">Alasan Pengembalian (Wajib)</label>
                            <textarea id="return_notes"
                                      name="notes"
                                      rows="5"
                                      required
                                      placeholder="Contoh: Berkas PDF tidak dapat dibuka atau link GitHub masih private."
                                      class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A] focus:border-[#D6287C] focus:ring-[#FF5FA8]">{{ old('notes') }}</textarea>
                        </div>
                    </form>
                </div>

                <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                    <sakuga-button type="submit" form="return-form" variant="secondary">
                        Kembalikan ke Mahasiswa
                    </sakuga-button>
                </div>
            </section>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const num = document.getElementById('score');
                const slider = document.getElementById('score-slider');
                if (!num || !slider) return;

                const syncFromSlider = () => { num.value = String(slider.value); };
                slider.addEventListener('input', syncFromSlider);
                slider.addEventListener('change', syncFromSlider);
                num.addEventListener('input', () => {
                    const n = Math.max(0, Math.min(100, Number(num.value || 0)));
                    slider.value = n;
                });
            });
        </script>
    @endpush
</x-app-layout>
