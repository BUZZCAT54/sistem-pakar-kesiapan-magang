<section>
    <header>
        <h2 class="text-base font-bold text-[#1D1A4A]">
            Informasi Profil
        </h2>

        <p class="mt-1 text-sm text-[#5B5588]">
            Perbarui nama tampilan dan alamat email akun Anda.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" name="email" type="email" class="mt-1.5 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] p-3">
                    <p class="text-xs text-[#1D1A4A]">
                        Alamat email Anda belum terverifikasi.

                        <button form="send-verification" class="underline font-semibold text-[#5A4FD8] hover:text-[#1D1A4A] py-1">
                            Klik di sini untuk mengirim ulang tautan verifikasi.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p role="status" class="mt-2 font-semibold text-xs text-[#5A4FD8]">
                            Tautan verifikasi baru telah dikirim ke alamat email Anda.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-primary-button>Simpan Profil</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    role="status"
                    class="text-sm font-semibold text-[#5A4FD8]"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
