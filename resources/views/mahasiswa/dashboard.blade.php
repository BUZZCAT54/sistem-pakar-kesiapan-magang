<x-app-layout title="Portofolio & Bukti Mahasiswa">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4 sakuga-safe-parent">
            <div>
                <h1 class="sk-title text-2xl sm:text-3xl">Portofolio &amp; Kesiapan Kompetensi</h1>
                <p class="text-sm text-[#5B5588] mt-1">
                    {{ $student->name }} @if($student->nim_nidn) · NIM {{ $student->nim_nidn }} @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 sakuga-safe-parent">
                <a href="{{ route('mahasiswa.evaluations.show') }}" class="sk-pill">
                    Detail Evaluasi
                </a>

                <form method="POST" action="{{ route('mahasiswa.evaluations.run') }}" class="sakuga-safe-parent">
                    @csrf
                    <sakuga-button type="submit" data-sakuga-key="run-evaluation">
                        Jalankan Evaluasi
                    </sakuga-button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        @if ($errors->any())
            <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                <div class="font-bold mb-1">Periksa kembali input bukti Anda:</div>
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch sakuga-safe-parent">
            <div class="lg:col-span-7 sk-card flex flex-col justify-between sakuga-safe-parent">
                <div class="p-6 space-y-4 sakuga-safe-parent">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold uppercase text-[#5B5588]">Progres Verifikasi Bukti</div>
                            <h2 class="text-lg font-bold text-[#1D1A4A]">{{ $verifiedCount }} dari {{ $totalIndicators }} Indikator Terverifikasi</h2>
                        </div>
                        <span class="sk-chip">{{ $progressPercent }}% Selesai</span>
                    </div>

                    @php $progressFraction = number_format($progressPercent / 100, 2, '.', ''); @endphp
                    <div class="sakuga-progress-clearance sakuga-safe-parent">
                        <sakuga-progress
                            id="mahasiswa-progress"
                            value="{{ $progressFraction }}"
                            label="Kelengkapan Terverifikasi"
                        ></sakuga-progress>
                    </div>
                </div>

                <div class="sk-card-acts text-xs text-[#5B5588]">
                    Selama ada indikator berstatus Belum Tersedia atau Belum Diverifikasi, aturan <code class="font-semibold text-[#1D1A4A]">R1</code> menahan evaluasi pada <strong>Belum Dapat Dinilai</strong> tanpa penalti skor 0.
                </div>
            </div>

            <div class="lg:col-span-5 card-3d-scene sakuga-safe-parent">
                <div class="card-3d h-full flex flex-col justify-between sakuga-safe-parent" data-3d-tilt>
                    <div class="p-6 space-y-2">
                        @if ($latestEvaluation)
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase text-[#5B5588]">Hasil Evaluasi Terakhir</span>
                                <span class="sk-chip font-mono">{{ $latestEvaluation->case_id }} · {{ $latestEvaluation->rule_version }}</span>
                            </div>
                            <div class="text-2xl font-extrabold text-[#1D1A4A] pt-1">{{ $latestEvaluation->final_category }}</div>
                            @if ($latestEvaluation->final_detail)
                                <p class="text-sm text-[#5B5588]">{{ $latestEvaluation->final_detail }}</p>
                            @endif
                        @else
                            <div class="text-xs font-bold uppercase text-[#5B5588]">Status Evaluasi</div>
                            <div class="text-xl font-extrabold text-[#1D1A4A] pt-1">Belum Dievaluasi</div>
                            <p class="text-sm text-[#5B5588]">Unggah bukti lalu tekan Jalankan Evaluasi untuk melihat status kesiapan awal.</p>
                        @endif
                    </div>

                    <div class="sk-card-acts flex items-center justify-between gap-2 text-xs">
                        @if ($latestEvaluation)
                            <span class="text-[#5B5588]">Diperbarui {{ $latestEvaluation->created_at?->diffForHumans() }}</span>
                            <a href="{{ route('mahasiswa.evaluations.show') }}" class="font-bold text-[#1D1A4A] underline hover:text-[#D6287C]">
                                Buka Jejak &amp; Rekomendasi
                            </a>
                        @else
                            <span class="text-[#5B5588]">Siap menerima unggahan K1–K5</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-5 sakuga-safe-parent">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="sk-title text-xl">Daftar Indikator Kompetensi (K1–K5)</h2>
                <span class="sk-chip">Standar kelulusan per indikator: skor ≥ 70</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sakuga-safe-parent">
                @foreach ($indicators as $indicator)
                    @php
                        $ev = $evidences->get($indicator->id);
                        $status = $ev?->status ?? \App\Models\Evidence::STATUS_BELUM_TERSEDIA;
                        $badgeStyle = match ($status) {
                            \App\Models\Evidence::STATUS_TERVERIFIKASI => 'border-[#1D1A4A] bg-[#F4F3FC] text-[#1D1A4A]',
                            \App\Models\Evidence::STATUS_BELUM_DIVERIFIKASI => 'border-[#8F8DF7] bg-[#F4F3FC] text-[#1D1A4A]',
                            default => 'border-[#DCDAF0] bg-[#FFFFFF] text-[#5B5588]',
                        };
                        $statusLabel = match ($status) {
                            \App\Models\Evidence::STATUS_TERVERIFIKASI => 'Terverifikasi',
                            \App\Models\Evidence::STATUS_BELUM_DIVERIFIKASI => 'Belum Diverifikasi',
                            default => 'Belum Tersedia',
                        };
                    @endphp

                    <article class="sk-card flex flex-col justify-between sakuga-safe-parent">
                        <div class="p-6 space-y-4 sakuga-safe-parent">
                            <div class="flex items-start justify-between gap-3 sakuga-safe-parent">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-[8px] bg-[#1D1A4A] text-white text-xs font-bold">{{ $indicator->code }}</span>
                                        <span class="sk-chip uppercase">{{ $indicator->category }}</span>
                                        <span class="px-2.5 py-0.5 rounded-[8px] border text-xs font-semibold {{ $badgeStyle }}">
                                            {{ $statusLabel }}
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold text-[#1D1A4A]">{{ $indicator->name }}</h3>
                                </div>

                                <div class="sakuga-tooltip-clearance -mt-12 shrink-0 sakuga-safe-parent">
                                    <sakuga-tooltip
                                        label="Panduan bukti {{ $indicator->code }}"
                                        tip="Bukti diterima: {{ $indicator->accepted_evidence }} (Min. skor {{ $indicator->min_score }})">
                                        ?
                                    </sakuga-tooltip>
                                </div>
                            </div>

                            <p class="text-sm text-[#5B5588]">{{ $indicator->description }}</p>

                            <div class="text-xs text-[#1D1A4A] bg-[#F4F3FC] border border-[#DCDAF0] rounded-[12px] px-3.5 py-2.5">
                                <strong>Bukti Diterima:</strong> {{ $indicator->accepted_evidence }}
                            </div>

                            @if ($ev && $ev->status === \App\Models\Evidence::STATUS_TERVERIFIKASI)
                                <div class="rounded-[12px] border-[1.5px] px-3.5 py-2.5 text-sm {{ $ev->score >= $indicator->min_score ? 'border-[#1D1A4A] bg-[#F4F3FC] text-[#1D1A4A]' : 'border-[#D6287C] bg-[#FFF5FA] text-[#1D1A4A]' }}">
                                    <div class="flex items-center justify-between font-bold">
                                        <span>Skor Rubrik: {{ $ev->score }} / 100 (Min. {{ $indicator->min_score }})</span>
                                        <span>{{ $ev->score >= $indicator->min_score ? 'Terpenuhi' : 'Belum Terpenuhi' }}</span>
                                    </div>
                                    @if ($ev->notes)
                                        <p class="text-xs mt-1 text-[#5B5588]">Catatan Penilai: {{ $ev->notes }}</p>
                                    @endif
                                </div>
                            @elseif ($ev && $ev->notes && $status === \App\Models\Evidence::STATUS_BELUM_TERSEDIA)
                                <div class="rounded-[12px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
                                    <strong>Dikembalikan Penilai untuk Perbaikan:</strong> {{ $ev->notes }}
                                </div>
                            @endif

                            @if ($ev && ($ev->file_path || $ev->file_url))
                                <div class="flex flex-wrap items-center gap-3 text-xs">
                                    @if ($ev->file_path)
                                        <a href="{{ route('evidences.download', $ev) }}" class="sk-pill">
                                            Unduh Berkas ({{ $ev->original_filename ?? 'Berkas' }})
                                        </a>
                                    @endif
                                    @if ($ev->file_url)
                                        <a href="{{ $ev->file_url }}" target="_blank" rel="noopener noreferrer" class="sk-pill break-all">
                                            Buka Tautan Bukti
                                        </a>
                                    @endif
                                </div>
                            @endif

                            <form id="form-{{ $indicator->code }}"
                                  method="POST"
                                  action="{{ route('mahasiswa.evidences.store', $indicator) }}"
                                  enctype="multipart/form-data"
                                  class="space-y-3 pt-2 sakuga-safe-parent">
                                @csrf

                                <div>
                                    <label for="file_{{ $indicator->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">
                                        Unggah Berkas (PDF, ZIP, JPG/PNG/WEBP, DOC/PPT/SQL, maks 10 MB)
                                    </label>
                                    <input id="file_{{ $indicator->code }}"
                                           name="file"
                                           type="file"
                                           accept=".pdf,.zip,.jpg,.jpeg,.png,.webp,.doc,.docx,.ppt,.pptx,.sql"
                                           class="block w-full text-xs text-[#1D1A4A] file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-[1.5px] file:border-[#DCDAF0] file:text-xs file:font-semibold file:bg-white file:text-[#1D1A4A] hover:file:border-[#1D1A4A]">
                                </div>

                                <div class="sakuga-safe-parent">
                                    <label for="url_{{ $indicator->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">
                                        Tautan Bukti Eksternal (GitHub / Drive / Demo URL)
                                    </label>
                                    <sakuga-input
                                        id="url_{{ $indicator->code }}"
                                        name="file_url"
                                        type="url"
                                        label="Tautan Bukti {{ $indicator->code }}"
                                        value="{{ old('file_url', $ev?->file_url) }}"
                                        placeholder="https://github.com/username/proyek"
                                    ></sakuga-input>
                                </div>

                                <div>
                                    <label for="notes_{{ $indicator->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">
                                        Catatan Mahasiswa (Opsional)
                                    </label>
                                    <textarea id="notes_{{ $indicator->code }}"
                                              name="student_notes"
                                              rows="2"
                                              placeholder="Ringkas bagian dokumen atau repositori yang perlu diperiksa..."
                                              class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A] focus:border-[#1D1A4A] focus:ring-[#8F8DF7]">{{ old('student_notes', $ev?->student_notes) }}</textarea>
                                </div>
                            </form>
                        </div>

                        <div class="sk-card-acts flex items-center justify-between gap-2 sakuga-safe-parent">
                            <span class="text-xs text-[#5B5588]">Simpan ulang mereset status ke Belum Diverifikasi</span>
                            <sakuga-button type="submit" form="form-{{ $indicator->code }}" data-sakuga-key="upload-{{ $indicator->code }}">
                                Simpan Bukti {{ $indicator->code }}
                            </sakuga-button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const prog = document.getElementById('mahasiswa-progress');
                if (prog && typeof prog.set === 'function') {
                    prog.set({{ $progressFraction }}, true);
                }
            });
        </script>
    @endpush
</x-app-layout>
