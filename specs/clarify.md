# Clarifications Log (`clarify`): SIMPJ — Repository Jurnal Pembelajaran SMKN 4

**Tanggal Pembaruan:** 2026-12-16  
**Tujuan:** Mendokumentasikan seluruh klarifikasi konsep yang telah dikunci selama evolusi proyek (dari ERD v2 awal, konsep *Archive Repository Jurnal Pembelajaran*, hingga Addendum v1.2 Perwalian, Kokurikuler, dan status `class_activity`), sekaligus merumuskan pertanyaan terbuka (*Open Clarifications*) untuk iterasi berikutnya.

---

## 1. Klarifikasi yang Sudah Dikunci (*Resolved Clarifications*)

| ID | Pertanyaan / Titik Ambiguitas | Keputusan yang Dikunci | Dampak pada Implementasi |
|---|---|---|---|
| **CL-01** | Apakah aplikasi tetap mencakup absensi harian siswa dan rekap kehadiran siswa? | **Tidak.** Fokus aplikasi dialihkan sepenuhnya menjadi *Archive Repository Jurnal Pembelajaran* guru. Tidak ada absensi siswa sama sekali. | Tabel `daily_attendances`, `attendance_records`, dan `weekly_attendance_reviews` dihapus melalui migration `2026_12_09_000002_drop_attendance_and_students_tables.php`, berikut seluruh model, service, controller, route, dan view absensi. |
| **CL-02** | Apakah master data siswa (`students`) dan peran `wali_kelas` masih diperlukan? | **Tidak digunakan.** Karena tidak ada absensi siswa maupun jumlah siswa per sesi di form jurnal, tabel `students` dan peran `wali_kelas` dihapus. | Tabel `students` dan kolom `class_groups.homeroom_teacher_id` dihapus; tipe import `students` dihapus dari `ImportBatch` & `ExcelImportService`; `ClassGroupObserver` dihapus. |
| **CL-03** | Bagaimana pemisahan peran antara Admin, Guru, Waka Kurikulum, dan Kepala Sekolah? | Terdapat **4 peran terpisah**: `admin` (khusus master data & import), `guru` (otomatis dari relasi `teachers.user_id`, pengisi jurnal), `waka_kurikulum`, dan `kepsek` (dipisah dari `waka_kepsek` lama). | `RoleSyncService` mendefinisikan `admin`, `guru`, `waka_kurikulum`, dan `kepsek`. `admin` diblokir (`403`) dari pembuatan maupun validasi jurnal. |
| **CL-04** | Apakah Waka Kurikulum dan Kepala Sekolah hanya memantau layar atau juga memvalidasi jurnal? | **Keduanya memantau sekaligus memvalidasi** (atau mengembalikan dengan catatan revisi) bahwa guru telah melaksanakan pembelajaran sesuai ketentuan. | Route `/journals/validation`, `POST /journals/{journal}/validate`, dan `/monitoring/teachers` dibuka untuk `role:waka_kurikulum\|kepsek`. |
| **CL-05** | Apakah jadwal blok (`schedules`) masih dipakai setelah perubahan konsep? | **Tetap dipakai sebagai acuan sementara** untuk menghitung target pengisian jurnal & daftar *Jurnal Belum Diisi*, sembari guru juga diizinkan membuat jurnal baru secara mandiri di luar jadwal tetap. | `teacher_journals.schedule_id` dibuat `nullable` (`2026_12_09_000001_...`), form `/journals/create` mendukung pemilihan jadwal blok opsional maupun pengisian manual rombel/mapel/jam/waktu. |
| **CL-06** | Siapa yang tercatat pada field *Guru Pelaksana Aktual* saat form jurnal dibuat? | **Wajib terkunci sesuai akun guru yang login** saat membuat form jurnal (tidak boleh berupa *dropdown* pilih guru lain). | Input *Guru Pelaksana Aktual* di `create.blade.php` & `edit.blade.php` diubah menjadi *read-only*; `TeacherJournalController` & `TeacherJournalService` mengabaikan input `teacher_id` dari request dan mengunci ke `$user->teacher->id`. |
| **CL-07** | Siapa yang dapat menggunakan fitur *Ajukan Koreksi* dan kepada siapa diajukan? | Fitur **Ajukan Koreksi** khusus untuk **guru pembuat jurnal** apabila ada kesalahan pengisian pada jurnal yang sudah terkunci (`signed` atau `validated`), dan **diajukan khusus kepada Waka Kurikulum**. | Panel *Ajukan Koreksi* disembunyikan dari Waka/Kepsek/guru lain; `POST /corrections` hanya menerima guru pemilik jurnal; `POST /corrections/{id}/decide` dibatasi `role:waka_kurikulum`. |
| **CL-08** | Siapa yang memiliki akses fitur Export Excel pada Monitoring Kinerja Guru? | Khusus **`waka_kurikulum`** pada halaman `/monitoring/teachers`. | Route `GET /monitoring/teachers/export` dilindungi `role:waka_kurikulum` dan menghasilkan workbook `.xlsx` 2 sheet (*Rekap Kinerja Guru* + *Rincian Jurnal*). |
| **CL-09** | Mengapa akun guru hasil *seeding* sempat berstatus `tanpa peran`? | Trait `WithoutModelEvents` pada `DatabaseSeeder` menahan eksekusi `TeacherObserver` saat `db:seed`. | `WithoutModelEvents` dihapus dari `DatabaseSeeder.php` dan `SimpjSeeder.php` memanggil `RoleSyncService::syncUserAutoRoles()` secara eksplisit. |
| **CL-10** | Bagaimana mencegah duplikasi mata pelajaran umum (`program_id = NULL`) di MySQL & SQLite? | Menggunakan kolom *virtual generated* `program_key = COALESCE(program_id, 0)` dengan indeks unik `(name, program_key, grade)`. | Kompatibel penuh dengan constraint `ON DELETE SET NULL` pada MySQL 8.4 maupun SQLite 3.40+. |
| **CL-11** | Bagaimana posisi Guru Wali (`homeroom_teacher_id`) dan Fasilitator dalam sistem peran? | **Tidak ada peran baru.** Tetap 4 peran (`admin`, `guru`, `waka_kurikulum`, `kepsek`). Guru wali hanya atribut data `class_groups.homeroom_teacher_id`; fasilitator adalah penugasan per sesi kokurikuler. | Menjaga Pasal I & IV konstitusi tanpa menghidupkan peran `wali_kelas` maupun `fasilitator`. |
| **CL-12** | Bagaimana pola jadwal Perwalian: slot sendiri atau menggantikan pelajaran? | **Keduanya didukung.** Admin memilih saat membuat jadwal `kind = perwalian` (`recurrence_weeks = 2`, `anchor_date`): slot terpisah atau mengisi `replaces_schedule_id` dengan rentang jam **sama persis** dengan pelajaran yang digantikan. | `Schedule::occursOn(date)` menonaktifkan target pelajaran terganti pada pekan perwalian; `ScheduleConflictService` sadar pekan & mengecualikan pasangan pengganti. |
| **CL-13** | Siapa yang membuat & mengisi formulir kegiatan kokurikuler di luar kelas? | **Setiap guru** yang berperan sebagai **Guru Wali Kelas atau Pendamping / Fasilitator** langsung membuat & mengisi **1 jurnal miliknya masing-masing** (`/cocurricular/create`). **Waka Kurikulum & Kepsek memantau dan memvalidasi**; **Admin mengatur Master Kegiatan Kokurikuler** (`/admin/cocurricular-activities`) dan Guru Wali Rombel. | Menjaga Pasal I & II: `guru` mengisi atas akunnya sendiri (`teacher_id` terkunci, `facilitator_role` `wali_kelas`/`pendamping`), Waka/Kepsek read-only + validasi, Admin hanya master data. |
| **CL-14** | Apakah Perwalian dan Kokurikuler masuk ke KPI 1–4 & Monitoring Kinerja Guru reguler? | **Tidak.** KPI 1–4 dan `/monitoring/teachers` hanya menghitung jurnal `kind = pelajaran`. Perwalian (`/monitoring/perwalian`) dan Kokurikuler (`/monitoring/cocurricular`) memiliki pemantauan & export Excel terpisah. | Menjaga definisi KPI baseline; export lama `/monitoring/teachers/export` hanya ditambah kolom `Kelas Kegiatan` di akhir Sheet 1 & 2. |
| **CL-15** | Bagaimana perlakuan pelajaran reguler yang tergeser oleh kegiatan kokurikuler? | Menggunakan status sesi baru **`class_activity`** (*Kelas Mengikuti Kegiatan*) yang ditandai sendiri oleh **guru pemilik jadwal** dengan **tautan sesi kokurikuler wajib**, dan **dikecualikan dari target KPI**. | Guru tidak terhitung mangkir/belum mengisi, namun arsip dan bukti validasi tetap tercatat. |
| **CL-16** | Bagaimana agar aturan `class_activity` mudah diubah pada pembaruan berikutnya? | Seluruh perilaku status sesi (`label`, `requires_reason`, `requires_topic_and_activity`, `requires_session_link`, `counts_as_target`, `counts_as_teaching`) dipusatkan pada satu kelas **`App\Support\SessionStatus`** dan **`config/simpj.php`**. | Perubahan aturan di masa depan (mis. penandaan massal/otomatis atau wajib/tidaknya tautan sesi) cukup diubah di satu tempat. |

---

## 2. Pertanyaan Terbuka & Edge Cases untuk Iterasi Berikutnya (*Open Clarifications*)

Berikut hal-hal yang perlu diklarifikasi sebelum pengembangan tahap berikutnya:

### OC-01 — Rencana Pengganti Jadwal Blok Sementara (`schedules`)
- **Konteks:** Saat ini `schedules` ditetapkan sebagai acuan sementara untuk menghitung *Target Jadwal* (`expected`) dan *Jurnal Belum Diisi*.
- **Pertanyaan:** Ke depan, apakah acuan kewajiban mengajar guru akan diganti menjadi **target jumlah sesi/jam mengajar mingguan per guru** (mis. 24 JP/minggu tanpa terikat slot hari-jam), atau tetap menggunakan jadwal blok per semester?
- **Rekomendasi Default:** Pertahankan `schedules` sambil menambahkan kolom opsional `weekly_target_sessions` pada `teachers` bila sekolah beralih ke evaluasi berbasis beban JP mingguan.

### OC-02 — Pencegahan Duplikasi Jurnal Mandiri (`schedule_id = NULL`)
- **Konteks:** Untuk jurnal berbasis jadwal, indeks `UNIQUE (schedule_id, date)` mencegah pengisian ganda. Namun untuk jurnal mandiri (`schedule_id = NULL`), beberapa baris dengan `NULL` diizinkan oleh database.
- **Pertanyaan:** Apakah sistem perlu menolak pembuatan jurnal mandiri baru apabila guru yang sama sudah memiliki jurnal pada **tanggal, rombel, dan rentang jam (`period_start`–`period_end`) yang beririsan**?
- **Rekomendasi Default:** **Ya**, tambahkan validasi irisan jam per `(teacher_id, date, period_start..period_end)` di `TeacherJournalService::createNew()`.

### OC-03 — Pencatatan Guru Berhalangan (`teacher_absent`) Saat Guru Tidak Dapat Login
- **Konteks:** Karena *Guru Pelaksana Aktual* dikunci ke akun yang login (CL-06), hanya guru pemilik akun yang dapat membuat form atas namanya sendiri.
- **Pertanyaan:** Apabila seorang guru sakit mendadak/rawat inap sehingga tidak bisa login sama sekali, apakah **guru piket/pengganti** cukup mengisi jurnal dengan status `replaced` atas akunnya sendiri, atau `waka_kurikulum` perlu fitur khusus mencatat status `teacher_absent` untuk jadwal kosong?
- **Rekomendasi Default:** Jika ada guru pengganti, guru pengganti login dan mengisi `session_status = replaced`. Jika kelas benar-benar kosong tanpa pengganti, sediakan aksi cepat *"Tandai Guru Berhalangan"* khusus `waka_kurikulum` pada daftar *Jurnal Belum Diisi*.

### OC-04 — Cakupan Export Arsip & Akses Kepala Sekolah
- **Konteks:** Saat ini tombol **Export Excel (.xlsx)** di `/monitoring/teachers` dikhususkan bagi `waka_kurikulum`.
- **Pertanyaan:**
  1. Apakah `kepsek` juga memerlukan tombol unduh laporan Excel yang sama atau cetak PDF ringkasan eksekutif?
  2. Apakah diperlukan fitur **Pencarian & Export Arsip Jurnal Lengkap** (filter per semester, jurusan, rombel, guru, dan kata kunci materi) sebagai buku arsip kurikulum akhir semester?
- **Rekomendasi Default:** Tambahkan halaman khusus **Arsip Repository Jurnal** dengan filter multi-kriteria dan export Excel/PDF untuk akhir semester.

### OC-05 — Manajemen Kata Sandi Mandiri & Reset Password oleh Admin
- **Konteks:** Saat ini perubahan kata sandi belum tersedia di UI profil guru maupun form edit user di `/admin/users`.
- **Pertanyaan:** Apakah guru diizinkan mengganti kata sandi sendiri setelah login, dan apakah `admin` cukup melakukan *reset password* tanpa melihat password lama?
- **Rekomendasi Default:** **Ya**, sediakan halaman *Ubah Kata Sandi* bagi semua akun login dan field opsional *Password Baru* pada `/admin/users`.

### OC-06 — Edit Data Master Rombel & Mata Pelajaran
- **Konteks:** `ClassGroupController` dan `SubjectController` saat ini menyediakan *Tambah* dan *Hapus (Soft Delete)* serta *Upsert via Import Excel*, namun belum menyediakan tombol *Edit* baris secara langsung di tabel UI.
- **Pertanyaan:** Apakah `admin` membutuhkan form edit langsung di UI untuk mengubah nama rombel/mapel tanpa lewat import ulang atau hapus-buat baru?
- **Rekomendasi Default:** **Ya**, tambahkan endpoint `PUT /admin/class-groups/{classGroup}` dan `PUT /admin/subjects/{subject}` beserta modal/baris edit di UI.

### OC-07 — Sinkronisasi Dokumen Lama di Root Repository
- **Konteks:** File `PRD.md`, `erd-v2-simpj (1).md`, dan `erd-jurnal-pembelajaran.md` di root repository masih memuat rancangan lama yang menyertakan absensi siswa, tabel `students`, dan role `wali_kelas`/`waka_kepsek`.
- **Pertanyaan:** Apakah dokumen lama tersebut ingin disimpan sebagai arsip histori perubahan desain (dipindahkan ke `docs/history/`), atau `PRD.md` diperbarui mengikuti `specs/spec.md`?
- **Rekomendasi Default:** Perbarui `PRD.md` agar merujuk ke `specs/` dan pindahkan dokumen ERD v1/v2 lama ke `docs/history/` agar tidak membingungkan pengembang baru.

### OC-08 — Pelaksanaan Kokurikuler pada Akhir Pekan atau Hari Libur (Addendum Bagian 10 #1)
- **Konteks:** Pada kalender akademik reguler, akhir pekan (Sabtu–Minggu) dan tanggal pada `holidays` diblokir untuk KBM reguler. Namun kegiatan kokurikuler (seperti outing atau lomba/pembinaan sekolah) dapat beririsan dengan hari bertipe `kegiatan` pada `holidays` atau berpotensi di akhir pekan.
- **Pertanyaan:** Apakah sesi kokurikuler diizinkan pada akhir pekan atau pada tanggal libur?
- **Rekomendasi Default (MVP):** Hanya diizinkan pada hari kerja **Senin–Jumat**, ditolak pada akhir pekan dan hari libur (`libur`/`ujian`), **kecuali** tanggal pada `holidays` bertipe **`kegiatan`**.

### OC-09 — Persetujuan Pra-Pelaksanaan Kegiatan Luar Sekolah (Addendum Bagian 10 #2)
- **Konteks:** Sesi kokurikuler mendukung jenis `dalam_sekolah` dan `luar_sekolah` yang direncanakan oleh `waka_kurikulum`.
- **Pertanyaan:** Apakah kegiatan `luar_sekolah` memerlukan alur persetujuan (approval) Waka/Kepsek sebelum tanggal keberangkatan?
- **Rekomendasi Default (MVP):** **Tidak ada** alur pra-persetujuan pada MVP karena perencana sesi sudah berasal dari `waka_kurikulum` (dapat ditambahkan pada Tahap 5 jika diperlukan Kepsek).

### OC-10 — Lampiran Foto Dokumentasi Kokurikuler & Masa Simpan (Addendum Bagian 10 #3)
- **Konteks:** Foto dokumentasi kokurikuler yang menampilkan siswa di bawah umur merupakan data pribadi menurut UU Perlindungan Data Pribadi (UU PDP).
- **Pertanyaan:** Apakah foto dokumentasi kokurikuler bersifat wajib atau opsional, dan berapa lama retensi penyimpanannya?
- **Rekomendasi Default (MVP):** **Opsional** dan dijadwalkan pada **Tahap 5 (Lanjutan)** melalui tabel `cocurricular_attachments` di disk privat (`jpg`/`png`/`pdf`, maksimal 5 berkas × 5 MB, akses via route berotorisasi).

### OC-11 — Penandatanganan Jurnal Kokurikuler oleh Fasilitator Pendamping (Addendum Bagian 10 #4)
- **Konteks:** Setiap sesi kokurikuler memiliki tepat 1 fasilitator `utama` dan 0 atau lebih fasilitator `pendamping`.
- **Pertanyaan:** Apakah lebih dari satu fasilitator perlu menandatangani jurnal kokurikuler secara paralel?
- **Rekomendasi Default (MVP):** **Hanya fasilitator utama** yang membuat, mengubah, mengesahkan, dan mengajukan koreksi jurnal kokurikuler; fasilitator pendamping memiliki akses **hanya-baca**.
