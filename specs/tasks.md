# Task Breakdown (`tasks`): SIMPJ — Repository Jurnal Pembelajaran SMKN 4

**Tanggal Pembaruan:** 2026-12-16  
**Referensi Dokumen:** `specs/constitution.md`, `specs/spec.md`, `specs/clarify.md`, Addendum v1.2 (`Perwalian, Kokurikuler & Status Kegiatan`)

Format penugasan: `- [status] Txxx [Prioritas] [Story/Clarification] Deskripsi tugas beserta path file`

---

## Bagian A — Baseline Terimplementasi & Terverifikasi (`[x]`)

### Fase 1: Pondasi Aplikasi, RBAC & Skema Database Arsip Jurnal
- [x] T001 Publikasi konfigurasi & migration `spatie/laravel-permission` dan `spatie/laravel-activitylog` di `config/permission.php`, `config/activitylog.php`, dan `database/migrations/2026_12_04_063309_*.php`
- [x] T002 Registrasi alias middleware `role`, `permission`, dan `role_or_permission` serta redirect tamu/pengguna di `bootstrap/app.php`
- [x] T003 Buat migration struktur akademik, guru, rombel, mapel (`program_key` virtual), hari libur, jadwal blok, jurnal guru, tata kelola (`signoff_logs`, `correction_requests`), dan staging import di `database/migrations/2026_12_04_063400_*.php` s/d `063408_*.php`
- [x] T004 [CL-05] Buat migration `schedule_id` nullable pada `teacher_journals` untuk mendukung jurnal mandiri di `database/migrations/2026_12_09_000001_make_schedule_id_nullable_on_teacher_journals_table.php`
- [x] T005 [CL-01] [CL-02] [CL-03] Buat migration penghapusan tabel absensi, siswa, kolom `homeroom_teacher_id`, serta migrasi role ke `waka_kurikulum` di `database/migrations/2026_12_09_000002_drop_attendance_and_students_tables.php`
- [x] T006 Implementasi 14 model Eloquent (`User`, `AcademicYear`, `Semester`, `Program`, `Holiday`, `Teacher`, `ClassGroup`, `Subject`, `Schedule`, `TeacherJournal`, `SignoffLog` append-only, `CorrectionRequest`, `ImportBatch`, `ImportBatchRow`) di `app/Models/`
- [x] T007 [CL-03] [CL-09] Implementasi sinkronisasi otomatis role `guru` via `app/Services/RoleSyncService.php`, `app/Observers/TeacherObserver.php`, dan `app/Providers/AppServiceProvider.php`

### Fase 2: Layanan Domain Inti (*Service Layer*)
- [x] T008 [US-5] Implementasi deteksi bentrok jadwal blok (tolak bentrok rombel/guru, peringatan non-blocking untuk ruang) di `app/Services/ScheduleConflictService.php`
- [x] T009 [US-1] [CL-06] Implementasi pembuatan & pembaruan jurnal (berbasis jadwal maupun mandiri) dengan penguncian `teacher_id` ke akun guru login di `app/Services/TeacherJournalService.php`
- [x] T010 [US-1] [US-2] Implementasi pengesahan jurnal guru (`sign`/`resign`) dan validasi/pengembalian pimpinan (`validate`/`return`) beserta hash SHA-256 ke `signoff_logs` di `app/Services/SignoffService.php`
- [x] T011 [US-4] [CL-07] Implementasi pengajuan koreksi khusus guru pemilik jurnal (`signed`/`validated`) dan keputusan khusus `waka_kurikulum` di `app/Services/CorrectionRequestService.php`
- [x] T012 [US-3] [US-7] Implementasi kalkulasi KPI harian & rekap kinerja per guru (mengecualikan akhir pekan & `holidays`) di `app/Services/DashboardKpiService.php`
- [x] T013 [US-6] Implementasi generator template `.xlsx`, validasi staging preview, dan *non-destructive upsert* untuk 5 tipe data master di `app/Services/ExcelImportService.php`

### Fase 3: Controller, Route & Antarmuka Pengguna (Blade + Tailwind CSS 4)
- [x] T014 Implementasi autentikasi staf aktif (`is_active`) & pencatatan `last_login_at` di `app/Http/Controllers/AuthController.php` dan `resources/views/auth/login.blade.php`
- [x] T015 Implementasi layout utama berbahasa Indonesia dengan navigasi berbasis peran & modal konfirmasi pengesahan di `resources/views/layouts/app.blade.php`
- [x] T016 [US-7] Implementasi dashboard KPI & jadwal mengajar harian guru di `app/Http/Controllers/DashboardController.php` dan `resources/views/dashboard.blade.php`
- [x] T017 [US-1] [US-2] [CL-06] Implementasi alur daftar, buat baru, detail/edit (*Guru Pelaksana Aktual* read-only), pengesahan, dan antrean validasi jurnal di `app/Http/Controllers/TeacherJournalController.php` serta `resources/views/journals/{index,create,edit,validation}.blade.php`
- [x] T018 [US-3] [CL-08] Implementasi halaman Monitoring Kinerja Guru dan Export Excel `.xlsx` 2-sheet (*Rekap Kinerja Guru* + *Rincian Jurnal*) khusus `waka_kurikulum` di `app/Http/Controllers/MonitoringController.php` dan `resources/views/monitoring/teachers.blade.php`
- [x] T019 [US-4] [CL-07] Implementasi halaman daftar, pengajuan, dan persetujuan koreksi jurnal menuju Waka Kurikulum di `app/Http/Controllers/CorrectionRequestController.php` dan `resources/views/corrections/index.blade.php`
- [x] T020 [US-7] Implementasi penampil `signoff_logs` & `activity_log` di `app/Http/Controllers/SignoffLogController.php` dan `resources/views/logs/index.blade.php`
- [x] T021 [US-5] [US-6] Implementasi 7 controller & view administrasi master data serta import Excel di `app/Http/Controllers/Admin/*.php` dan `resources/views/admin/**`
- [x] T022 Definisi seluruh route aplikasi dan pembatasan middleware peran di `routes/web.php`

### Fase 4: Seeding, Build Aset & Pengujian Otomatis
- [x] T023 [CL-09] Pembuatan data awal 4 peran (`admin`, `waka_kurikulum`, `kepsek`, `guru`) beserta struktur akademik & jadwal sampel di `database/seeders/SimpjSeeder.php` dan `database/seeders/DatabaseSeeder.php`
- [x] T024 Kompilasi aset produksi Tailwind CSS 4 + Vite 8 ke `public/build/`
- [x] T025 Pembuatan & verifikasi pengujian otomatis PHPUnit di `tests/Feature/{SimpjRolesAndMasterTest,JournalWorkflowTest,DashboardKpiAndExcelImportTest,WebRoutesSmokeTest,ExampleTest}.php`

---

## Bagian B — Backlog Pengembangan Berikutnya (`[ ]`)

### Fase 5: Penguatan Repositori Arsip & Validasi Bisnis (Prioritas P1)
- [ ] T101 [P1] [US-1] [OC-02] Tambahkan validasi pencegahan duplikasi/irisan jam pada pembuatan jurnal mandiri (`schedule_id = NULL`) untuk guru dan tanggal yang sama di `app/Services/TeacherJournalService.php` beserta unit/feature test di `tests/Feature/JournalWorkflowTest.php`
- [ ] T102 [P1] [OC-04] Buat halaman **Arsip Repository Jurnal** (`GET /journals/archive`) dengan pencarian & filter multi-kriteria (semester, jurusan, rombel, mata pelajaran, guru, status validasi, rentang tanggal, kata kunci materi) di `app/Http/Controllers/TeacherJournalController.php` dan `resources/views/journals/archive.blade.php`
- [ ] T103 [P1] [OC-04] Tambahkan fitur **Export Excel Arsip Jurnal Semester** pada halaman Arsip Repository Jurnal untuk kebutuhan pelaporan kurikulum akhir semester di `app/Http/Controllers/TeacherJournalController.php`
- [ ] T104 [P1] [OC-05] Tambahkan fitur **Ubah Kata Sandi Mandiri** bagi pengguna yang sedang login (`GET/PUT /profile/password`) serta opsi **Reset Kata Sandi** oleh Admin di `app/Http/Controllers/Admin/UserController.php` dan `resources/views/admin/users/index.blade.php`

### Fase 6: Kelengkapan CRUD Master Data & Operasional Kurikulum (Prioritas P2)
- [ ] T201 [P2] [US-5] [OC-06] Tambahkan endpoint & form edit langsung untuk Rombongan Belajar (`PUT /admin/class-groups/{classGroup}`) di `app/Http/Controllers/Admin/ClassGroupController.php` dan `resources/views/admin/class-groups/index.blade.php`
- [ ] T202 [P2] [US-5] [OC-06] Tambahkan endpoint & form edit langsung untuk Mata Pelajaran (`PUT /admin/subjects/{subject}`) dengan validasi keunikan `(name, program_id, grade)` di `app/Http/Controllers/Admin/SubjectController.php` dan `resources/views/admin/subjects/index.blade.php`
- [ ] T203 [P2] [US-5] Tambahkan form edit Tahun Ajaran & Semester (koreksi rentang tanggal `starts_on`/`ends_on`) serta tombol pemulihan (*restore*) untuk entitas master yang ter-*soft-delete* di `app/Http/Controllers/Admin/`
- [ ] T204 [P2] [OC-03] Sediakan aksi cepat pencatatan sesi *Guru Berhalangan Tanpa Pengganti* oleh `waka_kurikulum` untuk kasus darurat ketika guru yang bersangkutan tidak dapat login sendiri

### Fase 7: Evolusi Jadwal & Kerapian Dokumentasi (Prioritas P3)
- [ ] T301 [P3] [OC-01] Evaluasi dan implementasikan mekanisme target beban mengajar mingguan per guru (`teachers.weekly_target_sessions`) apabila sekolah memutuskan melepas ketergantungan pada jadwal blok `schedules`
- [ ] T302 [P3] [OC-07] Selaraskan `PRD.md` dan `README.md` di root proyek agar merujuk pada `specs/` sebagai sumber kebenaran (*single source of truth*), serta arsipkan dokumen rancangan awal (`erd-jurnal-pembelajaran.md` dan `erd-v2-simpj (1).md`) ke `docs/history/`

---

## Bagian C — Implementasi Addendum v1.2: Perwalian, Kokurikuler & `class_activity`

### Tahap 0: Refactor Polimorfik & Pemusatan Aturan Sesi
- [x] T401 Buat kontrak `App\Contracts\Signable`, refactor `TeacherJournal`, `SignoffService`, `CorrectionRequestService`, `TeacherJournalController::validationQueue`, dan `SignoffLogController` agar bekerja lintas `document_type`
- [x] T402 Buat `config/simpj.php` & `App\Support\SessionStatus` untuk memusatkan seluruh aturan status sesi (`held`, `replaced`, `teacher_absent`, dan nantinya `class_activity`), serta pakai di form, service, KPI, dan ekspor

### Tahap 1: Modul Perwalian & Pengulangan Jadwal
- [x] T403 Buat migration kompatibel MySQL 8.4 & SQLite: `class_groups.homeroom_teacher_id`, `schedules.{kind,recurrence_weeks,anchor_date,replaces_schedule_id}`, `teacher_journals.kind`
- [x] T404 Seed 3 mata pelajaran `Perwalian` (`group_type = 'pembinaan'`, `program_id = NULL`, tingkat 10/11/12) + contoh jadwal & guru wali pada `SimpjSeeder`
- [x] T405 Implementasi `Schedule::occursOn(CarbonInterface $date)` dan gunakan pada dashboard guru, form jurnal, `DashboardKpiService`, dan `MonitoringController`
- [x] T406 Perbarui `ScheduleConflictService` agar sadar pekan (`recurrence_weeks`/`anchor_date`) dan mengecualikan pasangan perwalian pengganti dengan pelajaran yang digantikannya, serta validasi aturan `kind = perwalian` & `replaces_schedule_id`
- [x] T407 Filter `kind = 'pelajaran'` pada KPI 1–4 dan Monitoring Kinerja Guru (`/monitoring/teachers` & export)
- [x] T408 Perbarui form Admin Rombel (guru wali) & Jadwal Blok (jenis, pengulangan 2-minggu, anchor_date, pelajaran pengganti, peringatan jadwal perlu ditinjau) + kolom opsional import Excel (`homeroom_employee_no`, `kind`, `recurrence_weeks`, `anchor_date`, `replaces_key`)

### Tahap 2: Status `class_activity` & Kokurikuler Inti
- [x] T409 Tambahkan status sesi `class_activity` ke `config/simpj.php` & `App\Support\SessionStatus` serta kolom `teacher_journals.cocurricular_session_id` (wajib tautan sesi, tanpa materi/uraian, dikecualikan dari target KPI)
- [x] T410 Buat migration & model `CocurricularSession` (dengan `SoftDeletes`), `CocurricularSessionClassGroup`, `CocurricularSessionFacilitator`, `CocurricularJournal` (dengan `Signable`), dan daftarkan `cocurricular_journal` di `Relation::morphMap`
- [x] T411 Implementasi `CocurricularService` & `CocurricularController`: setiap guru (Wali Kelas atau Pendamping/Fasilitator) langsung membuat & mengisi 1 jurnal miliknya (dengan tautan sesi & master kegiatan), `teacher_id` terkunci ke akun login, sah SHA-256, validasi Waka/Kepsek, dan koreksi ke Waka
- [x] T412 Buat antarmuka kokurikuler (formulir Guru, pantau & validasi Waka/Kepsek) + Admin Master Kegiatan Kokurikuler (`/admin/cocurricular-activities`) + tab Kokurikuler di halaman Jurnal mobile + daftar pelajaran berpotensi tergeser + tautan sesi kokurikuler pada form jurnal pelajaran

### Tahap 3: Pemantauan Terpisah, Export & Filter Antrean
- [x] T413 Implementasi `/monitoring/perwalian` (+ `/monitoring/perwalian/export`) dan `/monitoring/cocurricular` (+ `/monitoring/cocurricular/export`) beserta kartu ringkasan terpisah di dashboard
- [x] T414 Perbarui export `/monitoring/teachers/export` agar hanya menghitung `kind = pelajaran` dan menambahkan kolom `Kelas Kegiatan` di akhir Sheet 1 & Sheet 2
- [x] T415 Tambahkan filter `document_type` (`Pelajaran`, `Perwalian`, `Kokurikuler`) pada antrean validasi & halaman `/logs` serta kartu peringatan pengawasan (termasuk sesi kokurikuler batal yang menaut jurnal `class_activity`)
- [x] T416 Tambah test lengkap untuk seluruh fitur Tahap 0–3 dan pastikan seluruh suite `php artisan test` & `npm run build` hijau

### Tahap 5: Lanjutan (Backlog Pasca-Uji Coba)
- [ ] T501 Implementasi `cocurricular_attachments` (disk privat, route unduh berotorisasi, batas 5 file × 5 MB `jpg`/`png`/`pdf`), penandaan massal/otomatis `class_activity`, dan persetujuan kegiatan luar sekolah bila diputuskan sekolah
