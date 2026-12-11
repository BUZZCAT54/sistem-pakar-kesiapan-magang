<x-app-layout title="Profil & Preferensi Akun">
    @push('sakuga_extra')
        <script defer src="{{ asset('js/sakuga/toggle.js') }}"></script>
    @endpush

    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Profil &amp; Preferensi Antarmuka</h1>
            <p class="text-sm text-[#5B5588] mt-1">Kelola informasi akun dan preferensi efek visual Sakuga VFX.</p>
        </div>
    </x-slot>

    <div class="py-8 sakuga-safe-parent">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6 sakuga-safe-parent">
            <div class="sk-card p-6 sakuga-safe-parent">
                <div class="flex flex-wrap items-center justify-between gap-6 sakuga-safe-parent">
                    <div class="max-w-xl">
                        <h2 class="text-base font-bold text-[#1D1A4A]">Preferensi Efek Visual Sakuga VFX</h2>
                        <p class="text-sm text-[#5B5588] mt-1">
                            Aktifkan tombol di samping untuk menikmati efek penuh Sakuga VFX, atau matikan untuk mengaktifkan Mode Minimal Gerak di seluruh halaman.
                        </p>
                    </div>
                    <div class="sakuga-safe-parent">
                        <sakuga-toggle
                            id="sakuga-fx-toggle"
                            label="Efek Sakuga VFX"
                            @checked(!(bool) session('minimal_motion', false))
                        ></sakuga-toggle>
                    </div>
                </div>
            </div>

            <div class="sk-card p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="sk-card p-6">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="sk-card p-6">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tog = document.getElementById('sakuga-fx-toggle');
                if (!tog || !window.SakugaBridge) return;
                tog.checked = !window.SakugaBridge.isMinimalMotion();
                tog.addEventListener('change', () => {
                    window.SakugaBridge.setMinimalMotion(!tog.checked, true);
                });
                document.addEventListener('sakuga:minimal-motion', (e) => {
                    tog.checked = !e.detail.active;
                });
            });
        </script>
    @endpush
</x-app-layout>
