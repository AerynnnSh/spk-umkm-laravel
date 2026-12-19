# SPK UMKM Binaan — Penentuan Prioritas UMKM Binaan

Aplikasi web Sistem Pendukung Keputusan (SPK) untuk menentukan prioritas
UMKM Binaan berdasarkan 5 kriteria, memakai metode **AHP** (bobot kriteria)
dan **SAW** (ranking alternatif).

Dibangun dengan **Laravel 11** (PHP 8.2+) sebagai proyek ujian kelompok
**Kelompok 7, SPK Paralel E — UPN "Veteran" Jawa Timur**.

## Fitur

- **Dashboard** — KPI, komposisi status, Top 5 prioritas, dan gambaran
  hasil perhitungan. Kartu KPI, baris komposisi, dan Top 5 bisa diklik
  untuk melihat rinciannya.
- **Kriteria** — daftar 5 kriteria beserta bobot AHP dan sumber datanya.
- **Alternatif (UMKM)** — daftar 60 UMKM Binaan, lengkap dengan drill-down
  per UMKM (kontribusi tiap kriteria terhadap skor).
- **Matriks Keputusan** — nilai tiap UMKM pada tiap kriteria (60 x 5).
- **Perbandingan AHP** — matriks perbandingan berpasangan 5 x 5, lengkap
  dengan bobot hasil hitung dan Consistency Ratio (CR).
- **Perhitungan** — normalisasi SAW dan skor tiap alternatif, lengkap
  dengan heatmap kontribusi yang bisa diklik dan ekspor CSV.
- **Ranking** — peringkat akhir 60 UMKM, dari skor tertinggi ke terendah,
  lengkap dengan status Layak (skor ≥ 0,70) atau Perlu Pembinaan.
  Peringkat 1 adalah prioritas pertama untuk dibina.
- **Riwayat Periode** — history hasil perhitungan per tahun (setahun
  sekali): perbandingan antar periode, ranking lengkap tiap periode,
  dan pembuatan periode tahun baru (dengan opsi menyalin data periode
  sebelumnya sebagai titik awal).
- **Riwayat Aktivitas** — log perubahan data (khusus Admin): siapa
  mengubah apa, kapan, dan nilai lama → nilai baru, untuk semua fitur
  (Kriteria, Alternatif, Matriks, AHP, Bobot, Periode, User, Reset).
  Aksi borongan (simpan AHP, simpan matriks, salin periode, reset)
  tercatat sebagai satu baris ringkasan. Bisa difilter per fitur,
  aksi, dan periode.
- **Pengguna** — Admin dapat membuat dan menghapus akun pengguna.

## Periode (history tahunan)

Periode dibuat **setahun sekali**. Satu periode menyimpan data UMKM,
bobot AHP, dan ranking SAW-nya sendiri.

- **Periode aktif** adalah periode yang datanya tampil di semua halaman
  (Dashboard, Kriteria, Alternatif, Matriks, AHP, Perhitungan,
  Ranking). Nama periode aktif tampil di pojok kanan atas (chip
  "Periode 2026" di topbar).
- **Riwayat Periode** (menu Arsip di sidebar) menampilkan semua periode
  beserta ringkasannya — jumlah UMKM, rata-rata skor SAW, jumlah Layak,
  peringkat 1, dan CR AHP — dan ranking lengkap tiap periode (read-only).
- **Buat periode baru** (Admin, dari halaman Riwayat): isi tahun, lalu
  pilih "Salin dari periode" untuk menyalin seluruh data periode
  sebelumnya sebagai titik awal (data sumber tetap utuh), atau biarkan
  kosong untuk mulai dari nol. Centang "Jadikan periode aktif" bila
  periode baru langsung dipakai.
- **Ganti periode aktif** (Admin, tombol "Aktifkan" di Riwayat):
  semua halaman langsung menampilkan data periode itu. Data periode
  sebelumnya **tidak hilang** — tetap bisa dilihat di Riwayat.
- **Reset ke data awal** (tombol di halaman Kriteria) hanya mereset
  periode aktif; periode lain tidak berubah.
- **Perhitungan tetap dinamis**: bobot AHP dihitung dari matriks
  perbandingan, skor SAW dihitung dari bobot × nilai ternormalisasi —
  setiap perubahan (perbandingan, bobot, data UMKM) menghitung ulang
  ranking periode aktif saat itu juga, dan history periode lain tidak
  ikut berubah.

> **Database lama (sudah ada sebelum patch ini):** setelah menarik
> perubahan ini, jalankan `php artisan migrate` sekali. Migrasi baru
> membuat tabel `periodes`, menambahkan kolom `periode_id` ke 5 tabel
> domain, dan memasukkan seluruh data yang sudah ada ke **Periode
> 2026** (aktif) — tidak ada data yang berubah atau hilang. Bila
> database dibuat dengan impor `database/spk_umkm.sql`, jalankan juga
> `php artisan migrate` setelah impor (file SQL berisi skema lama).

| Peran | Yang bisa dilakukan |
|---|---|
| **Admin** | Semua: ubah bobot, CRUD UMKM dan kriteria, ubah nilai matriks, ubah perbandingan AHP, kelola pengguna, lihat semua halaman. |
| **Manager** | Hanya ubah perbandingan AHP (bobot, CR, dan ranking ikut dihitung ulang). Data UMKM dan bobot manual terkunci. |

## Keputusan penting

- **Login saja, tanpa sign-up.** Tidak ada registrasi publik. Akun hanya
  dibuat oleh Admin dari dalam dashboard (menu Pengguna), atau disiapkan
  langsung di database.
- **Tidak ada pemilih peran (role switcher) di halaman.** Peran mengikuti
  akun yang dipakai untuk login.

## Data

- 60 UMKM Binaan (A1–A60), 5 kriteria benefit:
  C1 Legalitas usaha, C2 Jumlah karyawan, C3 Pemasaran digital,
  C4 Rantai usaha, C5 Status nasabah BRI.
- Bobot AHP: C1 0,3390; C2 0,0867; C3 0,3390; C4 0,1671; C5 0,0681.
  Consistency Ratio (CR) **0,0335** (di bawah 0,10 — konsisten).
- Peringkat 1: **A19 Geprek Semangat — 0,9269**.
  Peringkat terakhir: A44 Toko AN — 0,1405.
- Catatan: total bobot tertulis 0,9999 karena pembulatan 4 desimal
  (nilai asli sebelum dibulatkan berjumlah 1,0000).

## Prasyarat

- **PHP 8.2** atau lebih baru — https://www.php.net/downloads
- **Composer** — https://getcomposer.org/download/
- **MySQL** — disarankan lewat **XAMPP** (https://www.apachefriends.org)
  atau **Laragon** (https://laragon.org). Pastikan service MySQL berjalan.
- Git (opsional, bila clone dari repository).

## Setup (Windows, langkah demi langkah)

Semua perintah di bawah dijalankan di terminal (Command Prompt / PowerShell)
dari folder proyek ini.

### 1. Masuk ke folder proyek

```bat
cd C:\laragon\www\spk-umkm-laravel
```

(Sesuaikan dengan lokasi folder proyek di laptop Anda.)

### 2. Instal dependensi PHP

```bat
composer install
```

### 3. Siapkan file environment

```bat
copy .env.example .env
```

### 4. Generate application key

```bat
php artisan key:generate
```

### 5. Siapkan database — PILIH SALAH SATU

**Opsi A — impor file SQL (paling cepat, tanpa migrate):**

Buat dulu databasenya, lalu impor:

```bat
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS spk_umkm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p spk_umkm < database\spk_umkm.sql
```

(Masukkan password MySQL saat diminta. Bila MySQL XAMPP tanpa password,
cukup tekan Enter.)

> Setelah impor, jalankan `php artisan migrate` sekali: migrasi baru
> menambahkan tabel `periodes` dan memasukkan data hasil impor ke
> Periode 2026 (aktif). Tanpa langkah ini, menu Riwayat Periode tidak
> bisa dibuka.
>
> File SQL tidak berisi tabel `migrations` (catatan migrasi Laravel),
> jadi `migrate` pertama akan gagal dengan "Table 'users' already
> exists". Isi dulu tabel itu lewat phpMyAdmin (tab SQL, database
> `spk_umkm`) — perintah ini hanya mencatat bahwa 8 migrasi lama
> sudah pernah jalan, data tidak disentuh:
>
> ```sql
> CREATE TABLE IF NOT EXISTS migrations (
>   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
>   migration VARCHAR(255) NOT NULL,
>   batch INT NOT NULL
> );
> INSERT INTO migrations (migration, batch) VALUES
> ('2026_11_29_000001_create_users_table', 1),
> ('2026_11_29_000002_create_kriterias_table', 1),
> ('2026_11_29_000003_create_alternatifs_table', 1),
> ('2026_11_29_000004_create_matriks_keputusan_table', 1),
> ('2026_11_29_000005_create_perbandingan_ahp_table', 1),
> ('2026_11_29_000006_create_hasil_perhitungans_table', 1),
> ('2026_11_29_000007_add_skala_penilaian_to_kriterias_table', 1),
> ('2026_11_29_000008_nasabah_string_on_alternatifs_table', 1);
> ```
>
> Setelah itu `php artisan migrate` hanya menjalankan migrasi baru
> (periode + log aktivitas).

**Opsi B — migrate + seed (cara Laravel biasa):**

```bat
php artisan migrate --seed
```

Kedua opsi menghasilkan data yang **sama persis**: 60 UMKM, 5 kriteria,
matriks 300 nilai, matriks AHP 5 x 5, CR 0,0335, dan peringkat 1
A19 Geprek Semangat 0,9269.

Pastikan isi `.env` cocok dengan MySQL Anda (default XAMPP/Laragon):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=spk_umkm
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Jalankan server

```bat
php artisan serve
```

### 7. Buka di browser

http://127.0.0.1:8000

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@spk.local | admin123 |
| Manager | manager@spk.local | manager123 |

> Peringatan: ini akun demo untuk ujian. Ganti password keduanya sebelum
> aplikasi dipakai untuk keperluan serius (login sebagai Admin, lalu ubah
> password dari menu Pengguna atau langsung di database).

## Cara tambah pengguna baru

1. Login sebagai **Admin**.
2. Buka menu **Pengguna**.
3. Klik **Tambah Pengguna**, isi nama, email, password, dan peran
   (Admin atau Manager), lalu simpan.
4. Pengguna baru langsung bisa login dengan email dan password tersebut.

## Struktur proyek (ringkas)

```
app/
  Http/Controllers/   Auth, Dashboard, Kriteria, Alternatif, Matriks,
                      Ahp, Perhitungan, Ranking, Periode,
                      ActivityLog, User
  Http/Middleware/    RoleMiddleware (pembatas peran Admin/Manager)
  Models/             User, Kriteria, Alternatif, MatriksKeputusan,
                      PerbandinganAhp, HasilPerhitungan, Periode,
                      ActivityLog
  Services/           SpkService (logika AHP + SAW)
bootstrap/app.php     Registrasi middleware alias 'role'
config/               app, database, session
database/
  migrations/         10 file migrasi (8 tabel domain: users, kriterias,
                      alternatifs, matriks_keputusan, perbandingan_ahp,
                      hasil_perhitungans, periodes, activity_logs)
  seeders/            Data 60 UMKM, 5 kriteria, matriks, AHP, ranking
  spk_umkm.sql        File SQL siap impor (sama dengan migrate --seed)
public/
  css/app.css         Tampilan (tanpa Vite/npm)
  js/app.js           Interaksi (tanpa Vite/npm)
  images/             Logo Rumah BUMN, BRI, UPN, dan foto hero
resources/views/      Blade: layouts, auth, dashboard, kriteria,
                      alternatif, matriks, ahp, perhitungan, ranking,
                      periode, aktivitas, users, partials, pagination
routes/web.php        Semua route (lihat daftar di bawah)
```

## Daftar route

- `/login` (GET/POST) dan `/logout` (POST) — autentikasi.
- `/` — dashboard (login wajib).
- `/kriteria`, `/alternatif`, `/matriks`, `/ahp`, `/perhitungan`,
  `/ranking` — halaman SPK (login wajib).
- `/alternatif/{id}` — detail satu UMKM (drill-down).
- `/perhitungan/export-csv` — unduh hasil perhitungan dalam format CSV.
- `/periode` — riwayat periode (history tahunan); `/periode/{id}` —
  rincian satu periode (read-only). Buat periode baru (POST `/periode`)
  dan aktifkan periode (POST `/periode/{id}/aktifkan`) khusus Admin.
- `/users` — kelola pengguna (khusus Admin).
- `/aktivitas` — riwayat aktivitas / log perubahan data (khusus Admin):
  filter per fitur, aksi, dan periode; 25 baris per halaman. Log mulai
  tercatat setelah migrasi `2026_12_02_000002` dijalankan — perubahan
  sebelum itu tidak tercatat.

Tidak ada route register/sign-up.

## Catatan desain

Tampilan memakai tema biru modern: sidebar kiri bergradasi biru berisi
menu Dashboard, alur perhitungan bernomor 1-6 (Kriteria sampai Ranking),
dan Kelola Pengguna (Admin); topbar berisi judul halaman dan CR AHP;
font Poppins (judul) dan Inter (teks); aksen emas hanya untuk peringkat 1.
Halaman login tanpa foto, dengan logo Rumah BUMN Sidoarjo dan BRI.
Tanpa footer; halaman login hanya berisi form login.
CSS/JS polos di folder `public/`, tanpa Vite dan tanpa npm.

## Troubleshooting

- **`No application encryption key has been specified`**
  Jalankan `php artisan key:generate`, lalu coba lagi.

- **Koneksi database ditolak (`Connection refused` / `Access denied`)**
  1. Pastikan MySQL sudah berjalan (di XAMPP: tombol Start pada modul
     MySQL di XAMPP Control Panel).
  2. Periksa isi `.env`: `DB_HOST`, `DB_PORT`, `DB_DATABASE`,
     `DB_USERNAME`, dan `DB_PASSWORD` harus cocok dengan MySQL Anda.
  3. Pastikan database `spk_umkm` sudah dibuat (lihat Opsi A langkah 5).

- **Port 8000 sudah dipakai**
  Jalankan server di port lain:
  ```bat
  php artisan serve --port=8001
  ```
  Lalu buka http://127.0.0.1:8001.

- **`composer` tidak dikenal**
  Instal Composer dari https://getcomposer.org/download/ dan tutup-buka
  ulang terminal setelah instalasi.

- **Halaman tampil tanpa CSS**
  Pastikan folder `public/css/app.css` ada dan server dijalankan dari
  folder proyek (bukan dari subfolder lain).
