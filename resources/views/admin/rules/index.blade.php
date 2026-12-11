<x-app-layout title="Manajemen Basis Aturan & Simulator">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Basis Aturan IF–THEN, Freeze &amp; Simulator</h1>
            <p class="text-sm text-[#5B5588] mt-1">Kelola versi aturan, bekukan (Freeze Version) sebelum evaluasi riset, dan uji skenario via simulator dry-run.</p>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        @if ($errors->any())
            <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="sk-card p-6 space-y-5 sakuga-safe-parent">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-[#1D1A4A]">Versi Basis Aturan</h2>
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        @foreach ($versions as $ver)
                            <a href="{{ route('admin.rules.index', ['version' => $ver['version']]) }}"
                               class="sk-pill {{ $selectedVersion === $ver['version'] ? 'border-[#1D1A4A] bg-[#F4F3FC]' : '' }}">
                                <span class="font-mono">{{ $ver['version'] }}</span>
                                @if ($ver['is_active'])
                                    <span class="sk-chip text-[11px]">Aktif</span>
                                @endif
                                @if ($ver['is_frozen'])
                                    <span class="px-2 py-0.5 rounded-[6px] bg-[#1D1A4A] text-white text-[11px]">Frozen</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.rules.clone') }}" class="flex flex-wrap items-end gap-2 sakuga-safe-parent">
                    @csrf
                    <input type="hidden" name="source_version" value="{{ $selectedVersion }}">
                    <div>
                        <label for="new_version" class="block text-xs font-bold text-[#1D1A4A] mb-1">Kloning {{ $selectedVersion }} ke Versi Baru</label>
                        <input id="new_version" name="new_version" type="text" required placeholder="mis. v1.1" class="rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                    </div>
                    <button type="submit" class="sk-pill">
                        Kloning Versi
                    </button>
                </form>
            </div>

            @if ($selectedMeta)
                <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t-[1.5px] border-[#DCDAF0] sakuga-safe-parent">
                    <div class="text-xs text-[#5B5588] space-y-1">
                        <div>
                            <strong class="text-[#1D1A4A]">Status Versi {{ $selectedVersion }}:</strong>
                            {{ $selectedMeta['is_active'] ? 'Aktif untuk evaluasi baru' : 'Tidak aktif' }} ·
                            {{ $selectedMeta['is_frozen'] ? 'Terkunci Permanen (Frozen)' : 'Draft / Dapat Diedit' }}
                        </div>
                        <div>
                            <strong class="text-[#1D1A4A]">Persetujuan Pakar:</strong>
                            @if ($selectedMeta['expert_approved_at'])
                                <span class="text-[#1D1A4A] font-bold">Disetujui oleh {{ $selectedMeta['approved_by_expert'] }} ({{ $selectedMeta['expert_approved_at']->format('d M Y H:i') }})</span>
                            @else
                                <span class="text-[#D6287C] font-bold">Belum ditandatangani pakar di /pakar/rules</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 sakuga-safe-parent">
                        @if (! $selectedMeta['is_active'])
                            <form method="POST" action="{{ route('admin.rules.activate', $selectedVersion) }}" class="sakuga-safe-parent">
                                @csrf
                                <sakuga-button type="submit" variant="secondary">Aktifkan {{ $selectedVersion }}</sakuga-button>
                            </form>
                        @endif

                        @if (! $selectedMeta['is_frozen'])
                            <form method="POST" action="{{ route('admin.rules.freeze', $selectedVersion) }}" class="sakuga-safe-parent">
                                @csrf
                                <sakuga-button type="submit" data-sakuga-key="freeze-{{ $selectedVersion }}">
                                    Freeze Version {{ $selectedVersion }}
                                </sakuga-button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        <section class="sk-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1D1A4A]">Daftar Aturan IF–THEN ({{ $selectedVersion }})</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCDAF0] text-xs">
                    <thead class="bg-[#F4F3FC] text-left font-bold text-[#1D1A4A]">
                        <tr>
                            <th class="px-3 py-2.5">Prioritas</th>
                            <th class="px-3 py-2.5">Kode</th>
                            <th class="px-3 py-2.5">Tipe</th>
                            <th class="px-3 py-2.5">Kondisi (JSON)</th>
                            <th class="px-3 py-2.5">Konklusi</th>
                            <th class="px-3 py-2.5 text-right">Status / Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCDAF0] bg-white">
                        @foreach ($rules as $rule)
                            <tr>
                                <td class="px-3 py-3 font-mono font-bold">{{ $rule->priority }}</td>
                                <td class="px-3 py-3 font-bold text-[#1D1A4A]">{{ $rule->rule_code }}</td>
                                <td class="px-3 py-3 uppercase">{{ $rule->rule_type }}</td>
                                <td class="px-3 py-3 font-mono text-[11px] text-[#5B5588]">{{ json_encode($rule->condition_json) }}</td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-[#1D1A4A]">{{ $rule->conclusion_category }}</div>
                                    <div class="text-[#5B5588]">{{ $rule->conclusion_detail }}</div>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    @if ($rule->is_frozen)
                                        <span class="sk-chip">Frozen</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.rules.destroy', $rule) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="sk-pill border-[#D6287C] text-[#B81D68] hover:bg-[#FFF5FA]">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if (! ($selectedMeta['is_frozen'] ?? false))
            <section class="sk-card sakuga-safe-parent">
                <form method="POST" action="{{ route('admin.rules.store') }}" class="sakuga-safe-parent">
                    @csrf
                    <input type="hidden" name="version" value="{{ $selectedVersion }}">

                    <div class="p-6 space-y-4 sakuga-safe-parent">
                        <h2 class="text-base font-bold text-[#1D1A4A]">Tambah Aturan Terstruktur ke {{ $selectedVersion }}</h2>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 sakuga-safe-parent">
                            <div>
                                <label for="rule_code" class="block text-xs font-bold mb-1">Kode Aturan</label>
                                <input id="rule_code" name="rule_code" type="text" required placeholder="mis. R8" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                            </div>
                            <div>
                                <label for="rule_type" class="block text-xs font-bold mb-1">Tipe</label>
                                <select id="rule_type" name="rule_type" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                    <option value="category">Category</option>
                                    <option value="recommendation">Recommendation</option>
                                    <option value="gate">Gate</option>
                                </select>
                            </div>
                            <div>
                                <label for="priority" class="block text-xs font-bold mb-1">Prioritas</label>
                                <input id="priority" name="priority" type="number" min="1" max="999" required value="12" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                            </div>
                            <div>
                                <label for="conclusion_category" class="block text-xs font-bold mb-1">Kategori Konklusi</label>
                                <input id="conclusion_category" name="conclusion_category" type="text" required placeholder="Siap Bersyarat" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                            </div>
                            <div>
                                <label for="teknis_op" class="block text-xs font-bold mb-1">Teknis Failed (Op / Nilai)</label>
                                <div class="flex gap-2">
                                    <select id="teknis_op" name="teknis_op" class="rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                        <option value="eq">=</option>
                                        <option value="gte">≥</option>
                                        <option value="lte">≤</option>
                                    </select>
                                    <input name="teknis_val" type="number" min="0" max="10" value="0" aria-label="Nilai teknis gagal" class="w-20 rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="nonteknis_op" class="block text-xs font-bold mb-1">Nonteknis Failed (Op / Nilai)</label>
                                <div class="flex gap-2">
                                    <select id="nonteknis_op" name="nonteknis_op" class="rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                        <option value="eq">=</option>
                                        <option value="gte">≥</option>
                                        <option value="lte">≤</option>
                                    </select>
                                    <input name="nonteknis_val" type="number" min="0" max="10" value="0" aria-label="Nilai nonteknis gagal" class="w-20 rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="indicator_code" class="block text-xs font-bold mb-1">Target Indikator (Khusus Recommendation)</label>
                                <select id="indicator_code" name="indicator_code" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                                    @foreach ($indicators as $ind)
                                        <option value="{{ $ind->code }}">{{ $ind->code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="conclusion_detail" class="block text-xs font-bold mb-1">Detail Konklusi</label>
                                <input id="conclusion_detail" name="conclusion_detail" type="text" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm">
                            </div>
                        </div>
                    </div>

                    <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                        <sakuga-button type="submit" data-sakuga-key="create-rule">Tambah Aturan</sakuga-button>
                    </div>
                </form>
            </section>
        @endif

        <section class="sk-card sakuga-safe-parent">
            <form method="POST" action="{{ route('admin.rules.simulate') }}" class="sakuga-safe-parent">
                @csrf
                <input type="hidden" name="version" value="{{ $selectedVersion }}">

                <div class="p-6 space-y-5 sakuga-safe-parent">
                    <div>
                        <h2 class="text-base font-bold text-[#1D1A4A]">Simulator Dry-Run Forward Chaining ({{ $selectedVersion }})</h2>
                        <p class="text-xs text-[#5B5588] mt-0.5">Uji kombinasi status dan skor fiktif tanpa menyimpan ke database.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        @foreach ($indicators as $ind)
                            @php
                                $simStatus = $simulationInputs[$ind->code]['status'] ?? 'terverifikasi';
                                $simScore = $simulationInputs[$ind->code]['score'] ?? 80;
                            @endphp
                            <div class="rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] p-3 space-y-2">
                                <div class="text-xs font-bold text-[#1D1A4A]">{{ $ind->code }} ({{ $ind->category }})</div>
                                <select name="statuses[{{ $ind->code }}]" aria-label="Status {{ $ind->code }}" class="block w-full rounded-[10px] border-[1.5px] border-[#DCDAF0] text-xs">
                                    <option value="terverifikasi" @selected($simStatus === 'terverifikasi')>terverifikasi</option>
                                    <option value="belum_diverifikasi" @selected($simStatus === 'belum_diverifikasi')>belum_diverifikasi</option>
                                    <option value="belum_tersedia" @selected($simStatus === 'belum_tersedia')>belum_tersedia</option>
                                </select>
                                <input name="scores[{{ $ind->code }}]" type="number" min="0" max="100" value="{{ $simScore }}" aria-label="Skor {{ $ind->code }}" class="block w-full rounded-[10px] border-[1.5px] border-[#DCDAF0] text-xs">
                            </div>
                        @endforeach
                    </div>

                    @if ($simulationResult)
                        <div class="rounded-[15px] border-[1.5px] border-[#1D1A4A] bg-[#F4F3FC] p-4 space-y-2">
                            <div class="text-xs font-bold uppercase text-[#5B5588]">Hasil Simulasi</div>
                            <div class="text-lg font-extrabold text-[#1D1A4A]">
                                {{ $simulationResult['final_category'] }}
                                @if ($simulationResult['winning_rule_code'])
                                    <span class="text-xs font-mono text-[#D6287C]">({{ $simulationResult['winning_rule_code'] }})</span>
                                @endif
                            </div>
                            @if ($simulationResult['final_detail'])
                                <div class="text-xs text-[#5B5588]">{{ $simulationResult['final_detail'] }}</div>
                            @endif
                            <div class="text-xs font-mono text-[#1D1A4A]">
                                Aturan aktif: {{ implode(', ', array_column($simulationResult['traces'], 'rule_code')) }}
                            </div>
                        </div>
                    @endif
                </div>

                <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                    <sakuga-button type="submit">Jalankan Simulasi Dry-Run</sakuga-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
