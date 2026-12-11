# Sistem Pakar Evaluasi Kesiapan Kompetensi Mahasiswa Sebelum Magang — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build the complete Laravel 12 + MariaDB + Blade/Tailwind + Sakuga VFX web application implementing PRD v1.0 (4 roles, `K1–K5` indicators, `0–100` rubrics, 3-state evidence, pure MECE Forward Chaining `R1–R7`, rule version freeze, quiet-mode Blind Validation, CSV export, and 10-item SUS module).

**Architecture:** Clean Laravel 12 monolith with strict role isolation (`mahasiswa`, `penilai`, `pakar`, `admin`), pure-PHP `ForwardChainingService` decoupled from HTTP/Blade, immutable evaluation snapshots (`evidence_snapshot_json` + archived files in `storage/app/private/evaluation_snapshots`), Sakuga VFX Web Components (`--sk-*` palette + `Mode Minimal Gerak`), and a static zero-Sakuga `layouts/blind.blade.php` layout for anti-bias expert validation.

**Tech Stack:** PHP 8.5.13, Laravel 12, Laravel Breeze (Blade), MariaDB 13.1.2 (`127.0.0.1:3306`), Tailwind CSS, Vite, Sakuga VFX Web Components (`public/js/sakuga/`), PHPUnit 11, Playwright Chromium.

**Spec:** `docs/superpowers/specs/2026-12-09-sistem-pakar-magang-design.md`

## Global Constraints

- Database must use local MariaDB 13.1.2 on `127.0.0.1:3306` (`sistem_pakar_magang_v1` dev, `sistem_pakar_magang_v1_test` testing — never SQLite `:memory:`).
- PHP commands run with `PHP_INI_SCAN_DIR=/etc/php/conf.d:$HOME/.config/php-laravel`.
- Four exact roles: `mahasiswa`, `penilai`, `pakar`, `admin`; public `/register` locked to `mahasiswa`.
- Five fixed indicators `K1–K5` (3 `teknis` `K1–K3`, 2 `nonteknis` `K4–K5`, default `min_score = 70`).
- Three evidence states: `belum_tersedia`, `belum_diverifikasi`, `terverifikasi`.
- Pure `ForwardChainingService` with MECE `R1–R6` + multi-fire `R7_K1..K5`; `R1` halts score inference & `R7`.
- Sakuga VFX rules: zero `<sakuga-toggle>`, zero `overflow: hidden` on any `<sakuga-*>` ancestor, zero Sakuga inside modals, `prefers-reduced-motion` + `Mode Minimal Gerak`, zero Sakuga/3D on `pakar` blind layout.
- Blind mode & CSV exports must leak zero PII (`name`, `nim_nidn`, `email`, `original_filename`, `file_url`, `student_notes`).

## Review Focus

- **Student re-upload after evaluation:** Re-uploading `K1` resets live evidence to `belum_diverifikasi` and triggers a new `Belum Dapat Dinilai` latest evaluation while preserving `CASE-001`'s archived snapshot & files intact for `pakar` and CSV export.
- **Blind URL & filename leak:** `pakar` never receives `file_url`, `original_filename`, or `student_notes`; file downloads stream archived snapshots named `CASE-001_K1.{ext}` with `Content-Disposition: attachment` and `nosniff`.
- **Post-reveal expert anchoring:** Once `pakar` submits `expert_category`, `is_expert_locked` prevents editing `expert_category` after `final_category` is revealed; mismatched validations require non-empty `discrepancy_notes` to become `completed`.
- **Frozen rule mutation & incomplete coverage:** `RuleManagementService` throws `FrozenRuleVersionException` on any edit/delete to `is_frozen = true` rows and verifies rule coverage before freezing.
- **CSV formula injection & user delete cascade:** CSV cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` are escaped with leading `'`; deleting users with evaluations, verifications, validations, SUS rows, or last admin returns validation error `422`.

---

### Task 1: Project Bootstrap, MariaDB Provisioning, Sakuga Assets & Auth/RBAC

**Files:**
- Create: Laravel 12 + Breeze skeleton in `/home/ariqathallah/sistem-pakar-kesiapan-magang`
- Modify: `.env`, `.env.testing`, `phpunit.xml`, `config/filesystems.php`, `bootstrap/app.php`, `routes/web.php`, `routes/auth.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`
- Create: `app/Http/Middleware/EnsureRole.php`, `database/migrations/0001_01_01_000000_create_users_table.php` (updated with `nim_nidn`, `role`), `public/js/sakuga/*`, `public/js/sakuga-theme.js`, `public/js/sakuga-bridge.js`, `resources/css/sakuga-theme.css`
- Test: `tests/Feature/AuthAndRbacTest.php`

**Interfaces:**
- Produces: `EnsureRole` middleware (`role:mahasiswa`, `role:penilai`, `role:pakar`, `role:admin`), `private_evidences` and `evaluation_snapshots` disks, `POST /preferences/reduced-motion`, `User::ROLE_*` constants.

- [ ] **Step 1:** Provision `sistem_pakar_magang_v1` & `sistem_pakar_magang_v1_test` in MariaDB `13.1.2`, scaffold Laravel 12 + Breeze Blade preserving `docs/`, configure `.env` / `.env.testing` / `phpunit.xml` and `private_evidences` + `evaluation_snapshots` disks.
- [ ] **Step 2:** Copy 9 Sakuga Web Components + `sakuga-theme.js` + `sakuga-bridge.js` + `sakuga-theme.css` and compile Vite assets (`npm run build`).
- [ ] **Step 3:** Write failing `tests/Feature/AuthAndRbacTest.php` (`BB-01`: 4-role dashboard isolation, `/register` ignores injected `role` and assigns `mahasiswa`, `/preferences/reduced-motion` session persistence).
- [ ] **Step 4:** Run `AuthAndRbacTest` to verify failure, then implement `users` schema (`nim_nidn`, `role`), `EnsureRole`, role redirect logic, and `preferences/reduced-motion`.
- [ ] **Step 5:** Run `AuthAndRbacTest` and verify PASS.

---

### Task 2: Database Migrations (9 Domain Tables), Models, Seeders & Freeze Guard

**Files:**
- Create: migrations `2026_01_01_000001_create_indicators_table.php` .. `2026_01_01_000008_create_sus_responses_table.php`
- Create: `app/Exceptions/FrozenRuleVersionException.php`, `app/Models/{Indicator,Evidence,Rule,Evaluation,InferenceTrace,Recommendation,ExpertValidation,SusResponse}.php`
- Create: `database/seeders/{UserSeeder,IndicatorSeeder,RuleSeeder,RecommendationSeeder,DatabaseSeeder}.php`
- Test: `tests/Feature/SchemaAndFreezeTest.php`

**Interfaces:**
- Consumes: `User` model & MariaDB schema from Task 1.
- Produces: All 9 domain models with `FrozenRuleVersionException` model guard on `Rule::updating`/`Rule::deleting` when `is_frozen` is true, plus initial `K1–K5` + `v1.0` rules + recommendations + 4-role demo users.

- [ ] **Step 1:** Write failing `tests/Feature/SchemaAndFreezeTest.php` verifying seeded `K1–K5` (3 `teknis`, 2 `nonteknis`, `min_score = 70`), `v1.0` rules (`R1–R6`, `R7_K1..R7_K5`, `is_active = true, is_frozen = false`), recommendations, and `FrozenRuleVersionException` on frozen rule update/delete.
- [ ] **Step 2:** Run test to verify FAIL.
- [ ] **Step 3:** Create migrations, models (including `FrozenRuleVersionException` guard), and seeders; run `php artisan migrate:fresh --seed`.
- [ ] **Step 4:** Run `SchemaAndFreezeTest` and verify PASS.

---

### Task 3: Pure `ForwardChainingService`, `RuleManagementService`, `EvaluationService` & `SusScoringService`

**Files:**
- Create: `app/Services/ForwardChainingService.php`, `app/Services/EvaluationService.php`, `app/Services/RuleManagementService.php`, `app/Services/SusScoringService.php`
- Test: `tests/Unit/ForwardChainingServiceTest.php`, `tests/Feature/EvaluationServiceTest.php`

**Interfaces:**
- Produces:
  - `ForwardChainingService::evaluate(array $indicators, array $evidencesByCode, string $ruleVersion, iterable $rules, array $recommendationsByIndicator): array`
  - `EvaluationService::evaluateStudent(User $student, ?string $ruleVersion = null): Evaluation`
  - `RuleManagementService::{cloneVersion, activateVersion, freezeVersion, simulateDryRun, validateVersionCoverage}`
  - `SusScoringService::calculate(array $answers): float`

- [ ] **Step 1:** Write failing `tests/Unit/ForwardChainingServiceTest.php` covering completeness gate (`R1` on `belum_tersedia` & `belum_diverifikasi` halting `R2–R7`), all 32 binary combinations (`R2–R6` MECE), borderline non-compensatory cases (`K1..K4=100, K5=69`), `R5` vs `R6` (`>=2 teknis + >=1 nonteknis` -> `R6`), `R4` (1 & 2 nonteknis failing), and `R7_K1..K5` multi-fire.
- [ ] **Step 2:** Write failing `tests/Feature/EvaluationServiceTest.php` covering `CASE-001` monotonic ID, `evidence_snapshot_json`, archived file copy in `evaluation_snapshots/`, `is_latest` rotation, `inference_traces` persistence, and `SusScoringService` bounds (`0.00`..`100.00`).
- [ ] **Step 3:** Run unit & feature tests to verify FAIL.
- [ ] **Step 4:** Implement `ForwardChainingService`, `EvaluationService`, `RuleManagementService`, `SusScoringService`.
- [ ] **Step 5:** Run tests to verify PASS.

---

### Task 4: Layouts (`app`, `guest`, `blind`), Landing Page & Private Evidence Download

**Files:**
- Modify: `resources/views/layouts/{app,guest,navigation}.blade.php`, `resources/views/welcome.blade.php`
- Create: `resources/views/layouts/blind.blade.php`, `app/Http/Controllers/EvidenceDownloadController.php`, `app/Http/Controllers/PreferenceController.php`
- Test: `tests/Feature/EvidenceDownloadAndLayoutTest.php`

**Interfaces:**
- Produces: `GET /evidences/{evidence}/download` (authorized `mahasiswa` owner, `penilai`, `admin`; `403` for other students and `pakar`), `layouts/blind.blade.php` (zero Sakuga/3D), `layouts/app.blade.php` (Sakuga + 4-role nav + Mode Minimal Gerak).

- [ ] **Step 1:** Write failing `tests/Feature/EvidenceDownloadAndLayoutTest.php` testing authorized vs 403 file downloads, security headers (`Content-Disposition: attachment`, `X-Content-Type-Options: nosniff`), and landing/guest page rendering.
- [ ] **Step 2:** Run test to verify FAIL.
- [ ] **Step 3:** Implement layouts (`app`, `guest`, `blind`, `navigation`), `welcome.blade.php`, `PreferenceController`, and `EvidenceDownloadController`.
- [ ] **Step 4:** Run test to verify PASS.

---

### Task 5: Mahasiswa & Penilai Workflows (`FR-03`, `FR-04`, `FR-05`, `FR-06`)

**Files:**
- Create: `app/Http/Controllers/Mahasiswa/{DashboardController,EvidenceController,EvaluationController}.php`
- Create: `app/Http/Controllers/Penilai/{DashboardController,VerificationController}.php`
- Create: `app/Http/Requests/{StoreEvidenceRequest,VerifyEvidenceRequest,ReturnEvidenceRequest}.php`
- Create: `resources/views/mahasiswa/*.blade.php`, `resources/views/penilai/*.blade.php`, `routes/{mahasiswa,penilai}.php`
- Test: `tests/Feature/MahasiswaAndPenilaiWorkflowTest.php`

**Interfaces:**
- Consumes: `EvaluationService`, `EvidenceDownloadController`.
- Produces: Mahasiswa evidence upload/URL/re-upload (resets to `belum_diverifikasi` & keeps snapshot intact), 3-tab evaluation result (`Ringkasan`, `Jejak Inferensi`, `Rekomendasi`), Penilai verification (`0–100`, `terverifikasi`) & return-for-revision (`belum_tersedia` + mandatory `notes`), auto + manual evaluation triggers.

- [ ] **Step 1:** Write failing `tests/Feature/MahasiswaAndPenilaiWorkflowTest.php` (`BB-03`, `BB-04`, `BB-05`, `BB-06`, `BB-07`, `BB-08`, `BB-09`, invalid MIME/size/URL rejection, return-without-notes rejection, re-upload resets status & triggers gate without mutating prior snapshot).
- [ ] **Step 2:** Run test to verify FAIL.
- [ ] **Step 3:** Implement Form Requests, Controllers, routes, and Blade/Sakuga views for `mahasiswa` and `penilai`.
- [ ] **Step 4:** Run test to verify PASS.

---

### Task 6: Pakar Blind Validation (*Quiet Mode*) & Rule Review (`FR-07`)

**Files:**
- Create: `app/Http/Controllers/Pakar/{BlindValidationController,RuleReviewController}.php`
- Create: `app/Http/Requests/{StoreBlindJudgmentRequest,StoreDiscrepancyNotesRequest,ApproveRuleVersionRequest}.php`
- Create: `resources/views/pakar/{index,show,rules}.blade.php`, `routes/pakar.php`
- Test: `tests/Feature/PakarBlindValidationTest.php`

**Interfaces:**
- Consumes: `Evaluation::evidence_snapshot_json`, `evaluation_snapshots/`, `layouts/blind.blade.php`.
- Produces: Anonymized `/pakar/dashboard` & `/pakar/cases/{caseId}`, `/pakar/cases/{caseId}/evidences/{indicatorCode}/download` (`CASE-001_K1.{ext}`), 2-step anti-anchoring submit (`is_expert_locked = true` + mandatory `discrepancy_notes` on mismatch), `/pakar/rules` version approval.

- [ ] **Step 1:** Write failing `tests/Feature/PakarBlindValidationTest.php` (`BB-10`: zero PII in HTML, zero `file_url`/`student_notes`/`original_filename`, zero Sakuga/3D, `final_category` hidden before judgment, `expert_category` immutable after reveal, mandatory `discrepancy_notes` on mismatch, anonymous `CASE-001_K1.{ext}` download, and `/pakar/rules` approval).
- [ ] **Step 2:** Run test to verify FAIL.
- [ ] **Step 3:** Implement `Pakar` requests, controllers, routes, and `layouts/blind` Blade views.
- [ ] **Step 4:** Run test to verify PASS.

---

### Task 7: Admin Management Suite, CSV Export, SUS Module & End-to-End Verification

**Files:**
- Create: `app/Http/Controllers/Admin/{DashboardController,UserController,IndicatorController,RuleController,RecommendationController,ExportController,SusReportController}.php`
- Create: `app/Http/Controllers/SusController.php`
- Create: `app/Http/Requests/{StoreUserRequest,UpdateUserRequest,UpdateIndicatorRequest,StoreRuleRequest,StoreRecommendationRequest,StoreSusRequest}.php`
- Create: `resources/views/admin/**/*.blade.php`, `resources/views/sus/index.blade.php`, `routes/{admin,sus}.php`
- Test: `tests/Feature/AdminAndSusTest.php`, `tests/e2e/verify-app.mjs` (Playwright browser + Sakuga/3D/Quiet-Mode/Responsive check)

**Interfaces:**
- Consumes: `RuleManagementService`, `SusScoringService`, `ForwardChainingService`.
- Produces: Complete Admin CRUD + structured rules + dry-run simulator + Freeze Version, `/admin/exports/validation-csv`, `/sus`, `/admin/sus`.

- [ ] **Step 1:** Write failing `tests/Feature/AdminAndSusTest.php` (`BB-02`, `BB-12`: admin user CRUD + delete guard `422`, indicator metadata update, rule CRUD + dry-run + freeze + `FrozenRuleVersionException`, validation CSV export RFC-4180 + `; ` delimiter + borderline `67–69` + formula escaping + zero PII, SUS 10-item submission + `unique(user_id)` + `/admin/sus` empty & non-empty averages).
- [ ] **Step 2:** Run test to verify FAIL.
- [ ] **Step 3:** Implement Admin & SUS requests, controllers, routes, and Blade/Sakuga views.
- [ ] **Step 4:** Run full PHPUnit test suite (`php artisan test`) and verify 100% PASS.
- [ ] **Step 5:** Run Playwright Chromium end-to-end verification across all 4 roles (`390px` + `1440px`, Sakuga VFX DOM/CSS safety checks, blind quiet-mode isolation, zero JS/console errors, zero 500s) and `composer` / `pint` / `vite build` checks.
