<x-guest-layout>
    @if ($errors->any())
        <div role="alert" tabindex="-1" class="mb-4 rounded-[12px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
            <p class="font-bold text-[#B81D68] mb-1">Periksa kembali data pendaftaran Anda:</p>
            <ul class="list-disc ps-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4 sakuga-safe-parent">
        @csrf

        <div class="sakuga-safe-parent">
            <label for="reg_name" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Nama Lengkap</label>
            <sakuga-input id="reg_name" name="name" type="text" label="Nama Lengkap" value="{{ old('name') }}" placeholder="Nama lengkap mahasiswa" autocomplete="name" required></sakuga-input>
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="sakuga-safe-parent">
            <label for="reg_nim" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">NIM (Opsional)</label>
            <sakuga-input id="reg_nim" name="nim_nidn" type="text" label="NIM" value="{{ old('nim_nidn') }}" placeholder="Contoh: 2417020043"></sakuga-input>
            <x-input-error :messages="$errors->get('nim_nidn')" class="mt-2" />
        </div>

        <div class="sakuga-safe-parent">
            <label for="reg_email" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Email</label>
            <sakuga-input id="reg_email" name="email" type="email" label="Email" value="{{ old('email') }}" placeholder="mahasiswa@uinib.ac.id" autocomplete="username" required></sakuga-input>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="sakuga-safe-parent">
            <label for="reg_password" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Kata Sandi</label>
            <sakuga-input id="reg_password" name="password" type="password" label="Kata Sandi" placeholder="Minimal 8 karakter" autocomplete="new-password" required></sakuga-input>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="sakuga-safe-parent">
            <label for="reg_password_confirm" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Konfirmasi Kata Sandi</label>
            <sakuga-input id="reg_password_confirm" name="password_confirmation" type="password" label="Konfirmasi Kata Sandi" placeholder="Ulangi kata sandi" autocomplete="new-password" required></sakuga-input>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between pt-3 border-t-[1.5px] border-[#DCDAF0] sakuga-safe-parent">
            <a class="underline text-sm font-semibold text-[#5B5588] hover:text-[#1D1A4A] py-2" href="{{ route('login') }}">
                Sudah punya akun?
            </a>

            <sakuga-button type="submit">Daftar Mahasiswa</sakuga-button>
        </div>
    </form>
</x-guest-layout>
