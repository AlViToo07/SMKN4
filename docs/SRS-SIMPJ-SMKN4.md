# Software Requirements Specification (SRS)
## SIMPJ — Repository Jurnal Pembelajaran SMKN 4

| Atribut Dokumen | Keterangan |
|---|---|
| **Nama Sistem** | SIMPJ — Sistem Informasi Manajemen & Repositori Jurnal Pembelajaran SMKN 4 |
| **Versi Dokumen** | 1.0 (Selaras dengan Implementasi Baseline Branch `main` — Commit `2b13a84`) |
| **Tanggal Penyusunan** | 2026-12-16 |
| **Target Skala Sekolah** | ~75 Guru Pengajar, ~36 Rombongan Belajar (Rombel), Kelas/Bengkel/Laboratorium SMK |
| **Dokumen Rujukan** | [constitution.md](file:///d:/laragon/www/smkn4/specs/constitution.md), [spec.md](file:///d:/laragon/www/smkn4/specs/spec.md), [clarify.md](file:///d:/laragon/www/smkn4/specs/clarify.md), [tasks.md](file:///d:/laragon/www/smkn4/specs/tasks.md) |

---

## Daftar Isi
1. [Pendahuluan](#1-pendahuluan)
2. [Gambaran Umum Sistem & Aktor](#2-gambaran-umum-sistem--aktor)
3. [Katalog Fitur & Kegunaannya](#3-katalog-fitur--kegunaannya)
4. [Spesifikasi Kebutuhan Fungsional & Matriks RBAC](#4-spesifikasi-kebutuhan-fungsional--matriks-rbac)
5. [Siklus Status (*State Machine*) & Model Data](#5-siklus-status-state-machine--model-data)
6. [Kebutuhan Non-Fungsional & Antarmuka](#6-kebutuhan-non-fungsional--antarmuka)
7. [Cakupan Pengembangan Lanjutan (*Backlog*)](#7-cakupan-pengembangan-lanjutan-backlog)

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen
Dokumen *Software Requirements Specification* (SRS) ini merumuskan spesifikasi kebutuhan perangkat lunak **SIMPJ SMKN 4** secara lengkap—mencakup tujuan aplikasi, pemetaan aktor, rincian setiap fitur beserta **kegunaan operasionalnya**, kebutuhan fungsional dan non-fungsional, model data, serta batasan sistem yang telah diimplementasikan dan diverifikasi pada kode produksi.

### 1.2 Deskripsi & Tujuan Utama Aplikasi
SIMPJ SMKN 4 adalah aplikasi web **repositori arsip digital jurnal pembelajaran harian guru** dan **dashboard pemantauan kinerja pengajaran** untuk sekolah menengah kejuruan (SMK).

Saat memulai kegiatan belajar mengajar di kelas, bengkel praktik, atau laboratorium, guru mencatat pelaksanaan pembelajaran (rombel, jurusan, mata pelajaran, jam ke-, ruang, status sesi, materi, serta uraian kegiatan), lalu **mengesahkannya (*Sah*)** dengan pencatatan bukti kriptografis **SHA-256**. Waka Kurikulum dan Kepala Sekolah memantau ketercapaian harian, meninjau dan memvalidasi atau mengembalikan jurnal, serta mengevaluasi tingkat kepatuhan pengisian jurnal tiap guru.

### 1.3 Batasan Cakupan Mutlak (*Non-Goals*)
Sesuai keputusan arsitektur pada [clarify.md](file:///d:/laragon/www/smkn4/specs/clarify.md) dan migrasi pembersihan skema (`2026_12_09_000002_drop_attendance_and_students_tables.php`), SIMPJ SMKN 4 berfokus tunggal pada jurnal mengajar guru dan **secara eksplisit TIDAK mencakup**:
1. **Absensi atau rekap kehadiran siswa** (tidak ada input hadir/izin/sakit/alpa per siswa).
2. **Pengelolaan data master siswa** (`students` telah dihapus).
3. **Peran wali kelas** (`wali_kelas` tidak digunakan).
4. **Akun atau portal login siswa** (seluruh pengguna adalah staf/guru internal sekolah).

### 1.4 Definisi & Akronim
- **Rombel (Rombongan Belajar):** Kelas/kelompok belajar berdasarkan tahun ajaran dan program keahlian (mis. `X TM 1`, `XI TKJ 2`).
- **Jadwal Blok (`schedules`):** Jadwal mengajar mingguan (Senin–Jumat) per semester yang menjadi acuan sementara target pengisian jurnal guru.
- **Jurnal Mandiri:** Jurnal pembelajaran yang dibuat guru tanpa terikat `schedule_id` (misalnya kelas pengganti atau jam pengayaan tambahan).
- **Legalisir / Sah (`sign` / `resign`):** Tindakan pengesahan resmi oleh guru yang mengunci jurnal dan mencatat sidik jari hash **SHA-256** ke `signoff_logs`.
- **Append-Only:** Sifat tabel `signoff_logs` yang hanya mengizinkan penambahan baris baru dan menolak perubahan (`UPDATE`) maupun penghapusan (`DELETE`).
- **Upsert:** Mekanisme import data master yang menambah entri baru atau memperbarui entri eksisting berdasarkan kunci unik tanpa menghapus data lama yang tidak ada di berkas unggahan.

---

## 2. Gambaran Umum Sistem & Aktor

### 2.1 Lingkungan Teknologi (`composer.json` & `package.json`)
| Lapisan | Teknologi & Versi | Kegunaan |
|---|---|---|
| Backend Runtime | PHP `^8.3`, Laravel Framework `^13.17` | Routing, validasi HTTP, service layer transaksional, otorisasi, ORM Eloquent |
| Basis Data | MySQL `8.4` (produksi/lokal), SQLite `:memory:` (pengujian otomatis) | Penyimpanan relasional 14 entitas inti dan audit log |
| Otorisasi & Audit | `spatie/laravel-permission`, `spatie/laravel-activitylog` | Pemisahan 4 peran (RBAC) dan pelacakan mutasi model otomatis |
| Pengolah Excel | `phpoffice/phpspreadsheet` `^5.12` | Pembuatan template `.xlsx`, pembacaan import staging, dan export laporan kinerja `.xlsx` 2 sheet |
| Frontend & Aset | Laravel Blade, Tailwind CSS `^4.0`, Vite `^8.0` | Antarmuka server-rendered responsif dengan aset terkompilasi lokal di `public/build` tanpa CDN runtime |

### 2.2 Aktor Sistem & Mekanisme Peran (`RoleSyncService`)
Sistem memisahkan kewenangan secara ketat ke dalam **4 peran** berikut (dikelola melalui `App\Services\RoleSyncService` dan `TeacherObserver`):

| Kode Peran | Nama Aktor | Mekanisme Penetapan | Tanggung Jawab Utama |
|---|---|---|---|
| `guru` | **Guru Pengajar** | **Otomatis** saat akun `users` terhubung ke profil `teachers` berstatus `active = true` dan belum ter-soft-delete | Mengisi jurnal pembelajaran (dari jadwal blok maupun mandiri), menyimpan draf, mengesahkan (*Sah*), merevisi jurnal yang dikembalikan, dan mengajukan koreksi jurnal terkunci ke Waka Kurikulum. |
| `waka_kurikulum` | **Wakil Kepala Sekolah Bidang Kurikulum** | **Manual** oleh Admin pada `/admin/users` | Memantau seluruh jurnal dan KPI harian, memvalidasi atau mengembalikan jurnal bertanda *Disahkan*, melihat **Monitoring Kinerja Guru**, mengunduh laporan **Export Excel (`.xlsx`)**, memutuskan (**Setujui/Tolak**) permintaan koreksi guru, dan melihat log audit. |
| `kepsek` | **Kepala Sekolah** | **Manual** oleh Admin pada `/admin/users` | Memantau seluruh jurnal, KPI harian, tabel kinerja guru, daftar permintaan koreksi (hanya-baca), serta memvalidasi atau mengembalikan jurnal bertanda *Disahkan* dan melihat log audit. Tidak dapat menyetujui/menolak koreksi maupun export Excel kinerja guru. |
| `admin` | **Administrator Master Data** | **Manual** oleh Admin pada `/admin/users` | Mengelola tahun ajaran, semester, program keahlian (jurusan), hari non-efektif, data guru, rombel, mata pelajaran, jadwal blok, akun & peran pengguna, wizard import Excel, dan melihat log audit. **Tidak boleh** membuat, mengedit, mengesahkan, atau memvalidasi jurnal. |

### 2.3 Prinsip Arsitektur yang Wajib Dijaga ([constitution.md](file:///d:/laragon/www/smkn4/specs/constitution.md))
1. **Pemisahan Tanggung Jawab (*Pasal I*):** Menu, tombol, dan panel yang tidak menjadi hak suatu peran wajib disembunyikan dari tampilan dan dijaga pada lapisan HTTP/Service (`403 Forbidden`).
2. **Penguncian Identitas Guru Pelaksana (*Pasal II*):** Field *Guru Pelaksana Aktual* (`teacher_id`) pada form buat/edit jurnal selalu bersifat *read-only* dan dipaksa oleh server ke `$user->teacher->id` milik akun yang login.
3. **Bukti Pengesahan Nir-Ubah (*Pasal III*):** Setiap pengesahan (`sign`/`resign`) dan validasi (`validate`/`return`) melewati modal konfirmasi eksplisit serta menulis `SignoffLog` permanen berisi `name_snapshot`, `role`, `ip_address`, `created_at`, dan `content_hash` SHA-256.
4. **Ketahanan Arsip Historis (*Pasal IV*):** Setiap jurnal menyimpan *snapshot* kelas, mapel, jam, waktu, dan ruang; seluruh entitas master memakai `SoftDeletes` (`deleted_at`) agar arsip historis tetap utuh meski jadwal atau guru dinonaktifkan di semester berikutnya.
5. **Keamanan Pembaruan Massal (*Pasal V*):** Import Excel wajib melalui tahap *staging preview* dan hanya melakukan *upsert* pada baris valid tanpa menghapus data eksisting.

---

## 3. Katalog Fitur & Kegunaannya

Bagian ini merangkum seluruh fitur yang telah dibangun di aplikasi beserta **fungsi teknis dan kegunaan praktisnya** bagi sekolah.

### F-01: Autentikasi Staf Aktif & Pelacakan Login
- **Pengguna:** Seluruh peran (`guru`, `waka_kurikulum`, `kepsek`, `admin`).
- **Lokasi:** [AuthController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/AuthController.php), [login.blade.php](file:///d:/laragon/www/smkn4/resources/views/auth/login.blade.php).
- **Deskripsi:** Validasi login memakai `email`, `password`, dan syarat `is_active = true`, opsi *Ingat sesi saya*, tombol lihat/sembunyikan kata sandi, serta pembaruan `last_login_at` setiap login berhasil.
- **Kegunaan:** Memastikan hanya guru/staf aktif yang dapat masuk ke sistem dan memberi Admin visibilitas kapan terakhir seorang guru/staf mengakses aplikasi.

### F-02: Antarmuka Adaptif, Sidebar Collapsible & Aksesibilitas Usia 30–45
- **Pengguna:** Seluruh peran.
- **Lokasi:** [app.blade.php](file:///d:/laragon/www/smkn4/resources/views/layouts/app.blade.php), [app.css](file:///d:/laragon/www/smkn4/resources/css/app.css), [app.js](file:///d:/laragon/www/smkn4/resources/js/app.js).
- **Deskripsi:**
  - Sidebar kiri desktop yang dapat diciutkan (`272px` ↔ `76px`, pintasan `[`) dan disimpan di `localStorage` tanpa kedipan render awal.
  - Drawer navigasi ber-*focus trap* di tablet/mobile (`< 1024px`) dan *bottom navigation bar* 4 menu utama khusus `guru` di ponsel (`min-h-12` / `48px` target sentuh).
  - Pengalih **"Ukuran Teks: Normal / Besar (+12%)"** pada menu pengguna yang memperbesar seluruh skala `rem` halaman.
  - Kepatuhan `prefers-reduced-motion` dan seluruh lencana status memadukan **ikon berbeda + teks eksplisit** (aman buta warna merah-hijau).
- **Kegunaan:** Memudahkan guru mengisi jurnal cepat (~60 detik) sambil berdiri di kelas/bengkel menggunakan ponsel maupun pimpinan/admin bekerja di layar desktop tanpa mata cepat lelah.

### F-03: Dashboard Harian Berbasis Peran & KPI Kinerja
- **Pengguna:** Semua peran (konten menyesuaikan peran).
- **Lokasi:** [DashboardController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/DashboardController.php), [DashboardKpiService.php](file:///d:/laragon/www/smkn4/app/Services/DashboardKpiService.php), [dashboard.blade.php](file:///d:/laragon/www/smkn4/resources/views/dashboard.blade.php).
- **Deskripsi:**
  - **Varian Guru:** Menampilkan banner peringatan bila ada jurnal berstatus *Dikembalikan*, serta daftar *"Jadwal Mengajar Saya"* hari terpilih dengan satu tombol aksi utama per baris (*Isi Jurnal* / *Lanjutkan Draf* / *Revisi Jurnal* / *Lihat Jurnal*).
  - **Varian Pimpinan & Admin:** Menampilkan 4 KPI harian (*Guru Sudah Mengajar %*, *Jurnal Terisi %*, *Ketersediaan Guru %*, *Jurnal Disahkan/Valid %*), ringkasan angka (*Total Jurnal Hari Ini*, *Menunggu Validasi*, *Divalidasi*, *Guru Berhalangan*), tautan prioritas antrean validasi & permintaan koreksi (koreksi khusus Waka), daftar *Jadwal Tanpa Guru*, dan daftar *Jurnal Belum Diisi*.
- **Kegunaan:** Guru langsung mengetahui kelas mana yang belum diisi atau harus direvisi hari ini dalam satu layar; Pimpinan dapat mendeteksi kelas tanpa guru atau guru yang belum mengajar pada hari itu juga.

### F-04: Pencatatan Jurnal Pembelajaran (Dari Jadwal Blok & Mandiri)
- **Pengguna:** Khusus `guru` (`role:guru` aktif).
- **Lokasi:** [TeacherJournalController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/TeacherJournalController.php), [TeacherJournalService.php](file:///d:/laragon/www/smkn4/app/Services/TeacherJournalService.php), [create.blade.php](file:///d:/laragon/www/smkn4/resources/views/journals/create.blade.php), [index.blade.php](file:///d:/laragon/www/smkn4/resources/views/journals/index.blade.php), [edit.blade.php](file:///d:/laragon/www/smkn4/resources/views/journals/edit.blade.php).
- **Deskripsi:**
  - Mendukung 2 mode input: **Dari Jadwal Blok** (otomatis mengisi rombel, mapel, jam ke-, waktu, dan ruang) maupun **Isi Mandiri** (di luar jadwal tetap / kelas pengganti).
  - Menolak pembuatan/pengisian di akhir pekan (Sabtu–Minggu) atau tanggal di tabel `holidays` beserta peringatan tanggal non-efektif di UI.
  - Field *Guru Pelaksana Aktual* terkunci sesuai akun login (`Ini Anda`).
  - Mendukung 3 status sesi: `held` (*Terlaksana*), `replaced` (*Digantikan*), dan `teacher_absent` (*Guru Berhalangan* dengan alasan wajib `izin`, `sakit`, `dinas`, atau `tanpa_keterangan`).
  - Field wajib inti: `topic` (Materi) dan `activity` (Uraian Kegiatan) saat sesi berjalan; field opsional (`method`, `objective`, `resources`, `notes`) dilipat agar ringkas, dilengkapi penyimpanan cadangan draf lokal otomatis (`localStorage`) terhadap putus sinyal sementara.
- **Kegunaan:** Menjadi buku log resmi kegiatan belajar mengajar harian yang akurat, cepat diisi di lapangan, dan mencegah manipulasi pengisian atas nama guru lain.

### F-05: Pengesahan Digital (*Sah / Sahkan Ulang*) Berbasis SHA-256
- **Pengguna:** Khusus `guru` pemilik jurnal (`POST /journals/{journal}/sign`).
- **Lokasi:** [SignoffService.php](file:///d:/laragon/www/smkn4/app/Services/SignoffService.php), [timeline.blade.php](file:///d:/laragon/www/smkn4/resources/views/components/timeline.blade.php).
- **Deskripsi:** Melalui modal konfirmasi yang menjelaskan dampak hukum/arsip, aksi **Sah** mengubah status jurnal dari `draft` menjadi `signed` (atau dari `returned` menjadi `signed` dengan aksi log `resign`), mengisi `signed_at`, dan menghitung hash SHA-256 dari JSON kanonik dokumen (`TeacherJournal::contentHash()`) untuk disimpan ke `signoff_logs`.
- **Kegunaan:** Mengunci draf jurnal menjadi dokumen resmi yang siap divalidasi pimpinan serta menyediakan bukti keaslian (*tamper-evident*) bahwa isi jurnal tidak diubah setelah disahkan.

### F-06: Antrean Validasi & Pengembalian Jurnal oleh Pimpinan
- **Pengguna:** `waka_kurikulum` dan `kepsek`.
- **Lokasi:** [TeacherJournalController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/TeacherJournalController.php), [validation.blade.php](file:///d:/laragon/www/smkn4/resources/views/journals/validation.blade.php).
- **Deskripsi:** Tampilan *master-detail split view* dengan filter tab (`Menunggu Validasi`, `Divalidasi`, `Dikembalikan`, `Semua`) dan pintasan keyboard `J`/`K`. Pimpinan dapat menekan **Validasi** (mengunci jurnal menjadi `validated`, mencatat `validated_by`, `validated_at`, dan `SignoffLog`) atau **Kembalikan** (mewajibkan catatan revisi `validation_note` dan mengubah status ke `returned`).
- **Kegunaan:** Menjamin fungsi kontrol kualitas kurikulum dan kepala sekolah atas kesesuaian materi/kegiatan mengajar dengan tetap menjaga catatan revisi yang jelas bagi guru.

### F-07: Pengajuan & Keputusan Koreksi Jurnal Terkunci
- **Pengguna:** Pengajuan oleh `guru` pemilik jurnal; Keputusan khusus `waka_kurikulum`; Daftar baca-saja juga dapat dilihat `kepsek`.
- **Lokasi:** [CorrectionRequestController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/CorrectionRequestController.php), [CorrectionRequestService.php](file:///d:/laragon/www/smkn4/app/Services/CorrectionRequestService.php), [corrections/index.blade.php](file:///d:/laragon/www/smkn4/resources/views/corrections/index.blade.php).
- **Deskripsi:** Jika jurnal sudah terkunci (`signed` atau `validated`), hanya guru pemiliknya yang melihat panel **Ajukan Koreksi ke Kurikulum** untuk mengirim alasan revisi (`pending`). Di `/corrections`, `waka_kurikulum` dapat menyetujui (**Setujui** → jurnal otomatis kembali ke status `returned` agar dapat diperbaiki dan disahkan ulang) atau menolak (**Tolak**).
- **Kegunaan:** Menyediakan jalur perbaikan yang terkendali dan terdokumentasi apabila terjadi salah ketik/kekeliruan tanpa membuka celah pengeditan sepihak atas arsip yang telah disahkan.

### F-08: Monitoring Kinerja Guru & Export Excel (`.xlsx` 2 Sheet)
- **Pengguna:** Tampilan layar untuk `waka_kurikulum` & `kepsek`; **Export Excel (`.xlsx`)** eksklusif untuk `waka_kurikulum`.
- **Lokasi:** [MonitoringController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/MonitoringController.php), [DashboardKpiService.php](file:///d:/laragon/www/smkn4/app/Services/DashboardKpiService.php), [teachers.blade.php](file:///d:/laragon/www/smkn4/resources/views/monitoring/teachers.blade.php).
- **Deskripsi:**
  - Filter rentang tanggal (`from` s/d `to`) dengan pilihan cepat (*Minggu Ini*, *Bulan Ini*, *30 Hari Terakhir*).
  - Menghitung *Target Jadwal* (`expected`) hanya pada hari Senin–Jumat di luar tabel `holidays` semester aktif.
  - Tabel dapat diurutkan sisi klien (*sortable*), menampilkan *Nama & NIP, Target, Terisi, Tingkat Pengisian (%)* beserta bilah progres & ambang (*Baik ≥ 80%, Perhatian 50–79%, Rendah < 50%*), jumlah *Draf, Disahkan, Divalidasi, Dikembalikan, Berhalangan*, serta baris **TOTAL**.
  - Tombol **Export Excel (.xlsx)** mengunduh berkas spreadsheet berisi **Sheet 1 (`Rekap Kinerja Guru`)** lengkap dengan baris `TOTAL` dan **Sheet 2 (`Rincian Jurnal`)** berisi seluruh daftar jurnal pada periode tersebut.
- **Kegunaan:** Memudahkan evaluasi kedisiplinan dan capaian pengisian jurnal pembelajaran secara objektif serta menyediakan laporan siap cetak/rapat untuk Waka Kurikulum.

### F-09: Log Audit Pengesahan & Jejak Aktivitas
- **Pengguna:** `waka_kurikulum`, `kepsek`, dan `admin`.
- **Lokasi:** [SignoffLogController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/SignoffLogController.php), [logs/index.blade.php](file:///d:/laragon/www/smkn4/resources/views/logs/index.blade.php).
- **Deskripsi:** Halaman *read-only* tanpa tombol ubah/hapus yang terdiri atas 2 tab: **Signoff Logs** (dilengkapi filter aksi `sign`/`resign`/`validate`/`return`, IP, potongan hash SHA-256 + tombol **Salin**) dan **Activity Log Sistem** (dari `spatie/laravel-activitylog`).
- **Kegunaan:** Mendukung akuntabilitas, audit internal sekolah, dan penelusuran riwayat seluruh tindakan pengesahan maupun perubahan data master.

### F-10: Manajemen Data Master Akademik, Deteksi Bentrok Jadwal & Akun
- **Pengguna:** Khusus `admin`.
- **Lokasi:** `app/Http/Controllers/Admin/{AcademicStructure,Teacher,ClassGroup,Subject,Schedule,User}Controller.php`, `resources/views/admin/**`.
- **Deskripsi:**
  - **Akademik & Libur (`/admin/academic`):** Pengelolaan Tahun Ajaran, Semester (hanya 1 aktif secara bersamaan), Program Keahlian, dan Hari Non-Efektif (`libur`, `ujian`, `kegiatan`).
  - **Guru (`/admin/teachers`):** Pencarian nama/NIP, tambah guru dengan opsi buat akun otomatis (kata sandi awal `password123`) atau hubungkan akun eksisting; sinkronisasi peran `guru` otomatis.
  - **Rombel & Mapel (`/admin/class-groups`, `/admin/subjects`):** Keunikan nama rombel per tahun ajaran dan keunikan mapel umum (`program_id = NULL`) via kolom virtual `program_key = COALESCE(program_id, 0)`.
  - **Jadwal Blok (`/admin/schedules`):** Filter semester/rombel/*Tanpa Guru*. `ScheduleConflictService` **memblokir** bentrok jam pada semester & hari yang sama untuk rombel yang sama atau guru yang sama, namun mengizinkan `teacher_id = NULL` dan hanya mengeluarkan **peringatan kuning non-blokir** bila teks `room` sama.
  - **Akun & Peran (`/admin/users`):** Penetapan peran manual (`admin`, `waka_kurikulum`, `kepsek`), status `is_active`, serta tampilan status peran otomatis `guru`.
- **Kegunaan:** Menjaga konsistensi seluruh referensi master sekolah tanpa konflik jadwal dan tanpa merusak integritas arsip jurnal semester lampau (`SoftDeletes`).

### F-11: Wizard Import Excel/CSV Berbasis Staging Preview
- **Pengguna:** Khusus `admin`.
- **Lokasi:** [ImportController.php](file:///d:/laragon/www/smkn4/app/Http/Controllers/Admin/ImportController.php), [ExcelImportService.php](file:///d:/laragon/www/smkn4/app/Services/ExcelImportService.php), `resources/views/admin/imports/{index,show}.blade.php`.
- **Deskripsi:**
  - Unduh template resmi `.xlsx` untuk 5 tipe data: `programs`, `teachers`, `class_groups`, `subjects`, dan `schedules`.
  - Alur 4 langkah: **Unggah → Validasi Staging (`import_batch_rows`) → Pratinjau Baris (filter Semua / Galat / Valid + pesan galat per baris) → Konfirmasi atau Batalkan**.
  - Validasi memeriksa header wajib, referensi FK, format email/waktu/hari, duplikasi di dalam file, serta bentrok jadwal baik terhadap database maupun antarbaris dalam file unggahan yang sama.
  - Konfirmasi melakukan *upsert* (termasuk *restore* data yang pernah di-*soft-delete*) khusus baris valid tanpa menghapus data lama.
- **Kegunaan:** Memungkinkan Admin memasukkan puluhan hingga ratusan data guru, rombel, mapel, dan jadwal blok semester baru secara massal dengan risiko kesalahan minimal.

---

## 4. Spesifikasi Kebutuhan Fungsional & Matriks RBAC

### 4.1 Daftar Kebutuhan Fungsional (`REQ-F`)
| ID | Modul | Spesifikasi Kebutuhan |
|---|---|---|
| `REQ-F-001` | Autentikasi | Sistem hanya mengizinkan login pengguna dengan `is_active = true` dan mencatat `last_login_at` pada setiap sesi masuk. |
| `REQ-F-002` | RBAC Otomatis | Penetapan, pengubahan, atau penghapusan tautan `teachers.user_id` maupun status `teachers.active` wajib menyinkronkan peran `guru` secara otomatis melalui `TeacherObserver` dan `RoleSyncService`. |
| `REQ-F-003` | Jurnal Guru | Pembuatan dan pembaruan jurnal hanya dapat diakses oleh pengguna ber-peran `guru` dengan profil guru aktif, dan server wajib mengunci `teacher_id` sesuai `$actor->teacher->id`. |
| `REQ-F-004` | Kalender Efektif | Sistem wajib menolak pengisian jurnal pada akhir pekan (Sabtu/Minggu) serta tanggal pada `holidays` semester aktif, dan mengecualikan hari-hari tersebut dari target kinerja guru. |
| `REQ-F-005` | Kelengkapan Isi | Untuk sesi `held` dan `replaced`, field `topic` dan `activity` wajib terisi sebelum simpan/sah; untuk sesi `teacher_absent`, field `absence_reason` wajib dipilih dari 4 nilai baku (`izin`, `sakit`, `dinas`, `tanpa_keterangan`). |
| `REQ-F-006` | Legalisasi SHA-256 | Aksi *Sah/Sahkan Ulang* dan *Validasi/Kembalikan* wajib berjalan dalam `DB::transaction()` dan menulis baris baru ke `signoff_logs` disertai `content_hash` SHA-256. |
| `REQ-F-007` | Validasi Pimpinan | `waka_kurikulum` dan `kepsek` dapat memvalidasi (`validated`) atau mengembalikan (`returned`) jurnal berstatus `signed`; aksi mengembalikan wajib menyertakan `validation_note`. |
| `REQ-F-008` | Koreksi Terkunci | Hanya `guru` pemilik jurnal berstatus `signed`/`validated` yang dapat mengajukan koreksi (maksimal 1 pengajuan `pending` per jurnal); hanya `waka_kurikulum` yang dapat menyetujui atau menolak, di mana persetujuan otomatis mengubah jurnal menjadi `returned`. |
| `REQ-F-009` | Monitoring & Export | `/monitoring/teachers` tersedia untuk `waka_kurikulum` dan `kepsek`, sedangkan `/monitoring/teachers/export` menghasilkan `.xlsx` 2 sheet khusus untuk `waka_kurikulum` dan merespons `403` untuk peran lain. |
| `REQ-F-010` | Bentrok Jadwal | Penyimpanan jadwal (baik form UI maupun import Excel) wajib menolak irisan jam pelajaran pada semester & hari yang sama untuk `class_group_id` yang sama atau `teacher_id` yang sama, sementara kesamaan `room` hanya menghasilkan peringatan non-blokir. |
| `REQ-F-011` | Import Staging | Import `.xlsx`/`.xls`/`.csv` wajib divalidasi ke `import_batch_rows` berstatus batch `preview`, dan konfirmasi hanya memproses baris `valid` secara *upsert* non-destruktif. |

### 4.2 Matriks Otorisasi Fitur & Route ([routes/web.php](file:///d:/laragon/www/smkn4/routes/web.php))
| Fitur / Endpoint | `admin` | `guru` | `waka_kurikulum` | `kepsek` |
|---|:---:|:---:|:---:|:---:|
| Dashboard (`/dashboard`) | KPI Global | Jadwal Pribadi | KPI + Validasi + Koreksi | KPI + Validasi |
| Daftar & Lihat Jurnal (`/journals`, `/journals/{journal}`) | Tersembunyi di UI (`show` 403) | Milik Sendiri | Pantau Semua (Read-Only) | Pantau Semua (Read-Only) |
| Buat, Simpan, Ubah & Sah Jurnal (`/journals/create`, `POST /journals`, `PUT`, `sign`) | **403** | **Ya** | **403** | **403** |
| Antrean & Keputusan Validasi (`/journals/validation`, `validate`) | **403** | **403** | **Ya** | **Ya** |
| Monitoring Kinerja Guru (`/monitoring/teachers`) | **403** | **403** | **Ya** | **Ya** |
| Export Excel Kinerja (`/monitoring/teachers/export`) | **403** | **403** | **Ya** | **403** |
| Ajukan Koreksi (`POST /corrections`) | **403** | **Ya** (Pemilik) | **403** | **403** |
| Putuskan Koreksi (`POST /corrections/{id}/decide`) | **403** | **403** | **Ya** | **403** (Lihat di `/corrections`) |
| Log Audit & Pengesahan (`/logs`) | **Ya** | **403** | **Ya** | **Ya** |
| Master Data & Import Excel (`/admin/*`) | **Akses Penuh** | **403** | **403** | **403** |

> **Catatan Audit Kode:** Pada [web.php](file:///d:/laragon/www/smkn4/routes/web.php#L34), route `GET /journals` saat ini dilindungi middleware `auth` (bukan `role:guru|waka_kurikulum|kepsek`), meski seluruh menu jurnal di antarmuka disembunyikan dari `admin` dan aksi detail/tulis jurnal sudah menolak `admin` dengan `403`. Penyelarasan middleware `role` pada `GET /journals` dicatat sebagai langkah pengerasan berikutnya.

---

## 5. Siklus Status (*State Machine*) & Model Data

### 5.1 Siklus Status Jurnal Pembelajaran (`teacher_journals.status`)
```mermaid
stateDiagram-v2
    [*] --> draft : Guru simpan draf (manual atau dari jadwal blok)
    draft --> signed : Guru klik Sah / Sahkan Jurnal [sign + SHA-256]
    signed --> validated : Waka/Kepsek klik Validasi [validate + SHA-256]
    signed --> returned : Waka/Kepsek klik Kembalikan + catatan [return + SHA-256]
    signed --> returned : Guru ajukan koreksi & disetujui Waka Kurikulum
    validated --> returned : Guru ajukan koreksi & disetujui Waka Kurikulum
    returned --> signed : Guru revisi & Sahkan Ulang [resign + SHA-256]
```

### 5.2 Siklus Batch Import Excel (`import_batches.status`)
- `preview` → `confirmed` (Admin menekan *Konfirmasi & Tulis Baris Valid*; hanya baris `valid` yang di-*upsert*)
- `preview` → `cancelled` (Admin menekan *Batalkan*; tidak menyentuh tabel master)
- `preview` → `failed` (Bila transaksi konfirmasi gagal)

### 5.3 Ringkasan 14 Model Data (`app/Models/`)
| No | Model & Tabel | Atribut Utama | Kegunaan |
|---|---|---|---|
| 1 | `User` (`users`) | `name`, `email`, `password`, `is_active`, `last_login_at` | Akun staf/guru & autentikasi berbasis peran Spatie |
| 2 | `AcademicYear` (`academic_years`) | `name`, `starts_on`, `ends_on`, `is_current` | Struktur tahun ajaran (hanya 1 aktif) |
| 3 | `Semester` (`semesters`) | `academic_year_id`, `name` (`Ganjil`/`Genap`), `starts_on`, `ends_on`, `is_current` | Periode semester aktif pengikat jadwal blok & hari non-efektif |
| 4 | `Program` (`programs`, *SoftDeletes*) | `code`, `name`, `active` | Program keahlian / jurusan SMK (TM, RPL, TKJ, TG, AN, dsb.) |
| 5 | `Holiday` (`holidays`) | `semester_id`, `date`, `type` (`libur`/`ujian`/`kegiatan`), `note` | Daftar tanggal non-efektif yang dikecualikan dari target KBM |
| 6 | `Teacher` (`teachers`, *SoftDeletes*) | `user_id`, `employee_no`, `name`, `email`, `phone`, `active` | Master data guru & penghubung sinkronisasi otomatis peran `guru` |
| 7 | `ClassGroup` (`class_groups`, *SoftDeletes*) | `program_id`, `academic_year_id`, `name`, `grade` (`10`/`11`/`12`), `active` | Master rombongan belajar per tahun ajaran |
| 8 | `Subject` (`subjects`, *SoftDeletes*) | `program_id`, `program_key` (virtual), `name`, `group_type`, `grade`, `active` | Master mata pelajaran umum (`program_id = NULL`) & kejuruan |
| 9 | `Schedule` (`schedules`, *SoftDeletes*) | `semester_id`, `class_group_id`, `subject_id`, `teacher_id`, `day_of_week` (1–5), `period_start`, `period_end`, `starts_at`, `ends_at`, `room`, `active` | Jadwal blok mingguan acuan target pengisian & deteksi bentrok |
| 10 | `TeacherJournal` (`teacher_journals`) | `schedule_id` (nullable), *snapshot* rombel/mapel/jam/waktu, `teacher_id`, `date`, `room`, `topic`, `objective`, `activity`, `method`, `resources`, `notes`, `session_status`, `absence_reason`, `status`, `signed_at`, `validated_by`, `validated_at`, `validation_note` | Arsip utama jurnal pembelajaran harian guru |
| 11 | `SignoffLog` (`signoff_logs`, *Append-Only*) | `document_type`, `document_id`, `user_id`, `name_snapshot`, `role`, `action`, `content_hash` (SHA-256), `ip_address`, `note`, `created_at` | Bukti legalisasi digital permanen nir-ubah |
| 12 | `CorrectionRequest` (`correction_requests`) | `document_type`, `document_id`, `requested_by`, `reason`, `status`, `decided_by`, `decided_at` | Tiket permintaan pembukaan kembali jurnal terkunci ke Waka Kurikulum |
| 13 | `ImportBatch` (`import_batches`) | `user_id`, `type`, `file_name`, `status`, `total_rows`, `valid_rows`, `error_rows`, `confirmed_at` | Header riwayat proses staging import Excel |
| 14 | `ImportBatchRow` (`import_batch_rows`) | `import_batch_id`, `row_no`, `payload` (JSON), `status`, `error_message` | Staging baris demi baris beserta pesan validasi sebelum konfirmasi |

---

## 6. Kebutuhan Non-Fungsional & Antarmuka

| ID | Kategori | Ketentuan Terukur |
|---|---|---|
| `REQ-NF-001` | Aksesibilitas & Keterbacaan (WCAG 2.2 AA) | Ukuran teks dasar `16–17px`, teks tabel `15px`, tidak ada teks fungsional `< 14px`, opsi pengalih ukuran teks **Besar (+12.5%)**, target sentuh minimal `44px` (`48px` untuk kontrol mobile), kontras teks utama `> 7:1`, dan status selalu memadukan ikon + teks. |
| `REQ-NF-002` | Kenyamanan Gerak & Navigasi | Sidebar desktop dapat diciutkan (`272px` ↔ `76px`) di `localStorage` tanpa kedipan render awal; seluruh animasi transisi (150–240ms) dimatikan otomatis bila `prefers-reduced-motion: reduce` aktif. |
| `REQ-NF-003` | Kemandirian Aset (*Zero Runtime CDN*) | Seluruh CSS, JS, ikon SVG inline, dan font dikompilasi lokal ke `public/build/` menggunakan Vite tanpa ketergantungan layanan pihak ketiga saat runtime. |
| `REQ-NF-004` | Integritas Audit & Transaksi | Operasi multi-tabel dibungkus `DB::transaction()`, pencatatan `signoff_logs` melempar `LogicException` saat di-`update` atau di-`delete`, serta form dilindungi CSRF dan pengaman klik ganda. |
| `REQ-NF-005` | Kualitas & Uji Otomatis | Perubahan skema wajib kompatibel dengan MySQL `8.4` dan SQLite `:memory:`, serta seluruh test suite PHPUnit (`11` test, `95` assertions pada baseline saat ini) wajib lulus penuh. |

---

## 7. Cakupan Pengembangan Lanjutan (*Backlog*)

Fitur berikut sudah dirancang komponen UI dasarnya dan tercatat pada [tasks.md](file:///d:/laragon/www/smkn4/specs/tasks.md), menunggu implementasi endpoint backend pada iterasi berikutnya:
1. **Validasi Irisan Jam Jurnal Mandiri (`T101` / `OC-02`):** Mencegah guru yang sama membuat dua jurnal mandiri (`schedule_id = NULL`) dengan jam yang bertumpukan di tanggal yang sama.
2. **Arsip Repository Jurnal Multi-Kriteria & Export Semester (`T102`–`T103` / `OC-04`):** Halaman `/journals/archive` dengan pencarian materi, filter semester/jurusan/rombel/guru/status, serta export rekap akhir semester.
3. **Ubah Kata Sandi Mandiri & Reset Password Admin (`T104` / `OC-05`):** Layanan mandiri ubah password pengguna dan reset password dari `/admin/users`.
4. **Edit Langsung Master Data & Restore Soft-Delete (`T201`–`T203` / `OC-06`):** Endpoint `PUT` untuk Rombel, Mata Pelajaran, dan Tahun Ajaran/Semester serta tombol pemulihan entitas terhapus.
5. **Aksi Cepat *"Tandai Guru Berhalangan"* oleh Waka (`T204` / `OC-03`):** Penanganan kondisi darurat ketika guru berhalangan tanpa pengganti dan tidak dapat login.
