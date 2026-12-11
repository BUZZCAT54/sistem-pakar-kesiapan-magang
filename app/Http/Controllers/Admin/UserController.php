<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()->orderBy('role')->orderBy('name')->get();

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create([
            'name' => $request->string('name')->trim()->toString(),
            'nim_nidn' => $request->filled('nim_nidn') ? $request->string('nim_nidn')->trim()->toString() : null,
            'email' => $request->string('email')->lower()->trim()->toString(),
            'role' => $request->string('role')->toString(),
            'password' => Hash::make($request->string('password')->toString()),
            'email_verified_at' => now(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('sakuga_done', 'create-user')
            ->with('sakuga_toast', 'Akun pengguna berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $nextRole = $request->string('role')->toString();
        if (
            $user->role === User::ROLE_ADMIN
            && $nextRole !== User::ROLE_ADMIN
            && User::where('role', User::ROLE_ADMIN)->count() <= 1
        ) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors(['user_update' => 'Peran admin terakhir tidak dapat diturunkan.']);
        }

        $data = [
            'name' => $request->string('name')->trim()->toString(),
            'nim_nidn' => $request->filled('nim_nidn') ? $request->string('nim_nidn')->trim()->toString() : null,
            'email' => $request->string('email')->lower()->trim()->toString(),
            'role' => $nextRole,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->string('password')->toString());
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('sakuga_toast', "Data pengguna {$user->name} diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors(['user_delete' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.']);
        }

        if ($user->role === User::ROLE_ADMIN && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors(['user_delete' => 'Akun admin terakhir tidak dapat dihapus.']);
        }

        if ($user->hasResearchRecords()) {
            return redirect()
                ->route('admin.users.index')
                ->withErrors(['user_delete' => "Pengguna {$user->name} tidak dapat dihapus karena memiliki riwayat bukti, evaluasi, validasi pakar, atau SUS."]);
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('sakuga_toast', "Pengguna {$user->name} dihapus.");
    }
}
