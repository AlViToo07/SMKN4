# System Specification (`specify`): SIMPJ — Repository Jurnal Pembelajaran SMKN 4

**Status Dokumen:** Canonical Baseline + Addendum v1.2 (Perwalian, Kokurikuler & Status `class_activity`)  
**Tanggal Pembaruan:** 2026-12-16  
**Target Skala:** ~36 Rombongan Belajar, ~75 Guru Pengajar

---

## 1. Ringkasan Produk & Batas Cakupan

SIMPJ SMKN 4 berfungsi sebagai **repositori arsip jurnal pembelajaran harian guru** dan **dashboard pemantauan kinerja pengajaran**. Saat memulai sesi pembelajaran di kelas/bengkel/laboratorium, guru mencatat pelaksanaan pembelajaran pada form jurnal (baik merujuk pada jadwal blok sementara maupun membuat jurnal mandiri), lalu mengesahkannya untuk divalidasi oleh Waka Kurikulum atau Kepala Sekolah. Aplikasi juga mencatat **jurnal perwalian** (berulang 2 mingguan oleh guru wali rombel) dan **jurnal kokurikuler** (oleh fasilitator utama sesi kegiatan) dengan alur pengesahan, validasi, dan koreksi yang sama.

### 1.1 Di Dalam Cakupan (*In Scope*)
- Autentikasi staf aktif (`users.is_active = true`) dan pencatatan waktu login terakhir.
- Pengelolaan struktur akademik oleh Admin: Tahun Ajaran, Semester, Program Keahlian (Jurusan), Hari Non-Efektif (Libur/Ujian/Kegiatan), Data Guru, Rombongan Belajar (termasuk atribut `homeroom_teacher_id`), Mata Pelajaran, Jadwal Blok (pelajaran & perwalian 2-mingguan), Akun & Peran, serta Import Excel berbasis *staging preview*.
- Pembuatan, penyimpanan draf, dan pengesahan (*Sah*) jurnal pembelajaran & perwalian oleh Guru dengan identitas pelaksana terkunci ke akun guru yang login, termasuk status sesi terpusat (`SessionStatus`) `class_activity` untuk pelajaran yang tergeser kegiatan kokurikuler.
- Perencanaan & pencatatan **Jurnal Kokurikuler** langsung oleh `guru` (masing-masing **Guru Wali Kelas** atau **Pendamping / Fasilitator** membuat & mengisi 1 jurnal miliknya dengan acuan Master Kegiatan Kokurikuler dari Admin atau judul mandiri), sementara `waka_kurikulum` & `kepsek` memantau dan memvalidasi melalui kontrak `Signable`.
- Pemantauan arsip jurnal, antrean validasi/pengembalian jurnal lintas tipe dokumen (`Pelajaran`, `Perwalian`, `Kokurikuler`), dan dashboard KPI oleh Waka Kurikulum & Kepala Sekolah.
- Rekapitulasi **Monitoring Kinerja Guru** (`kind = pelajaran`), **Monitoring Perwalian**, dan **Monitoring Kokurikuler** beserta **Export Excel (`.xlsx`)** terpisah khusus Waka Kurikulum.
- Alur **Ajukan Koreksi** oleh guru/fasilitator pemilik jurnal atas jurnal yang sudah terkunci (`signed`/`validated`) kepada Waka Kurikulum.
- Audit log pengesahan nir-ubah (`signoff_logs` dengan hash SHA-256) dan jejak perubahan data (`activity_log`).

### 1.2 Di Luar Cakupan (*Out of Scope*)
- Absensi harian siswa, rekap kehadiran siswa, dan cek silang mingguan (telah dihapus permanen).
- Master data siswa (`students`) dan import Excel siswa (peserta kokurikuler berupa rombel, bukan siswa).
- Peran `wali_kelas` maupun `fasilitator` sebagai role pengguna terpisah, serta akun siswa (`guru` wali rombel dan fasilitator tetap memakai peran `guru`).

---

## 2. Aktor, Peran (RBAC) & Matriks Hak Akses

| Kode Role | Nama Peran | Mekanisme Penetapan | Tanggung Jawab Inti |
|---|---|---|---|
| `admin` | Administrator Master Data | Manual (`/admin/users`) | Mengelola seluruh master data akademik, jadwal blok acuan, akun staf, import Excel, dan melihat log audit. |
| `guru` | Guru Pengajar | **Otomatis** (`TeacherObserver` + `RoleSyncService` saat `teachers.user_id` terhubung & `active = true`) | Mengisi & mengesahkan jurnal pembelajaran miliknya serta mengajukan permintaan koreksi ke Waka Kurikulum bila ada kesalahan pengisian. |
| `waka_kurikulum` | Wakil Kepala Sekolah Bidang Kurikulum | Manual (`/admin/users`) | Memantau seluruh jurnal & KPI kinerja guru, memvalidasi/mengembalikan jurnal, memutuskan permintaan koreksi guru, dan mengunduh Export Excel kinerja guru. |
| `kepsek` | Kepala Sekolah | Manual (`/admin/users`) | Memantau seluruh jurnal & KPI kinerja guru, melihat tabel kinerja per guru, serta memvalidasi/mengembalikan jurnal guru. |

### Matriks Otorisasi Fitur

| Modul / Aksi | `admin` | `guru` | `waka_kurikulum` | `kepsek` |
|---|:---:|:---:|:---:|:---:|
| Dashboard KPI & Ringkasan Harian (`/dashboard`) | Lihat KPI global | Lihat jadwal pribadi hari ini | Lihat KPI global + badge validasi & koreksi | Lihat KPI global + badge validasi |
| Daftar & Detail Jurnal (`/journals`, `/journals/{journal}`) | Ditolak / bukan menu operasional | Milik sendiri (+ jadwal kosong) | Pantau semua (Read-only) | Pantau semua (Read-only) |
| Buat, Edit Draf & Sahkan Jurnal | **403** | **Ya** (hanya milik sendiri) | **403** | **403** |
| Antrean & Aksi Validasi / Kembalikan Jurnal | **403** | **403** | **Ya** | **Ya** |
| Monitoring Kinerja Guru (`/monitoring/teachers`) | **403** | **403** | **Ya** | **Ya** |
| Export Excel Kinerja Guru (`/monitoring/teachers/export`) | **403** | **403** | **Ya (`.xlsx` 2 sheet)** | **403** |
| Ajukan Permintaan Koreksi (`POST /corrections`) | **403** | **Ya** (hanya pemilik jurnal) | **403** | **403** |
| Putuskan Permintaan Koreksi (`POST /corrections/{id}/decide`) | **403** | **403** | **Ya (Setujui / Tolak)** | **403** (Hanya lihat daftar) |
| Log Pengesahan & Activity Log (`/logs`) | **Ya** | **403** | **Ya** | **Ya** |
| Master Data & Import Excel (`/admin/*`) | **Akses Penuh** | **403** | **403** | **403** |

---

## 3. User Stories & Skenario Penerimaan

### US-1 (Prioritas P1): Pengisian & Pengesahan Jurnal Pembelajaran oleh Guru
**Sebagai** `guru`, **saya ingin** mencatat jurnal pembelajaran saat memulai kelas (baik dari jadwal blok maupun mandiri) dan mengesahkannya, **agar** kegiatan mengajar saya tersimpan resmi di repositori sekolah.
- **Kriteria Penerimaan:**
  1. **Given** guru login dan membuka `/journals/create`, **When** form ditampilkan, **Then** field *Guru Pelaksana Aktual* otomatis terisi nama & NIP akun guru tersebut dalam kondisi *read-only* dan backend selalu mengunci `teacher_id = auth()->user()->teacher->id`.
  2. **Given** guru memilih sumber jadwal blok atau memilih mode mandiri (*Rombel/Jurusan, Mata Pelajaran, Tanggal hari kerja non-libur, Jam ke- mulai/selesai, Waktu mulai/selesai, Ruang*), **When** `session_status` adalah `held` atau `replaced`, **Then** sistem mewajibkan `topic` (Materi) dan `activity` (Uraian Kegiatan), sedangkan `method`, `objective`, `resources`, dan `notes` bersifat opsional.
  3. **Given** `session_status` adalah `teacher_absent`, **When** guru menyimpan jurnal, **Then** sistem mewajibkan `absence_reason` (`izin`, `sakit`, `dinas`, atau `tanpa_keterangan`).
  4. **Given** jurnal berstatus `draft` atau `returned`, **When** guru menekan **Sah** pada modal konfirmasi, **Then** status jurnal berubah menjadi `signed`, `signed_at` terisi, dan satu baris `signoff_logs` (`sign` atau `resign`) beserta SHA-256 `content_hash` tercatat dalam satu transaksi.

### US-2 (Prioritas P1): Pemantauan & Validasi Jurnal oleh Waka Kurikulum & Kepala Sekolah
**Sebagai** `waka_kurikulum` atau `kepsek`, **saya ingin** meninjau dan memvalidasi atau mengembalikan jurnal yang telah disahkan guru, **agar** kesesuaian pelaksanaan pembelajaran terverifikasi.
- **Kriteria Penerimaan:**
  1. **Given** jurnal berstatus `signed`, **When** Waka Kurikulum atau Kepsek membuka `/journals/validation` atau `/journals/{journal}`, **Then** detail jurnal tampil dalam mode *read-only* tanpa form *Ajukan Koreksi*, dilengkapi tombol **Validasi** dan **Kembalikan**.
  2. **When** memilih **Validasi**, **Then** status menjadi `validated` (terkunci), `validated_by` & `validated_at` terisi, dan tercatat aksi `validate` di `signoff_logs`.
  3. **When** memilih **Kembalikan**, **Then** `validation_note` wajib diisi, status berubah menjadi `returned`, tercatat aksi `return` di `signoff_logs`, dan guru dapat mengedit serta mengesahkan ulang jurnal tersebut.

### US-3 (Prioritas P1): Monitoring Kinerja Guru & Export Excel Waka Kurikulum
**Sebagai** `waka_kurikulum` (dan `kepsek` untuk pemantauan layar), **saya ingin** memantau tingkat kepatuhan pengisian jurnal setiap guru pada rentang tanggal tertentu serta mengunduh laporannya ke Excel, **agar** evaluasi kinerja guru berbasis data akurat.
- **Kriteria Penerimaan:**
  1. **Given** rentang tanggal `from` s/d `to` pada `/monitoring/teachers`, **When** sistem menghitung kinerja per guru aktif, **Then** hari Sabtu–Minggu dan tanggal pada tabel `holidays` semester aktif dikecualikan dari perhitungan *Target Jadwal* (`expected`).
  2. Tabel menampilkan: *Nama & NIP Guru, Target Jadwal, Jurnal Terisi, Tingkat Pengisian (%), Draf, Disahkan, Divalidasi, Dikembalikan, dan Berhalangan*.
  3. **Given** pengguna login sebagai `waka_kurikulum`, **When** menekan **Export Excel (.xlsx)**, **Then** sistem mengunduh file `.xlsx` 2 lembar kerja: **Sheet 1 (`Rekap Kinerja Guru`)** lengkap dengan baris `TOTAL`, dan **Sheet 2 (`Rincian Jurnal`)** berisi daftar jurnal pada periode tersebut. Pengguna selain `waka_kurikulum` mendapat `403`.

### US-4 (Prioritas P2): Pengajuan Koreksi Jurnal Terkunci oleh Guru ke Kurikulum
**Sebagai** `guru`, **saya ingin** mengajukan permintaan koreksi kepada Waka Kurikulum apabila terdapat kesalahan pengisian pada jurnal yang sudah disahkan/divalidasi, **agar** jurnal dapat dibuka kembali secara sah dan terkontrol.
- **Kriteria Penerimaan:**
  1. **Given** jurnal berstatus `signed` atau `validated`, **When** dilihat oleh guru pembuat jurnal (`journal.teacher_id === user.teacher.id`), **Then** tampil form **Ajukan Koreksi ke Kurikulum** (atau indikator *Menunggu persetujuan Waka Kurikulum* jika sudah ada pengajuan `pending`).
  2. Guru lain, Admin, Waka Kurikulum, maupun Kepsek tidak dapat mengajukan koreksi atas jurnal tersebut.
  3. **When** `waka_kurikulum` menyetujui permintaan di `/corrections`, **Then** status permintaan menjadi `approved` dan status jurnal berubah menjadi `returned` sehingga guru pembuat dapat memperbaiki isi lalu mengesahkan ulang (`resign`).

### US-5 (Prioritas P1): Pengelolaan Master Data & Deteksi Bentrok Jadwal Blok oleh Admin
**Sebagai** `admin`, **saya ingin** mengelola struktur tahun ajaran, semester, jurusan, hari libur, guru, rombel, mata pelajaran, jadwal blok, dan akun pengguna, **agar** referensi pengisian jurnal dan acuan monitoring selalu valid.
- **Kriteria Penerimaan:**
  1. Hanya satu `academic_years.is_current = true` dan satu `semesters.is_current = true` pada satu waktu (direset otomatis saat mengaktifkan entri baru).
  2. Mata pelajaran umum (`program_id = NULL`) dijaga keunikannya melalui kolom virtual `program_key = COALESCE(program_id, 0)` dengan indeks unik `(name, program_key, grade)`.
  3. Penambahan/pembaruan jadwal blok (`ScheduleConflictService`) menolak irisan jam pelajaran pada semester & hari yang sama untuk **rombel yang sama** atau **guru yang sama**, namun mengizinkan `teacher_id = NULL` dan hanya memberi **peringatan non-blocking** apabila teks `room` sama.

### US-6 (Prioritas P2): Import Excel Master Data dengan Preview Staging
**Sebagai** `admin`, **saya ingin** mengimpor file `.xlsx`/`.xls`/`.csv` untuk `programs`, `teachers`, `class_groups`, `subjects`, dan `schedules` melalui pratinjau validasi, **agar** kesalahan baris terdeteksi sebelum menyentuh tabel master.
- **Kriteria Penerimaan:**
  1. Admin dapat mengunduh template `.xlsx` resmi untuk kelima tipe data.
  2. Saat unggah, seluruh baris divalidasi (struktur header, referensi FK, duplikasi dalam file, dan bentrok jadwal antar-baris maupun terhadap database) lalu disimpan ke `import_batch_rows` (`valid` / `error`) dengan status batch `preview`.
  3. Saat dikonfirmasi, hanya baris `valid` yang di-*upsert* (termasuk me-*restore* data master yang pernah di-*soft-delete*), tanpa menghapus data lama yang tidak ada di file.

### US-7 (Prioritas P2): Dashboard Harian & Audit Log
- **Dashboard (`/dashboard`):** Menampilkan 4 KPI harian (*Guru Sudah Mengajar, Jurnal Terisi, Ketersediaan Guru, Jurnal Disahkan/Valid*), ringkasan angka harian, daftar *Jadwal Tanpa Guru*, dan *Jurnal Belum Diisi* bagi pimpinan/admin, serta tabel *Jadwal Mengajar Saya* bagi guru.
- **Log Audit (`/logs`):** Menyediakan 2 tab baca-saja bagi `waka_kurikulum`, `kepsek`, dan `admin`: `Signoff Logs` (beserta potongan hash SHA-256) dan `Activity Log`.

---

## 4. Siklus Hidup Status (*State Machines*)

```mermaid
stateDiagram-v2
    [*] --> draft : Guru simpan draf baru
    draft --> signed : Guru klik "Sah" (log: sign)
    signed --> validated : Waka/Kepsek klik "Validasi" (log: validate)
    signed --> returned : Waka/Kepsek klik "Kembalikan" + catatan (log: return)
    signed --> returned : Guru ajukan koreksi & disetujui Waka Kurikulum
    validated --> returned : Guru ajukan koreksi & disetujui Waka Kurikulum
    returned --> signed : Guru revisi & klik "Sah" (log: resign)
```

---

## 5. Ringkasan Model Data (14 Model Eloquent)

1. **`User`** (`users`): `name`, `email` (unique), `password`, `is_active`, `last_login_at` + relasi Spatie Roles & `hasOne(Teacher)`.
2. **`AcademicYear`** (`academic_years`): `name` (unique), `starts_on`, `ends_on`, `is_current`.
3. **`Semester`** (`semesters`): `academic_year_id`, `name` (`Ganjil`/`Genap`), `starts_on`, `ends_on`, `is_current`; unique `(academic_year_id, name)`.
4. **`Program`** (`programs`, *SoftDeletes*): `code` (unique), `name`, `active`.
5. **`Holiday`** (`holidays`): `semester_id`, `date`, `type` (`libur`/`ujian`/`kegiatan`), `note`; unique `(semester_id, date)`.
6. **`Teacher`** (`teachers`, *SoftDeletes*): `user_id` (nullable unique), `employee_no` (unique), `name`, `email`, `phone`, `active`.
7. **`ClassGroup`** (`class_groups`, *SoftDeletes*): `program_id`, `academic_year_id`, `name`, `grade` (`10`/`11`/`12`), `active`; unique `(academic_year_id, name)`.
8. **`Subject`** (`subjects`, *SoftDeletes*): `program_id` (nullable), `program_key` (virtual `COALESCE(program_id, 0)`), `name`, `group_type` (`umum`/`kejuruan`/`pilihan`/`mulok`), `grade`, `active`; unique `(name, program_key, grade)`.
9. **`Schedule`** (`schedules`, *SoftDeletes*): `semester_id`, `class_group_id`, `subject_id`, `teacher_id` (nullable), `day_of_week` (1–5), `period_start`, `period_end`, `starts_at`, `ends_at`, `room` (nullable), `active`.
10. **`TeacherJournal`** (`teacher_journals`): `schedule_id` (nullable), snapshot (`class_group_id`, `subject_id`, `period_start`, `period_end`, `starts_at`, `ends_at`), `teacher_id`, `date`, `room`, `topic`, `objective`, `activity`, `method`, `resources`, `notes`, `session_status` (`held`/`teacher_absent`/`replaced`), `absence_reason`, `status` (`draft`/`signed`/`validated`/`returned`), `signed_at`, `validated_by`, `validated_at`, `validation_note`; unique `(schedule_id, date)`.
11. **`SignoffLog`** (`signoff_logs`, *Append-Only*): `document_type` (`teacher_journal`), `document_id`, `user_id`, `name_snapshot`, `role`, `action`, `content_hash` (SHA-256), `ip_address`, `note`, `created_at`.
12. **`CorrectionRequest`** (`correction_requests`): `document_type` (`teacher_journal`), `document_id`, `requested_by`, `reason`, `status` (`pending`/`approved`/`rejected`), `decided_by`, `decided_at`.
13. **`ImportBatch`** (`import_batches`): `user_id`, `type` (5 tipe), `file_name`, `status` (`preview`/`confirmed`/`cancelled`/`failed`), `total_rows`, `valid_rows`, `error_rows`, `confirmed_at`.
14. **`ImportBatchRow`** (`import_batch_rows`): `import_batch_id`, `row_no`, `payload` (JSON), `status` (`valid`/`error`), `error_message`.

---

## 6. Peta Route Aplikasi (`routes/web.php`)

- **Autentikasi & Umum:** `GET /`, `GET /login`, `POST /login`, `POST /logout`, `GET /dashboard`, `GET /up`
- **Jurnal Pembelajaran (`/journals`):**
  - `GET /journals` (`auth`), `GET /journals/{journal}` (`auth`), `GET /journals/schedule/{schedule}` (`auth`)
  - `GET /journals/create`, `POST /journals`, `POST /journals/schedule/{schedule}/save`, `PUT /journals/{journal}`, `POST /journals/{journal}/sign` (`role:guru`)
  - `GET /journals/validation`, `POST /journals/{journal}/validate` (`role:waka_kurikulum|kepsek`)
- **Monitoring Kinerja Guru (`/monitoring`):**
  - `GET /monitoring/teachers` (`role:waka_kurikulum|kepsek`)
  - `GET /monitoring/teachers/export` (`role:waka_kurikulum`)
- **Permintaan Koreksi (`/corrections`):**
  - `GET /corrections` (`role:guru|waka_kurikulum|kepsek`)
  - `POST /corrections` (`role:guru`)
  - `POST /corrections/{correctionRequest}/decide` (`role:waka_kurikulum`)
- **Audit Log:** `GET /logs` (`role:waka_kurikulum|kepsek|admin`)
- **Administrasi Master & Import (`/admin/*`, `role:admin`):** `/admin/academic` (+ sub-aksi tahun ajaran, semester, program, hari libur), `/admin/teachers`, `/admin/class-groups`, `/admin/subjects`, `/admin/schedules`, `/admin/users`, `/admin/imports` (+ `template/{type}`, `upload`, `{importBatch}`, `confirm`, `cancel`).
- **Rute Kokurikuler & Pemantauan Addendum v1.2:**
  - `GET /cocurricular` (`role:guru|waka_kurikulum|kepsek`), `GET /cocurricular/create`, `POST /cocurricular`, `PUT /cocurricular/journals/{journal}`, `POST /cocurricular/journals/{journal}/sign` (`role:guru` — guru wali kelas / pendamping), `GET /cocurricular/journals/{journal}` & `GET /cocurricular/{session}` (`role:guru|waka_kurikulum|kepsek`), serta `POST /cocurricular/journals/{journal}/validate` (`role:waka_kurikulum|kepsek`).
  - `GET /admin/cocurricular-activities` (+ `POST`, `PUT`, `DELETE`, `role:admin`) untuk Master Data Kegiatan Kokurikuler.
  - `GET /monitoring/perwalian`, `GET /monitoring/cocurricular` (`role:waka_kurikulum|kepsek`), serta export `.xlsx` (`/monitoring/perwalian/export`, `/monitoring/cocurricular/export`) khusus `role:waka_kurikulum`.

---

## 7. Kriteria Keberhasilan Terukur (*Success Criteria*)

1. **Integritas Identitas 100%:** Tidak ada jurnal yang dapat dibuat dengan `teacher_id` berbeda dari akun guru yang sedang login.
2. **Auditabilitas Penuh:** 100% jurnal berstatus `signed`, `validated`, atau `returned` memiliki jejak `signoff_logs` dengan hash SHA-256 yang tidak dapat dimodifikasi/dihapus dari Eloquent.
3. **Akurasi Monitoring:** Perhitungan target jadwal guru pada `/monitoring/teachers` dan file export `.xlsx` secara konsisten mengabaikan hari akhir pekan dan seluruh tanggal di tabel `holidays`.
4. **Keamanan Data Master:** Konfirmasi import Excel dengan campuran baris valid dan error hanya menulis baris valid tanpa menghapus satu pun baris eksisting yang tidak ada di file.

---

## 8. Ekstensi Addendum v1.2 (Perwalian, Kokurikuler & `SessionStatus`)

1. **Kontrak Polimorfik `App\Contracts\Signable` & `App\Support\SessionStatus`:**
   - `SignoffService`, antrean validasi, `CorrectionRequestService`, dan filter `document_type` di `/logs` mendukung `teacher_journal` dan `cocurricular_journal`.
   - Aturan perilaku `session_status` (`held`, `replaced`, `teacher_absent`, `class_activity`) dipusatkan di `config/simpj.php` dan `App\Support\SessionStatus`.
2. **Perwalian (`F-12`):** `class_groups.homeroom_teacher_id`, `schedules.kind` (`pelajaran`/`perwalian`), `recurrence_weeks` (1/2), `anchor_date`, `replaces_schedule_id`, fungsi `Schedule::occursOn(date)`, bentrok sadar-pekan di `ScheduleConflictService`, dan `teacher_journals.kind`.
3. **Kokurikuler & Status Kegiatan (`F-13`, `F-14`, `F-15`):** `teacher_journals.cocurricular_session_id` + status `class_activity` (wajib tautan sesi, tanpa materi/uraian, dikecualikan dari target KPI 1–4); tabel `cocurricular_sessions`, `cocurricular_session_class_groups`, `cocurricular_session_facilitators`, `cocurricular_journals`.
4. **Pemantauan Terpisah (`F-16`):** KPI 1–4 & `/monitoring/teachers` hanya menghitung `kind = pelajaran` (dan export lama hanya menambah 1 kolom `Kelas Kegiatan` di akhir Sheet 1 & 2); `/monitoring/perwalian` dan `/monitoring/cocurricular` memantau perwalian dan kokurikuler secara terpisah.
