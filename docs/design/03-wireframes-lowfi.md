# 03 — Wireframe Low-Fi Seluruh Layar (A s/d E) (*Deliverable 4*)
**Produk:** SIMPJ — Repository Jurnal Pembelajaran SMKN 4  
**Catatan:** Enam layar prioritas juga tersedia sebagai **Mockup Hi-Fi HTML interaktif** di folder `docs/design/mockups/` (buka [index.html](file:///d:/laragon/www/smkn4/docs/design/mockups/index.html)).

---

## Kelompok A — Layar Bersama (*Shared Screens*)

### A1. Masuk Staf (`/login`) — Desktop & Mobile (`max-w-md`)
```
+-------------------------------------------------------+
|                   [S4] SIMPJ SMKN 4                   |
|          Repository Jurnal Pembelajaran Guru          |
|  ---------------------------------------------------  |
|  (!) GALAT AKUN NONAKTIF / SALAH SANDI (bila gagal):  |
|  [x] Email atau kata sandi salah, atau akun Anda      |
|      sedang dinonaktifkan. Hubungi Admin TU bila      |
|      memerlukan bantuan akses.                        |
|  ---------------------------------------------------  |
|  Email Sekolah                                        |
|  [ budi@smkn4.sch.id                               ]  |
|                                                       |
|  Kata Sandi                        [Tampilkan sandi]  |
|  [ ••••••••••••                                    ]  |
|                                                       |
|  [v] Ingat perangkat ini                              |
|                                                       |
|  [              Masuk ke SIMPJ  (48px)             ]  |
|  ---------------------------------------------------  |
|  Khusus Guru, Waka Kurikulum, Kepala Sekolah & Admin. |
+-------------------------------------------------------+
```

### A2. App Shell Responsif (Berdasarkan Peran)
```
MOBILE (< 768px) — PERAN GURU                    DESKTOP (≥ 1280px) — WAKA / KEPSEK / ADMIN
+------------------------------------+           +--------------+----------------------------------------+
| [S4] SIMPJ   [2026/2027·Ganjil] BS |           | [S4] SIMPJ   | [📅 2026/2027 · Ganjil]   Nama · Peran |
+------------------------------------+           | ------------ |----------------------------------------|
|                                    |           | • Dashboard  | Judul Halaman               [Aksi Utama]|
|   Konten Utama 1 Kolom (p-4)       |           | JURNAL       |                                        |
|   Kartu & Form Ramah Jempol        |           | • Validasi 12|   Area Konten Utama (Tabel / Split)    |
|                                    |           | • Semua      |                                        |
+------------------------------------+           | PEMANTAUAN   |                                        |
| [🏠]    [📘]   [( + )]  [📥]  [👤] |           | • Kinerja    |                                        |
|Beranda Jurnal   Baru  Koreksi Akun |           | • Koreksi  2 |                                        |
+------------------------------------+           | • Log Audit  |                                        |
(Di mobile, Waka/Kepsek/Admin memakai            | ------------ |                                        |
 tombol [☰ Menu] drawer kiri, TANPA              | • Ubah Sandi |                                        |
 tombol (+) Buat Jurnal)                         | • Keluar     |                                        |
                                                 +--------------+----------------------------------------+
```

### A3. Halaman 403, 404, Empty State, Loading/Offline & Toast
```
403 — HALAMAN DIBATASI PERAN                        404 — HALAMAN TIDAK DITEMUKAN
+-----------------------------------------------+   +-----------------------------------------------+
|              (🔒 Ikon Gembok)                 |   |              (🧭 Ikon Kompas)                 |
|     Halaman Ini Bukan untuk Peran Anda        |   |          Halaman Tidak Ditemukan              |
|  Anda masuk sebagai Admin. Pengisian dan      |   |  Tautan mungkin sudah berubah atau halaman    |
|  pemeriksaan jurnal hanya tersedia bagi       |   |  tidak tersedia di SIMPJ.                     |
|  Guru, Waka Kurikulum, dan Kepala Sekolah.    |   |                                               |
|        [ Kembali ke Beranda Saya ]            |   |        [ Kembali ke Beranda Saya ]            |
+-----------------------------------------------+   +-----------------------------------------------+

POLA EMPTY STATE & LOADING / TOAST:
• Libur / Akhir Pekan : [📅] "Hari ini tidak ada jadwal KBM (Libur: Hari Kemerdekaan RI)."
• Antrean Validasi 0  : [✓]  "Semua jurnal yang disahkan sudah selesai diperiksa."
• Tombol Submit Lambat: [⟳ Menyimpan jurnal…] (tombol terkunci sementara agar tidak terkirim dua kali)
• Toast Sukses (5 dtk): [✓] "Jurnal berhasil disahkan · Sidik SHA-256: 7f3a9c1e0b4d…"
```

---

## Kelompok B — Layar Guru (*Mobile-First 360px, Prioritas Tertinggi*)

### B1. Dashboard Guru (`/dashboard`) — *Lihat Hi-Fi: [guru-dashboard.html](file:///d:/laragon/www/smkn4/docs/design/mockups/guru-dashboard.html)*
```
+--------------------------------------+
| [S4] SIMPJ   [2026/2027·Ganjil]  (BS)|
+--------------------------------------+
| Selamat pagi, Pak Budi               |
| Rabu, 9 Desember 2026                |
|                                      |
| +----------------------------------+ |
| | ↩ 1 jurnal dikembalikan, perlu   | |
| |   Anda revisi. [Lihat catatan →] | |
| +----------------------------------+ |
|                                      |
| Jadwal Mengajar Saya       5 jadwal  |
| +----------------------------------+ |
| || Jam ke-1 s/d 2   [🛡 Divalidasi]| |
| || Pemrograman Web                 | |
| || XI TKJ 2 · Lab Komputer 1       | |
| || [        Lihat Jurnal         ] | |
| +----------------------------------+ |
| +----------------------------------+ |
| || Jam ke-3 s/d 4 [↩ Dikembalikan] | |
| || Gambar Teknik Mesin · X TM 1    | |
| || "Lengkapi uraian & sumber..."   | |
| || [       ✎ Revisi Jurnal       ] | |
| +----------------------------------+ |
| +==================================+ |
| || Jam ke-5 s/d 6   [🕒 Belum diisi| |
| || Basis Data · XII RPL 1          | |
| || Mulai 10 menit lagi             | |
| || [        + Isi Jurnal         ] | |
| +==================================+ |
| +----------------------------------+ |
| || Jam ke-7 s/d 8        [✎ Draf]  | |
| || Adm. Sistem Jaringan · XI TKJ 1 | |
| || [          Lanjutkan          ] | |
| +----------------------------------+ |
| +----------------------------------+ |
| || Jam ke-9          [📄✓ Disahkan]| |
| || Pemrograman Web · XI TKJ 3      | |
| || [        Lihat Jurnal         ] | |
| +----------------------------------+ |
+--------------------------------------+
```

### B2. Buat Jurnal Baru (`/journals/create`) — *Lihat Hi-Fi: [create-journal.html](file:///d:/laragon/www/smkn4/docs/design/mockups/create-journal.html)*
```
+--------------------------------------+
| [←] Jurnal Baru        Draf otomatis |
+--------------------------------------+
| [ (•) Dari Jadwal | ( ) Isi Manual ] |
|                                      |
| Jadwal *                             |
| [Rabu·Jam 5-6·XII RPL 1-Basis Data v]|
|   (Bila "Isi Manual": muncul pilihan |
|    Rombel/Jurusan *, Mapel *,        |
|    Jam ke- mulai/selesai, Waktu)     |
|                                      |
| Tanggal mengajar *                   |
| [ Rabu, 9 Desember 2026         📅 ] |
| i Sabtu/Minggu & hari libur terkunci.|
|                                      |
| Ruang aktual                         |
| [ Lab Komputer 2                   ] |
|                                      |
| Guru pelaksana aktual                |
| + - - - - - - - - - - - - - - - - -+ |
| : (BS) Budi Santoso, S.Pd  [🔒Anda]: |
| :      NIP 198501012010011001      : |
| + - - - - - - - - - - - - - - - - -+ |
|                                      |
| Status sesi                          |
| [ Terlaksana                     v ] |
|   (Bila "Guru Berhalangan": muncul   |
|    kotak kuning Alasan Berhalangan * |
|    Izin/Sakit/Dinas/Tanpa ket.)      |
|                                      |
| Materi / topik *                     |
| [ Normalisasi: 1NF sampai 3NF      ] |
|                                      |
| Uraian kegiatan *                    |
| [ Penjelasan konsep & latihan...   ] |
|                                      |
| [▸ Detail tambahan        Opsional ] |
|   (Metode, Tujuan, Media, Catatan)   |
+--------------------------------------+
| ✓ Tersimpan di perangkat · 10.04     |
| [ Simpan Draf ]   [   📄✓ Sahkan   ] |
+--------------------------------------+
```

### B3. Daftar Jurnal Guru (`/journals`) — Mobile & Desktop
```
+--------------------------------------+
| [S4] SIMPJ   [2026/2027·Ganjil]  (BS)|
+--------------------------------------+
| Jurnal Saya         [+ Jurnal Baru]  |
| Tanggal: [09/12/2026 📅] [Tampilkan] |
| Filter : (Semua) (Belum diisi 1)     |
|          (Dikembalikan 1) (Draf 1)   |
|                                      |
| ⚠ PERLU DIISI HARI INI (1)           |
| +==================================+ |
| || Jam ke-5–6 · XII RPL 1          | |
| || Basis Data      [🕒 Belum diisi]| |
| || [        + Isi Jurnal         ] | |
| +==================================+ |
|                                      |
| JURNAL TERCATAT (4)                  |
| • Jam 3–4 · X TM 1 · Gambar Teknik   |
|   [↩ Dikembalikan]   [Revisi Jurnal] |
| • Jam 7–8 · XI TKJ 1 · ASJ           |
|   [✎ Draf]               [Lanjutkan] |
| • Jam 1–2 · XI TKJ 2 · Pemrog. Web   |
|   [🛡 Divalidasi]            [Lihat] |
|                                      |
| JURNAL MANDIRI / TAMBAHAN (1)        |
| • Jam 9–10 · XI TKJ 2 · Klinik Web   |
|   [📄✓ Disahkan]             [Lihat] |
+--------------------------------------+
```

### B4. Detail / Edit Jurnal & Panel Ajukan Koreksi (`/journals/{journal}`)
```
STATE A — DIKEMBALIKAN (BISA DIEDIT GURU PEMILIK)     STATE B — TERKUNCI (DISAHKAN / DIVALIDASI)
+--------------------------------------+              +--------------------------------------+
| [←] Detail Jurnal   [↩ Dikembalikan] |              | [←] Detail Jurnal    [🛡 Divalidasi] |
+--------------------------------------+              +--------------------------------------+
| +----------------------------------+ |              | Basis Data — XII RPL 1               |
| | ↩ Dikembalikan oleh Drs. Hadi W. | |              | Rabu, 9 Des 2026 · Jam ke-5 s/d 6    |
| |   "Mohon lengkapi media belajar  | |              | Guru: Budi Santoso, S.Pd [🔒 Anda]   |
| |    yang dipakai di laboratorium."| |              | ------------------------------------ |
| +----------------------------------+ |              | Materi : Normalisasi 1NF–3NF         |
|                                      |              | Uraian : Penjelasan konsep...        |
| [Form terbuka untuk revisi guru...]  |              | Metode : Diskusi & latihan           |
|                                      |              | ------------------------------------ |
| [Simpan Draf]  [📄✓ Sahkan Ulang…]   |              | +----------------------------------+ |
+--------------------------------------+              | | Ada kesalahan pengisian?         | |
                                                      | | Ajukan pembukaan kunci ke Waka   | |
  (Catatan: Bila dibuka oleh Waka/Kepsek,             | | Kurikulum:                       | |
   kotak "Ada kesalahan pengisian?"                   | | [Jelaskan bagian yang salah... ] | |
   TIDAK DITAMPILKAN sama sekali.)                    | | [  Ajukan Koreksi ke Kurikulum ] | |
                                                      | +----------------------------------+ |
                                                      | REKAM PENGESAHAN (HANYA-BACA)        |
                                                      | ● Divalidasi · Drs. Hadi · 11.20     |
                                                      |   Hash: 9a4e12c08f11… [Salin]        |
                                                      | ● Disahkan · Budi Santoso · 10.12    |
                                                      |   Hash: 7f3a9c1e0b4d… [Salin]        |
                                                      +--------------------------------------+
```

### B5. Daftar Permintaan Koreksi Guru (`/corrections` — Tampilan Guru)
```
+--------------------------------------+
| Permintaan Koreksi Saya              |
| Diajukan kepada Waka Kurikulum       |
+--------------------------------------+
| +----------------------------------+ |
| | Gambar Teknik Mesin · X TM 1     | |
| | 8 Des 2026 · Jam ke-3 s/d 4      | |
| | [✓ Disetujui Kurikulum]          | |
| | Alasan: "Tertukar tulis materi"  | |
| | [    ✎ Buka & Revisi Jurnal    ] | |
| +----------------------------------+ |
| +----------------------------------+ |
| | Basis Data · XII RPL 1 · 9 Des   | |
| | [🕒 Menunggu Waka Kurikulum]     | |
| | Alasan: "Salah tulis nomor lab"  | |
| +----------------------------------+ |
+--------------------------------------+
```

---

## Kelompok C — Layar Waka Kurikulum & Kepala Sekolah (*Desktop-First 1280px*)

### C1. Dashboard Pimpinan (`/dashboard`)
```
+--------------+-----------------------------------------------------------------------+
| SIDEBAR      | Dashboard Pemantauan Jurnal            Tanggal: [09/12/2026] [Terapkan]|
| • Dashboard* | Semester Aktif: 2026/2027 · Ganjil (Hari Efektif)                     |
| • Validasi 12|                                                                       |
| • Semua      | +----------------+ +----------------+ +----------------+ +-----------+|
| • Kinerja    | |1. GURU MENGAJAR| |2. JURNAL TERISI| |3. KETERSEDIAAN | |4. SAH/VAL ||
| • Koreksi  2 | |     84,4%      | |     80,6%      | |     96,7%      | |   75,0%   ||
| • Log Audit  | | 38/45 terjadwal| | 58/72 blok     | | 174/180 jadwal | | 54/72 blok||
|              | +----------------+ +----------------+ +----------------+ +-----------+|
|              |                                                                       |
|              | [Total Hari Ini: 61] [Menunggu Validasi: 12] [Valid: 42] [Berhalangan:2]|
|              |                                                                       |
|              | +---------------------------------+ +-------------------------------+ |
|              | | 🛡 12 Jurnal Menunggu Validasi →| | 📥 2 Permintaan Koreksi Baru →| |
|              | +---------------------------------+ +-------------------------------+ |
|              |                                     (Kartu kanan HANYA untuk Waka)    |
|              |                                                                       |
|              | +---------------------------------+ +-------------------------------+ |
|              | | JADWAL TANPA GURU (6)           | | JURNAL BELUM DIISI HARI INI(14| |
|              | | • Jumat Jam 1-3 · X RPL 1       | | • Jam 5-6 · XI TKJ 1 · Hendra | |
|              | |   Dasar Pemrograman [TANPA GURU]| | • Jam 5-6 · X TM 2 · Yusuf H. | |
|              | +---------------------------------+ +-------------------------------+ |
+--------------+-----------------------------------------------------------------------+
```

### C2 & C3. Antrean Validasi (`/journals/validation`) & Detail Pantau (`/journals/{journal}`)
- **Lihat Mockup Hi-Fi:** [validation-queue.html](file:///d:/laragon/www/smkn4/docs/design/mockups/validation-queue.html) dan [sign-modal.html](file:///d:/laragon/www/smkn4/docs/design/mockups/sign-modal.html).
- Pada `/journals/{journal}` (C3), bila pimpinan membuka tautan langsung jurnal dari pencarian/log, tampilan identik dengan panel kanan baca-saja (*lencana "Mode Pemantauan"*, isi lengkap jurnal, timeline SHA-256, serta bilah tombol **Kembalikan…** dan **Validasi…** apabila statusnya `signed`).

### C4. Monitoring Kinerja Guru (`/monitoring/teachers`)
- **Lihat Mockup Hi-Fi:** [teacher-performance.html](file:///d:/laragon/www/smkn4/docs/design/mockups/teacher-performance.html) (tombol **Export Excel (.xlsx)** di kanan atas hanya muncul untuk `waka_kurikulum`, tersembunyi penuh untuk `kepsek`).

### C5. Kotak Masuk Permintaan Koreksi (`/corrections` — Waka vs Kepsek)
```
+--------------------------------------------------------------------------------------+
| Permintaan Koreksi Jurnal Pembelajaran                                               |
| Tab: [Menunggu Keputusan (2)]  [Disetujui (14)]  [Ditolak (1)]  [Semua (17)]         |
+--------------------------------------------------------------------------------------+
| JURNAL PEMBELAJARAN          | PENGAJU       | ALASAN KOREKSI    | STATUS   | AKSI   |
|------------------------------|---------------|-------------------|----------|--------|
| Gambar Teknik Mesin · X TM 1 | Budi Santoso  | "Tertukar menulis | [Menunggu| [Lihat]|
| 8 Des 2026 · Jam 3–4         | 9 Des 10.40   |  materi proyeksi" |          |[Setuju]|
|                              |               |                   |          |[Tolak] |
+--------------------------------------------------------------------------------------+
* Untuk Kepala Sekolah (`kepsek`): kolom AKSI hanya berisi tombol `[Lihat Jurnal]`
  (tombol `[Setuju]` dan `[Tolak]` disembunyikan sepenuhnya).
```

### C6. Log Pengesahan & Jejak Aktivitas (`/logs`)
```
+--------------------------------------------------------------------------------------+
| Log Pengesahan & Jejak Audit                                                         |
| Tab: [ 🔒 Signoff Logs (Nir-Ubah · SHA-256) ]   [ 📋 Activity Log Perubahan Data ]   |
+--------------------------------------------------------------------------------------+
| Filter: [Semua Aksi v] [Cari nama pengesah / ID jurnal…]  [Dari tgl] - [Sampai tgl]  |
|--------------------------------------------------------------------------------------|
| WAKTU (WIB)      | PENGESAH (PERAN)       | AKSI        | JURNAL  | SIDIK SHA-256    |
|------------------|------------------------|-------------|---------|------------------|
| 09 Des 11.20.04  | Drs. Hadi W. (Waka)    | [Divalidasi]| #104 ↗  | 9a4e12c08f11…[📋]|
| 09 Des 10.12.19  | Budi Santoso (Guru)    | [Disahkan]  | #104 ↗  | 7f3a9c1e0b4d…[📋]|
| 09 Des 09.50.41  | Dra. Ratna K. (Kepsek) | [Kembalikan]| #101 ↗  | 3c81ab04e229…[📋]|
|   └─ Catatan: "Lengkapi uraian kegiatan praktik jaringan."                           |
+--------------------------------------------------------------------------------------+
* Tanpa tombol edit atau hapus di mana pun; klik [📋] menyalin 64 karakter hash penuh.
```

---

## Kelompok D — Layar Admin (*Desktop 1280px*)

### D1. Pusat Master Data (`/admin/*`)
```
1) TAHUN AJARAN, SEMESTER, JURUSAN & HARI NON-EFEKTIF (/admin/academic)
+-----------------------------------------+ +------------------------------------------+
| TAHUN AJARAN & SEMESTER                 | | HARI NON-EFEKTIF (Libur/Ujian/Kegiatan)  |
| [+ Tambah Tahun Ajaran] [+ Semester]    | | Tanggal [17/08/2026] Jenis [Libur v]     |
| +-------------------------------------+ | | Ket. [Hari Kemerdekaan RI]   [+ Simpan]  |
| | 2026/2027 (13 Jul 26 – 25 Jun 27)   | | | ---------------------------------------- |
| | Status: [● TAHUN AJARAN AKTIF]      | | | • 17 Agu 2026 [Libur] Kemerdekaan [Hapus]|
| |  ├─ Ganjil [● SEMESTER AKTIF]       | | | • 14 Des 2026 [Ujian] PAS Ganjil  [Hapus]|
| |  └─ Genap  [Jadikan Semester Aktif] | | +------------------------------------------+
| +-------------------------------------+ | | PROGRAM KEAHLIAN / JURUSAN               |
| i Mengaktifkan satu item otomatis       | | Kode [TKJ] Nama [Teknik Komp...] [+Tambah|
|   menonaktifkan item lainnya.           | | • TKJ — Teknik Komputer & Jaringan       |
+-----------------------------------------+ +------------------------------------------+

2) JADWAL BLOK & UMPAN BALIK BENTROK (/admin/schedules)
+--------------------------------------------------------------------------------------+
| Tambah / Ubah Jadwal Blok                                                            |
| [x] GALAT MEMBLOKIR (Merah — penyimpanan ditolak):                                   |
|     "Bentrok jadwal guru: Budi Santoso sudah mengajar X TM 1 pada Senin jam ke-1–3." |
| [!] PERINGATAN RUANG (Kuning — tetap disimpan, non-blocking):                        |
|     "Peringatan ruangan: 'Lab Komputer 1' juga tercatat dipakai XI TKJ 3 jam ke-2–3."|
|--------------------------------------------------------------------------------------|
| Semester [2026/2027 Ganjil v] Rombel [XI TKJ 2 v] Mapel [Pemrograman Web v]          |
| Guru [ Kosong / Belum Ada Guru v ] Hari [Senin v] Jam [1]-[3] Waktu [07:00]-[09:15]  |
| Ruang (teks bebas) [Lab Komputer 1]                              [+ Simpan Jadwal]   |
+--------------------------------------------------------------------------------------+
| Filter: [Semester Aktif v] [Semua Rombel v] [ ] Hanya Jadwal Tanpa Guru (6)          |
| (Tabel jadwal dengan dropdown cepat penetapan Guru Pengampu & Ruang per baris)       |
+--------------------------------------------------------------------------------------+

3) DATA GURU (/admin/teachers), ROMBEL (/admin/class-groups), MAPEL (/admin/subjects), AKUN (/admin/users)
• Data Guru  : NIP, Nama, Email, HP, kolom Akun Terhubung + checkbox "Buat akun login
               otomatis" → lencana hijau "Otomatis mendapat peran Guru".
• Rombel     : Tahun Ajaran, Jurusan (kode + nama), Tingkat (10/11/12), Nama Rombel.
• Mapel      : Nama Mapel, Jurusan ("Semua Jurusan / Mapel Umum" bila kosong), Kelompok
               (Umum/Kejuruan/Pilihan/Mulok), Tingkat (10/11/12).
• Akun/Peran : Kolom "Peran Otomatis" (chip terkunci `guru` bila terhubung profil guru)
               dipisah jelas dari checkbox "Peran Struktural Manual" (`admin`,
               `waka_kurikulum`, `kepsek`) + sakelar `Akun Aktif`.
```

### D2. Wizard Import Excel 5 Tipe (`/admin/imports` & `/admin/imports/{batch}`)
- **Lihat Mockup Hi-Fi Pratinjau:** [import-preview.html](file:///d:/laragon/www/smkn4/docs/design/mockups/import-preview.html).
- **Layar Awal (`/admin/imports`):** Kartu unggah (pilih 1 dari 5 tipe: *Program Keahlian, Data Guru, Rombongan Belajar, Mata Pelajaran, Jadwal Blok*) berdampingan dengan **5 kartu Unduh Template `.xlsx`** (menampilkan daftar nama kolom wajib) dan tabel **Riwayat Batch Import**.

### D3. Pola Soft-Delete & Pemulihan Data Master (*Restore Pattern*)
```
+--------------------------------------------------------------------------------------+
| Data Guru                                                     [+ Tambah Guru Baru]   |
| Tab Status: [ Aktif (75) ]   [ Diarsipkan / Terhapus (3) ]                           |
+--------------------------------------------------------------------------------------+
| Saat tab "Diarsipkan" dipilih:                                                       |
| NIP                | NAMA GURU            | DIARSIPKAN PADA | AKSI                   |
| 197005111998021001 | Drs. Suharto (Purna) | 01 Agu 2026     | [↩ Pulihkan Data]      |
+--------------------------------------------------------------------------------------+
* Menghapus data master memunculkan konfirmasi: "Arsipkan data ini? Arsip jurnal lama
  yang terkait tetap tersimpan aman dan data dapat dipulihkan kapan saja."
```

---

## Kelompok E — Layar Backlog Terencana (*Planned Backlog Screens*)

### E1. Arsip Repository Jurnal Akhir Semester (`/journals/archive` — Waka & Kepsek)
```
+--------------------------------------------------------------------------------------+
| Arsip Repository Jurnal Pembelajaran        [Unduh Excel (.xlsx)] [Cetak Buku PDF]   |
+--------------------------------------------------------------------------------------+
| FILTER MULTI-KRITERIA:                                                               |
| Semester [2026/2027 Ganjil v]  Jurusan [Semua v]  Rombel [Semua v]  Mapel [Semua v]  |
| Guru [Semua Guru v]  Status [Divalidasi v]  Tanggal [13/07/26]-[23/12/26]            |
| Kata kunci materi/kegiatan [🔍 Contoh: mikrometer, normalisasi…       ] [Cari Arsip] |
+--------------------------------------------------------------------------------------+
| Menampilkan 1.248 jurnal · Halaman 1 dari 25                                         |
| TANGGAL | JAM  | ROMBEL   | MAPEL           | GURU          | MATERI      | STATUS   |
|---------|------|----------|-----------------|---------------|-------------|----------|
| 09 Des  | 5–6  | XII RPL1 | Basis Data      | Budi Santoso  | Normalisasi | [Valid]↗ |
| 09 Des  | 1–2  | XI TKJ 2 | Pemrograman Web | Siti Aminah   | Laravel MVC | [Valid]↗ |
+--------------------------------------------------------------------------------------+
```

### E2. Ubah Kata Sandi Mandiri (`/profile/password`) & Admin Reset Kata Sandi
```
UBAH KATA SANDI MANDIRI (Semua Peran)           MODAL RESET KATA SANDI (Admin di /admin/users)
+---------------------------------------+       +--------------------------------------------+
| Ubah Kata Sandi Akun Anda             |       | Reset Kata Sandi: Budi Santoso, S.Pd       |
| Kata sandi saat ini *  [••••••••••••] |       | Kata sandi sementara baru *                |
| Kata sandi baru *      [••••••••••••] |       | [ smkn4-7829               ] [Acak Sandi]  |
|   Minimal 8 karakter                  |       | i Sampaikan sandi ini secara langsung ke   |
| Ulangi sandi baru *    [••••••••••••] |       |   guru ybs dan minta segera menggantinya.  |
|           [ Simpan Kata Sandi Baru ]  |       |            [Batal] [Simpan Sandi Baru]     |
+---------------------------------------+       +--------------------------------------------+
```

### E3. Modal Edit Cepat Rombel, Mata Pelajaran & Tahun Ajaran/Semester
```
+----------------------------------------------------+
| Edit Mata Pelajaran                                |
| Nama Mata Pelajaran * [ Pemrograman Web          ] |
| Jurusan               [ TKJ — Teknik Komp…     v ] |
| Kelompok *            [ Kejuruan               v ] |
| Tingkat *             [ 11                     v ] |
| Status                [v] Mata pelajaran aktif     |
| i Perubahan nama berlaku ke depan; snapshot arsip  |
|   jurnal yang sudah disahkan tetap terjaga.        |
|                        [Batal] [Simpan Perubahan]  |
+----------------------------------------------------+
```

### E4. Aksi Cepat *"Tandai Guru Berhalangan"* untuk Waka pada Daftar Jurnal Belum Diisi
```
Pada kartu Dashboard / Daftar "Jurnal Belum Diisi Hari Ini" (khusus waka_kurikulum):
+----------------------------------------------------------------------------+
| Jam ke-5 s/d 6 · XI TKJ 1 — Administrasi Sistem Jaringan                   |
| Guru terjadwal: Hendra Gunawan, S.Kom · Belum ada jurnal                   |
|                                        [ Tandai Guru Berhalangan… ]        |
+----------------------------------------------------------------------------+
Klik membuka modal ringkas:
  Alasan ketidakhadiran * : (•) Sakit  ( ) Izin  ( ) Dinas  ( ) Tanpa keterangan
  Catatan Waka (wajib) *  : [ Guru konfirmasi rawat inap via telepon piket    ]
  -> Mencatat jurnal berstatus sesi `Guru Berhalangan` + `Divalidasi` beserta
     log pengesahan `sign_on_behalf` oleh Waka Kurikulum.
```
