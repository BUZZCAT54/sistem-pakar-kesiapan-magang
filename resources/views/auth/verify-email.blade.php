<x-guest-layout>
    <div class="mb-4 rounded-[12px] border-[1.5px] border-[#DCDAF0] bg-[#F4F3FC] px-3.5 py-2.5 text-xs text-[#1D1A4A]">
        Terima kasih telah mendaftar. Sebelum memulai, silakan verifikasi alamat email Anda melalui tautan yang telah dikirimkan ke kotak masuk.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div role="status" class="mb-4 rounded-[12px] border-[1.5px] border-[#5A4FD8] bg-[#F4F3FC] px-3.5 py-2.5 text-xs font-semibold text-[#1D1A4A]">
            Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda daftarkan.
        </div>
    @endif

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 pt-3 border-t-[1.5px] border-[#DCDAF0]">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Kirim Ulang Email Verifikasi
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="sk-pill">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
