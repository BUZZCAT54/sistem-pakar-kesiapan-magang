<?php

namespace Database\Seeders;

use App\Models\Indicator;
use Illuminate\Database\Seeder;

class IndicatorSeeder extends Seeder
{
    public function run(): void
    {
        $indicators = [
            [
                'code' => 'K1',
                'name' => 'Analisis Kebutuhan Sistem',
                'category' => Indicator::CATEGORY_TEKNIS,
                'min_score' => 70,
                'description' => 'Kemampuan mengidentifikasi kebutuhan fungsional/non-fungsional, aktor, dan alur sistem perangkat lunak.',
                'accepted_evidence' => 'Dokumen SRS, daftar kebutuhan terstruktur, atau diagram Use Case proyek',
                'is_active' => true,
            ],
            [
                'code' => 'K2',
                'name' => 'Perancangan & Basis Data',
                'category' => Indicator::CATEGORY_TEKNIS,
                'min_score' => 70,
                'description' => 'Kemampuan merancang struktur data relasional ternormalisasi dan menulis kueri SQL yang valid.',
                'accepted_evidence' => 'ERD, skema relasional normalisasi, dan skrip query SQL',
                'is_active' => true,
            ],
            [
                'code' => 'K3',
                'name' => 'Pemrograman Web',
                'category' => Indicator::CATEGORY_TEKNIS,
                'min_score' => 70,
                'description' => 'Kemampuan membangun aplikasi web fungsional dengan operasi CRUD serta integrasi basis data.',
                'accepted_evidence' => 'Repositori kode aplikasi web (CRUD & integrasi basis data)',
                'is_active' => true,
            ],
            [
                'code' => 'K4',
                'name' => 'Komunikasi Teknis',
                'category' => Indicator::CATEGORY_NONTEKNIS,
                'min_score' => 70,
                'description' => 'Kemampuan memaparkan arsitektur, alur sistem, dan panduan penggunaan secara jelas dan terstruktur.',
                'accepted_evidence' => 'Slide/video presentasi proyek dan dokumentasi pengguna',
                'is_active' => true,
            ],
            [
                'code' => 'K5',
                'name' => 'Kerja Sama Tim',
                'category' => Indicator::CATEGORY_NONTEKNIS,
                'min_score' => 70,
                'description' => 'Kontribusi nyata dalam pengembangan kolaboratif dan umpan balik positif antaranggota tim.',
                'accepted_evidence' => 'Log kontribusi kolaborasi (Git/laporan kelompok) dan evaluasi rekan',
                'is_active' => true,
            ],
        ];

        foreach ($indicators as $item) {
            Indicator::updateOrCreate(['code' => $item['code']], $item);
        }
    }
}
