<x-blind-layout title="Tinjauan Basis Aturan Pakar">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl">Tinjauan &amp; Persetujuan Domain Basis Aturan</h1>
            <p class="text-sm text-[#5B5588] mt-1">Tinjau aturan IF–THEN sebelum Admin membekukan (Freeze) versi aturan.</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @foreach ($versions as $ver)
            @php $versionCode = $ver['version']; @endphp
            <section class="sk-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b-[1.5px] border-[#DCDAF0] pb-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold font-mono text-[#1D1A4A]">Versi {{ $versionCode }}</h2>
                        @if ($ver['is_active'])
                            <span class="sk-chip border-[#1D1A4A]">Aktif</span>
                        @endif
                        @if ($ver['is_frozen'])
                            <span class="sk-chip bg-[#1D1A4A] text-white border-[#1D1A4A]">Frozen</span>
                        @endif
                        @if ($ver['expert_approved_at'])
                            <span class="sk-chip border-[#1D1A4A]">
                                Disetujui Pakar ({{ $ver['approved_by_expert'] }})
                            </span>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#DCDAF0] text-xs">
                        <thead class="bg-[#F4F3FC] text-left font-bold text-[#1D1A4A]">
                            <tr>
                                <th class="px-3 py-2">Prioritas</th>
                                <th class="px-3 py-2">Kode</th>
                                <th class="px-3 py-2">Tipe</th>
                                <th class="px-3 py-2">Kondisi Premis</th>
                                <th class="px-3 py-2">Konklusi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCDAF0]">
                            @foreach (($rulesByVersion[$versionCode] ?? collect()) as $rule)
                                <tr>
                                    <td class="px-3 py-2 font-mono">{{ $rule->priority }}</td>
                                    <td class="px-3 py-2 font-bold">{{ $rule->rule_code }}</td>
                                    <td class="px-3 py-2 uppercase">{{ $rule->rule_type }}</td>
                                    <td class="px-3 py-2 font-mono text-[11px] text-[#5B5588]">{{ json_encode($rule->condition_json) }}</td>
                                    <td class="px-3 py-2">
                                        <strong>{{ $rule->conclusion_category }}</strong>
                                        @if ($rule->conclusion_detail)
                                            <span class="text-[#5B5588]">: {{ $rule->conclusion_detail }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if (! $ver['is_frozen'])
                    <form method="POST" action="{{ route('pakar.rules.approve', $versionCode) }}" class="pt-3 border-t-[1.5px] border-[#DCDAF0] space-y-3">
                        @csrf
                        <div>
                            <label for="notes_{{ $versionCode }}" class="block text-xs font-bold text-[#1D1A4A] mb-1">
                                Catatan Validasi Pakar untuk Versi {{ $versionCode }}
                            </label>
                            <textarea id="notes_{{ $versionCode }}"
                                      name="expert_approval_notes"
                                      rows="2"
                                      placeholder="Catat kesesuaian logika aturan dengan kurikulum & standar magang..."
                                      class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">{{ old('expert_approval_notes', $ver['expert_approval_notes']) }}</textarea>
                        </div>
                        <button type="submit" class="sk-pill sk-pill--primary">
                            Setujui Basis Aturan {{ $versionCode }}
                        </button>
                    </form>
                @elseif ($ver['expert_approval_notes'])
                    <div class="text-xs text-[#5B5588] bg-[#F4F3FC] rounded-[12px] p-3 border border-[#DCDAF0]">
                        <strong>Catatan Pakar:</strong> {{ $ver['expert_approval_notes'] }}
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</x-blind-layout>
