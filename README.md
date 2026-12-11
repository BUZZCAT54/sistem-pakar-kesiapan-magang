# Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang

Aplikasi web Laravel 12 + MariaDB + Tailwind CSS + Sakuga VFX untuk mengevaluasi kesiapan kompetensi mahasiswa Program Studi Sistem Informasi (FST UIN Imam Bonjol Padang) sebelum melaksanakan magang industri, menggunakan metode **Forward Chaining** berbasis bukti terverifikasi, validasi pakar buta (*blind validation*), dan evaluasi kebergunaan **System Usability Scale (SUS)**.

- **Mockup & Preview Interaktif (GitHub Pages):** [https://buzzcat54.github.io/sistem-pakar-kesiapan-magang/](https://buzzcat54.github.io/sistem-pakar-kesiapan-magang/)
- **Source Demo Showcase:** [`docs/index.html`](docs/index.html)

## Pratinjau Antarmuka (Sakuga VFX + Quiet Mode)

| Halaman Beranda & Simulasi Progres | Portofolio Mahasiswa (`K1-K5`) |
| --- | --- |
| ![Landing Page](docs/screenshots/01-landing.png) | ![Portfolio Mahasiswa](docs/screenshots/03-mahasiswa-portfolio.png) |

| Antrean Verifikasi Penilai | Blind Validation Pakar (Quiet Mode) |
| --- | --- |
| ![Antrean Penilai](docs/screenshots/05-penilai-queue.png) | ![Blind Validation Pakar](docs/screenshots/06-pakar-blind.png) |

| Dashboard Admin Pengetahuan | Kuesioner SUS 10-Item |
| --- | --- |
| ![Dashboard Admin](docs/screenshots/07-admin-dashboard.png) | ![Kuesioner SUS](docs/screenshots/08-sus-questionnaire.png) |

## Arsitektur Inti & Fitur

### 1. Lima Indikator Kompetensi Non-Kompensatori (`K1-K5 >= 70`)
Setiap indikator dievaluasi berdasarkan bukti fisik (PDF `<= 5 MB`) atau tautan repositori URL terverifikasi, tanpa mekanisme kompensasi nilai antarindikator:

| Kode | Indikator | Kategori | Batas Minimum | Bukti yang Diterima |
| --- | --- | --- | --- | --- |
| `K1` | Analisis Kebutuhan Sistem | Teknis | `70` | Dokumen SRS, daftar kebutuhan terstruktur, atau diagram Use Case |
| `K2` | Perancangan & Basis Data | Teknis | `70` | ERD, skema relasional normalisasi, dan skrip kueri SQL |
| `K3` | Pemrograman Web | Teknis | `70` | Tautan repositori kode aplikasi web (CRUD & integrasi basis data) |
| `K4` | Komunikasi Teknis | Nonteknis | `70` | Slide/video presentasi proyek dan dokumentasi pengguna |
| `K5` | Kerja Sama Tim | Nonteknis | `70` | Log kontribusi kolaborasi (Git/laporan kelompok) dan evaluasi rekan |

### 2. Basis Aturan Forward Chaining MECE (`v1.0`)
- **`R1` (`Belum Dapat Dinilai` - Completeness Gate):** Menahan inferensi skor apabila ada bukti berstatus `belum_tersedia` atau `belum_diverifikasi` tanpa penalti skor `0`.
- **`R2` (`Siap Magang`):** `0` indikator teknis gagal dan `0` indikator nonteknis gagal.
- **`R3` (`Siap Bersyarat`):** Tepat `1` indikator teknis gagal dan `0` indikator nonteknis gagal (perbaikan 1 indikator teknis).
- **`R4` (`Siap Bersyarat`):** `0` indikator teknis gagal dan `>= 1` indikator nonteknis gagal (penguatan nonteknis).
- **`R5` (`Belum Siap Magang`):** `>= 2` indikator teknis gagal dan `0` indikator nonteknis gagal (pembekalan teknis intensif).
- **`R6` (`Belum Siap Magang`):** `>= 1` indikator teknis gagal dan `>= 1` indikator nonteknis gagal (pembekalan terpadu).
- **`R7_K1` - `R7_K5` (`Rekomendasi Perbaikan`):** Memicu rencana tindak lanjut terarah per indikator dengan skor `< 70`.

### 3. Pembatasan Peran & Privasi (4 Peran)
- **Mahasiswa (`/mahasiswa/*`):** Mengunggah portofolio bukti, memicu evaluasi & melihat rekam jejak inferensi `R1-R7`, serta mengisi kuesioner SUS. Registrasi publik (`/register`) terkunci otomatis pada peran `mahasiswa`.
- **Penilai (`/penilai/*`):** Memeriksa bukti privat via endpoint aman terotorisasi, memberi skor `0-100`, atau mengembalikan bukti beserta catatan revisi.
- **Pakar (`/pakar/*` - Quiet Mode):** Menilai kasus secara anonim (`CASE-001`, dst.) tanpa `SakugaFX`/animasi visual, tanpa PII (`name`, `nim_nidn`, `email`, `original_filename`, catatan mahasiswa, atau URL mentah), serta mengunci keputusan pakar lebih dulu sebelum kesimpulan sistem dibuka. Ketidaksesuaian wajib disertai `discrepancy_notes`.
- **Admin Pengetahuan (`/admin/*`):** Mengelola akun pengguna, indikator, versi aturan (*clone*, *dry-run simulator*, *freeze* permanen), rekomendasi, laporan SUS (skor Brooke & kategori Adjectival), serta ekspor CSV teranonimisasi.

## Instalasi Lokal

```bash
git clone https://github.com/BUZZCAT54/sistem-pakar-kesiapan-magang.git
cd sistem-pakar-kesiapan-magang

composer install
npm install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi MariaDB/MySQL pada `.env`, lalu jalankan migrasi, seeder, build aset, dan server:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

Menjalankan seluruh pengujian otomatis (52 pengujian PHPUnit + Pint):

```bash
php artisan test
./vendor/bin/pint --test app routes database tests
```

## Akun Demo Lokal (`UserSeeder`)

Kata sandi seluruh akun demo hasil `php artisan db:seed` adalah `password`:

| Peran | Email | NIM / NIDN |
| --- | --- | --- |
| Mahasiswa | `ariq@mahasiswa.uinib.ac.id` | `2417020043` |
| Mahasiswa | `siti@mahasiswa.uinib.ac.id` | `2417020044` |
| Penilai | `penilai@uinib.ac.id` | `198203142010121001` |
| Pakar (Quiet Mode) | `pakar@uinib.ac.id` | `197805202005012002` |
| Admin Pengetahuan | `admin@uinib.ac.id` | `199001012020011001` |

## Lisensi

Perangkat lunak open-source berlisensi [MIT](https://opensource.org/licenses/MIT).
