<x-app-layout title="Kuesioner System Usability Scale (SUS)">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Kuesioner Kegunaan Sistem (SUS 10-Item)</h1>
            <p class="text-sm text-[#5B5588] mt-1">
                Pengujian Lapis 3 (Brooke, 1996): nilai pengalaman Anda menggunakan sistem (1 = Sangat Tidak Setuju, 5 = Sangat Setuju).
            </p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 sakuga-safe-parent">
        @if ($errors->any())
            <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($existing)
            <section class="sk-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-xs font-bold uppercase text-[#5B5588]">Kuesioner SUS Anda Sudah Tercatat</div>
                        <h2 class="text-2xl font-extrabold text-[#1D1A4A] mt-1">Skor SUS: {{ number_format($existing->sus_score, 2) }} / 100</h2>
                    </div>
                    <span class="sk-chip">
                        Peran: {{ ucfirst($existing->respondent_role) }}
                    </span>
                </div>

                <div class="divide-y divide-[#DCDAF0] border-t border-[#DCDAF0] pt-2">
                    @foreach ($questions as $num => $text)
                        @php $field = "q{$num}"; @endphp
                        <div class="py-3 flex items-center justify-between gap-4 text-sm">
                            <span class="text-[#1D1A4A]"><strong>{{ $num }}.</strong> {{ $text }}</span>
                            <span class="shrink-0 sk-chip font-bold">{{ $existing->{$field} }} / 5</span>
                        </div>
                    @endforeach
                </div>

                @if ($existing->notes)
                    <div class="text-xs text-[#5B5588] bg-[#F4F3FC] rounded-[12px] p-3 border border-[#DCDAF0]">
                        <strong>Saran/Catatan Anda:</strong> {{ $existing->notes }}
                    </div>
                @endif
            </section>
        @else
            <section class="sk-card sakuga-safe-parent">
                <form id="sus-form" method="POST" action="{{ route('sus.store') }}" class="sakuga-safe-parent">
                    @csrf

                    <div class="p-6 space-y-6 sakuga-safe-parent">
                        <div class="divide-y divide-[#DCDAF0] sakuga-safe-parent">
                            @foreach ($questions as $num => $text)
                                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sakuga-safe-parent">
                                    <label class="text-sm text-[#1D1A4A] max-w-xl">
                                        <span class="font-bold">Q{{ $num }}.</span> {{ $text }}
                                    </label>

                                    <div class="shrink-0 sakuga-safe-parent">
                                        <sakuga-rating
                                            name="q{{ $num }}"
                                            label="Skor pertanyaan {{ $num }}"
                                            value="{{ old("q{$num}", 0) }}"
                                            required
                                        ></sakuga-rating>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <label for="sus_notes" class="block text-sm font-bold text-[#1D1A4A] mb-1">
                                Saran Perbaikan Antarmuka / Alur (Opsional)
                            </label>
                            <textarea id="sus_notes"
                                      name="notes"
                                      rows="3"
                                      placeholder="Bagikan bagian yang paling membantu atau perlu diperjelas..."
                                      class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A] focus:border-[#1D1A4A]">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <div class="sk-card-acts flex items-center justify-between gap-3 sakuga-safe-parent">
                        <span class="text-xs text-[#5B5588]">Setiap responden hanya dapat mengisi satu kali.</span>
                        <sakuga-button type="submit" data-sakuga-key="submit-sus">
                            Kirim Jawaban SUS
                        </sakuga-button>
                    </div>
                </form>
            </section>
        @endif
    </div>
</x-app-layout>
