# ERD v2: SIMPJ (Jurnal Pembelajaran, Absensi Harian, dan Monitoring)

Versi: 2.0 | Menggantikan `erd-jurnal-pembelajaran.md` (v1)
Stack: Laravel + MySQL | Skala: 36 rombel, maks. 40 siswa/rombel (sekitar 1.440 siswa), 75 guru

---

## 1. Keputusan yang Dikunci

| # | Keputusan | Dampak pada rancangan |
|---|---|---|
| 1 | Absensi siswa **per hari**, diisi **guru jam ke-1** | `daily_attendances` (1 dokumen per rombel per hari) + `attendance_records` |
| 2 | Status absensi: **Hadir, Izin, Sakit, Alpa, Dispensasi** | Kode `H`, `I`, `S`, `A`, `D` |
| 3 | Legalisir = **tombol Sah + pop-up konfirmasi**, tercatat di log | `signoff_logs` (append-only) |
| 4 | **Wali kelas** melakukan cek silang **mingguan** | `weekly_attendance_reviews` |
| 5 | Peran: **Admin, Guru, Wali Kelas, Waka/Kepsek** | Siswa **tidak punya akun** |
| 6 | **Waka memonitor dan memvalidasi jurnal** | Kolom validasi pada `teacher_journals` |
| 7 | Jadwal berbentuk **blok** `period_start`–`period_end`, **guru boleh kosong**, **ruang berupa teks** | `schedules.teacher_id` nullable, `room` string |
| 8 | Ada kasus **guru berhalangan** | `session_status` dan `absence_reason` pada jurnal |
| 9 | **Tahun ajaran dan semester** dipisah | `academic_years` dan `semesters` |
| 10 | Mapel terikat **program keahlian dan tingkat** | `subjects.program_id` dan `subjects.grade` |
| 11 | **Import Excel** dengan validasi dan preview, data yang tidak ada di file tidak dihapus | `import_batches` dan `import_batch_rows` |
| 12 | **Soft delete** untuk data master | Kolom `deleted_at` |
| 13 | 4 KPI dashboard | Lihat bagian 6 |

**Dihapus dari cakupan (dibanding spesifikasi SIMPJ v1.0):** akun siswa, jurnal belajar siswa, dan peran siswa.

**Penamaan:** nama tabel dan kolom mengikuti spesifikasi atasan (bahasa Inggris, konvensi Laravel) agar model Eloquent tidak perlu `protected $table`. Deskripsi tetap dalam bahasa Indonesia.

---

## 2. ERD Lengkap

```mermaid
erDiagram
  users |o--o| teachers : "akun"
  academic_years ||--o{ semesters : "memiliki"
  academic_years ||--o{ class_groups : "dibuka pada"
  programs ||--o{ class_groups : "menaungi"
  teachers |o--o{ class_groups : "wali kelas"
  class_groups ||--o{ students : "berisi"
  programs |o--o{ subjects : "mapel program"

  semesters ||--o{ schedules : "memuat"
  class_groups ||--o{ schedules : "dijadwalkan"
  subjects ||--o{ schedules : "diajarkan"
  teachers |o--o{ schedules : "pengampu opsional"
  semesters ||--o{ holidays : "mencakup"

  class_groups ||--o{ weekly_attendance_reviews : "direkap"
  weekly_attendance_reviews ||--o{ daily_attendances : "mengelompokkan"
  class_groups ||--o{ daily_attendances : "diabsen"
  teachers ||--o{ daily_attendances : "penanggung jawab"
  daily_attendances ||--o{ attendance_records : "rincian"
  students ||--o{ attendance_records : "berstatus"

  schedules ||--o{ teacher_journals : "terlaksana"
  teachers |o--o{ teacher_journals : "pelaksana"
  users |o--o{ teacher_journals : "validator Waka"

  users ||--o{ signoff_logs : "mengesahkan"
  users ||--o{ correction_requests : "mengajukan"
  users ||--o{ import_batches : "mengunggah"
  import_batches ||--o{ import_batch_rows : "berisi"

  users {
    bigint id PK
    string name
    string email UK
    string password
    boolean is_active
    timestamp last_login_at
  }
  teachers {
    bigint id PK
    bigint user_id FK "nullable unik"
    string employee_no UK
    string name
    string email
    string phone
    boolean active
    timestamp deleted_at
  }
  programs {
    bigint id PK
    string code UK
    string name
    boolean active
    timestamp deleted_at
  }
  academic_years {
    bigint id PK
    string name UK "2026/2027"
    date starts_on
    date ends_on
    boolean is_current
  }
  semesters {
    bigint id PK
    bigint academic_year_id FK
    string name "Ganjil/Genap"
    date starts_on
    date ends_on
    boolean is_current
  }
  class_groups {
    bigint id PK
    bigint program_id FK
    bigint academic_year_id FK
    bigint homeroom_teacher_id FK "nullable"
    string name "X TM 1"
    tinyint grade "10/11/12"
    boolean active
    timestamp deleted_at
  }
  students {
    bigint id PK
    bigint class_group_id FK
    string student_no UK
    string name
    string email
    boolean active
    timestamp deleted_at
  }
  subjects {
    bigint id PK
    bigint program_id FK "null untuk mapel umum"
    string name
    string group_type "umum/kejuruan/pilihan/mulok"
    tinyint grade
    boolean active
    timestamp deleted_at
  }
  schedules {
    bigint id PK
    bigint semester_id FK
    bigint class_group_id FK
    bigint subject_id FK
    bigint teacher_id FK "nullable"
    tinyint day_of_week "1-5"
    tinyint period_start
    tinyint period_end
    time starts_at
    time ends_at
    string room "teks bebas"
    boolean active
    timestamp deleted_at
  }
  holidays {
    bigint id PK
    bigint semester_id FK
    date date
    string type "libur/ujian/kegiatan"
    string note
  }
  weekly_attendance_reviews {
    bigint id PK
    bigint class_group_id FK
    date week_start "Senin"
    date week_end "Jumat"
    string status "pending/approved/needs_correction"
    bigint reviewed_by FK "user wali kelas"
    timestamp reviewed_at
    text note
  }
  daily_attendances {
    bigint id PK
    bigint class_group_id FK
    bigint weekly_review_id FK "nullable"
    bigint responsible_teacher_id FK
    date date
    string status "draft/signed/final/reopened"
    timestamp signed_at
    text note
  }
  attendance_records {
    bigint id PK
    bigint daily_attendance_id FK
    bigint student_id FK
    char status "H/I/S/A/D"
    string note
  }
  teacher_journals {
    bigint id PK
    bigint schedule_id FK
    bigint class_group_id FK "snapshot"
    bigint subject_id FK "snapshot"
    bigint teacher_id FK "pelaksana nullable"
    date date
    tinyint period_start "snapshot"
    tinyint period_end "snapshot"
    time starts_at "snapshot"
    time ends_at "snapshot"
    string room "aktual"
    string topic "materi"
    text objective
    text activity "uraian kegiatan"
    string method
    string resources
    text notes
    string session_status "held/teacher_absent/replaced"
    string absence_reason "izin/sakit/dinas/tanpa_keterangan"
    string status "draft/signed/validated/returned"
    timestamp signed_at
    bigint validated_by FK "user Waka"
    timestamp validated_at
    text validation_note
  }
  signoff_logs {
    bigint id PK
    string document_type "daily_attendance/weekly_review/teacher_journal"
    bigint document_id
    bigint user_id FK
    string name_snapshot
    string role
    string action "sign/cross_check/request_correction/resign/validate/return/sign_on_behalf"
    string content_hash
    string ip_address
    text note
    timestamp created_at
  }
  correction_requests {
    bigint id PK
    string document_type
    bigint document_id
    bigint requested_by FK
    text reason
    string status "pending/approved/rejected"
    bigint decided_by FK
    timestamp decided_at
  }
  import_batches {
    bigint id PK
    bigint user_id FK
    string type "teachers/programs/class_groups/students/subjects/schedules"
    string file_name
    string status "preview/confirmed/cancelled/failed"
    int total_rows
    int valid_rows
    int error_rows
    timestamp confirmed_at
  }
  import_batch_rows {
    bigint id PK
    bigint import_batch_id FK
    int row_no
    json payload
    string status "valid/error"
    string error_message
  }
```

**Catatan membaca diagram:**
- `teacher_journals.class_group_id` dan `subject_id` adalah **snapshot** dari jadwal saat jurnal dibuat. FK tetap ada, garisnya tidak digambar agar diagram tidak penuh.
- `signoff_logs` dan `correction_requests` memakai **relasi polimorfik** (`document_type` + `document_id`).
- Tabel role dan permission dari `spatie/laravel-permission` serta `activity_log` dari `spatie/laravel-activitylog` tidak digambar.
- Siswa **tidak punya kolom `user_id`**, karena tidak ada akun siswa.

---

## 3. Kamus Data per Kelompok

### 3.1 Akun dan Peran

| Role (Spatie) | Cara diberikan | Kewenangan inti |
|---|---|---|
| `admin` | Manual | Master data, import, akun, laporan |
| `guru` | Otomatis bila `teachers.user_id` terisi | Isi dan sahkan jurnal sendiri, isi absensi bila penanggung jawab jam ke-1 |
| `wali_kelas` | **Otomatis** bila `class_groups.homeroom_teacher_id` menunjuk guru tersebut | Cek silang rekap mingguan rombelnya |
| `waka_kepsek` | Manual | Monitoring seluruh data, **validasi jurnal**, menyetujui koreksi |

Seorang guru dapat merangkap `guru` dan `wali_kelas`. `teachers.user_id` bersifat nullable karena guru dibuat lebih dulu lewat import, akun dibuat setelahnya.

### 3.2 Struktur Akademik

| Tabel | Catatan |
|---|---|
| `academic_years` dan `semesters` | Satu tahun ajaran memiliki 2 semester. Hanya satu yang `is_current` |
| `programs` | Program keahlian (TM, TG, AN, dan seterusnya) |
| `class_groups` (rombel) | 36 rombel. `grade` 10/11/12. Satu wali kelas (opsional saat awal) |
| `students` | `class_group_id` mengikuti spesifikasi. Saat naik kelas, kolom ini diperbarui. **Riwayat tetap aman** karena setiap `daily_attendances` menyimpan `class_group_id`-nya sendiri |
| `subjects` | Terikat `program_id` (null untuk mapel umum) dan `grade`. `group_type`: umum, kejuruan, pilihan, mulok |
| `holidays` | Libur, ujian, kegiatan sekolah (lihat catatan di bawah) |

> **Penyimpangan kecil dari spesifikasi:** `holidays` ada di roadmap pasca-MVP, tetapi saya masukkan ke MVP. Alasannya, KPI pelaksanaan jurnal dan pengingat "belum diisi" membutuhkan daftar hari efektif, jika tidak, hari libur akan terhitung sebagai jurnal kosong. Tabelnya kecil, dan tanpa integrasi kalender.

### 3.3 Jadwal (Blok)

Satu baris `schedules` = satu **blok** pembelajaran, misalnya jam ke-1 sampai ke-3 (07:00-09:15).

| Kolom | Penjelasan |
|---|---|
| `period_start`, `period_end` | Rentang jam pelajaran dalam blok |
| `starts_at`, `ends_at` | Waktu aktual blok |
| `teacher_id` **nullable** | Kosong = **jadwal belum memiliki guru** (sumber dashboard kebutuhan pengampu) |
| `room` | Teks bebas, tanpa master ruangan |

Status guru **tidak disimpan**, melainkan dihitung: `teacher_id IS NULL` berarti BELUM ADA GURU.

### 3.4 Absensi Harian

| Tabel | Fungsi |
|---|---|
| `daily_attendances` | Satu dokumen per rombel per hari. `responsible_teacher_id` = guru penanggung jawab jam ke-1 |
| `attendance_records` | Satu baris per siswa per hari: `H`, `I`, `S`, `A`, `D` |
| `weekly_attendance_reviews` | Satu baris per rombel per minggu untuk cek silang wali kelas |

Alur status `daily_attendances.status`:

```
draft → signed (disahkan guru) → final (rekap mingguan disetujui wali kelas)
                ↘ reopened (koreksi disetujui Waka) → signed
```

Alur status `weekly_attendance_reviews.status`:

```
pending → approved
       ↘ needs_correction → pending (setelah diperbaiki)
```

Siswa terlambat yang semula `A` lalu hadir dapat dikoreksi guru atau wali kelas **selama belum `final`**. Perubahan tercatat di `activity_log`. Setelah `final`, koreksi harus lewat `correction_requests`.

### 3.5 Jurnal Guru

`teacher_journals` mencatat pelaksanaan satu blok pada satu tanggal.

| Kelompok kolom | Isi |
|---|---|
| Snapshot jadwal | `class_group_id`, `subject_id`, `period_*`, `starts_at`, `ends_at`. Menjaga arsip tetap benar walau jadwal diubah kemudian |
| Pelaksana aktual | `teacher_id` (bisa berbeda dari jadwal), `room` (aktual) |
| Isi jurnal | `topic` (materi), `objective`, **`activity` (uraian kegiatan)**, `method`, `resources`, `notes` |
| Status sesi | `held`, `teacher_absent`, `replaced` |
| Alasan | `absence_reason` bila `teacher_absent` |
| Status dokumen | `draft` → `signed` → `validated` (atau `returned`) |

### 3.6 Kasus Guru Berhalangan

| Situasi | Perlakuan |
|---|---|
| Jadwal memang **tanpa guru** | `schedules.teacher_id` null. Tampil di dashboard kebutuhan pengampu. Bila ada yang menggantikan, jurnal boleh diisi dengan `session_status = replaced` dan `teacher_id` pengganti |
| Guru **berhalangan**, ada pengganti | `session_status = replaced`, `teacher_id` = pengganti, jurnal diisi dan disahkan pengganti |
| Guru berhalangan, **tidak ada pengganti** | `session_status = teacher_absent` dengan `absence_reason`. Dicatat oleh guru yang bersangkutan, Waka, atau Admin. Tidak perlu pengesahan guru, langsung menunggu validasi Waka |
| Guru jam ke-1 berhalangan | Penanggung jawab absensi berpindah (lihat bagian 5.1) |

### 3.7 Validasi Jurnal oleh Waka

```
draft → signed (guru menekan Sah) → validated (Waka)
                          ↘ returned (Waka mengembalikan dengan catatan) → draft → signed
```

Setelah `validated`, jurnal **terkunci**. Perubahan hanya lewat `correction_requests`.

### 3.7 Legalisir dan Audit

**`signoff_logs`** (append-only) menyimpan siapa mengesahkan apa dan kapan.

| `action` | Dipakai saat |
|---|---|
| `sign` | Guru menekan Sah pada absensi atau jurnal |
| `cross_check` | Wali kelas menyetujui rekap mingguan |
| `request_correction` | Wali kelas meminta koreksi |
| `validate` | Waka memvalidasi jurnal |
| `return` | Waka mengembalikan jurnal |
| `resign` | Pengesahan ulang setelah koreksi |
| `sign_on_behalf` | Pengesahan atas nama orang lain, **wajib `note`** |

`content_hash` menyimpan hash isi dokumen saat disahkan sebagai bukti isi tidak berubah.

### 3.8 Import Excel

```
Upload → validasi file → validasi struktur → validasi relasi
       → simpan ke import_batch_rows (status valid/error) → PREVIEW
       → konfirmasi pengguna → tulis ke tabel master
```

- Baris disimpan di `import_batch_rows` sebagai **area staging**, sehingga preview tidak menyentuh data master.
- Aturan penting: **data yang tidak ada di file tidak dihapus**. Import bersifat *upsert* berdasarkan identifier unik (`employee_no`, `student_no`, `program.code`).
- Validasi jadwal bentrok dilakukan pada tahap validasi relasi.

---

## 4. Constraint dan Indeks

| Tabel | Constraint / Indeks | Tujuan |
|---|---|---|
| `teachers` | UNIQUE `employee_no`, UNIQUE `user_id` | Tanpa duplikasi |
| `students` | UNIQUE `student_no` | Tanpa duplikasi |
| `programs` | UNIQUE `code` | Tanpa duplikasi |
| `subjects` | UNIQUE (`name`, `program_key`, `grade`) | Lihat catatan di bawah |
| `class_groups` | UNIQUE (`academic_year_id`, `name`) | Nama rombel unik per tahun ajaran |
| `daily_attendances` | UNIQUE (`class_group_id`, `date`) | Satu dokumen per rombel per hari |
| `attendance_records` | UNIQUE (`daily_attendance_id`, `student_id`) | Satu status per siswa per hari |
| `attendance_records` | INDEX (`student_id`, `status`) | Rekap izin, sakit, alpa cepat |
| `weekly_attendance_reviews` | UNIQUE (`class_group_id`, `week_start`) | Satu rekap per rombel per minggu |
| `teacher_journals` | UNIQUE (`schedule_id`, `date`) | Satu jurnal per blok per tanggal |
| `teacher_journals` | INDEX (`date`, `status`) | Monitoring harian Waka |
| `schedules` | INDEX (`semester_id`, `day_of_week`, `class_group_id`) | Jadwal hari ini |
| `schedules` | INDEX (`teacher_id`) | Cek bentrok guru, daftar tanpa guru |
| `holidays` | UNIQUE (`semester_id`, `date`) | Tanpa duplikasi |
| `signoff_logs` | INDEX (`document_type`, `document_id`) dan (`user_id`, `created_at`) | Riwayat dokumen dan aktivitas pengesah |

**Catatan teknis:**
- **`subjects` dengan `program_id` null:** MySQL menganggap NULL berbeda dalam UNIQUE, sehingga mapel umum bisa terduplikasi. Solusi: kolom generated `program_key = COALESCE(program_id, 0)` lalu UNIQUE pada (`name`, `program_key`, `grade`).
- **Jadwal bentrok:** rentang blok bisa tumpang tindih, jadi UNIQUE saja tidak cukup. Validasi di aplikasi, dalam transaksi, untuk (a) rombel yang sama pada hari dan rentang jam yang beririsan, dan (b) guru yang sama (bila `teacher_id` tidak null). Bentrok **ruang tidak dapat dideteksi andal** karena ruang berupa teks bebas. Cukup beri peringatan, bukan penolakan.
- **`signoff_logs` hanya INSERT.** Cabut hak UPDATE dan DELETE dari user aplikasi, dan matikan operasi ubah pada model Eloquent-nya.
- **Soft delete** dipakai pada `teachers`, `students`, `programs`, `class_groups`, `subjects`, dan `schedules`. Log dan dokumen absensi/jurnal **tidak** di-soft-delete.

---

## 5. Logika Kunci

### 5.1 Menentukan penanggung jawab absensi (jam ke-1)

Untuk rombel R pada tanggal T:

1. Pastikan T hari kerja dan bukan `holidays`.
2. Ambil `schedules` aktif milik R pada hari T, urutkan menurut `period_start` terkecil.
3. Bila blok pertama memiliki `teacher_id` dan jurnal blok itu **tidak** berstatus `teacher_absent`, guru tersebut menjadi `responsible_teacher_id`.
4. Bila blok pertama **tanpa guru** atau gurunya berhalangan, ambil guru pada **blok berikutnya yang ada gurunya**, atau guru pengganti jika ada.
5. Bila tidak ada guru sama sekali pada hari itu, **usulan:** wali kelas menjadi penanggung jawab.

Admin atau Waka dapat mengubah `responsible_teacher_id` secara manual, dan perubahan tercatat di log.

### 5.2 Rekap mingguan dan semester

```sql
SELECT s.id, s.name,
       SUM(r.status = 'H') AS hadir,
       SUM(r.status = 'I') AS izin,
       SUM(r.status = 'S') AS sakit,
       SUM(r.status = 'A') AS alpa,
       SUM(r.status = 'D') AS dispensasi
FROM attendance_records r
JOIN daily_attendances d ON d.id = r.daily_attendance_id
JOIN students s ON s.id = r.student_id
WHERE d.class_group_id = :rombel
  AND d.date BETWEEN :senin AND :jumat
GROUP BY s.id, s.name
ORDER BY s.name;
```

Rekap semester memakai query yang sama dengan rentang tanggal semester.

### 5.3 Transaksi pengesahan

| Langkah | Perubahan data | Log |
|---|---|---|
| Guru menekan Sah (absensi) | `daily_attendances.status = signed`, isi `signed_at` | `sign` |
| Guru menekan Sah (jurnal) | `teacher_journals.status = signed`, isi `signed_at` | `sign` |
| Wali kelas menyetujui rekap mingguan | `weekly_attendance_reviews.status = approved`, seluruh `daily_attendances` minggu itu menjadi `final` | `cross_check` |
| Wali kelas meminta koreksi | `weekly_attendance_reviews.status = needs_correction` | `request_correction` |
| Waka memvalidasi jurnal | `status = validated`, isi `validated_by`, `validated_at` | `validate` |
| Waka mengembalikan jurnal | `status = returned`, isi `validation_note` | `return` |

Setiap langkah berjalan dalam **satu transaksi** bersama penulisan log.

---

## 6. Definisi KPI Dashboard

Spesifikasi mendefinisikan 4 KPI. Berikut padanannya pada model data ini (hari = tanggal yang dipilih, bukan libur).

| KPI | Rumus spesifikasi | Definisi pada model ini |
|---|---|---|
| 1. Kehadiran guru | Hadir / Total guru × 100% | Guru yang memiliki minimal satu jurnal `held` atau `replaced` hari itu ÷ guru yang terjadwal hari itu |
| 2. Kehadiran siswa | Hadir / Total siswa × 100% | Jumlah `attendance_records.status = 'H'` ÷ jumlah record hari itu. **Dispensasi ditampilkan terpisah** |
| 3. Ketersediaan guru | Jadwal dengan guru / Total jadwal × 100% | `schedules` aktif dengan `teacher_id` terisi ÷ total `schedules` aktif |
| 4. Pelaksanaan jurnal | Jurnal selesai / Jadwal × 100% | Jurnal berstatus `signed` atau `validated` ÷ blok terjadwal hari itu (tanpa libur) |

**Jadwal tanpa guru:** `SELECT ... FROM schedules WHERE teacher_id IS NULL AND active = 1`, dikelompokkan per hari, rombel, dan mapel.

**Jurnal belum diisi:** blok terjadwal hari itu **tanpa baris** di `teacher_journals`. Baris jurnal dibuat saat guru pertama kali membuka atau mengisinya, jadi "belum diisi" dihitung dari selisih jadwal dan jurnal, bukan dari baris kosong.

---

## 7. Perkiraan Volume Data (36 Rombel)

| Tabel | Perhitungan | Per tahun ajaran |
|---|---|---|
| `students` | 36 × 40 (maksimum) | sampai 1.440 |
| `daily_attendances` | 36 × ± 200 hari | sekitar 7.200 |
| `attendance_records` | 1.440 × 200 | sekitar 288.000 |
| `teacher_journals` | 36 × ± 5 blok × 200 hari | sekitar 36.000 |
| `signoff_logs` | absensi + jurnal (sah dan validasi) + rekap mingguan | sekitar 80.000 |

Sangat ringan untuk MySQL tanpa partisi. Penambahan indeks pada bagian 4 sudah cukup.

---

## 8. Urutan Migration

1. `users` (starter kit), tabel Spatie permission, `activity_log`
2. `programs`, `academic_years`, `semesters`
3. `teachers` (FK ke `users`)
4. `class_groups` (FK ke `programs`, `academic_years`, `teachers`)
5. `students`, `subjects`
6. `holidays`, `schedules`
7. `weekly_attendance_reviews`, `daily_attendances`, `attendance_records`
8. `teacher_journals`
9. `correction_requests`, `signoff_logs`
10. `import_batches`, `import_batch_rows`

Model Eloquent: `User`, `Teacher`, `Program`, `AcademicYear`, `Semester`, `ClassGroup`, `Student`, `Subject`, `Schedule`, `Holiday`, `WeeklyAttendanceReview`, `DailyAttendance`, `AttendanceRecord`, `TeacherJournal`, `SignoffLog`, `CorrectionRequest`, `ImportBatch`, `ImportBatchRow`.

---

## 9. Asumsi dan Hal yang Perlu Dikonfirmasi

| # | Asumsi saya | Perlu dikonfirmasi |
|---|---|---|
| 1 | **Presensi guru** (jam masuk/keluar, Terlambat, Dinas) **tidak termasuk**. KPI 1 dihitung dari jurnal | Apakah atasan tetap menginginkan presensi guru terpisah? Bila ya, cukup menambah satu tabel `teacher_attendances` |
| 2 | Dispensasi **tidak dihitung hadir** pada KPI 2, hanya ditampilkan terpisah | Apakah Dispensasi dihitung sebagai hadir? |
| 3 | Bila tidak ada guru sama sekali di hari itu, **wali kelas** mengisi absensi | Atau guru piket? |
| 4 | Kolom jurnal wajib: **materi** dan **uraian kegiatan**. Tujuan, metode, media, catatan opsional | Sesuaikan bila ada yang wajib |
| 5 | Jurnal `teacher_absent` tidak perlu dipraraf guru, langsung divalidasi Waka | Setuju? |
| 6 | Jam ke-1 = blok dengan `period_start` terkecil pada hari itu | Apakah ada rombel yang hari tertentu tidak mulai jam ke-1? |
| 7 | Naik kelas dilakukan dengan memperbarui `students.class_group_id` | Apakah perlu riwayat rombel per siswa yang eksplisit? |
| 8 | Masa simpan arsip dan log belum ditentukan | Berapa tahun? |
