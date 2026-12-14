# 04 — Alur Prototipe, Pemetaan Blade/Tailwind 4 & Uji Aksesibilitas/Usability (*Deliverables 5, 6, 7*)

---

## 1. Lima Alur Utama End-to-End (*Deliverable 5*)

### Alur 1 — Guru Mengisi & Mengesahkan Jurnal dari Dashboard (±60 Detik di Ponsel)
```mermaid
sequenceDiagram
    actor G as Guru (Ponsel 360px)
    participant D as /dashboard
    participant F as /journals/schedule/{id}
    participant M as Bottom Sheet "Sah"
    participant S as Server (DB + signoff_logs)

    G->>D: Buka aplikasi saat masuk kelas/bengkel
    D-->>G: Sorot kartu "Jam ke-5–6 · XII RPL 1 · Belum diisi"
    G->>F: Ketuk tombol utama "Isi Jurnal"
    F-->>G: Rombel/Mapel/Jam otomatis terisi, Guru="Anda" terkunci
    G->>F: Ketik Materi + Uraian Kegiatan (draf lokal tersimpan tiap 5 dtk)
    G->>M: Ketuk "Sahkan" di sticky bottom bar
    M-->>G: Tampilkan ringkasan + penjelasan bukti SHA-256 permanen
    G->>S: Ketuk "Ya, Sahkan Jurnal" (POST Simpan + Sign dalam transaksi)
    S-->>D: Redirect + Toast "Jurnal berhasil disahkan · Hash 7f3a9c…"
    D-->>G: Kartu berubah menjadi lencana biru [Disahkan]
```

### Alur 2 — Waka/Kepsek Mengembalikan Jurnal → Guru Merevisi & Mengesahkan Ulang
```mermaid
sequenceDiagram
    actor W as Waka / Kepsek (Laptop)
    participant Q as /journals/validation
    actor G as Guru (Ponsel)
    participant J as /journals/{id}

    W->>Q: Pilih baris jurnal (klik atau tombol J/K)
    Q-->>W: Panel kanan menampilkan isi lengkap & timeline SHA-256
    W->>Q: Klik "Kembalikan…" (atau tekan R) → Modal terbuka
    W->>Q: Isi catatan revisi wajib → Klik "Kembalikan ke Guru"
    Note over Q,J: Status = returned, signoff_logs mencatat action=return
    G->>J: Buka dashboard → ketuk banner kuning "1 jurnal dikembalikan"
    J-->>G: Tampilkan banner catatan Waka di atas form yang kini terbuka
    G->>J: Lengkapi isian → ketuk "Sahkan Ulang…" → konfirmasi modal
    Note over J,Q: Status = signed, signoff_logs mencatat action=resign, localStorage dibersihkan
```

### Alur 3 — Guru Menemukan Salah Isi pada Jurnal Tervalidasi → Ajukan Koreksi ke Kurikulum
```mermaid
flowchart LR
    A["Guru buka jurnalnya yang berstatus Divalidasi / Disahkan"] --> B["Isi alasan di panel 'Ajukan Koreksi ke Kurikulum'"]
    B --> C["POST /corrections → Status koreksi: Menunggu Kurikulum"]
    C --> D["Waka Kurikulum buka badge '2 Permintaan Koreksi' di Dashboard"]
    D --> E["Di /corrections, Waka tinjau konteks jurnal + alasan → Klik 'Setujui & Buka Kunci'"]
    E --> F["Jurnal otomatis berubah ke status 'Dikembalikan' dengan catatan persetujuan koreksi"]
    F --> G["Guru buka jurnal → perbaiki salah ketik → Sahkan Ulang (resign)"]
```

### Alur 4 — Waka Kurikulum Meninjau Tingkat Pengisian & Export Excel
1. Waka Kurikulum membuka **Kinerja Guru** (`/monitoring/teachers`).
2. Memilih chip cepat **Bulan ini** (atau mengisi tanggal *Dari* – *Sampai*) lalu menekan **Terapkan**; sistem menampilkan jumlah hari kerja efektif yang dihitung (mengabaikan akhir pekan & `holidays`).
3. Waka mengurutkan kolom **Tingkat pengisian** menaik untuk melihat guru dengan lencana merah **Rendah (< 50%)** dan kuning **Perhatian (50–79%)**, lengkap dengan baris **TOTAL** yang menempel di bawah.
4. Waka menekan tombol hijau **Export Excel (.xlsx)** (yang hanya dirender untuk `waka_kurikulum`) → browser langsung mengunduh `monitoring-kinerja-guru-2026-12-01_sd_2026-12-09.xlsx` berisi 2 sheet (*Rekap Kinerja Guru* + *Rincian Jurnal*).

### Alur 5 — Admin Mengunduh Template, Mengunggah, Memperbaiki Galat di Pratinjau & Konfirmasi
1. Admin membuka **Import Excel** (`/admin/imports`) dan mengunduh **Template Jadwal Blok (`.xlsx`)**.
2. Admin mengisi 48 baris jadwal di Excel lalu mengunggahnya (`POST /admin/imports/upload`).
3. Sistem memvalidasi ke tabel staging `import_batch_rows` dan mengarahkan ke tahap **3. Pratinjau** (`44 Valid`, `4 Galat`, `2 Peringatan Ruang`). Banner biru menegaskan: *"Konfirmasi tidak pernah menghapus data lama."*
4. Admin meninjau tab **Galat (4)** dengan pesan perbaikan per nomor baris Excel. Admin memilih salah satu jalur yang sama-sama aman:
   - **Jalur A (Bersih Total):** Klik *Batalkan import*, perbaiki 4 baris di Excel, unggah ulang hingga `0 Galat`, lalu klik **Konfirmasi & Simpan 48 Baris Valid**.
   - **Jalur B (Parsial Aman):** Klik **Konfirmasi & Simpan 44 Baris Valid** sekarang, lalu unggah file susulan berisi 4 baris yang sudah diperbaiki (karena sistem bersifat *upsert*).

---

## 2. Pemetaan Komponen ke Blade & Tailwind CSS 4 (*Deliverable 6*)

### 2.1 Blok `@theme` pada `resources/css/app.css`
Salin langsung ke `resources/css/app.css` (tanpa CDN, kompatibel penuh dengan `@tailwindcss/vite` v4 yang sudah terpasang di proyek):

```css
@import 'tailwindcss';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';

@theme {
    --font-sans: 'Instrument Sans', 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, sans-serif;

    --color-page: #FAF9F6;
    --color-surface: #FFFFFF;

    --color-n-50: #F4F2EE;
    --color-n-100: #EAE7E1;
    --color-n-200: #D9D5CC;
    --color-n-300: #BDB8AD;
    --color-n-400: #8F8A7F;
    --color-n-500: #5F5B52;
    --color-n-600: #4A473F;
    --color-n-700: #3A3833;
    --color-n-800: #262521;
    --color-n-900: #171613;

    --color-brand-50: #EEF3FB;
    --color-brand-100: #D9E4F7;
    --color-brand-200: #B3C8EE;
    --color-brand-500: #3A62BA;
    --color-brand-600: #2C4C99;
    --color-brand-700: #243D7B;
    --color-brand-800: #1E3262;
    --color-brand-900: #182850;

    --color-ok-50: #E8F5EC;
    --color-ok-100: #CDEBD6;
    --color-ok-700: #14663A;
    --color-ok-800: #0F4D2C;

    --color-warn-50: #FFF4DB;
    --color-warn-100: #FDE6B0;
    --color-warn-700: #8A4B08;
    --color-warn-800: #6B3A06;

    --color-danger-50: #FDECEC;
    --color-danger-100: #F9D3D3;
    --color-danger-600: #C42B2B;
    --color-danger-700: #A31F1F;
    --color-danger-800: #7F1818;

    --color-info-50: #E4F3F8;
    --color-info-100: #C4E4EF;
    --color-info-700: #0B627D;
    --color-info-800: #094D63;
}
```

### 2.2 Peta Komponen Blade Reusable (`resources/views/components/`)

| Komponen Blade | Props Utama | Pola Kelas Tailwind CSS 4 |
|---|---|---|
| `<x-icon name="shield-check" />` | `name`, `class` | Inline `<svg class="size-5 shrink-0 stroke-current" fill="none" stroke-width="1.8" aria-hidden="true">` (tanpa paket ikon eksternal) |
| `<x-status-badge :status="$journal?->status" />` | `status` (`null`, `draft`, `signed`, `validated`, `returned`) | `inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[13px] font-semibold` + pemetaan ikon & warna token (`bg-ok-100 text-ok-800`, dst.) |
| `<x-session-badge :status="$journal->session_status" :reason="$journal->absence_reason" />` | `status`, `reason` | `inline-flex items-center gap-1.5 rounded-full bg-surface border-[1.5px] px-2.5 py-0.5 text-[13px] font-semibold` (`border-n-400 text-n-700`, `border-brand-500 text-brand-800`, `border-danger-600 text-danger-700`) |
| `<x-locked-teacher :teacher="$teacher" :isSelf="true" />` | `teacher`, `isSelf` | `flex items-center gap-3 rounded-[10px] border-[1.5px] border-dashed border-n-400 bg-n-50 px-3.5 py-3` + pill `bg-brand-100 text-brand-800 text-xs font-bold` (**`🔒 Anda`**) |
| `<x-fill-rate :rate="$row['fill_rate']" />` | `rate` (`?float`) | `flex items-center gap-2.5 tabular-nums` + bar `h-2 flex-1 rounded-full bg-n-100` + label ikon (`Baik` `text-ok-700` / `Perhatian` `text-warn-700` / `Rendah` `text-danger-700`) |
| `<x-signoff-timeline :logs="$journal->signoffLogs" />` | `logs` | `<ol class="border-l-2 border-n-200 pl-4 space-y-3 text-sm">` + potongan `substr($log->content_hash, 0, 12)` dalam `<code class="font-mono text-xs bg-n-50 border border-n-200 rounded px-1.5 py-0.5">` + tombol `navigator.clipboard.writeText()` |
| `<x-confirm-modal />` | Dipicu via `data-confirm-*` | Mobile: `fixed inset-0 z-50 flex items-end md:items-center justify-center bg-n-900/55` dengan panel `w-full md:max-w-lg rounded-t-[22px] md:rounded-[20px] bg-surface p-5 shadow-xl` |
| `<x-app-shell>` | Mendeteksi `auth()->user()` | `@role('guru')` merender Topbar + `<x-guru-bottom-nav />` (`md:hidden`); `@hasanyrole('waka_kurikulum|kepsek|admin')` merender `xl:grid xl:grid-cols-[248px_1fr]` sidebar tetap + drawer mobile |
| `resources/views/errors/403.blade.php` & `404.blade.php` | `$exception` | Halaman mandiri menggunakan `@vite` dan menjelaskan peran pengguna aktif + tombol `min-h-11 bg-brand-700 text-white` kembali ke `/dashboard` |

### 2.3 Progressive Enhancement Ringan di `resources/js/app.js` (~80 Baris Vanilla JS)
1. **Draf Lokal Anti-Putus Sinyal (`[data-journal-autosave]`):** Menyimpan nilai `topic`, `activity`, `room`, `session_status`, dan field opsional ke `localStorage.setItem(key, JSON.stringify(...))` saat `input` (debounce 800 ms), memperbarui teks status `"Tersimpan di perangkat · HH.MM"`, mendeteksi event `online`/`offline` untuk menampilkan banner kuning tanpa sinyal, dan menghapus kunci `localStorage` ketika server mengembalikan flash sukses.
2. **Penjaga Hari Non-Kerja (`[data-holidays]`):** Membaca atribut `data-holidays='["2026-08-17", ...]'` pada `<input type="date">`; jika pengguna memilih Sabtu/Minggu atau tanggal di daftar libur, menampilkan pesan inline bahasa Indonesia sebelum form dikirim.
3. **Focus Trap & Pintasan Keyboard Antrean Validasi:** Di `/journals/validation` (saat fokus tidak berada di input teks), tombol `J`/`K` memindahkan baris aktif dan memuat pratinjau panel kanan, sedangkan `V` dan `R` memanggil `openConfirmModal(...)` lengkap dengan penguncian fokus (`Tab` / `Shift+Tab` / `Escape`).
4. **Anti Double-Submit:** Saat `<form>` lolos validasi dan mulai dikirim, tombol submit dikunci `disabled` + `aria-busy="true"` agar sinyal lambat di bengkel tidak memicu pengiriman ganda.

---

## 3. Daftar Periksa Aksesibilitas WCAG 2.2 AA & Rencana Uji Usability (*Deliverable 7*)

### 3.1 Checklist Kepatuhan WCAG 2.2 Level AA

- [x] **1.4.3 Contrast (Minimum) & 1.4.6:** Seluruh teks isi (`17,19 : 1`), teks sekunder `n-500` (`6,42 : 1` – `6,76 : 1`), tombol utama `brand-700` (`10,35 : 1`), dan keempat warna lencana status (`6,96 : 1` – `10,47 : 1`) melampaui ambang AA `4,5 : 1`.
- [x] **1.4.11 Non-Text Contrast:** Seluruh batas input form dan tombol outline menggunakan `--color-n-400` (`#8F8A7F` di atas putih = **`3,44 : 1`** ≥ `3,0 : 1`).
- [x] **1.4.1 Use of Color:** Tidak ada status jurnal, status sesi, galat validasi, maupun ambang persentase kinerja yang hanya mengandalkan warna — semuanya menyertakan **ikon berbeda + teks eksplisit** (*Baik / Perhatian / Rendah*, *Disahkan / Divalidasi / Dikembalikan*).
- [x] **2.5.8 Target Size (Minimum — Baru di WCAG 2.2):** Semua tombol, item bottom nav, segmen mode, header sortir, dan kotak centang memiliki area sentuh ≥ `44 × 44 px` di mobile (dan ≥ `34–40 px` dengan jarak aman di desktop; jauh di atas syarat minimum 24 px WCAG 2.2).
- [x] **2.4.7 Focus Visible & 2.4.11 Focus Not Obscured (WCAG 2.2):** Cincin fokus ganda putih + `brand-600` (`8,07 : 1`) tidak pernah dimatikan; `scroll-padding-bottom: 96px` memastikan elemen yang difokuskan tidak tertutup *sticky bottom bar* di ponsel.
- [x] **3.3.1 Error Identification & 3.3.3 Error Suggestion:** Ringkasan galat di bagian atas halaman (`role="alert"`) menaut langsung ke ID input yang salah; setiap input salah memiliki `aria-invalid="true"` dan `aria-describedby` dengan saran perbaikan dalam bahasa Indonesia yang sopan.
- [x] **1.3.1 Info & Relationships:** Tabel data memakai `<caption>`, `<th scope="col">`, dan `aria-sort`; field terkunci *Guru Pelaksana* memakai `role="group"` + `aria-labelledby`; tanggal & NIP menggunakan `tabular-nums`; `<html lang="id">` dipasang di seluruh halaman.
- [x] **3.3.7 Redundant Entry & 3.3.8 Accessible Authentication (WCAG 2.2):** Rombel, mapel, jam, waktu, ruang, dan identitas guru otomatis diisi dari jadwal & sesi login tanpa mengetik ulang; form login mendukung *paste* kata sandi & pengelola sandi browser tanpa teka-teki kognitif/CAPTCHA.

---

### 3.2 Rencana & Tugas Uji Usability (*5 Guru + 2 Pimpinan*)

#### Profil Partisipan
- **5 Guru (`G1`–`G5`):** Diuji menggunakan **ponsel pribadi mereka sendiri** sambil berdiri di ruang kelas/bengkel (minimal 2 guru berusia > 50 tahun / tingkat kenyamanan digital rendah-menengah, 2 guru kejuruan bengkel, 1 guru mapel umum).
- **2 Pimpinan (`L1` Waka Kurikulum, `L2` Kepala Sekolah):** Diuji menggunakan **laptop sekolah (1366×768 / 1280×800)** di meja kerja.

#### Daftar Tugas Uji (*Test Tasks*) & Metrik Keberhasilan

| Kode | Partisipan | Skenario Tugas (Dibacakan Fasilitator dalam Bahasa Sehari-hari) | Target Keberhasilan |
|---|---|---|---|
| **UT-G1** *(Kecepatan 60 Detik)* | 5 Guru | *"Bayangkan Bapak/Ibu baru masuk Lab Komputer 2 untuk mengajar Basis Data di XII RPL 1 jam ke-5. Silakan catat materi hari ini dan sahkan jurnalnya."* | **≥ 4 dari 5 guru** selesai sampai status *Disahkan* dalam **≤ 60 detik** tanpa salah pilih jadwal dan tanpa bertanya cara mengisi nama guru. |
| **UT-G2** *(Pemahaman Identitas & Sah)* | 5 Guru | *"Sebelum menekan tombol konfirmasi terakhir tadi, menurut Bapak/Ibu siapa yang tercatat sebagai pengajar dan apa yang terjadi bila jurnal sudah disahkan?"* | **5 dari 5 guru** memahami bahwa nama mereka otomatis terkunci (*"Anda"*) dan jurnal yang sudah disahkan tidak bisa diubah bebas. |
| **UT-G3** *(Jurnal Mandiri & Berhalangan)* | 5 Guru | *"Besok Bapak/Ibu ditugaskan dinas luar pada jam mengajar X TM 1. Coba catat keterangan berhalangan tersebut di aplikasi."* | **≥ 4 dari 5 guru** menemukan pilihan *Guru Berhalangan*, memilih alasan *Dinas*, dan berhasil mengesahkan tanpa kebingungan pada kolom Materi. |
| **UT-G4** *(Revisi & Ajukan Koreksi)* | 5 Guru | *(1)* *"Ada 1 jurnal Bapak/Ibu yang dikembalikan Waka. Temukan catatannya dan perbaiki."* *(2)* *"Sekarang buka jurnal pagi tadi yang sudah divalidasi; ternyata ada salah tulis topik. Apa yang Bapak/Ibu lakukan?"* | **≥ 4 dari 5 guru** langsung mengetuk banner kuning untuk revisi, serta menemukan panel *Ajukan Koreksi ke Kurikulum* pada jurnal tervalidasi dalam **≤ 30 detik**. |
| **UT-L1** *(Tinjau Cepat & Kembalikan)* | Waka & Kepsek (2) | *"Ada 12 jurnal baru yang menunggu pemeriksaan. Silakan validasi 2 jurnal yang sudah lengkap, dan kembalikan 1 jurnal yang uraian kegiatannya terlalu singkat."* | **2 dari 2 pimpinan** menyelesaikan ketiga keputusan dalam **≤ 90 detik** dari layar *split-view* tanpa tersesat dan berhasil mengisi catatan pengembalian wajib. |
| **UT-L2** *(Evaluasi Kinerja & Batas Peran)* | Waka & Kepsek (2) | *"Temukan siapa saja guru yang tingkat pengisian jurnalnya di bawah 50% bulan ini. Untuk Waka: unduh laporannya ke Excel dan putuskan 1 permintaan koreksi guru."* | **2 dari 2 pimpinan** mengidentifikasi 2 guru berstatus *Rendah* dalam **≤ 20 detik**; Waka berhasil mengunduh `.xlsx` & menyetujui koreksi; Kepsek memahami tampilan hanya-baca tanpa mencari tombol yang disembunyikan. |

#### Pertanyaan Observasi Pasca-Sesi (3 Menit)
1. Bagian mana yang terasa paling memperlambat Bapak/Ibu saat buru-buru masuk kelas?
2. Apakah ada istilah tombol atau status (*Draf, Disahkan, Divalidasi, Dikembalikan, Ajukan Koreksi*) yang maknanya kurang jelas?
3. Pada layar ponsel di dalam bengkel/kelas, apakah ukuran huruf dan tombol sudah nyaman ditekan dengan satu tangan?
