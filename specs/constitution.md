# Project Constitution: SIMPJ — Repository Jurnal Pembelajaran SMKN 4

**Versi Konstitusi:** 1.0.0  
**Tanggal Penetapan:** 2026-12-09  
**Cakupan Sistem:** Aplikasi Web Arsip (*Archive Repository*) & Monitoring Kinerja Jurnal Pembelajaran Guru SMKN 4

---

## 1. Identitas & Fokus Utama Produk

SIMPJ SMKN 4 adalah **repositori arsip digital jurnal pembelajaran guru** sekaligus instrumen pemantauan kinerja pengajaran bagi pimpinan kurikulum dan kepala sekolah.

- **Fokus Tunggal Operasional:** Pencatatan jurnal saat guru memulai pembelajaran (kelas/rombel, jurusan, mata pelajaran, jam & waktu, ruang, materi, dan uraian kegiatan), pengesahan (*legalisir*), validasi pimpinan, koreksi terkontrol, serta pemantauan kinerja per guru.
- **Batas Cakupan Mutlak (*Non-Goals*):** Sistem ini **tidak** mengelola absensi siswa, **tidak** menyimpan data master siswa, **tidak** memiliki peran wali kelas, dan **tidak** menyediakan akun login siswa.

---

## 2. Prinsip Arsitektur & Tata Kelola (*Non-Negotiable Principles*)

### Pasal I — Pemisahan Tanggung Jawab Peran (*Strict Separation of Duties*)
Setiap aksi bisnis wajib dibatasi secara tegas baik di tingkat tampilan (UI) maupun middleware/controller dan service:
1. **`admin`** hanya mengelola data master akademik, akun pengguna, serta import Excel; `admin` **dilarang** membuat, mengubah, mengesahkan, ataupun memvalidasi jurnal pembelajaran.
2. **`guru`** (diberikan otomatis melalui `TeacherObserver` & `RoleSyncService` saat akun terhubung ke profil `Teacher` aktif) adalah **satu-satunya** peran yang berwenang membuat, mengubah draf, mengesahkan jurnal pembelajaran, dan mengajukan permintaan koreksi.
3. **`waka_kurikulum`** dan **`kepsek`** memantau seluruh jurnal, melihat metrik kinerja guru, serta memvalidasi atau mengembalikan jurnal yang telah disahkan guru; keduanya **dilarang** membuat atau mengedit isi jurnal guru.
4. Keputusan atas **Permintaan Koreksi** jurnal terkunci serta **Export Excel Monitoring Kinerja Guru** merupakan kewenangan khusus **`waka_kurikulum`**.

### Pasal II — Keaslian Identitas Guru Pelaksana (*Author Identity Lock*)
Field **Guru Pelaksana Aktual** (`teacher_journals.teacher_id`) wajib selalu terkunci pada profil guru milik akun yang sedang login saat membuat form jurnal (`$user->teacher->id`). Aplikasi dilarang menerima atau memercayai input `teacher_id` bebas dari request pengguna.

### Pasal III — Bukti Pengesahan Nir-Ubah (*Tamper-Evident & Append-Only Legalization*)
1. Setiap tindakan pengesahan guru (`sign`, `resign`) maupun keputusan validasi pimpinan (`validate`, `return`) wajib dijalankan melalui modal konfirmasi eksplisit dan mencatat baris baru pada tabel `signoff_logs`.
2. Tabel dan model `SignoffLog` bersifat **append-only**: tidak memiliki `updated_at`, serta melempar `LogicException` pada percobaan `updating` dan `deleting`.
3. Setiap log pengesahan wajib menyimpan `name_snapshot`, `role`, `ip_address`, waktu pencatatan, dan `content_hash` **SHA-256** dari representasi JSON kanonik isi jurnal pada detik pengesahan.

### Pasal IV — Ketahanan Arsip Historis (*Snapshot & Soft-Delete Preservation*)
1. Setiap baris `teacher_journals` wajib menyimpan *snapshot* konteks pembelajaran (`class_group_id`, `subject_id`, `period_start`, `period_end`, `starts_at`, `ends_at`, `room`) sehingga perubahan jadwal di kemudian hari tidak merusak keakuratan arsip historis.
2. Seluruh entitas master (`programs`, `teachers`, `class_groups`, `subjects`, `schedules`) wajib menggunakan `SoftDeletes` (`deleted_at`) dan relasi *foreign key* `restrictOnDelete` / `nullOnDelete` yang aman agar arsip jurnal lama tidak pernah yatim (*orphaned*) atau terhapus berantai.

### Pasal V — Keamanan Pembaruan Massal (*Staging & Non-Destructive Upsert*)
Setiap fitur import Excel/CSV wajib melewati area *staging* (`import_batches` dan `import_batch_rows`) dengan tahapan **Upload → Validasi → Preview → Konfirmasi**. Proses konfirmasi bersifat *upsert* berdasarkan kunci unik alami dan **dilarang menghapus** data master yang tidak tercantum di dalam file unggahan.

### Pasal VI — Konsistensi Transaksional & Logika di Service Layer
1. Controller wajib tipis (*thin controllers*): validasi input HTTP dan otorisasi peran dilakukan di lapisan HTTP, sedangkan aturan bisnis, pemeriksaan bentrok jadwal, kalkulasi KPI, serta mutasi status dokumen ditempatkan di `app/Services/`.
2. Seluruh operasi multi-langkah (pengesahan + penulisan `signoff_logs`, persetujuan koreksi + pembukaan kunci jurnal, penyimpanan jadwal + cek bentrok, konfirmasi batch import) wajib dibungkus di dalam `DB::transaction()`.

---

## 3. Standar Teknologi & Konvensi Kode

| Lapisan | Standar yang Dikunci |
|---|---|
| Runtime & Framework | PHP `^8.3`, Laravel `^13.17` |
| Database | MySQL `8.4` untuk produksi/lokal; seluruh migration wajib kompatibel dengan SQLite `:memory:` (`3.40+`) untuk pengujian otomatis |
| Otorisasi & Audit | `spatie/laravel-permission` (RBAC) & `spatie/laravel-activitylog` (`logFillable` + `logOnlyDirty`) |
| Spreadsheet Engine | `phpoffice/phpspreadsheet` (`^5.12`) untuk template, import staging, dan export laporan `.xlsx` |
| Frontend & Bahasa UI | Blade + Tailwind CSS `^4.0` + Vite `^8.0` (aset lokal terkompilasi di `public/build`, tanpa ketergantungan CDN eksternal). Seluruh antarmuka dan pesan validasi berbahasa **Indonesia**, sedangkan nama tabel/kolom/kode menggunakan bahasa **Inggris** sesuai konvensi Eloquent |

---

## 4. Gerbang Kualitas & Verifikasi (*Quality Gates*)

Sebelum perubahan fitur dinyatakan selesai atau di-*push* ke cabang `main`:
1. Seluruh migration harus dapat dijalankan bersih dari awal (`migrate:fresh --seed`) baik di MySQL maupun SQLite `:memory:`.
2. Seluruh *test suite* PHPUnit (`tests/Feature` dan `tests/Unit`) harus lulus tanpa kegagalan, mencakup matriks hak akses 4 peran, alur siklus hidup jurnal & koreksi, deteksi bentrok jadwal, kalkulasi KPI kinerja guru, serta fitur import/export Excel.
3. Aset frontend wajib dibangun ulang (`vite build`) setiap kali kelas utilitas Tailwind pada file Blade bertambah atau berubah.

---

## 5. Aturan Perubahan Konstitusi (*Governance*)

Perubahan terhadap peran inti, penghapusan sifat *append-only* pada `signoff_logs`, atau penambahan modul di luar fokus arsip jurnal pembelajaran hanya boleh dilakukan melalui persetujuan eksplisit pemilik produk dan wajib diikuti pembaruan serentak pada `specs/constitution.md`, `specs/spec.md`, `specs/clarify.md`, dan `specs/tasks.md`.
