# ERD dan Skema Database: Repository Jurnal Pembelajaran Sekolah

Versi: 1.0 | Stack: Laravel + MySQL/PostgreSQL | Skala: 25 kelas, maks. 40 siswa/kelas, 8 jurusan, tingkat 10-11-12

---

## 1. Keputusan Desain yang Mendasari

| # | Keputusan | Dampak pada database |
|---|---|---|
| 1 | Absensi **per hari**, diisi guru jam ke-1 | `absensi_harian` (1 baris per kelas per hari) + `absensi_siswa` |
| 2 | Cek silang wali kelas **mingguan** | Tabel `rekap_mingguan` sebagai "wadah" pengesahan mingguan |
| 3 | Jurnal KBM **per sesi** (jam ke-, ruangan, guru, mapel, uraian) | `jurnal_kbm` terhubung ke `jadwal_pelajaran` |
| 4 | Paraf = tombol **Sahkan** + log akun | `log_pengesahan` bersifat append-only |
| 5 | Dokumen terkunci setelah disahkan | Kolom `status_dokumen` + `permintaan_koreksi` |
| 6 | Status kehadiran: Hadir, Izin, Sakit, Alpha | Enum `H`, `I`, `S`, `A` |
| 7 | Role via paket `spatie/laravel-permission` | Tabel role/permission tidak digambar, hanya dirujuk |

---

## 2. ERD Lengkap

> Diagram memakai sintaks Mermaid. Tampil otomatis di GitHub, GitLab, VS Code (ekstensi Markdown Preview Mermaid), Obsidian, dan Notion.

```mermaid
erDiagram
  users ||--o| guru : "akun"
  tahun_ajaran ||--o{ semester : "memiliki"
  tahun_ajaran ||--o{ kelas : "dibuka pada"
  jurusan ||--o{ kelas : "menaungi"
  guru ||--o{ kelas : "wali kelas"
  kelas ||--o{ keanggotaan_kelas : "berisi"
  siswa ||--o{ keanggotaan_kelas : "terdaftar"

  semester ||--o{ jadwal_pelajaran : "memuat"
  kelas ||--o{ jadwal_pelajaran : "dijadwalkan"
  jam_pelajaran ||--o{ jadwal_pelajaran : "menempati"
  mata_pelajaran ||--o{ jadwal_pelajaran : "diajarkan"
  guru ||--o{ jadwal_pelajaran : "mengajar"
  ruangan ||--o{ jadwal_pelajaran : "dipakai"
  semester ||--o{ hari_libur : "mencakup"

  kelas ||--o{ rekap_mingguan : "direkap"
  rekap_mingguan ||--o{ absensi_harian : "mengelompokkan"
  kelas ||--o{ absensi_harian : "diabsen"
  guru ||--o{ absensi_harian : "pengisi"
  absensi_harian ||--o{ absensi_siswa : "rincian"
  siswa ||--o{ absensi_siswa : "berstatus"

  jadwal_pelajaran ||--o{ jurnal_kbm : "terlaksana"
  guru ||--o{ jurnal_kbm : "pelaksana"
  ruangan ||--o{ jurnal_kbm : "lokasi aktual"

  users ||--o{ log_pengesahan : "mengesahkan"
  users ||--o{ permintaan_koreksi : "mengajukan"

  users {
    bigint id PK
    string name
    string email UK
    string password
    boolean is_active
    timestamp last_login_at
  }
  guru {
    bigint id PK
    bigint user_id FK
    string nip UK
    string nuptk
    string nama
    boolean is_active
  }
  tahun_ajaran {
    bigint id PK
    string nama "2026/2027"
    date tanggal_mulai
    date tanggal_selesai
    boolean is_aktif
  }
  semester {
    bigint id PK
    bigint tahun_ajaran_id FK
    string nama "Ganjil/Genap"
    date tanggal_mulai
    date tanggal_selesai
    boolean is_aktif
  }
  jurusan {
    bigint id PK
    string kode UK
    string nama
  }
  kelas {
    bigint id PK
    bigint tahun_ajaran_id FK
    bigint jurusan_id FK
    bigint wali_kelas_id FK
    tinyint tingkat "10/11/12"
    string rombel "1,2 atau A,B"
    string nama "X TKJ 1"
  }
  siswa {
    bigint id PK
    string nis UK
    string nisn UK
    string nama
    string jenis_kelamin
    string status "aktif/lulus/keluar"
  }
  keanggotaan_kelas {
    bigint id PK
    bigint siswa_id FK
    bigint kelas_id FK
    bigint tahun_ajaran_id FK
    tinyint no_absen
  }
  mata_pelajaran {
    bigint id PK
    string kode UK
    string nama
    string kelompok "umum/kejuruan"
  }
  ruangan {
    bigint id PK
    string kode UK
    string nama
    string jenis "kelas/lab/bengkel"
  }
  jam_pelajaran {
    bigint id PK
    tinyint hari "1-5"
    tinyint jam_ke
    time jam_mulai
    time jam_selesai
  }
  jadwal_pelajaran {
    bigint id PK
    bigint semester_id FK
    bigint kelas_id FK
    bigint jam_pelajaran_id FK
    bigint mata_pelajaran_id FK
    bigint guru_id FK
    bigint ruangan_id FK
    date berlaku_mulai
    date berlaku_sampai
  }
  hari_libur {
    bigint id PK
    bigint semester_id FK
    date tanggal
    string jenis "libur/ujian/kegiatan"
    string keterangan
  }
  rekap_mingguan {
    bigint id PK
    bigint kelas_id FK
    date tanggal_senin
    date tanggal_jumat
    string status "menunggu/disahkan/perlu_koreksi"
    bigint dicek_oleh FK
    timestamp dicek_at
    text catatan
  }
  absensi_harian {
    bigint id PK
    bigint kelas_id FK
    bigint rekap_mingguan_id FK
    bigint guru_pengisi_id FK
    date tanggal
    string status_dokumen "draft/disahkan_guru/final/dibuka_koreksi"
    timestamp disahkan_guru_at
    text catatan
  }
  absensi_siswa {
    bigint id PK
    bigint absensi_harian_id FK
    bigint siswa_id FK
    char status "H/I/S/A"
    string keterangan
  }
  jurnal_kbm {
    bigint id PK
    bigint jadwal_pelajaran_id FK
    bigint guru_pelaksana_id FK
    bigint ruangan_id FK
    date tanggal
    text uraian_kegiatan
    string status_sesi "berlangsung/kosong/diganti"
    string status_dokumen "draft/disahkan/dibuka_koreksi"
    timestamp disahkan_at
  }
  log_pengesahan {
    bigint id PK
    string jenis_dokumen "absensi_harian/rekap_mingguan/jurnal_kbm"
    bigint dokumen_id
    bigint user_id FK
    string nama_snapshot
    string peran
    string aksi "sahkan/cek_silang/minta_koreksi/sahkan_ulang/sahkan_atas_nama"
    string hash_isi
    string ip_address
    text keterangan
    timestamp waktu
  }
  permintaan_koreksi {
    bigint id PK
    string jenis_dokumen
    bigint dokumen_id
    bigint diajukan_oleh FK
    text alasan
    string status "menunggu/disetujui/ditolak"
    bigint diputuskan_oleh FK
    timestamp diputuskan_at
  }
```

**Catatan membaca diagram:**
- `log_pengesahan` dan `permintaan_koreksi` memakai **relasi polimorfik** (`jenis_dokumen` + `dokumen_id`) ke `absensi_harian`, `rekap_mingguan`, dan `jurnal_kbm`. Mermaid tidak dapat menggambar relasi polimorfik, jadi garisnya hanya ke `users`.
- Tabel role dan permission (`roles`, `permissions`, `model_has_roles`, dst.) dari `spatie/laravel-permission` tidak digambar.
- `activity_log` dari `spatie/laravel-activitylog` dipakai untuk jejak audit perubahan data umum, terpisah dari `log_pengesahan`.

---

## 3. Kamus Data per Kelompok

### 3.1 Akun dan Master Orang

| Tabel | Fungsi | Catatan |
|---|---|---|
| `users` | Akun login (Breeze/Starter Kit) | Satu akun per orang. Role lewat Spatie: `admin`, `guru`, `wali_kelas`, `waka`, `kepsek` |
| `guru` | Profil guru | `user_id` unik. Guru tanpa akun tidak dapat mengesahkan |
| `siswa` | Profil siswa | Siswa tidak perlu akun pada fase 1 |

### 3.2 Struktur Akademik

| Tabel | Fungsi | Catatan |
|---|---|---|
| `tahun_ajaran` | Contoh: 2026/2027 | Hanya satu yang `is_aktif` |
| `semester` | Ganjil / Genap | Menentukan rentang hari efektif |
| `jurusan` | 8 jurusan | Master sendiri agar mudah dilaporkan |
| `kelas` | 25 kelas per tahun ajaran | `tingkat` (10/11/12) + `jurusan_id` + `rombel`. Satu wali kelas per kelas |
| `keanggotaan_kelas` | Siswa di kelas pada tahun ajaran | Memungkinkan riwayat naik kelas tanpa menimpa data lama |
| `mata_pelajaran` | Daftar mapel | `kelompok` opsional (umum/kejuruan) |
| `ruangan` | Kelas, lab, bengkel | |
| `jam_pelajaran` | Jam ke-1 sampai ke-n | Ada kolom `hari` karena durasi Jumat sering berbeda |
| `hari_libur` | Libur, ujian, kegiatan sekolah | Dipakai untuk menonaktifkan absensi dan jurnal otomatis |

### 3.3 Jadwal

`jadwal_pelajaran` adalah jadwal tetap: **kelas + hari/jam + mapel + guru + ruangan**.

Kolom `berlaku_mulai` dan `berlaku_sampai` dipakai agar **jadwal tidak diedit langsung** bila berubah di tengah semester. Perubahan membuat baris baru dan menutup baris lama, sehingga jurnal lama tetap menunjuk ke jadwal yang benar.

### 3.4 Absensi

| Tabel | Fungsi |
|---|---|
| `absensi_harian` | Satu dokumen per kelas per hari. Menyimpan guru pengisi, status, dan waktu pengesahan guru |
| `absensi_siswa` | Satu baris per siswa per dokumen: `H`, `I`, `S`, atau `A` |
| `rekap_mingguan` | Satu baris per kelas per minggu (Senin-Jumat). Wadah untuk **cek silang wali kelas** |

Alur status `absensi_harian.status_dokumen`:

```
draft → disahkan_guru → final (setelah rekap mingguan disahkan wali kelas)
                 ↘ dibuka_koreksi → (diubah) → disahkan_guru
```

Alur status `rekap_mingguan.status`:

```
menunggu → disahkan
        ↘ perlu_koreksi → menunggu (setelah diperbaiki)
```

### 3.5 Jurnal KBM

`jurnal_kbm` mencatat pelaksanaan satu sesi pada satu tanggal.

| Kolom | Penjelasan |
|---|---|
| `jadwal_pelajaran_id` | Sumber jam ke-, kelas, mapel, guru rencana |
| `guru_pelaksana_id` | Guru yang benar-benar mengajar (berbeda dari jadwal bila ada guru pengganti) |
| `ruangan_id` | Ruangan aktual (bisa berbeda dari jadwal) |
| `uraian_kegiatan` | Isi utama yang ditulis guru |
| `status_sesi` | `berlangsung`, `kosong` (guru berhalangan), `diganti` |
| `status_dokumen` | `draft`, `disahkan`, `dibuka_koreksi` |

### 3.6 Legalisir dan Audit

**`log_pengesahan`** adalah inti bukti paraf digital.

| Kolom | Isi |
|---|---|
| `jenis_dokumen`, `dokumen_id` | Dokumen yang disahkan |
| `user_id`, `nama_snapshot`, `peran` | Akun pengesah, nama saat itu, peran saat itu |
| `aksi` | `sahkan`, `cek_silang`, `minta_koreksi`, `sahkan_ulang`, `sahkan_atas_nama` |
| `hash_isi` | Hash (misalnya SHA-256) dari isi dokumen saat disahkan, sebagai bukti isi tidak berubah |
| `ip_address`, `waktu` | Jejak teknis |
| `keterangan` | Wajib terisi untuk `sahkan_atas_nama` |

**`permintaan_koreksi`** mengatur pembukaan kunci dokumen: diajukan, diputuskan Waka, lalu dokumen dibuka sementara dan disahkan ulang.

---

## 4. Constraint dan Indeks Penting

| Tabel | Constraint / Indeks | Tujuan |
|---|---|---|
| `absensi_harian` | UNIQUE (`kelas_id`, `tanggal`) | Satu dokumen absensi per kelas per hari |
| `absensi_siswa` | UNIQUE (`absensi_harian_id`, `siswa_id`) | Satu status per siswa per hari |
| `absensi_siswa` | INDEX (`siswa_id`, `status`) | Hitung rekap izin dan alpha cepat |
| `keanggotaan_kelas` | UNIQUE (`siswa_id`, `tahun_ajaran_id`) | Satu siswa hanya di satu kelas per tahun ajaran |
| `jadwal_pelajaran` | UNIQUE (`semester_id`, `kelas_id`, `jam_pelajaran_id`, `berlaku_mulai`) | Tidak ada dua mapel di slot kelas yang sama |
| `jadwal_pelajaran` | Cek bentrok guru: (`guru_id`, `jam_pelajaran_id`) | Guru tidak mengajar di dua kelas pada jam sama |
| `jadwal_pelajaran` | Cek bentrok ruangan: (`ruangan_id`, `jam_pelajaran_id`) | Ruangan tidak dipakai dua kelas sekaligus |
| `jurnal_kbm` | UNIQUE (`jadwal_pelajaran_id`, `tanggal`) | Satu jurnal per sesi per tanggal |
| `rekap_mingguan` | UNIQUE (`kelas_id`, `tanggal_senin`) | Satu rekap per kelas per minggu |
| `hari_libur` | UNIQUE (`semester_id`, `tanggal`) | Tidak ada duplikasi libur |
| `log_pengesahan` | INDEX (`jenis_dokumen`, `dokumen_id`) | Lihat riwayat pengesahan satu dokumen |
| `log_pengesahan` | INDEX (`user_id`, `waktu`) | Lihat aktivitas satu pengesah |

> Cek bentrok guru dan ruangan tidak dapat murni dengan UNIQUE karena jadwal punya masa berlaku. Terapkan validasi di aplikasi (dalam transaksi), ditambah UNIQUE parsial atau exclusion constraint bila memakai PostgreSQL.

**Aturan keamanan log:**
- `log_pengesahan` **hanya INSERT**. Pada level database, cabut hak UPDATE dan DELETE dari user aplikasi.
- Pada Eloquent, model `LogPengesahan` mematikan `update`, `delete`, dan `timestamps` update (gunakan hanya `waktu`).

---

## 5. Logika Kunci yang Bergantung pada Database

### 5.1 Menentukan guru pengisi absensi (jam ke-1)

Untuk kelas K pada tanggal T:

1. Pastikan T bukan hari libur dan bukan akhir pekan.
2. Ambil `jadwal_pelajaran` kelas K pada hari T yang masih berlaku, urutkan menurut `jam_ke` terkecil.
3. Guru pada urutan pertama menjadi `guru_pengisi_id`.
4. Bila sesi tersebut berstatus `kosong` atau `diganti`, hak berpindah ke `guru_pelaksana_id` pengganti, atau ke guru jam berikutnya.

### 5.2 Rekap izin, sakit, alpha

```sql
-- Rekap mingguan satu kelas
SELECT s.id, s.nama,
       SUM(a.status = 'H') AS hadir,
       SUM(a.status = 'I') AS izin,
       SUM(a.status = 'S') AS sakit,
       SUM(a.status = 'A') AS alpha
FROM absensi_siswa a
JOIN absensi_harian h ON h.id = a.absensi_harian_id
JOIN siswa s ON s.id = a.siswa_id
WHERE h.kelas_id = :kelas
  AND h.tanggal BETWEEN :senin AND :jumat
GROUP BY s.id, s.nama
ORDER BY s.nama;
```

Rekap semester memakai query yang sama dengan rentang tanggal semester. Tidak perlu tabel rekap permanen, kecuali bila nanti dibutuhkan untuk performa (cukup 1.000 siswa, jadi query langsung sudah cepat).

### 5.3 Alur pengesahan dan penguncian

| Langkah | Perubahan data | Log |
|---|---|---|
| Guru menekan Sahkan (absensi) | `absensi_harian.status_dokumen = disahkan_guru`, isi `disahkan_guru_at` | `aksi = sahkan` |
| Guru menekan Sahkan (jurnal) | `jurnal_kbm.status_dokumen = disahkan`, isi `disahkan_at` | `aksi = sahkan` |
| Wali kelas mengesahkan rekap | `rekap_mingguan.status = disahkan`, seluruh `absensi_harian` minggu itu menjadi `final` | `aksi = cek_silang` |
| Wali kelas meminta koreksi | `rekap_mingguan.status = perlu_koreksi` | `aksi = minta_koreksi` |
| Koreksi disetujui Waka | dokumen menjadi `dibuka_koreksi` | tercatat di `permintaan_koreksi` |
| Guru mengesahkan ulang | status kembali ke `disahkan` | `aksi = sahkan_ulang` |

Semua langkah dijalankan dalam **satu transaksi database** bersama penulisan log.

---

## 6. Perkiraan Volume Data

| Tabel | Perhitungan | Per tahun ajaran |
|---|---|---|
| `siswa` | 25 kelas × 40 | sekitar 1.000 |
| `absensi_harian` | 25 kelas × ± 200 hari efektif | sekitar 5.000 |
| `absensi_siswa` | 1.000 siswa × 200 hari | sekitar 200.000 |
| `jurnal_kbm` | 25 kelas × ± 8 jam × 200 hari | sekitar 40.000 |
| `log_pengesahan` | absensi + jurnal + rekap mingguan | sekitar 50.000 |

Volume ini sangat ringan untuk MySQL/PostgreSQL tanpa partisi atau sharding.

---

## 7. Urutan Migration Laravel

Urutan agar foreign key tidak gagal:

1. `users` (bawaan starter kit), tabel Spatie permission
2. `tahun_ajaran`, `semester`, `jurusan`, `mata_pelajaran`, `ruangan`, `jam_pelajaran`
3. `guru` (FK ke `users`), `siswa`
4. `kelas` (FK ke `tahun_ajaran`, `jurusan`, `guru`)
5. `keanggotaan_kelas`
6. `hari_libur`, `jadwal_pelajaran`
7. `rekap_mingguan`, `absensi_harian`, `absensi_siswa`
8. `jurnal_kbm`
9. `permintaan_koreksi`, `log_pengesahan`

Usulan nama model Eloquent: `User`, `Guru`, `TahunAjaran`, `Semester`, `Jurusan`, `Kelas`, `Siswa`, `KeanggotaanKelas`, `MataPelajaran`, `Ruangan`, `JamPelajaran`, `JadwalPelajaran`, `HariLibur`, `RekapMingguan`, `AbsensiHarian`, `AbsensiSiswa`, `JurnalKbm`, `LogPengesahan`, `PermintaanKoreksi`.

> Laravel secara default menebak nama tabel bahasa Inggris plural. Untuk nama tabel Indonesia di atas, setel `protected $table` pada tiap model.

---

## 8. Hal yang Perlu Dikonfirmasi

1. **Satu mapel diajar oleh dua guru dalam satu sesi** (team teaching)? Jika ya, `jadwal_pelajaran.guru_id` perlu tabel pivot.
2. **Mapel berbeda per jurusan dan tingkat**? Jika perlu dilaporkan, tambahkan tabel `kurikulum` (jurusan + tingkat + mapel).
3. **Jam pelajaran sama untuk semua kelas**, atau ada kelas dengan pola jam berbeda?
4. **Siswa pindah kelas di tengah tahun**: apakah perlu riwayat per tanggal? Jika ya, `keanggotaan_kelas` perlu `berlaku_mulai` dan `berlaku_sampai`.
5. **Retensi arsip**: berapa tahun data dan log pengesahan harus disimpan?
