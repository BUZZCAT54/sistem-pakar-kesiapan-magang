<section class="space-y-6">
    <header>
        <h2 class="text-base font-bold text-[#1D1A4A]">
            Hapus Akun
        </h2>

        <p class="mt-1 text-sm text-[#5B5588]">
            Penghapusan akun akan menghapus data pribadi secara permanen. Akun yang memiliki rekam penelitian atau status admin terakhir tidak dapat dihapus otomatis.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 space-y-5">
            @csrf
            @method('delete')

            <div>
                <h2 class="text-lg font-extrabold text-[#1D1A4A]">
                    Konfirmasi Penghapusan Akun
                </h2>

                <p class="mt-1.5 text-sm text-[#5B5588]">
                    Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun secara permanen.
                </p>
            </div>

            <div>
                <x-input-label for="password" value="Kata Sandi" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full sm:w-3/4"
                    placeholder="Masukkan kata sandi Anda"
                    autocomplete="current-password"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="flex flex-wrap justify-end gap-3 pt-2 border-t-[1.5px] border-[#DCDAF0]">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Konfirmasi Hapus Akun
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
