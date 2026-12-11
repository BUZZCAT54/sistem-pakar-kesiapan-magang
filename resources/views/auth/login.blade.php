<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div role="alert" tabindex="-1" class="mb-4 rounded-[12px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
            <p class="font-bold text-[#B81D68] mb-1">Periksa kembali kredensial Anda:</p>
            <ul class="list-disc ps-4 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4 sakuga-safe-parent">
        @csrf

        <div class="sakuga-safe-parent">
            <label for="login_email" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Email</label>
            <sakuga-input
                id="login_email"
                name="email"
                type="email"
                label="Email"
                value="{{ old('email') }}"
                placeholder="nama@uinib.ac.id"
                autocomplete="username"
                required
            ></sakuga-input>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="sakuga-safe-parent">
            <label for="login_password" class="block text-sm font-semibold text-[#1D1A4A] mb-1.5">Kata Sandi</label>
            <sakuga-input
                id="login_password"
                name="password"
                type="password"
                label="Kata Sandi"
                placeholder="Masukkan kata sandi"
                autocomplete="current-password"
                required
            ></sakuga-input>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 sakuga-safe-parent">
            <sakuga-checkbox name="remember" value="1">Ingat saya</sakuga-checkbox>

            @if (Route::has('password.request'))
                <a class="underline text-xs font-semibold text-[#5B5588] hover:text-[#1D1A4A] py-2" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="flex items-center justify-between pt-3 border-t-[1.5px] border-[#DCDAF0] sakuga-safe-parent">
            <a class="underline text-sm font-semibold text-[#1D1A4A] hover:text-[#B81D68] py-2" href="{{ route('register') }}">
                Daftar Mahasiswa
            </a>

            <sakuga-button type="submit">Masuk</sakuga-button>
        </div>
    </form>
</x-guest-layout>
