# 02 — Sistem Desain (*Deliverable 3*)
**Produk:** SIMPJ — Repository Jurnal Pembelajaran SMKN 4  
**Arah Visual:** *"Reliable Logbook"* — tenang, resmi namun hangat (kertas buku jurnal krem-hangat `#FAF9F6` dengan tinta biru tua institusional `#243D7B`), hirarki tajam, tanpa dekorasi berlebih, 100% terverifikasi kontras **WCAG 2.2 AA/AAA**.

---

## 1. Design Tokens (Siap Pakai untuk Tailwind CSS 4 `@theme`)

### 1.1 Palet Warna & Rasio Kontras Terverifikasi

Menggunakan **1 warna merek utama (`brand` — Biru Buku Induk)**, **1 skala netral hangat (`n` — Kertas & Tinta)**, dan **4 warna semantik (`ok`, `warn`, `danger`, `info`)**.

| Token Tailwind (`@theme`) | Nilai Hex | Peruntukan Utama | Pasangan Teks / Latar & Kontras Terukur |
|---|---|---|---|
| `--color-page` | `#FAF9F6` | Latar halaman utama (kertas hangat, mengurangi silau di bengkel/layar) | `--color-n-900` di atas `page` = **17,19 : 1 (AAA)** |
| `--color-surface` | `#FFFFFF` | Permukaan kartu, tabel, input, modal, top bar | `--color-n-700` di atas `surface` = **11,71 : 1 (AAA)** |
| `--color-n-50` .. `--color-n-100` | `#F4F2EE` / `#EAE7E1` | Header tabel, latar field terkunci, lencana *Draf* | `--color-n-700` di atas `n-50` = **10,47 : 1 (AAA)** |
| `--color-n-200` .. `--color-n-300` | `#D9D5CC` / `#BDB8AD` | Garis pemisah kartu & baris tabel (dekoratif/struktural) | Jangan dipakai untuk batas input interaktif |
| `--color-n-400` | `#8F8A7F` | **Batas input form & tombol outline** (wajib lolos non-text 3:1) | Di atas `#FFFFFF` = **3,44 : 1 (Lolos AA 1.4.11)** |
| `--color-n-500` | `#5F5B52` | Teks sekunder, petunjuk (*hint*), metadata NIP/waktu, placeholder | Di atas `#FFFFFF` = **6,76 : 1 (AA)**; di atas `page` = **6,42 : 1 (AA)** |
| `--color-n-700` / `--color-n-900` | `#3A3833` / `#171613` | Teks isi utama & judul | **11,71 : 1** s/d **17,19 : 1 (AAA)** |
| `--color-brand-50` / `brand-100` | `#EEF3FB` / `#D9E4F7` | Sorotan baris terpilih, chip semester aktif, lencana *"Anda"* | `brand-700` di atas `brand-50` = **9,29 : 1 (AAA)** |
| `--color-brand-600` | `#2C4C99` | Cincin fokus keyboard (`:focus-visible`) & batas input aktif | Di atas `#FFFFFF` = **8,07 : 1 (AAA)** |
| `--color-brand-700` / `brand-800` | `#243D7B` / `#1E3262` | **Tombol utama (*Primary*)**, tautan teks, aksen aktif | `#FFFFFF` di atas `brand-700` = **10,35 : 1 (AAA)** |
| `--color-brand-900` | `#182850` | Latar sidebar desktop pimpinan & admin | Teks `#E8EDF8` di atas `brand-900` > **11 : 1 (AAA)** |
| `--color-ok-50` / `ok-100` / `ok-700` / `ok-800` | `#E8F5EC` / `#CDEBD6` / `#14663A` / `#0F4D2C` | Status **Divalidasi**, tingkat pengisian **Baik (≥ 80%)**, tombol Validasi/Export | `ok-800` di atas `ok-100` = **7,77 : 1 (AAA)**; `#FFF` di atas `ok-700` = **7,02 : 1 (AAA)** |
| `--color-warn-50` / `warn-100` / `warn-700` / `warn-800` | `#FFF4DB` / `#FDE6B0` / `#8A4B08` / `#6B3A06` | Status **Dikembalikan**, banner revisi, peringatan ruang, tingkat **50–79%** | `warn-800` di atas `warn-100` = **7,67 : 1 (AAA)**; `#FFF` di atas `warn-700` = **6,79 : 1 (AA)** |
| `--color-danger-50` / `danger-100` / `danger-600` / `danger-700` / `danger-800` | `#FDECEC` / `#F9D3D3` / `#C42B2B` / `#A31F1F` / `#7F1818` | Galat validasi form, bentrok jadwal blok, baris error import, tingkat **< 50%** | `danger-700` di atas `danger-50` = **6,63 : 1 (AA)**; `#FFF` di atas `danger-700` = **7,57 : 1 (AAA)** |
| `--color-info-50` / `info-100` / `info-700` / `info-800` | `#E4F3F8` / `#C4E4EF` / `#0B627D` / `#094D63` | Status **Disahkan** (menunggu validasi), banner jaminan audit/upsert | `info-800` di atas `info-100` = **6,96 : 1 (AA)** |

> **Catatan Mode Gelap (Opsional):** Variabel permukaan dapat dipetakan ulang pada `@media (prefers-color-scheme: dark)` (`--color-page: #121316`, `--color-surface: #1B1D22`, `--color-n-900: #F3F2EE`), namun **tema terang (`Light Theme`) dikunci sebagai default wajib** karena keterbacaan jauh lebih baik di bawah cahaya lampu bengkel/luar ruang dan selaras dengan dokumen administrasi sekolah.

---

### 1.2 Tipografi (Self-Hosted Tanpa CDN Runtime)

- **Keluarga Huruf:** `Plus Jakarta Sans` atau `Inter` (atau `Instrument Sans` lokal yang sudah dibundel di `public/build/assets/`), disimpan sebagai `.woff2` lokal (`400`, `500`, `600`, `700`) dengan fallback `system-ui, -apple-system, "Segoe UI", sans-serif`.
- **Angka:** Semua kolom jam, NIP, persentase, hash, dan tabel menggunakan `font-variant-numeric: tabular-nums` (`tabular-nums` di Tailwind) agar lurus vertikal saat dipindai cepat.
- **Aturan Anti-Zoom iOS/Android:** Ukuran font pada seluruh `<input>`, `<select>`, dan `<textarea>` di layar `< 768px` **wajib `16px` (`text-base`)** agar browser ponsel tidak melakukan *auto-zoom* yang merusak tata letak saat guru mengetik.

| Token Peran Teks | Mobile (`360px`) | Desktop (`1280px`) | Tebal & Penggunaan |
|---|---|---|---|
| `display-kpi` | `26px / 32px` | `30px / 36px` | `700` · Angka utama pada kartu KPI |
| `page-title` (`h1`) | `20px / 28px` | `24px / 32px` | `700` · Judul halaman utama |
| `section-title` (`h2`) | `18px / 26px` | `18px / 26px` | `700` · Judul seksi / nama mata pelajaran di kartu guru |
| `body` | `16px / 24px` | `14px / 20px` | `400–500` · Isi form mobile (16px), sel tabel desktop (14px) |
| `label` | `14px / 20px` | `14px / 20px` | `600` · Label input form & tombol |
| `caption` / `meta` | `12px / 16px` | `12px / 16px` | `500–600` · NIP, timestamp, potongan hash, header kolom tabel (`UPPERCASE`) |

---

### 1.3 Spasi, Radius, Bayangan & Breakpoints

- **Skala Spasi (basis 4 px):** `4` (`p-1`), `8` (`p-2`), `12` (`p-3`), `16` (`p-4` — padding halaman mobile & kartu), `20` (`p-5`), `24` (`p-6` — jarak seksi desktop), `28–32` (`p-7`/`p-8` — padding konten desktop).
- **Radius Sudut:** `--radius-sm: 6px` (chip kecil/hash), `--radius-md: 10px` (input & tombol), `--radius-lg: 14px` (kartu & pembungkus tabel), `--radius-xl: 20px` (modal & bottom sheet), `--radius-full: 9999px` (status pill & avatar).
- **Bayangan & Fokus:**
  - `--shadow-card`: `0 1px 2px rgb(23 22 19 / 0.06), 0 1px 1px rgb(23 22 19 / 0.04)` (tipis, mengandalkan border `1px solid n-200`).
  - `--shadow-pop`: `0 12px 32px -8px rgb(23 22 19 / 0.22), 0 2px 6px rgb(23 22 19 / 0.08)` (modal, bottom sheet, toast).
  - **Cincin Fokus (`focus-visible`):** cincin ganda `0 0 0 3px #FFFFFF, 0 0 0 5px #2C4C99` — terlihat jelas baik di atas latar terang maupun di atas sidebar biru gelap.
- **Breakpoints:**
  - **`360px` (default mobile-first):** 1 kolom, bottom nav 5 item (untuk `guru`) atau top drawer, sticky bottom action bar pada form, tabel berubah menjadi tumpukan kartu.
  - **`768px` (`md:`):** Grid KPI 2 kolom, form dalam kartu terpusat `max-w-2xl`, tabel ringkas mulai ditampilkan dengan scroll horizontal aman.
  - **`1280px` (`xl:`):** App shell `248px` sidebar tetap + area kerja utama, grid KPI 4 kolom, *split-view* antrean validasi (`list 52%` + `sticky detail panel 48%`).

---

## 2. Spesifikasi Komponen & Keadaan (*Component States*)

### 2.1 Tombol (*Buttons*)
- **Ukuran Sentuh:** Mobile `min-h-11` (`44px`, penuh `w-full` pada kartu jadwal); Desktop `min-h-10` (`40px`) atau `min-h-9` (`36px`) untuk aksi baris tabel.
- **Varian:**
  1. **Primary (`brand-700` teks putih):** *Isi Jurnal*, *Lanjutkan*, *Sahkan*, *Terapkan*, *Konfirmasi & Simpan*.
  2. **Secondary (`surface` border `n-400` teks `brand-700`):** *Simpan Draf*, *Lihat Jurnal*, *Periksa Kembali*, *Unduh Template*.
  3. **Success (`ok-700` teks putih):** *Validasi…*, *Export Excel (.xlsx)*, *Setujui*.
  4. **Warning (`warn-700` teks putih):** *Revisi Jurnal*, *Kembalikan ke Guru*.
  5. **Danger Outline (`surface` border `danger-600` teks `danger-700`):** *Kembalikan…*, *Tolak Permintaan*, *Hapus*.
  6. **Ghost (tanpa border, hover `n-100`):** *Batal*, tombol salin hash, ikon kembali.
- **7 State Wajib:** `default` · `hover` (gelap 1 tingkat) · `focus-visible` (cincin ganda `brand-600`) · `active` (`translate-y-px`) · `disabled` (`bg-n-100 text-n-500 cursor-not-allowed`, hanya untuk submit yang sedang berjalan — **bukan** untuk pembatasan peran) · `loading` (spinner SVG inline + teks *"Menyimpan…"* + `aria-busy="true"` untuk mencegah klik ganda saat sinyal lambat).

### 2.2 Sistem Lencana Status (*Dual-Track Status Badge System*)
Untuk mematuhi WCAG 1.4.1 (*Use of Color*) dan membedakan **status dokumen** dari **status pelaksanaan sesi** dalam sekali pandang:
- **Jalur 1 — Status Siklus Hidup Jurnal (Bentuk Pill Berisi / *Filled*):**
  | Kode DB | Label UI | Ikon Wajib | Warna (`bg` / `text`) | Garis Tepi Kartu Mobile |
  |---|---|---|---|---|
  | *(belum ada baris)* | **Belum diisi** | `clock` (jam) | `#FFFFFF` + border putus `n-400` / `n-700` | `n-400` (+ cincin biru bila jadwal berikutnya) |
  | `draft` | **Draf** | `pencil` (pensil) | `n-100` / `n-700` | `n-500` |
  | `signed` | **Disahkan** | `doc-check` (dokumen centang) | `info-100` / `info-800` | `info-700` |
  | `validated` | **Divalidasi** | `shield-check` (perisai centang) | `ok-100` / `ok-800` | `ok-700` |
  | `returned` | **Dikembalikan** | `uturn` (panah balik) | `warn-100` / `warn-800` | `warn-700` |

- **Jalur 2 — Status Pelaksanaan Sesi (Bentuk Pill Garis Tepi / *Outlined* latar putih):**
  | Kode DB | Label UI | Ikon Wajib | Border & Teks |
  |---|---|---|---|
  | `held` | **Terlaksana** | `check-circle` | Border `n-400`, teks `n-700` |
  | `replaced` | **Digantikan** | `swap` (panah tukar) | Border `brand-500`, teks `brand-800` |
  | `teacher_absent` | **Guru Berhalangan · {Alasan}** | `user-minus` | Border `danger-600`, teks `danger-700` |

- **Jalur 3 — Status Permintaan Koreksi & Baris Import:**
  - Koreksi: `pending` (**Menunggu Kurikulum** · ikon jam · `warn`), `approved` (**Disetujui** · ikon centang · `ok`), `rejected` (**Ditolak** · ikon silang · `danger`).
  - Import: `valid` (**Valid** · ikon centang · `ok`), `error` (**Galat** · ikon silang · `danger`).

### 2.3 Input Form & Komponen Khusus Domain
1. **Text Input / Select / Textarea:** Tinggi `48px` di mobile (`40px` di desktop), border `1.5px solid n-400`, label selalu di atas input (tidak pernah *floating label*), tanda wajib `<span class="req">*</span>` disertai keterangan di awal form. State error: latar `danger-50`, border `danger-600`, `aria-invalid="true"`, pesan galat di bawah kolom dengan ikon `x-circle` (`aria-describedby`).
2. **Komponen Terkunci *"Guru Pelaksana Aktual = Anda"*:**
   - Bukan `<input disabled>` abu-abu pucat yang sulit dibaca, melainkan kartu identitas khusus berlatar `n-50` dengan border putus `1.5px dashed n-400`, menampilkan avatar inisial + **Nama Lengkap** + **NIP** + pill biru **`🔒 Anda`**, disertai teks bantu: *"Terisi otomatis dari akun Anda dan tidak dapat diubah."*
3. **Segmented Mode Switch (`Dari Jadwal` | `Isi Manual`):** Dua tombol `min-h-11` berdampingan dengan `aria-pressed="true|false"` untuk mengganti mode pembuatan jurnal tanpa memuat ulang halaman.
4. **Collapsible Optional Details (`<details class="disc">`):** Memanfaatkan elemen HTML asli `<details><summary>` (bekerja bahkan bila JS lambat/mati!) untuk menyembunyikan 4 kolom opsional (*Metode, Tujuan, Media/Sumber, Catatan Tambahan*).
5. **Conditional Field Highlight:** Saat *Status Sesi* diubah ke `Guru Berhalangan`, blok **Alasan Berhalangan** muncul dengan latar lembut `warn-50` agar guru langsung menyadari adanya kolom wajib baru, sementara tanda `*` pada *Materi* dan *Uraian Kegiatan* berubah menjadi label `(Opsional bila berhalangan)`.

### 2.4 Tabel Data & Visualisasi Tingkat Pengisian (`Fill-Rate`)
- **Header & Footer Menempel (*Sticky*):** `<thead>` menempel di atas saat digulir; baris `<tfoot>` (**TOTAL**) pada `/monitoring/teachers` menempel di bawah dengan border atas `2px`.
- **Pengurutan Kolom:** Tombol `<button class="th-sort">` di dalam `<th scope="col">` dengan atribut `aria-sort="ascending|descending|none"`.
- **Visualisasi Tingkat Pengisian (3 Isyarat Sekaligus):**
  - Progress bar lebar `80–100px` + angka persentase rata kanan (`95,0%`) + lencana teks berikon:
    - `≥ 80%`: hijau `ok-700` + ikon `check-circle` + kata **Baik**
    - `50–79%`: kuning-cokelat `warn-700` + ikon `warn` + kata **Perhatian**
    - `< 50%`: merah `danger-700` + ikon `x-circle` + kata **Rendah**
    - Target `0`: teks netral *Tanpa jadwal*

### 2.5 Modal Konfirmasi Pengesahan ("Sah") & Tata Kelola
- **Responsif:** Tampil sebagai **Bottom Sheet** di mobile (`< 768px`, mudah dijangkau jempol) dan **Centered Dialog** (`max-w-lg`) di desktop.
- **Aksesibilitas Modal:** `role="dialog"`, `aria-modal="true"`, `aria-labelledby`, fokus otomatis diarahkan ke dialog saat terbuka, jebakan fokus (*focus trap*), tombol `Esc` menutup modal, dan fokus dikembalikan ke tombol pemicu saat ditutup.
- **Isi Wajib Modal "Sah":** Ringkasan `Rombel · Mapel · Tanggal · Materi · Status Sesi` + kotak pengungkapan audit (*nama pengesah, peran, alamat IP, waktu server, dan sidik digital SHA-256 yang bersifat permanen*) + input catatan opsional + tombol **Ya, Sahkan Jurnal** & **Periksa Kembali**.

### 2.6 Timeline Audit Nir-Ubah (*Append-Only Audit Trail*)
- Ditampilkan sebagai daftar berurutan `<ol class="tl">` dengan garis vertikal kiri: **Aksi** (*Disahkan / Dikembalikan / Disahkan Ulang / Divalidasi*), **Nama Snapshot & Peran**, **Tanggal & Jam WIB**, catatan (bila ada), serta potongan 12 karakter pertama **hash SHA-256** dalam font monospace (`7f3a9c1e0b4d…`) dilengkapi tombol **Salin Hash Lengkap**. Tidak pernah memiliki tombol ubah atau hapus.

### 2.7 Banner, Toast, Empty State & Stepper
- **Banner Kontekstual (4 varian):** `bn-warn` (catatan pengembalian jurnal oleh Waka/Kepsek, peringatan ruang jadwal bersama, mode tanpa koneksi), `bn-danger` (ringkasan galat validasi form di bagian atas, bentrok jadwal rombel/guru yang memblokir), `bn-info` (jaminan *non-destructive upsert* pada import Excel & penjelasan bukti SHA-256), `bn-ok` (status jurnal telah tervalidasi).
- **Toast:** Muncul di kanan-bawah desktop / atas-bawah mobile selama 5 detik (`role="status" aria-live="polite"`), tidak menutupi tombol aksi utama, menampilkan konfirmasi singkat + potongan hash saat selesai mengesahkan.
- **Stepper Import 4 Tahap:** `1. Unggah` → `2. Validasi` → `3. Pratinjau` (`aria-current="step"`) → `4. Konfirmasi`, lengkap dengan ikon centang pada tahap yang telah dilalui.
- **Empty State:** Selalu menjawab 3 hal dalam 2 kalimat: *(1) Apa yang kosong, (2) Mengapa kosong (mis. hari libur kemerdekaan / semua jurnal sudah divalidasi), dan (3) Satu tombol tindakan berikutnya bila relevan.*
