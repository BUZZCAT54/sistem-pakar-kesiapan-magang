<x-app-layout title="Manajemen Pengguna">
    <x-slot name="header">
        <div>
            <h1 class="sk-title text-2xl sm:text-3xl">Manajemen Akun Pengguna (4 Peran RBAC)</h1>
            <p class="text-sm text-[#5B5588] mt-1">Kelola akun mahasiswa, penilai, pakar, dan admin. Akun dengan riwayat riset dilindungi dari penghapusan.</p>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 sakuga-safe-parent">
        @if ($errors->any())
            <div class="rounded-[18px] border-[1.5px] border-[#D6287C] bg-[#FFF5FA] px-4 py-3 text-sm text-[#1D1A4A]" role="alert">
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="sk-card sakuga-safe-parent">
            <form id="create-user-form" method="POST" action="{{ route('admin.users.store') }}" class="sakuga-safe-parent">
                @csrf
                <div class="p-6 space-y-4 sakuga-safe-parent">
                    <h2 class="text-base font-bold text-[#1D1A4A]">Tambah Akun Baru</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sakuga-safe-parent">
                        <div>
                            <label for="new_name" class="block text-xs font-bold text-[#1D1A4A] mb-1">Nama Lengkap</label>
                            <input id="new_name" name="name" type="text" required value="{{ old('name') }}" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>
                        <div>
                            <label for="new_nim" class="block text-xs font-bold text-[#1D1A4A] mb-1">NIM / NIDN</label>
                            <input id="new_nim" name="nim_nidn" type="text" value="{{ old('nim_nidn') }}" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>
                        <div>
                            <label for="new_email" class="block text-xs font-bold text-[#1D1A4A] mb-1">Email</label>
                            <input id="new_email" name="email" type="email" required value="{{ old('email') }}" class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>
                        <div>
                            <label for="new_role" class="block text-xs font-bold text-[#1D1A4A] mb-1">Peran</label>
                            <select id="new_role" name="role" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                                @foreach (\App\Models\User::ROLES as $role)
                                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="new_password" class="block text-xs font-bold text-[#1D1A4A] mb-1">Kata Sandi</label>
                            <input id="new_password" name="password" type="password" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>
                        <div>
                            <label for="new_password_confirmation" class="block text-xs font-bold text-[#1D1A4A] mb-1">Konfirmasi Sandi</label>
                            <input id="new_password_confirmation" name="password_confirmation" type="password" required class="block w-full rounded-[12px] border-[1.5px] border-[#DCDAF0] text-sm text-[#1D1A4A]">
                        </div>
                    </div>
                </div>
                <div class="sk-card-acts flex justify-end sakuga-safe-parent">
                    <sakuga-button type="submit" data-sakuga-key="create-user">Simpan Pengguna</sakuga-button>
                </div>
            </form>
        </section>

        <section class="sk-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#1D1A4A]">Daftar Akun</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#DCDAF0] text-sm">
                    <thead class="bg-[#F4F3FC] text-left text-xs font-bold text-[#1D1A4A]">
                        <tr>
                            <th class="px-4 py-3">Nama &amp; NIM/NIDN</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3 text-right">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCDAF0] bg-white">
                        @foreach ($users as $u)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#1D1A4A]">{{ $u->name }}</div>
                                    <div class="text-xs text-[#5B5588]">{{ $u->nim_nidn ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">{{ $u->email }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $u->name }}">
                                        <input type="hidden" name="nim_nidn" value="{{ $u->nim_nidn }}">
                                        <input type="hidden" name="email" value="{{ $u->email }}">
                                        <select name="role" aria-label="Peran {{ $u->name }}" class="rounded-[10px] border-[1.5px] border-[#DCDAF0] text-xs text-[#1D1A4A]">
                                            @foreach (\App\Models\User::ROLES as $role)
                                                <option value="{{ $role }}" @selected($u->role === $role)>{{ ucfirst($role) }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="sk-pill">
                                            Ubah Peran
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="sk-pill border-[#D6287C] text-[#B81D68] hover:bg-[#FFF5FA]">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
