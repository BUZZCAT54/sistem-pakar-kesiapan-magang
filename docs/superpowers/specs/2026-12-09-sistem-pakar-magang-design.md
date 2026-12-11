# Design Document — Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang (PRD v1.0)

**Tanggal:** 9 Desember 2026  
**Target Workspace:** `/home/ariqathallah/sistem-pakar-kesiapan-magang`  
**Sumber PRD:** PRD v1.0 — Ariq Athallah (2417020043), Prodi Sistem Informasi, FST UIN Imam Bonjol Padang  
**Status:** Finalisasi Pasca Builder Check — Menunggu Persetujuan Pengguna

---

## 1. Intent & Why

Aplikasi web ini adalah **Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang** berbasis **Forward Chaining** dengan aturan **IF–THEN** non-kompensatori untuk mengevaluasi kesiapan mahasiswa Program Studi Sistem Informasi sebelum mengikuti magang pengembangan sistem.

### Masalah yang Diselesaikan
1. Penilaian berbasis rata-rata nilai mata kuliah memungkinkan skor tinggi pada satu kompetensi menutupi defisit kritis pada kompetensi wajib lain (*compensatory flaw*).
2. Mahasiswa yang buktinya belum diunggah atau belum diverifikasi sering keliru mendapat penalti skor `0`, padahal seharusnya tertahan di gerbang kelengkapan (*completeness gate*).
3. Evaluasi akademik membutuhkan jejak inferensi (*inference trace*) yang dapat diaudit per versi aturan, rekomendasi latihan spesifik per indikator, serta modul *blind validation* pakar bebas bias identitas untuk validasi ilmiah.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
1. **RBAC 4 Peran (`FR-01`):** `mahasiswa`, `penilai`, `pakar`, `admin` dengan isolasi rute ketat.
2. **5 Indikator Kompetensi Terverifikasi (`K1–K5`):** Bukti unjuk kerja (berkas privat dan/atau URL eksternal) dinilai dengan rubrik numerik `0–100` (`min_score = 70`).
3. **3-Keadaan Status Bukti & *Completeness Gate*:** `belum_tersedia`, `belum_diverifikasi`, `terverifikasi`; aturan `R1` menahan evaluasi skor jika ada indikator belum `terverifikasi`.
4. **Mesin Inferensi Murni (`ForwardChainingService`) & Freeze Versi (`FR-02`, `FR-05`, `FR-06`):** Aturan MECE `R1–R6` + multi-fire rekomendasi `R7_K1..K5`, pencatatan `inference_traces`, serta imutabilitas aturan ketika `is_frozen = true`.
5. ***Blind Validation* Pakar (*Quiet Mode*, `FR-07`):** Evaluasi berbasis `case_id` anonim (`CASE-001`) tanpa PII dan tanpa efek visual Sakuga/3D; mencegah *anchoring bias* dengan menyembunyikan kesimpulan sistem hingga pakar mengunci keputusannya.
6. **Pengujian 3 Lapis (PRD Bab 7):** *Black-Box Testing* (`BB-01`–`BB-12`), ekspor CSV validasi pakar + penanda *borderline* (`67–69`), dan modul kuesioner **SUS 10-item** (`sus_responses`).

### Non-Goals
1. Menggantikan keputusan akhir dosen/program studi (*decision support only*).
2. Penilaian otomatis berbasis AI/LLM terhadap isi berkas atau repositori mahasiswa.
3. Integrasi SSO kampus, OAuth pihak ketiga, atau *multi-tenancy* pada `v1.0`.

### Anti-Goals
1. Penilaian kompensatori (rata-rata nilai menutupi indikator `< 70`).
2. Menilai bukti `belum_tersedia` / `belum_diverifikasi` sebagai skor `0`.
3. Kebocoran PII mahasiswa (`name`, `nim_nidn`, `email`, `original_filename`, `file_url`, `student_notes`) pada mode *blind validation* pakar atau ekspor CSV.
4. Efek visual/animasi Sakuga atau 3D pada halaman *blind validation* pakar (*quiet mode*).

---

## 3. Constraints & Environment

- **Stack:** PHP `8.5.13` (`/usr/bin/php` dengan `PHP_INI_SCAN_DIR=/etc/php/conf.d:$HOME/.config/php-laravel`), Composer `2.11.3`, Laravel 12 + Breeze (Blade), Node `v26.13.1`, Tailwind CSS.
- **Database:** MariaDB `13.1.2` lokal (`127.0.0.1:3306`, dijalankan via `~/.local/bin/start-mariadb-sistem-pakar`):
  - Development: `sistem_pakar_magang_v1`
  - Testing: `sistem_pakar_magang_v1_test` (PHPUnit wajib pakai MariaDB test DB, bukan SQLite `:memory:`).
- **UI & Sakuga VFX:**
  - Salin 9 Web Components Sakuga VFX (`button`, `checkbox`, `input`, `progress`, `radio`, `rating`, `tabs`, `toast`, `tooltip`) dari `/home/ariqathallah/.gemini/antigravity/scratch/sistem_pakar_kompetensi/public/js/sakuga/` bersama `public/js/sakuga-theme.js`, `public/js/sakuga-bridge.js`, dan `resources/css/sakuga-theme.css`.
  - Override variabel CSS `--sk-card: #FFFFFF`, `--sk-pri: #0F766E`, `--sk-acc: #1D4ED8`, `--sk-ink: #0F172A`.
  - Mendukung `prefers-reduced-motion` + toggle `Mode Minimal Gerak` (`POST /preferences/reduced-motion` + `localStorage`).
  - Dilarang memakai `<sakuga-toggle>`, `overflow-hidden` pada parent `<sakuga-*>`, atau `<sakuga-*>` di dalam modal `<dialog>`.
  - Layout khusus *quiet mode* (`layouts/blind.blade.php`) untuk `pakar` bebas dari skrip Sakuga, `<canvas class="sakuga-fx">`, dan transformasi 3D.
- **Storage Privat:** Disk `private_evidences` (`storage/app/private/evidences`) dan arsip snapshot evaluasi `storage/app/private/evaluation_snapshots` di luar `public/`. Validasi unggahan memakai MIME magic-byte (`finfo`: `pdf`, `zip`, `jpg`, `jpeg`, `png`, `webp`, `doc`, `docx`, `ppt`, `pptx`, `sql`) maks `10 MB`. Unduhan memakai `Content-Disposition: attachment` dan `X-Content-Type-Options: nosniff`.

---

## 4. Approaches Considered & Chosen Design

- **Pendekatan Terpilih — A. Clean Laravel 12 + Reuse Aset Sakuga VFX:** Scaffold baru Laravel 12 + Breeze yang bersih mengikuti skema 9 tabel, 4 peran (`mahasiswa`, `penilai`, `pakar`, `admin`), skor `0–100` (`min_score = 70`), dan aturan `R1–R7` PRD v1.0, sambil menyalin aset Sakuga VFX yang sudah teruji dari `sistem_pakar_kompetensi`.
- **Alternatif Ditolak — B. Fork & Refactor Proyek Lama:** Menghabiskan effort berlebih membongkar skema 12 tabel lama, rubrik 1–3, peran `admin_pakar`, dan 300+ test yang tidak sesuai PRD v1.0.

---

## 5. Master Indikator & Basis Pengetahuan (`v1.0`)

### 5.1 Daftar Indikator Kompetensi (`K1–K5`)

| Kode | Nama Indikator | Kategori | Bukti Unjuk Kerja yang Diterima | Kriteria Minimum |
| :---: | :--- | :---: | :--- | :---: |
| `K1` | Analisis Kebutuhan Sistem | `teknis` | Dokumen SRS, daftar kebutuhan, atau diagram *Use Case* proyek | `>= 70` |
| `K2` | Perancangan & Basis Data | `teknis` | ERD, skema relasional normalisasi, dan skrip *query* SQL | `>= 70` |
| `K3` | Pemrograman Web | `teknis` | Repositori kode aplikasi web (CRUD & integrasi basis data) | `>= 70` |
| `K4` | Komunikasi Teknis | `nonteknis` | Slide/video presentasi proyek dan dokumentasi pengguna | `>= 70` |
| `K5` | Kerja Sama Tim | `nonteknis` | Log kontribusi kolaborasi (Git/laporan kelompok) dan evaluasi rekan | `>= 70` |

*Keputusan Desain:* Kode `K1–K5` dan komposisi kategori (3 `teknis` + 2 `nonteknis`) dikunci tetap agar partisi 32-keadaan dan kolom CSV `k1_score..k5_score` selalu konsisten; `/admin/indicators` hanya mengedit metadata (`name`, `min_score`, `description`, `accepted_evidence`), bukan menghapus/menambah indikator baru.

### 5.2 Basis Aturan MECE (`v1.0`)

| `rule_code` | `rule_type` | `priority` | Kondisi (`condition_json`) | `conclusion_category` | `conclusion_detail` |
| :--- | :---: | :---: | :--- | :--- | :--- |
| `R1` | `gate` | 1 | `{"any_status_in": ["belum_tersedia", "belum_diverifikasi"]}` | `Belum Dapat Dinilai` | `Completeness Gate: bukti belum lengkap/terverifikasi` *(hentikan `R2–R7`)* |
| `R2` | `category` | 2 | `{"all_verified": true, "teknis_failed": {"op": "eq", "value": 0}, "nonteknis_failed": {"op": "eq", "value": 0}}` | `Siap Magang` | `Seluruh kompetensi teknis dan nonteknis terpenuhi` |
| `R3` | `category` | 3 | `{"all_verified": true, "teknis_failed": {"op": "eq", "value": 1}, "nonteknis_failed": {"op": "eq", "value": 0}}` | `Siap Bersyarat` | `Perbaikan 1 indikator teknis` |
| `R4` | `category` | 4 | `{"all_verified": true, "teknis_failed": {"op": "eq", "value": 0}, "nonteknis_failed": {"op": "gte", "value": 1}}` | `Siap Bersyarat` | `Penguatan nonteknis` *(gagal 1 atau 2 indikator nonteknis)* |
| `R5` | `category` | 5 | `{"all_verified": true, "teknis_failed": {"op": "gte", "value": 2}, "nonteknis_failed": {"op": "eq", "value": 0}}` | `Belum Siap Magang` | `Pembekalan teknis intensif` |
| `R6` | `category` | 6 | `{"all_verified": true, "teknis_failed": {"op": "gte", "value": 1}, "nonteknis_failed": {"op": "gte", "value": 1}}` | `Belum Siap Magang` | `Pembekalan terpadu` |
| `R7_K1`..`R7_K5` | `recommendation` | 7..11 | `{"all_verified": true, "indicator_code": "Ki", "score_lt_min": true}` | `Rekomendasi Perbaikan` | Menambahkan rekomendasi spesifik `Ki` (`< min_score`) ke keluaran *(multi-fire)* |

*Kontrak Skema `condition_json`:* Mesin inferensi hanya menerima skema predikat terstruktur di atas (`rule_type` eksplisit: `gate | category | recommendation`; operator `eq | gte | lte`). Form CRUD Admin menyusun JSON secara terstruktur melalui dropdown/input numerik, bukan textarea AST bebas.

---

## 6. Skema Basis Data (9 Tabel Domain + Tabel Laravel)

1. **`users`**: `id`, `name`, `nim_nidn` (nullable unique), `email` (unique), `password`, `role` (`enum: mahasiswa, penilai, pakar, admin`), `remember_token`, `timestamps`.
   - *Kebijakan Auth & Proteksi Hapus (Keputusan Pengguna):* Rute publik `/register` terbuka khusus untuk `role = 'mahasiswa'` (server mengabaikan input `role` dari request). Akun `penilai`, `pakar`, `admin` dikelola melalui `/admin/users`. Hapus user diblokir (HTTP 422 / pesan galat jelas) apabila user memiliki riwayat `evaluations`, `evidences` yang diverifikasi olehnya, `expert_validations`, `sus_responses`, merupakan `admin` terakhir, atau akunnya sendiri yang sedang login.
2. **`indicators`**: `id`, `code` (unique `K1`–`K5`), `name`, `category` (`enum: teknis, nonteknis`), `min_score` (unsignedTinyInteger default `70`), `description` (text), `accepted_evidence` (text), `is_active` (boolean default `true`), `timestamps`.
3. **`evidences`**: `id`, `user_id` (FK `users.id` restrictOnDelete), `indicator_id` (FK `indicators.id` restrictOnDelete), `file_path` (nullable string), `file_url` (nullable string), `original_filename` (nullable string), `mime_type` (nullable string), `file_size` (nullable unsignedBigInteger), `student_notes` (nullable text), `notes` (nullable text — catatan rubrik/pengembalian penilai), `status` (`enum: belum_tersedia, belum_diverifikasi, terverifikasi`, default `belum_tersedia`), `score` (nullable unsignedTinyInteger `0–100`), `verified_by` (nullable FK `users.id`), `verified_at` (nullable timestamp), `timestamps`.
   - Unique `(user_id, indicator_id)`.
   - *Mekanisme Pembaruan Bukti:* Mahasiswa wajib menyertakan minimal satu dari berkas unggahan (`file`) atau tautan eksternal (`file_url` HTTPS). Saat mahasiswa mengunggah ulang atau mengubah bukti/tautan, `status` direset menjadi `belum_diverifikasi`, `score = null`, `verified_by = null`, `verified_at = null`, dan berkas lama yang diganti dihapus dari disk `private_evidences` (snapshot evaluasi historis tidak ikut berubah).
4. **`rules`**: `id`, `rule_code`, `version` (`v1.0`), `rule_type` (`enum: gate, category, recommendation`), `priority` (unsignedInteger), `condition_json` (json), `conclusion_category`, `conclusion_detail` (nullable string), `is_active` (boolean default `false`), `is_frozen` (boolean default `false`), `frozen_at` (nullable timestamp), `approved_by_expert_id` (nullable FK `users.id`), `expert_approval_notes` (nullable text), `expert_approved_at` (nullable timestamp), `timestamps`.
   - Unique `(version, rule_code)`.
   - *Siklus Versi Aturan (Designer's Call):* `RuleSeeder` menanam `v1.0` dalam status `is_active = true, is_frozen = false` agar `pakar` dapat melakukan tinjauan/persetujuan di `/pakar/rules` (level versi) dan `admin` dapat menguji/mendemonstrasikan tombol **Freeze Version** (`BB-02`) secara langsung. Ketika `is_frozen = true`, mutasi terhadap rule pada versi tersebut diblokir `FrozenRuleVersionException` (kecuali operasi membaca/mengekspor atau mengkloning ke versi baru mis. `v1.1`). `activateVersion($version)` mengaktifkan seluruh baris pada `$version` dan menonaktifkan versi lain.
5. **`evaluations`**: `id`, `case_id` (nullable-then-updated unique `CASE-001`.. dalam transaksi DB), `user_id` (FK `users.id` restrictOnDelete), `rule_version` (string), `final_category` (string), `final_detail` (nullable string), `evidence_snapshot_json` (json — snapshot lengkap `K1–K5`: `code`, `name`, `category`, `min_score`, `status`, `score`, `notes`, `has_file`, `has_url`, `snapshot_file_path`, `snapshot_ext`), `is_latest` (boolean default `true`), `created_at` (timestamp).
   - *Data Integrity (Designer's Call):* Setiap evaluasi non-gate atau gate membekukan `evidence_snapshot_json` pada baris `evaluations`, dan menyalin berkas bukti aktif ke `storage/app/private/evaluation_snapshots/{case_id}/{indicator_code}.{ext}` sehingga kasus historis (`CASE-001`) di halaman `pakar` dan CSV riset selalu konsisten meski mahasiswa memperbarui bukti di kemudian hari.
6. **`inference_traces`**: `id`, `evaluation_id` (FK `evaluations.id` cascadeOnDelete), `rule_id` (FK `rules.id` restrictOnDelete), `matched_facts_json` (json), `created_at` (timestamp).
7. **`recommendations`**: `id`, `indicator_id` (FK `indicators.id` cascadeOnDelete), `title`, `action_steps` (text), `timestamps`.
8. **`expert_validations`**: `id`, `evaluation_id` (FK `evaluations.id` cascadeOnDelete), `expert_id` (FK `users.id` restrictOnDelete), `expert_category` (string), `is_expert_locked` (boolean default `true`), `discrepancy_notes` (nullable text), `validation_status` (`enum: pending_discrepancy_notes, completed`, default `completed`), `created_at` (timestamp), `updated_at` (timestamp).
   - Unique `(evaluation_id, expert_id)`.
9. **`sus_responses`**: `id`, `user_id` (FK `users.id` restrictOnDelete), `respondent_role` (`enum: mahasiswa, penilai`), `q1`..`q10` (unsignedTinyInteger `1–5`), `sus_score` (decimal `5,2`), `notes` (nullable text), `created_at` (timestamp), `updated_at` (timestamp).
   - Unique `(user_id)` *(Designer's Call: 1 respon per mahasiswa/penilai agar rata-rata SUS tidak bias pengisian ganda; dapat melihat hasil skor yang sudah dikirim).*

---

## 7. Arsitektur Layanan & Alur Peran

### 7.1 Layanan Inti (`App\Services\*`)
- **`ForwardChainingService`** *(pure PHP, tanpa dependensi HTTP/Session/Auth/View)*:
  1. Normalisasi fakta `K1–K5` (`status`, `score`, `min_score`, `passed = score >= min_score`).
  2. Eksekusi aturan `rule_type = 'gate'` (`R1`): jika ada indikator berstatus bukan `terverifikasi`, kembalikan `Belum Dapat Dinilai` + trace `R1` dan **hentikan** evaluasi skor & `R7`.
  3. Eksekusi aturan `rule_type = 'category'` terurut `priority ASC` (`R2–R6` + custom): kecocokan pertama menentukan `final_category` & `final_detail` + dicatat ke `inference_traces`.
  4. Eksekusi seluruh aturan `rule_type = 'recommendation'` (`R7_K1..R7_K5`) untuk setiap `Ki` yang gagal (`score < min_score`): setiap kecocokan dicatat ke `inference_traces` dan melampirkan seluruh `recommendations` milik `Ki`.
- **`EvaluationService`**: Menjalankan `ForwardChainingService` atas versi aturan aktif (`is_active = true`), menyalin file bukti ke `evaluation_snapshots/{case_id}/`, memperbarui `is_latest`, dan menyimpan `evaluations` (`CASE-xxx`) + `inference_traces` dalam satu transaksi DB.
- **`RuleManagementService`**: `cloneVersion`, `activateVersion`, `freezeVersion` (cek cakupan/tumpang-tindih aturan sebelum freeze), `simulateDryRun`, dan proteksi `FrozenRuleVersionException`.
- **`SusScoringService`**: Rumus Brooke 1996: `((q1-1)+(5-q2)+(q3-1)+(5-q4)+(q5-1)+(5-q6)+(q7-1)+(5-q8)+(q9-1)+(5-q10)) * 2.5`.

### 7.2 Alur Pengguna & Pemicu Evaluasi
- **`mahasiswa`**:
  - Unggah bukti (`file` dan/atau `file_url` + `student_notes`) per indikator `K1–K5`. Setiap unggahan otomatis memicu `EvaluationService` (biasanya menghasilkan gate `Belum Dapat Dinilai` bila belum terverifikasi semua), serta tersedia tombol eksplisit **"Jalankan Evaluasi"**.
  - Halaman hasil evaluasi menggunakan `<sakuga-tabs>`: (1) Ringkasan Kesiapan / Indikator Kurang pada Gate, (2) Jejak Aturan Aktif (`inference_traces`), (3) Rekomendasi Latihan Terarah (`R7_K1..K5`).
- **`penilai`**:
  - Antrean bukti masuk (`belum_diverifikasi` di atas, diikuti daftar terverifikasi).
  - Halaman pemeriksaan bukti menampilkan unduhan file privat + tautan eksternal + catatan mahasiswa, lalu menyediakan dua aksi jelas:
    1. **Verifikasi & Simpan Skor** (`status = 'terverifikasi'`, `score = 0–100`, `notes` rubrik, `verified_by`, `verified_at`, tombol `.done()`).
    2. **Kembalikan untuk Perbaikan** *(Keputusan Pengguna)*: mengembalikan `status = 'belum_tersedia'`, `score = null`, `verified_by = null`, `verified_at = null`, dengan **`notes` wajib diisi** berisi alasan pengembalian (mis. berkas rusak/tautan mati).
  - Kedua aksi otomatis memperbarui evaluasi terbaru mahasiswa melalui `EvaluationService`, disertai tombol manual **"Evaluasi Ulang Mahasiswa"**.
- **`pakar` (`layouts/blind.blade.php` — Quiet Mode)**:
  - Daftar kasus menampilkan evaluasi `is_latest = true` yang sudah lolos gate (`final_category != 'Belum Dapat Dinilai'`), diurutkan berdasarkan `case_id` (`CASE-001`).
  - **Perlindungan Anti-PII (Keputusan Pengguna):** Halaman `pakar` menyembunyikan `name`, `nim_nidn`, `email`, `original_filename`, `student_notes`, dan **`file_url` asli**. Untuk berkas unggahan, `pakar` mengunduh snapshot arsip via `/pakar/cases/{caseId}/evidences/{indicatorCode}/download` dengan nama anonim `CASE-001_K1.{ext}`. Untuk bukti tautan eksternal tanpa file unggahan, tampil penanda *"Bukti berupa tautan eksternal terverifikasi oleh Penilai"* beserta skor dan catatan rubrik penilai.
  - **2-Tahap Anti-Anchoring Bias:**
    - *Tahap 1 (Belum Divalidasi):* Hanya tampil bukti arsip + skor/catatan rubrik penilai; `final_category` dan `inference_traces` disembunyikan. Pakar memilih `expert_category` dan klik simpan.
    - *Tahap 2 (Terkunci & Perbandingan):* `expert_category` dikunci permanen (`is_expert_locked = true`), lalu sistem menampilkan perbandingan dengan `final_category` + `inference_traces`. Jika cocok, status langsung `completed`; jika berbeda, `validation_status` menjadi `pending_discrepancy_notes` dan pakar diarahkan mengisi **`discrepancy_notes` (wajib)** hingga tersimpan sebagai `completed`.
  - Halaman `/pakar/rules` memungkinkan `pakar` meninjau aturan versi aktif/draft dan mencatat persetujuan domain tingkat versi (`approved_by_expert_id`, `expert_approval_notes`, `expert_approved_at`) sebelum `admin` melakukan freeze.
- **`admin`**:
  - CRUD Users (dengan proteksi hapus data riset & admin terakhir), Edit Metadata Indikator `K1–K5`, CRUD Rekomendasi, CRUD Basis Aturan terstruktur + *Dry-Run Simulator* + Clone/Activate/**Freeze Version** (menampilkan badge status persetujuan pakar).
  - Ekspor CSV Validasi Pakar (`/admin/exports/validation-csv`): UTF-8 RFC-4180, 1 baris per `(evaluation, expert)` berstatus `completed` (plus opsi filter/ringkasan `is_agreement`, daftar kasus *borderline* `score` di `[min_score - 3, min_score - 1]` alias `67–69` untuk standar `70`), kode pakar anonim `EXP-{id}`, pemisah `fired_rule_codes` menggunakan `; `, proteksi *CSV formula injection* (`'`), dan nol PII.
  - Halaman `/admin/sus`: ringkasan rata-rata skor SUS (keseluruhan, `mahasiswa`, `penilai`, status target `>= 68.00` / `>= 80.00`, aman terhadap kondisi 0 data) + ekspor CSV SUS.

---

## 8. Cakupan Pengujian 3 Lapis (PRD Bab 7)

### Lapis 1 — Black-Box Testing (`BB-01` s.d. `BB-12`)
Suite PHPUnit Feature & Unit + Playwright E2E wajib menguji minimal 12 skenario inti berikut:
- `BB-01`: Autentikasi 4 peran (`mahasiswa`, `penilai`, `pakar`, `admin`) & pembatasan akses rute lintas peran (HTTP 403 / redirect) serta `/register` terkunci ke `mahasiswa`.
- `BB-02`: CRUD aturan terstruktur, persetujuan `/pakar/rules`, *Freeze Version* (`is_frozen = true`), dan penolakan mutasi rule beku (`FrozenRuleVersionException`).
- `BB-03`: Unggah bukti mahasiswa (berkas valid, URL HTTPS valid) dan penolakan format MIME ilegal / ukuran `> 10 MB` / URL tidak valid.
- `BB-04`: Aksi `penilai` memverifikasi skor `0–100` (`terverifikasi`) dan aksi **Kembalikan untuk Perbaikan** (`belum_tersedia` + `notes` wajib).
- `BB-05`: *Completeness Gate* (`R1`) ketika minimal 1 indikator `belum_tersedia` atau `belum_diverifikasi` $\rightarrow$ `Belum Dapat Dinilai` tanpa penalti skor `0` dan tanpa `R7`.
- `BB-06`: Inferensi `R2` (`Siap Magang`) ketika seluruh `K1–K5 >= 70`.
- `BB-07`: Inferensi `R3` & `R4` (`Siap Bersyarat`: tepat 1 teknis `< 70` + nonteknis `>= 70`, dan semua teknis `>= 70` + 1 atau 2 nonteknis `< 70`).
- `BB-08`: Inferensi `R5` & `R6` (`Belum Siap Magang`: `>= 2` teknis gagal & nonteknis lulus $\rightarrow$ `R5`; `>= 1` teknis gagal & `>= 1` nonteknis gagal $\rightarrow$ `R6` *Pembekalan terpadu*), plus uji komprehensif seluruh 32 kombinasi biner & non-kompensatori.
- `BB-09`: Jejak inferensi (`inference_traces`) & rekomendasi terarah (`R7_K1..R7_K5`) tampil di UI 3-tab mahasiswa dan tetap mengacu ke `rule_version` historis.
- `BB-10`: *Blind Validation* `pakar` dalam *quiet mode*: `case_id` anonim, nol PII (`name`, `nim_nidn`, `file_url`, `student_notes`, `original_filename`), nol Sakuga/3D, anti-anchoring 2-tahap, dan penyimpanan wajib `discrepancy_notes` saat berbeda keputusan.
- `BB-11`: Snapshot keutuhan data evaluasi (`CASE-001` & CSV tetap utuh ketika mahasiswa mengunggah ulang bukti baru).
- `BB-12`: Proteksi hapus user berelasi riset, modul SUS 10-item (`SusScoringService`), serta ekspor CSV validasi bebas PII & tahan formula injection.

### Lapis 2 & 3 — Kesiapan Riset
- Endpoint `/admin/exports/validation-csv` menyediakan dataset siap hitung tingkat kesesuaian (%) & analisis kasus *borderline* (`67–69`).
- Modul `/sus` + `/admin/sus` menghitung skor Brooke otomatis untuk responden `mahasiswa` dan `penilai`.

---

## 9. Ringkasan Keputusan Desain (*Designer's Call*) untuk Diperiksa

1. **Snapshot Evaluasi & Arsip Berkas (`evaluations.evidence_snapshot_json` + `evaluation_snapshots/`):** Dipilih agar pembaruan bukti mahasiswa di masa depan tidak merusak integritas `CASE-001` pada halaman `pakar` maupun ekspor CSV.
2. **Kolom `rules.rule_type` & Predikat Terbatas `condition_json`:** Ditambahkan untuk memisahkan `gate`, `category`, dan `recommendation` secara deterministik tanpa parser ekspresi bebas.
3. **Status Awal `v1.0` (`is_active = true, is_frozen = false`):** Dipilih agar alur persetujuan `pakar` di `/pakar/rules` dan demonstrasi **Freeze Version** oleh `admin` (`BB-02`) dapat langsung dijalankan pada `v1.0`.
4. **Kunci `expert_category` Pasca-Submit & Wajib `discrepancy_notes`:** Menjamin validitas ilmiah *blind test* agar pakar tidak mengubah keputusannya setelah melihat hasil sistem.
5. **Kunci Kode `K1–K5` & 1 SUS per Pengguna:** Menjaga integritas 32-state MECE, kolom CSV `k1_score..k5_score`, dan akurasi rata-rata skor SUS.

---

## 10. What's Left to the Builder

- Pembuatan migrasi, model, factory, seeder (`UserSeeder` 4 peran, `IndicatorSeeder` `K1–K5`, `RuleSeeder` `v1.0`, `RecommendationSeeder`), Form Requests, dan Controllers sesuai kontrak di atas.
- Penyusunan antarmuka Blade + Tailwind CSS responsif (`390px`–`1440px`) dengan komponen Sakuga VFX (`layouts/app.blade.php`, `layouts/guest.blade.php`) dan mode tenang statis (`layouts/blind.blade.php`).
- Implementasi penuh unit/feature tests PHPUnit (`BB-01`–`BB-12` + 32-state matrix) dan verifikasi browser Chromium/Playwright.
