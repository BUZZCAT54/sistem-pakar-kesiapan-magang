<x-guest-layout>
    <div class="mb-4 rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
        Area ini memerlukan verifikasi ulang. Konfirmasikan kata sandi akun Anda sebelum melanjutkan.
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" value="Kata Sandi" />

            <x-text-input id="password" class="block mt-1.5 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2 border-t-[1.5px] border-[#DCDAF0]">
            <x-primary-button>
                Konfirmasi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
