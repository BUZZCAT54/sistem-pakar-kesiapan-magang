<?php

namespace Database\Seeders;

use App\Models\Indicator;
use App\Models\Recommendation;
use Illuminate\Database\Seeder;

class RecommendationSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'K1' => [
                'title' => 'Latihan Penyusunan SRS & Use Case Diagram Terstandar',
                'action_steps' => "1. Identifikasi minimal 5 kebutuhan fungsional (FR) dan 3 kebutuhan non-fungsional (NFR) dari studi kasus nyata.\n2. Buat diagram Use Case beserta skenario utama dan alternatif (exception flow) untuk tiap aktor.\n3. Validasi konsistensi antara daftar kebutuhan dengan batasan ruang lingkup proyek sebelum dikirim ulang.",
            ],
            'K2' => [
                'title' => 'Klinik Normalisasi ERD (1NF–3NF) & Kueri Relasional SQL',
                'action_steps' => "1. Lakukan normalisasi tabel dari bentuk tidak normal hingga minimal 3NF dan dokumentasikan ketergantungan fungsional.\n2. Tambahkan Primary Key, Foreign Key dengan aksi referensial tepat, serta indeks kolom pencarian.\n3. Uji minimal 5 kueri JOIN, agregasi (GROUP BY/HAVING), dan transaksi pada MariaDB/MySQL.",
            ],
            'K3' => [
                'title' => 'Refaktor Modul CRUD Web & Validasi Integrasi Basis Data',
                'action_steps' => "1. Lengkapi seluruh siklus CRUD terhubung database dengan validasi input sisi server dan proteksi CSRF.\n2. Tangani kasus error/empty state dan pisahkan logika bisnis dari view.\n3. Sertakan README cara instalasi, migrasi, dan seeder yang dapat langsung dijalankan di repositori.",
            ],
            'K4' => [
                'title' => 'Penyusunan Slide Presentasi Arsitektur & Panduan Pengguna',
                'action_steps' => "1. Susun slide maksimal 10 halaman berisi masalah, alur sistem, skema DB, dan demo fitur inti.\n2. Rekam video demo singkat 3–5 menit yang menjelaskan alur pengguna dengan artikulasi jelas.\n3. Lengkapi dokumen panduan pengguna bergambar (langkah masuk, input data, dan membaca hasil).",
            ],
            'K5' => [
                'title' => 'Penguatan Kolaborasi Git Branching & Log Evaluasi Rekan',
                'action_steps' => "1. Terapkan alur feature branch dan pull request dengan pesan commit deskriptif yang merujuk tugas masing-masing.\n2. Dokumentasikan pembagian modul, jadwal sinkronisasi tim, serta bukti review antaranggota.\n3. Lampirkan lembar evaluasi rekan sejawat yang ditandatangani atau diverifikasi anggota kelompok.",
            ],
        ];

        foreach ($items as $code => $data) {
            $indicator = Indicator::where('code', $code)->first();
            if (! $indicator) {
                continue;
            }

            Recommendation::updateOrCreate(
                ['indicator_id' => $indicator->id, 'title' => $data['title']],
                ['action_steps' => $data['action_steps']]
            );
        }
    }
}
