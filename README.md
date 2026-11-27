# NemuKos (`nemukos1`)

Platform pencarian dan penyewaan kamar kos untuk pelajar/mahasiswa di sekitar **Universitas Bangka Belitung (UBB)** berbasis PHP dan MySQL, dilengkapi pemetaan spasial, perhitungan jarak otomatis ke kampus, sinkronisasi stok kamar real-time, serta sistem pembayaran rekening bersama (rekber).

## Struktur Repositori

Seluruh berkas aplikasi berada di direktori utama repositori [`fazifernaz/nemukos1`](https://github.com/fazifernaz/nemukos1):

- `index.php` — Halaman utama katalog, pencarian nama/lokasi kos, serta filter kategori, area, harga, jarak, dan fasilitas.
- `detail.php` — Halaman detail informasi kos, galeri foto, fasilitas, tata tertib, peta interaktif Leaflet dengan rute menuju UBB, serta form pemesanan.
- `checkout.php` — Halaman konfirmasi tanggal masuk, durasi sewa, pemilihan metode pembayaran rekber, serta pencatatan transaksi otomatis.
- `payment.php` — Halaman simulasi gateway pembayaran dan pembuatan kode kuitansi resmi (`NMK-REC-...`).
- `receipt.php` — Halaman cetak bukti pembayaran/kuitansi resmi transaksi yang telah lunas.
- `dashboard.php` & `profile.php` — Halaman manajemen pesanan aktif, riwayat penyewaan, konfirmasi check-in, pembatalan/berhenti dini, serta pengaturan profil mahasiswa.
- `dashboard_seller.php`, `profile_seller.php`, `add_kos.php`, & `edit_kos.php` — Portal mitra pemilik kos untuk menambah, mengubah, memantau status validasi admin, dan mengelola ketersediaan kamar.
- `login.php`, `register.php`, `logout.php`, & `auth.js` — Modul autentikasi peran ganda (`student` dan `seller`) dengan proteksi anti-spam.
- `koneksi.php` — Konfigurasi koneksi PDO ke database MySQL `db_nemukos1`.
- `uploads/` — Direktori penyimpanan foto properti kos yang diunggah oleh pemilik kos.

## Prasyarat

- **Laragon** (disarankan) atau web server lokal lain dengan **PHP 8.0 atau lebih baru** (diuji pada PHP 8.3).
- **MySQL 8.0 atau lebih baru** (diuji pada MySQL 8.4; mendukung tipe data spasial `POINT`, fungsi `ST_Distance_Sphere`, dan SQL `VIEW`).
- Koneksi internet aktif saat membuka web di browser untuk memuat pustaka **Tailwind CSS (CDN)**, **Font Awesome**, **Leaflet.js**, **Cloudflare Turnstile**, serta layanan rute **OSRM**.

## Menyiapkan Database

1. Jalankan layanan **Apache** dan **MySQL** melalui **Laragon**.
2. Buka **phpMyAdmin** melalui alamat `http://localhost/phpmyadmin`.
3. Buat database baru dengan nama `db_nemukos1` menggunakan collation `utf8mb4_unicode_ci`.
4. Pilih database `db_nemukos1`, buka tab **Import**, lalu pilih file dump SQL (`db_nemukos1.sql`) dan klik **Import / Go**.
5. Pastikan kredensial di dalam `koneksi.php` sudah sesuai dengan konfigurasi MySQL lokal Anda:
   - **Host:** `localhost`
   - **Database:** `db_nemukos1`
   - **Username:** `root`
   - **Password:** *(kosong)*

> **Catatan:** Impor file `.sql` hanya dilakukan pada database baru agar data akun, properti kos, dan riwayat transaksi yang sudah berjalan tidak tertimpa.

### Skema Tabel & Data Spasial

Database `db_nemukos1` terdiri dari 6 tabel utama dan 1 SQL view:

| Objek Database | Jenis | Keterangan |
| --- | --- | --- |
| `users` | Tabel | Data akun pengguna dengan peran `student` (mahasiswa), `seller` (pemilik kos), dan `admin`. |
| `kos` | Tabel | Data properti kos, harga bulanan, stok kamar (`total_rooms`, `available_rooms`), status validasi (`Pending`, `Approved`, `Rejected`), dan titik koordinat spasial (`POINT`). |
| `campus_info` | Tabel | Titik koordinat referensi kampus **Universitas Bangka Belitung (UBB)** untuk kalkulasi jarak. |
| `bookings` | Tabel | Data transaksi pemesanan sewa, durasi, total tagihan, status hunian, dan status dana rekber (`Pending`, `Released`, `Refunded`). |
| `payments` | Tabel | Riwayat metode pembayaran (`QRIS`, `GoPay`, `DANA`, `ShopeePay`, `Transfer Bank / VA`), status pelunasan, dan nomor kuitansi. |
| `reviews` | Tabel | Ulasan dan rating penghuni untuk setiap properti kos. |
| `view_kos_lengkap` | View | Menggabungkan data kos tervalidasi (`Approved`), mengekstrak koordinat `lat`/`lng`, menghitung jarak ke UBB (`distance_km`) secara otomatis, serta merangkum rata-rata rating. |

### Cakupan Wilayah Kos

| Area Lokasi | Kategori Kos | Keterangan |
| --- | --- | --- |
| **Balun Ijuk** | Putra, Putri, Campur | Kawasan sekitar gerbang utama dan lingkungan kampus UBB |
| **Pagarawan** | Putra, Putri, Campur | Kawasan hunian mahasiswa di jalur lintas Merawang – Pagarawan |

## Menjalankan Aplikasi

1. Kloning atau salin seluruh isi repositori ke dalam direktori root web server Laragon dengan nama folder `nemukos1`:
   ```powershell
   cd C:\laragon\www
   git clone https://github.com/fazifernaz/nemukos1.git
   ```
2. Pastikan folder `uploads/` memiliki izin tulis agar fitur tambah dan edit foto properti kos berjalan normal.
3. Pastikan **Apache** dan **MySQL** di Laragon berstatus aktif (*Started*).
4. Buka browser dan akses aplikasi melalui:
   ```text
   http://localhost/nemukos1/
   ```

## Fitur

- **Pengunjung & Mahasiswa (`student`):**
  - Pencarian kos secara langsung dan penyaringan berdasarkan lokasi (`Balun Ijuk`, `Pagarawan`), rentang harga, tipe kos (`Putra`, `Putri`, `Campur`), jarak ke kampus, serta kelengkapan fasilitas.
  - Visualisasi rute perjalanan dari lokasi kos ke kampus Universitas Bangka Belitung menggunakan peta interaktif.
  - Pemesanan kamar dengan validasi satu sewa aktif per akun mahasiswa, rincian biaya sewa + biaya layanan admin `Rp 3.000`, pembayaran rekber, cetak kuitansi resmi, serta fitur konfirmasi masuk kos atau pembatalan.
- **Pemilik Kos / Mitra (`seller`):**
  - Pendaftaran akun mitra dan pengelolaan daftar unit kos beserta unggahan foto utama dan foto pendukung.
  - Pemantauan status kelayakan properti (`Pending`, `Approved`, `Rejected`) serta jumlah kamar tersedia secara real-time.
- **Otomatisasi Sistem:**
  - Ketersediaan kamar (`available_rooms`) berkurang otomatis saat pesanan dibuat dan kembali bertambah saat pesanan dibatalkan atau masa sewa diakhiri.
  - Pencatatan otomatis `user_id` pembeli pada setiap transaksi di tabel `bookings`.

## Pemeriksaan

- Pastikan SQL view `view_kos_lengkap` di database `db_nemukos1` dapat diakses tanpa galat agar jarak otomatis ke UBB (`distance_km`) tampil pada kartu kos di `index.php` maupun `detail.php`.
- Lakukan uji alur penyewaan dari halaman `detail.php` hingga `payment.php` dan `receipt.php` untuk memastikan status pembayaran berubah menjadi `Paid` dan nomor kuitansi tercetak dengan benar.