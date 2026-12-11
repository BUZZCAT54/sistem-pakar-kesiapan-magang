@php
    $user = Auth::user();
    $sessionMinimalMotion = (bool) session('minimal_motion', false);
    $navLinks = match ($user->role) {
        \App\Models\User::ROLE_MAHASISWA => [
            ['label' => 'Portofolio & Bukti', 'route' => 'mahasiswa.dashboard', 'active' => 'mahasiswa.dashboard'],
            ['label' => 'Hasil Evaluasi', 'route' => 'mahasiswa.evaluations.show', 'active' => 'mahasiswa.evaluations.*'],
            ['label' => 'Kuesioner SUS', 'route' => 'sus.index', 'active' => 'sus.*'],
        ],
        \App\Models\User::ROLE_PENILAI => [
            ['label' => 'Antrean Verifikasi', 'route' => 'penilai.dashboard', 'active' => 'penilai.*'],
            ['label' => 'Kuesioner SUS', 'route' => 'sus.index', 'active' => 'sus.*'],
        ],
        \App\Models\User::ROLE_PAKAR => [
            ['label' => 'Blind Validation', 'route' => 'pakar.dashboard', 'active' => 'pakar.dashboard'],
            ['label' => 'Tinjauan Aturan', 'route' => 'pakar.rules.index', 'active' => 'pakar.rules.*'],
        ],
        \App\Models\User::ROLE_ADMIN => [
            ['label' => 'Ringkasan', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
            ['label' => 'Pengguna', 'route' => 'admin.users.index', 'active' => 'admin.users.*'],
            ['label' => 'Indikator', 'route' => 'admin.indicators.index', 'active' => 'admin.indicators.*'],
            ['label' => 'Aturan', 'route' => 'admin.rules.index', 'active' => 'admin.rules.*'],
            ['label' => 'Rekomendasi', 'route' => 'admin.recommendations.index', 'active' => 'admin.recommendations.*'],
            ['label' => 'Laporan SUS', 'route' => 'admin.sus.index', 'active' => 'admin.sus.*'],
        ],
        default => [],
    };
@endphp

<nav x-data="{ open: false }" aria-label="Navigasi Utama" class="bg-[#FFFFFF] border-b-[1.5px] border-[#DCDAF0] sakuga-safe-parent">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2.5 shrink-0 min-h-[44px]">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-[10px] border-[2px] border-[#1D1A4A] bg-[#8F8DF7] text-[#1D1A4A] font-extrabold italic text-xs">
                        SK
                    </span>
                    <span class="sk-title text-sm hidden md:inline whitespace-nowrap">
                        Sistem Pakar
                    </span>
                </a>

                <div class="hidden xl:flex items-center gap-1.5">
                    @foreach ($navLinks as $item)
                        @if (Route::has($item['route']))
                            <a href="{{ route($item['route']) }}"
                               class="sk-pill {{ request()->routeIs($item['active']) ? 'border-[#1D1A4A] bg-[#F4F3FC]' : '' }}">
                                {{ $item['label'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="hidden xl:flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    data-minimal-motion-toggle
                    aria-pressed="{{ $sessionMinimalMotion ? 'true' : 'false' }}"
                    class="sk-pill"
                >
                    <span class="h-2.5 w-2.5 rounded-full {{ $sessionMinimalMotion ? 'bg-[#FF5FA8]' : 'bg-[#DCDAF0]' }}" data-minimal-motion-dot aria-hidden="true"></span>
                    <span data-minimal-motion-label>Minimal Gerak</span>
                </button>

                <span class="sk-chip">
                    {{ $user->roleLabel() }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="sk-pill">
                            <span class="truncate max-w-[150px]">{{ $user->name }}</span>
                            <svg class="ms-1 fill-current h-4 w-4 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil &amp; Preferensi
                        </x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center xl:hidden gap-2">
                <button
                    type="button"
                    data-minimal-motion-toggle
                    aria-pressed="{{ $sessionMinimalMotion ? 'true' : 'false' }}"
                    aria-label="Mode Minimal Gerak"
                    class="sk-pill px-3"
                >
                    <span class="h-2.5 w-2.5 rounded-full {{ $sessionMinimalMotion ? 'bg-[#FF5FA8]' : 'bg-[#DCDAF0]' }}" data-minimal-motion-dot aria-hidden="true"></span>
                    <span class="sr-only">Mode Minimal Gerak</span>
                </button>

                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-label="Buka menu navigasi" class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] p-2 rounded-full border-[1.5px] border-[#DCDAF0] text-[#1D1A4A] hover:border-[#1D1A4A]">
                    <svg class="h-5 w-5" aria-hidden="true" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden xl:hidden border-t-[1.5px] border-[#DCDAF0] bg-[#FFFFFF]">
        <div class="pt-2 pb-3 space-y-1.5 px-4">
            @foreach ($navLinks as $item)
                @if (Route::has($item['route']))
                    <a href="{{ route($item['route']) }}"
                       class="block px-4 py-2.5 rounded-full border-[1.5px] text-sm font-semibold min-h-[44px] {{ request()->routeIs($item['active']) ? 'border-[#1D1A4A] bg-[#F4F3FC] text-[#1D1A4A]' : 'border-[#DCDAF0] text-[#1D1A4A]' }}">
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
        </div>

        <div class="pt-3 pb-4 border-t-[1.5px] border-[#DCDAF0] px-4">
            <div class="text-sm font-bold text-[#1D1A4A]">{{ $user->name }} ({{ $user->roleLabel() }})</div>
            <div class="text-xs text-[#5B5588]">{{ $user->email }}</div>

            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('profile.edit') }}" class="sk-pill">Profil &amp; Preferensi</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="sk-pill border-[#D6287C] text-[#D6287C]">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</nav>
