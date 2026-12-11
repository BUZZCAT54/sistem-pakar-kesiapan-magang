<x-guest-layout>
    <div class="mb-4 rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
        Lupa kata sandi akun Anda? Masukkan alamat email terdaftar agar kami dapat mengirimkan tautan pengaturan ulang kata sandi.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Email Terdaftar" />
            <x-text-input id="email" class="block mt-1.5 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t-[1.5px] border-[#DCDAF0]">
            <a href="{{ route('login') }}" class="underline text-xs font-semibold text-[#5B5588] hover:text-[#1D1A4A] py-2">
                Kembali ke Masuk
            </a>
            <x-primary-button>
                Kirim Tautan Atur Ulang
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
