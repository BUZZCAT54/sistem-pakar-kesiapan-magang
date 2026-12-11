<x-app-layout title="Master Indikator Kompetensi">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Master Indikator Kompetensi (K1–K5)</h1>
            <p class="text-sm text-[#5B5588] mt-1">Kode <code class="font-bold text-[#1D1A4A]">K1–K5</code> dan pembagian kategori teknis/nonteknis dikunci untuk menjaga keutuhan basis aturan MECE.</p>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 sakuga-safe-parent">
        @foreach ($indicators as $ind)
            <section class="sk-card sakuga-safe-parent">
                <form method="POST" action="{{ route('admin.indicators.update', $ind) }}" class="sakuga-safe-parent">
                    @csrf
                    @method('PUT')

                    <div class="p-6 grid grid-cols-1 md:grid-cols-12 gap-4 items-end sakuga-safe-parent">
                        <div class="md:col-span-3">
                            <div class="text-xs font-bold text-[#5B5588] mb-1">Kode &amp; Kategori</div>
                            <div class="flex items-center gap-2 py-2">
                                <span class="px-2.5 py-1 rounded-[8px] bg-[#1D1A4A] text-white text-xs font-bold">{{ $ind->code }}</span>
                                <span class="sk-chip uppercase">{{ $ind->category }}</span>
                            </div>
                        </div>

                        <div class="md:col-span-6">
                            <label for="ind_name_{{ $ind->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">Nama Indikator</label>
                            <input id="ind_name_{{ $ind->code }}" name="name" type="text" required value="{{ $ind->name }}" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>

                        <div class="md:col-span-3">
                            <label for="ind_min_{{ $ind->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">Skor Minimum</label>
                            <input id="ind_min_{{ $ind->code }}" name="min_score" type="number" min="0" max="100" required value="{{ $ind->min_score }}" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>

                        <div class="md:col-span-6">
                            <label for="ind_desc_{{ $ind->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">Deskripsi</label>
                            <textarea id="ind_desc_{{ $ind->code }}" name="description" rows="2" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">{{ $ind->description }}</textarea>
                        </div>

                        <div class="md:col-span-6">
                            <label for="ind_ev_{{ $ind->code }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">Bukti Unjuk Kerja yang Diterima</label>
                            <textarea id="ind_ev_{{ $ind->code }}" name="accepted_evidence" rows="2" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">{{ $ind->accepted_evidence }}</textarea>
                        </div>
                    </div>

                    <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                        <sakuga-button type="submit" data-sakuga-key="ind-{{ $ind->code }}">Simpan {{ $ind->code }}</sakuga-button>
                    </div>
                </form>
            </section>
        @endforeach
    </div>
</x-app-layout>
