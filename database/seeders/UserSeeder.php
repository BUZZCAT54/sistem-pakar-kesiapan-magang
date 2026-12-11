<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Ariq Athallah',
                'nim_nidn' => '2417020043',
                'email' => 'ariq@mahasiswa.uinib.ac.id',
                'role' => User::ROLE_MAHASISWA,
            ],
            [
                'name' => 'Siti Rahmawati',
                'nim_nidn' => '2417020044',
                'email' => 'siti@mahasiswa.uinib.ac.id',
                'role' => User::ROLE_MAHASISWA,
            ],
            [
                'name' => 'Dr. Hendra Wijaya',
                'nim_nidn' => '198203142010121001',
                'email' => 'penilai@uinib.ac.id',
                'role' => User::ROLE_PENILAI,
            ],
            [
                'name' => 'Prof. Rina Koordinator',
                'nim_nidn' => '197805202005012002',
                'email' => 'pakar@uinib.ac.id',
                'role' => User::ROLE_PAKAR,
            ],
            [
                'name' => 'Administrator Sistem Pakar',
                'nim_nidn' => '199001012020011001',
                'email' => 'admin@uinib.ac.id',
                'role' => User::ROLE_ADMIN,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'nim_nidn' => $account['nim_nidn'],
                    'role' => $account['role'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
