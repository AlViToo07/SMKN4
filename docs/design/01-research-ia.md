# 01 — Asumsi, Riset UX & Arsitektur Informasi (IA)
**Produk:** SIMPJ — Repository Jurnal Pembelajaran SMKN 4  
**Fokus:** Arsip digital jurnal pembelajaran harian guru & dashboard pemantauan kinerja pengajaran bagi Waka Kurikulum dan Kepala Sekolah *(bukan sistem absensi siswa)*.

---

## 0. Asumsi Desain & Keputusan atas Ambiguitas Dokumen

Sebelum merancang layar, berikut daftar **asumsi eksplisit (`A1`–`A7`)** dan **titik ambiguitas yang ditandai (`F1`–`F6`)** dari kode saat ini serta dokumen `specs/`:

### 0.1 Asumsi yang Dipakai (`A1`–`A7`)
- **A1 — Konteks Perangkat Guru:** ≥ 80% pengisian jurnal dilakukan melalui ponsel Android layar 360–412 px dengan satu tangan saat guru baru masuk kelas, laboratorium komputer, atau bengkel praktik yang sinyalnya tidak stabil.
- **A2 — Konteks Perangkat Pimpinan & Admin:** Waka Kurikulum, Kepala Sekolah, dan Admin bekerja di meja menggunakan laptop layar 1280–1440 px, namun sesekali Kepala Sekolah membuka dashboard dari ponsel/tablet (768 px).
- **A3 — Satu Akun = Satu Peran Utama di Pilot Ini:** Di SMKN 4, akun struktural (`admin`, `waka_kurikulum`, `kepsek`) dipisahkan dari akun mengajar (`guru`). Bila di kemudian hari seorang Waka juga mengajar, sistem hanya mengaktifkan form isi jurnal jika akun tersebut memiliki relasi `Teacher` aktif + role `guru`.
- **A4 — Draf Otomatis Tanpa SPA (`localStorage`):** Karena aplikasi adalah Blade *server-rendered* tanpa SPA, fitur *"Draf otomatis / Tersimpan di perangkat"* menyimpan isi teks form ke `localStorage` per `(user_id, schedule_id|manual, date)` setiap 5 detik atau saat `input`. Pengiriman ke database server tetap terjadi secara eksplisit saat guru menekan **Simpan Draf** atau **Sahkan**.
- **A5 — Pemblokiran Hari Non-Kerja di Pemilih Tanggal:** Input tanggal mengecualikan Sabtu–Minggu dan daftar tanggal `holidays` semester aktif (dikirim sebagai JSON array ringan di HTML halaman form), disertai penjelasan bahasa Indonesia yang jelas apabila pengguna memilih tanggal non-efektif.
- **A6 — Jadwal Blok sebagai Acuan Sementara:** Tabel `schedules` tetap menjadi sumber daftar *"Jadwal Mengajar Saya"*, *"Jurnal Belum Diisi"*, dan penyebut (*Target Jadwal*) pada `/monitoring/teachers`, sembari guru tetap memiliki mode **Isi Manual** (`schedule_id = NULL`).
- **A7 — Tanpa Absensi & Tanpa Data Siswa:** Tidak ada satu pun layar, komponen, metrik, maupun kolom tabel yang memuat jumlah hadir siswa, NIS, daftar siswa, atau wali kelas.

### 0.2 Ambiguitas yang Ditandai & Keputusan Desain (`F1`–`F6`)
| Kode | Temuan / Ambiguitas pada Kode & Spesifikasi | Keputusan UI/UX yang Dikunci |
|---|---|---|
| **F1** | Aturan peran menyatakan **`admin` tidak boleh menyentuh jurnal sama sekali (tanpa menu, `403`)**, tetapi di `routes/web.php` saat ini `GET /journals` masih berada di bawah `auth` umum. | Di arsitektur navigasi, seluruh tautan `/journals*` dihapus dari DOM untuk `admin`, dan route `GET /journals`, `GET /journals/{journal}`, serta `GET /journals/schedule/{schedule}` wajib dipasangi middleware `role:guru\|waka_kurikulum\|kepsek` agar `admin` menerima halaman **403 Ramah**. |
| **F2** | `vite.config.js` saat ini memakai plugin `bunny('Instrument Sans')` yang mengunduh `.woff2` ke `public/build/assets/` saat waktu *build* (tanpa CDN saat *runtime*), tetapi butuh internet bila *build* dijalankan di mesin baru tanpa cache. | Desain sistem memakai skala tipografi **Plus Jakarta Sans / Inter** (atau Instrument Sans yang sudah terunduh) yang disimpan langsung sebagai file `.woff2` lokal di `resources/fonts/` dengan `@font-face` lokal di `resources/css/app.css` — 0 permintaan jaringan baik saat *build* maupun *runtime*. |
| **F3** | Bagaimana mendukung *batch-friendly validation* di `/journals/validation` tanpa risiko salah klik (*mis-click*)? | Kotak centang baris hanya mengizinkan aksi massal **Validasi N Jurnal…** yang selalu membuka modal konfirmasi berisi jumlah & daftar ringkas. Aksi **Kembalikan** dilarang massal karena wajib menyertakan catatan revisi spesifik per jurnal. Pintasan keyboard `V` dan `R` hanya membuka modal, tidak langsung menyimpan. |
| **F4** | Apakah guru boleh mengajukan koreksi saat jurnal baru berstatus `signed` (belum sempat divalidasi pimpinan) selain saat `validated`? | **Ya.** Begitu guru menekan **Sah** (`signed`), jurnal terkunci (*read-only*). Bila guru langsung menyadari salah ketik sebelum maupun sesudah divalidasi (`signed` atau `validated`), panel **Ajukan Koreksi ke Kurikulum** tersedia khusus bagi guru pembuat jurnal tersebut. |
| **F5** | Pada `/monitoring/teachers`, bila guru membuat jurnal mandiri di luar jadwal sehingga `Jurnal Terisi > Target Jadwal`, bagaimana tampilan persentasenya? | Rumus `DashboardKpiService` menggunakan `min(filled, expected) / expected * 100%` (maksimal `100%`) agar bar tidak meluap, sementara angka aktual `Terisi` tetap ditampilkan utuh disertai catatan kaki perhitungan di bawah tabel. |
| **F6** | Bagaimana bila guru berhalangan mendadak (mis. rawat inap) dan tidak bisa login untuk mengisi `Guru Berhalangan`, padahal `Guru Pelaksana Aktual` dikunci ke akun login (`CL-06`)? | Untuk alur normal, guru pengganti login dengan akunnya sendiri dan memilih `Digantikan` (`replaced`). Untuk kelas kosong tanpa pengganti, dirancang aksi backlog terpisah **Tandai Guru Berhalangan** khusus `waka_kurikulum` pada daftar *Jurnal Belum Diisi* (`OC-03`), sehingga form guru tetap murni terkunci pada akun sendiri. |

---

## 1. Ringkasan Riset UX (*Deliverable 1*)

### 1.1 Persona Pengguna (4 Peran Terpisah)

#### Persona 1 — Pak Budi Santoso, S.Pd (`guru`)
- **Profil:** Guru Produktif Teknik Pemesinan (48 tahun), mengajar di Bengkel TM 1 & ruang teori, memakai ponsel Android kelas menengah dengan ukuran teks sistem sedikit diperbesar.
- **Situasi Kerja:** Berdiri di depan mesin bubut saat siswa mulai masuk bengkel; tangan sering memegang modul/alat, sinyal seluler di dalam bengkel naik-turun, waktu luang sebelum mengajar hanya **±60 detik**.
- **Jobs-to-be-Done (JTBD):**
  1. *Saat bel jam pelajaran berbunyi*, saya ingin langsung mengetuk jadwal saya hari ini dan mengisi materi + kegiatan dalam hitungan detik, agar pembelajaran tidak tertunda.
  2. *Saat sinyal bengkel putus-nyambung*, saya ingin ketikan saya tidak hilang ketika halaman gagal terkirim.
  3. *Saat ada salah ketik pada jurnal yang terlanjur disahkan atau ada catatan pengembalian dari Waka*, saya ingin segera tahu bagian mana yang harus diperbaiki dan mengajukannya tanpa prosedur kertas.
- **Pain Points Utama:** Dropdown panjang berisi 75 nama guru (rawan salah pilih nama teman), form terlalu banyak kolom wajib, tombol kecil yang sulit ditekan satu tangan, dan istilah teknis yang membingungkan.

#### Persona 2 — Drs. Hadi Wijaya, M.Pd (`waka_kurikulum`)
- **Profil:** Wakil Kepala Sekolah Bidang Kurikulum (52 tahun), bekerja menggunakan laptop di ruang kurikulum.
- **Jobs-to-be-Done (JTBD):**
  1. *Setiap pagi & siang*, saya ingin melihat sekilas berapa guru terjadwal yang sudah mengajar dan siapa yang jurnalnya belum diisi.
  2. *Saat memeriksa puluhan jurnal yang masuk*, saya ingin membaca isi jurnal dan menekan Validasi atau Kembalikan tanpa bolak-balik membuka tab halaman baru.
  3. *Saat guru mengajukan pembukaan kunci jurnal karena salah isi*, saya ingin melihat alasan dan konteks jurnalnya lalu menyetujui/menolak dalam satu klik.
  4. *Setiap akhir minggu/bulan/semester*, saya ingin mengunduh laporan Excel kinerja pengisian jurnal seluruh guru untuk rapat evaluasi dan arsip kurikulum.
- **Pain Points Utama:** Harus klik *Buka → Kembali → Buka* untuk memvalidasi 30+ jurnal per hari, sulit membedakan guru yang patuh vs sering kosong, dan risiko salah klik tombol validasi tanpa konfirmasi.

#### Persona 3 — Dra. Ratna Kusuma, M.M. (`kepsek`)
- **Profil:** Kepala Sekolah (55 tahun), memantau keterlaksanaan KBM secara makro di laptop maupun tablet di sela rapat dinas.
- **Jobs-to-be-Done (JTBD):**
  1. *Dalam 30 detik membuka dashboard*, saya ingin mengetahui persentase keterlaksanaan pembelajaran hari ini dan ada tidaknya jadwal kelas yang belum memiliki guru pengampu.
  2. *Saat diperlukan*, saya ingin ikut memeriksa dan memvalidasi atau mengembalikan jurnal guru serta meninjau rekap kinerja per guru secara transparan.
- **Pain Points Utama:** Tampilan terlalu padat oleh tombol operasional kurikulum (seperti tombol putuskan koreksi atau export teknis) yang bukan kewenangannya.

#### Persona 4 — Rudi Hartono (`admin`)
- **Profil:** Staf Tata Usaha / Operator Akademik (31 tahun), terbiasa mengolah data master di Microsoft Excel pada PC meja.
- **Jobs-to-be-Done (JTBD):**
  1. *Setiap awal tahun ajaran/semester*, saya ingin mengunggah jadwal blok 36 rombel dan 75 guru dari Excel, melihat baris mana yang bentrok atau salah ketik sebelum disimpan, tanpa takut data lama terhapus.
  2. *Saat ada guru baru atau pergantian jabatan*, saya ingin menghubungkan akun login ke profil guru agar peran `guru` langsung aktif otomatis, atau mengatur peran `waka_kurikulum`/`kepsek`.
- **Pain Points Utama:** Pesan error import Excel yang kaku (JSON mentah tanpa penjelasan perbaikan), ketakutan import menimpa/menghapus data aktif, serta kebingungan membedakan bentrok jadwal yang memblokir vs peringatan pemakaian ruang bersama.

---

### 1.2 Tujuh Prinsip Desain ("Buku Jurnal Resmi yang Ramah Jempol")

1. **Aturan 60 Detik di Kelas:** Dari membuka aplikasi hingga menekan *Sahkan* pada jadwal hari ini maksimal memerlukan **2 ketukan navigasi dan 2 kolom ketik** (*Materi* & *Uraian Kegiatan*). Kolom opsional disembunyikan dalam lipatan (*progressive disclosure*).
2. **Satu Baris, Satu Status, Satu Aksi Utama:** Setiap kartu jadwal guru hanya menampilkan satu tombol aksi primer yang sesuai dengan siklus hidupnya (*Isi Jurnal* / *Lanjutkan* / *Revisi Jurnal* / *Lihat Jurnal*).
3. **Kejelasan Peran Tanpa Godaan Klik (*Hide, Never Disable*):** Menu, tombol, dan halaman di luar kewenangan peran **dihilangkan sepenuhnya dari antarmuka** (dan dijaga `403` di server), bukan ditampilkan abu-abu yang memancing kebingungan.
4. **Identitas & Pengesahan Berwibawa (*Official Record Feel*):** Field *Guru Pelaksana Aktual* terkunci jelas sebagai **"Anda"**, dan tindakan **Sah / Validasi / Kembalikan** selalu melewati dialog konfirmasi yang menjelaskan konsekuensi pencatatan permanen (nama, peran, IP, waktu, sidik SHA-256).
5. **Status Multi-Isyarat (*Never Color Alone*):** Setiap lencana status dan tingkat persentase pengisian selalu menggabungkan **ikon unik + label teks bahasa Indonesia + warna berkontras AA** (serta pembeda bentuk *filled* untuk status dokumen vs *outlined* untuk status sesi).
6. **Pemaaf terhadap Sinyal & Kesalahan Manusia:** Ketikan draf tersimpan otomatis di perangkat lokal; import Excel selalu melalui tahap pratinjau yang tidak merusak data lama; jurnal terkunci tetap punya jalur resmi *Ajukan Koreksi ke Kurikulum*.
7. **Kepadatan Adaptif (*Adaptive Density*):** Form satu kolom yang lega dengan target sentuh ≥ 44–48 px di ponsel untuk guru; tabel rapat bernomor *tabular* dengan panel samping (*split-view*) dan pintasan keyboard di desktop untuk pimpinan & admin.

---

## 2. Arsitektur Informasi (*Deliverable 2*)

### 2.1 Sitemap Lengkap SIMPJ

```mermaid
flowchart TD
    Root["/ (Redirect cerdas)"] --> Login["/login (Masuk Staf)"]
    Root --> App["Area Terautentikasi (is_active = true)"]

    App --> Dash["/dashboard (Beranda sesuai Peran)"]
    App --> Pwd["/profile/password (Ubah Kata Sandi — Backlog E2)"]
    App --> Err["Halaman Sistem: 403 Akses Dibatasi · 404 Tidak Ditemukan"]

    App --> J["Modul Jurnal Pembelajaran"]
    J --> JIdx["/journals (Daftar Jurnal & Jadwal Hari Ini)"]
    J --> JNew["/journals/create (Buat Jurnal Baru — Khusus Guru)"]
    J --> JSch["/journals/schedule/{schedule} (Isi/Buka dari Jadwal)"]
    J --> JShow["/journals/{journal} (Detail / Edit Draf / Pantau)"]
    J --> JVal["/journals/validation (Antrean Validasi — Waka & Kepsek)"]
    J --> JArc["/journals/archive (Arsip Repository Semester — Backlog E1)"]

    App --> M["Modul Pemantauan & Tata Kelola"]
    M --> MTeach["/monitoring/teachers (Kinerja Guru — Waka & Kepsek)"]
    M --> MExp["/monitoring/teachers/export (Unduh .xlsx — Khusus Waka)"]
    M --> Corr["/corrections (Permintaan Koreksi — Guru, Waka, Kepsek)"]
    M --> Logs["/logs (Log Pengesahan SHA-256 & Activity Log — Waka, Kepsek, Admin)"]

    App --> Adm["Modul Administrasi (/admin/* — Khusus Admin)"]
    Adm --> AAcad["/admin/academic (Tahun Ajaran, Semester, Jurusan, Hari Non-Efektif)"]
    Adm --> ATeach["/admin/teachers (Data Guru & Tautan Akun)"]
    Adm --> AClass["/admin/class-groups (Rombongan Belajar)"]
    Adm --> ASubj["/admin/subjects (Mata Pelajaran)"]
    Adm --> ASch["/admin/schedules (Jadwal Blok & Cek Bentrok)"]
    Adm --> AUser["/admin/users (Akun Staf, Peran Manual & Reset Sandi)"]
    Adm --> AImp["/admin/imports (Wizard Import Excel 5 Tipe & Template)"]
```

---

### 2.2 Peta Navigasi Berbasis Peran (*Role-Based Navigation Map*)

Semua elemen di luar tabel peran masing-masing **tidak dirender sama sekali di HTML** dan dilindungi `403` di server.

#### A. Header Global (Semua Peran setelah Login)
- **Kiri:** Identitas `S4 SIMPJ` (tautan ke `/dashboard`) + **Indikator Semester Aktif** berbentuk *chip* (`2026/2027 · Ganjil`; berubah menjadi chip peringatan kuning *"Semester aktif belum diatur"* bila kosong).
- **Kanan:** Nama pengguna + label peran yang ramah manusia (*Guru*, *Waka Kurikulum*, *Kepala Sekolah*, *Admin*) + menu avatar (*Ubah Kata Sandi*, *Keluar*).

#### B. Navigasi per Peran (Mobile `< 768px` vs Desktop `≥ 1280px`)

| Peran | Pola Mobile (`360px`) | Pola Desktop (`1280px`) | Item Menu Utama yang Ditampilkan (Urutan Tetap) | Item yang Disembunyikan & `403` |
|---|---|---|---|---|
| **1. `guru`** | **Bottom Navigation Bar (5 tab)** menempel di bawah layar + top bar ringkas | Top bar horizontal ringkas (tanpa sidebar penuh agar area baca lega) | 1. **Beranda** (`/dashboard`)<br>2. **Jurnal Saya** (`/journals`)<br>3. **+ Buat Baru** (`/journals/create` — tombol aksen tengah di mobile)<br>4. **Koreksi** (`/corrections` + lencana status)<br>5. **Akun** (Ubah Kata Sandi, Keluar) | Validasi Jurnal, Kinerja Guru, Export Excel, Arsip Global, Log Audit, seluruh `/admin/*` |
| **2. `waka_kurikulum`** | Top bar + **Slide-over Drawer** kiri | **Sidebar Kiri Tetap (248 px)** berkelompok | **Utama:** Dashboard (`/dashboard`)<br>**Jurnal:** Validasi Jurnal (`/journals/validation` + *badge* antrean), Semua Jurnal (`/journals`), *Arsip Jurnal (`/journals/archive` — backlog)*<br>**Pemantauan:** Kinerja Guru (`/monitoring/teachers` + tombol **Export Excel**), Permintaan Koreksi (`/corrections` + *badge* menunggu + aksi Setujui/Tolak), Log Audit (`/logs`) | Buat Jurnal Baru, Edit/Simpan/Sahkan Jurnal, seluruh `/admin/*` |
| **3. `kepsek`** | Top bar + **Slide-over Drawer** kiri | **Sidebar Kiri Tetap (248 px)** berkelompok | **Utama:** Dashboard (`/dashboard`)<br>**Jurnal:** Validasi Jurnal (`/journals/validation` + *badge* antrean), Semua Jurnal (`/journals`), *Arsip Jurnal (`/journals/archive` — backlog)*<br>**Pemantauan:** Kinerja Guru (`/monitoring/teachers` **tanpa** tombol Export Excel), Permintaan Koreksi (`/corrections` — **hanya-baca**), Log Audit (`/logs`) | Buat/Edit/Sahkan Jurnal, Tombol Export Excel Kinerja, Tombol Setujui/Tolak Koreksi, seluruh `/admin/*` |
| **4. `admin`** | Top bar + **Slide-over Drawer** kiri | **Sidebar Kiri Tetap (248 px)** berkelompok | **Utama:** Ringkasan (`/dashboard`)<br>**Data Master:** Tahun Ajaran & Libur (`/admin/academic`), Guru (`/admin/teachers`), Rombel (`/admin/class-groups`), Mata Pelajaran (`/admin/subjects`), Jadwal Blok (`/admin/schedules`)<br>**Sistem:** Akun & Peran (`/admin/users`), Import Excel (`/admin/imports`), Log Audit (`/logs`) | **Seluruh menu & halaman Jurnal** (`/journals*`), Validasi Jurnal, Kinerja Guru (`/monitoring/*`), Permintaan Koreksi (`/corrections*`) |

#### C. Perilaku Halaman 403 & 404 yang Ramah
- **403 (`Halaman Ini Bukan untuk Peran Anda`):** Tidak menampilkan kode galat server yang menakutkan. Menampilkan ikon gembok lembut, penjelasan polos sesuai konteks (contoh: *"Akun Anda masuk sebagai **Admin**. Pengisian dan pemeriksaan jurnal hanya dilakukan oleh Guru, Waka Kurikulum, atau Kepala Sekolah."*), serta satu tombol utama **Kembali ke Beranda Saya** (`/dashboard`).
- **404 (`Halaman Tidak Ditemukan`):** Menjelaskan bahwa alamat mungkin salah ketik atau fitur sudah tidak digunakan, disertai tombol **Kembali ke Beranda**.
