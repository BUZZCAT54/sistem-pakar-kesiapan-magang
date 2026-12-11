<x-app-layout title="Master Rekomendasi Perbaikan">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Master Rekomendasi Latihan Terarah (R7_K1..K5)</h1>
            <p class="text-sm text-[#5B5588] mt-1">Kelola langkah latihan perbaikan yang dilampirkan secara otomatis saat skor indikator &lt; 70.</p>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        <section class="sk-card sakuga-safe-parent">
            <form method="POST" action="{{ route('admin.recommendations.store') }}" class="sakuga-safe-parent">
                @csrf
                <div class="p-6 space-y-4 sakuga-safe-parent">
                    <h2 class="text-base font-bold text-[#1D1A4A]">Tambah Rekomendasi</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="rec_ind" class="block text-xs font-bold mb-1">Indikator</label>
                            <select id="rec_ind" name="indicator_id" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                @foreach ($indicators as $ind)
                                    <option value="{{ $ind->id }}">{{ $ind->code }}: {{ $ind->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="rec_title" class="block text-xs font-bold mb-1">Judul Rekomendasi</label>
                            <input id="rec_title" name="title" type="text" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                        </div>
                    </div>
                    <div>
                        <label for="rec_steps" class="block text-xs font-bold mb-1">Langkah Latihan</label>
                        <textarea id="rec_steps" name="action_steps" rows="3" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm"></textarea>
                    </div>
                </div>
                <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                    <sakuga-button type="submit" data-sakuga-key="create-recommendation">Tambah Rekomendasi</sakuga-button>
                </div>
            </form>
        </section>

        <section class="space-y-4">
            @foreach ($recommendations as $rec)
                <article class="sk-card p-5 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-[8px] bg-[#1D1A4A] text-white text-xs font-bold">{{ $rec->indicator?->code }}</span>
                            <h3 class="font-bold text-sm text-[#1D1A4A]">{{ $rec->title }}</h3>
                        </div>
                        <form method="POST" action="{{ route('admin.recommendations.destroy', $rec) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sk-pill border-[#D6287C] text-[#B81D68] hover:bg-[#FFF5FA]">
                                Hapus
                            </button>
                        </form>
                    </div>
                    <p class="text-sm text-[#5B5588] whitespace-pre-line">{{ $rec->action_steps }}</p>
                </article>
            @endforeach
        </section>
    </div>
</x-app-layout>
