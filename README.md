# NemuKos (`nemukos1`)

Platform pencarian, pemesanan, dan penyewaan kamar kos khusus mahasiswa di sekitar **Universitas Bangka Belitung (UBB)** area **Balun Ijuk** dan **Pagarawan**. Dibangun menggunakan PHP (PDO) dan MySQL dengan fitur pemetaan spasial interaktif, perhitungan jarak otomatis ke kampus, sinkronisasi stok kamar real-time, serta sistem pembayaran rekening bersama (**NemuPay Rekber**).

---

## Prasyarat

- Apache 2.4.68
- MySQL 8.4.3 atau lebih baru (mendukung SRID 4326 dan collation MySQL 8).
- Mailpit 1.22.3
- Pastikan Koneksi internet aktif saat membuka web di browser untuk memuat pustaka **Tailwind CSS (CDN)**, **Font Awesome**, **Leaflet.js**, **Cloudflare Turnstile**, serta layanan rute **OSRM**.

---

## 1. Unduh & Pasang Laragon

Sebelum menyiapkan database dan menjalankan proyek, pastikan lingkungan server lokal sudah terpasang:

1. Unduh **Laragon** versi terbaru (disarankan edisi *Full* agar sudah mencakup Apache, PHP, MySQL, dan phpMyAdmin) melalui situs resminya:  
   👉 **[Download Laragon Official](https://laragon.org/download)**
2. Jalankan installer Laragon dan ikuti petunjuk instalasi hingga selesai (lokasi instalasi standar berada di `C:\laragon`).
3. Buka aplikasi **Laragon**, lalu klik tombol **Start All** hingga layanan **Apache** dan **MySQL** berstatus aktif (*Running*).

---

## 2. Siapkan & Pasang Database (`db_nemukos1`)

1. Download Database final beserta data venue awal tersedia di **(https://github.com/fazifernaz/nemukos1/blob/main/Database/db_nemukos1%20(16).sql)** di repositori GitHub ini, lalu unduh file SQL (`db_nemukos1.sql`) ke komputer Anda.
2. Pada aplikasi **Laragon**, klik tombol **Database** (atau buka browser dan akses `http://localhost/phpmyadmin`).
3. Masuk ke phpMyAdmin menggunakan kredensial bawaan Laragon:
   * **Username:** `root`
   * **Password:** *(kosongkan)*
4. Klik menu **New** (Baru) di panel sebelah kiri, masukkan nama database persis seperti berikut:
   ```text
   db_nemukos1
   ```
   Pilih collation `utf8mb4_unicode_ci`, lalu klik tombol **Create** (Buat).
5. Pastikan database `db_nemukos1` sudah terpilih, buka tab **Import** di menu bagian atas.
6. Klik **Choose File**, pilih file `db_nemukos1.sql` yang sudah Anda unduh dari folder **[`Database`](https://github.com/fazifernaz/nemukos1/tree/main/Database)**, lalu gulir ke bawah dan klik **Import / Go**.
7. Tunggu hingga muncul notifikasi hijau bahwa seluruh tabel (`users`, `kos`, `campus_info`, `bookings`, `payments`, `reviews`) dan view (`view_kos_lengkap`) berhasil diimpor.

> **Catatan:** Impor file `.sql` hanya dilakukan pada database yang baru dibuat agar data akun, properti kos, dan riwayat transaksi tidak tertimpa.



## 3. Siapkan Folder Proyek & Jalankan Aplikasi

Setelah database `db_nemukos1` siap, ikuti langkah berikut untuk memasang file kode/codingan aplikasi:

1. Buka **File Explorer** di Windows dan arahkan ke direktori web root Laragon:
   ```text
   This PC > Windows (C:) > laragon > www
   ```
2. Buat folder baru di dalam `C:\laragon\www\` dengan nama **`nemukos1`** (sehingga path lengkapnya menjadi `C:\laragon\www\nemukos1`).
3. Kembali ke halaman utama repositori **[`fazifernaz/nemukos1`](https://github.com/fazifernaz/nemukos1)**, klik tombol hijau **`<> Code`** lalu klik logo **Download**, notes: download semua file (meliputi:
   * Folder `uploads/`
   * `index.php`, `detail.php`, `checkout.php`, `payment.php`, `receipt.php`
   * `dashboard.php`, `profile.php`
   * `dashboard_seller.php`, `profile_seller.php`, `add_kos.php`, `edit_kos.php`
   * `login.php`, `register.php`, `logout.php`, `auth.js`, dan `koneksi.php`) kecuali folder database
4. Teruntuk tutorial download folder uploads, silahkan klik folder uploads>klik add files via upload (tepatnya berada di bawah tulisan "nemukos1/uploads">klik "browse file" dipojok kanan atas dikit>klik code>pilih download zip
5. Setelah selesai mendownload semua file dan folder codingan tadi pindahkan file dan folder codingan aplikasi nya ke `C:\laragon\www\nemukos1` KECUALI folder `Database`**,, notes: sebelum memindahkan folder "uploads" harap di unzip terlebih dahulu
6. Kemudian lakukan start pada apk Laragon agar bisa mengakses web tersebut
7. Buka browser Anda dan akses aplikasi melalui alamat:
   ```text
   http://localhost/nemukos1/
   ```

---

## Fitur Utama Marketplace Kos (`NemuKos`)

### 1. Autentikasi Peran Ganda & Keamanan (`login.php`, `register.php`, `auth.js`)
* **Pemisahan Peran (`student` & `seller`):** Pengguna dapat masuk atau mendaftar sebagai **Pembeli Kos (Mahasiswa)** maupun **Pemilik Kos (Mitra)** dengan pengalihan halaman dashboard dan profil yang terpisah otomatis.
* **Proteksi Anti-Spam:** Dilengkapi validasi token sisi klien (`secure_js_token`), *honeypot field*, serta widget **Cloudflare Turnstile** pada form masuk dan pendaftaran.

### 2. Eksplorasi Katalog & Pemetaan Spasial (`index.php`, `detail.php`)
* **Pencarian & Penyaringan Real-Time:** Pencarian langsung nama kos serta filter berdasarkan kawasan (**Balun Ijuk** dan **Pagarawan**), rentang harga, jenis penghuni (**Putra**, **Putri**, **Campur**), jarak ke kampus UBB (`0–4 Km`), serta kelengkapan fasilitas (`AC`, `Wi-Fi`, `KM Dalam`, `Parkir`, `Kasur`, `Lemari`, `TV`, `Kompor`).
* **Peta Interaktif & Rute Kampus UBB:** Menampilkan titik lokasi properti kos, titik referensi kampus UBB dari tabel `campus_info`, serta garis rute perjalanan otomatis menggunakan **Leaflet.js** dan **OSRM**.
* **Detail Properti Lengkap:** Galeri foto utama dan pendukung, informasi ketersediaan kamar real-time, tata tertib kos, ulasan penghuni, serta kalkulasi tarif otomatis untuk durasi sewa `1`, `3`, `6`, hingga `12` bulan.

### 3. Transaksi Sewa & Rekening Bersama NemuPay (`checkout.php`, `payment.php`, `receipt.php`)
* **Pembatasan Satu Hunian Aktif:** Sistem mencegah akun mahasiswa melakukan pemesanan ganda apabila masih memiliki status hunian aktif atau pesanan yang sedang berjalan.
* **Simulasi Gateway Pembayaran (`NemuPay`):** Mendukung metode **QRIS**, **GoPay**, **DANA**, **ShopeePay**, serta **Transfer Bank / Virtual Account** dengan rincian biaya sewa ditambah biaya layanan admin `Rp 3.000`.
* **Cetak Kuitansi Resmi:** Penerbitan kode referensi kuitansi otomatis (`NMK-REC-...`) setelah pembayaran lunas (`Paid`) yang dapat dicetak langsung melalui halaman `receipt.php`.

### 4. Dashboard Mahasiswa / Penyewa (`dashboard.php`, `profile.php`)
* **Konfirmasi Check-In & Pencairan Rekber:** Dana sewa ditahan aman di sistem rekber hingga mahasiswa menekan tombol konfirmasi sudah masuk kos (`Released`).
* **Komplain & Sengketa (`Disputed`):** Fitur pelaporan kendala fasilitas atau ketidaksesuaian kamar disertai unggahan bukti kepada admin rekber.
* **Akhiri Sewa Lebih Awal (`Terminated_Early`) & Pembatalan:** Mahasiswa dapat mengakhiri masa sewa sebelum durasi habis jika ingin pindah kos sehingga akun kembali terbuka untuk menyewa kos baru.

### 5. Portal Mitra Pemilik Kos (`dashboard_seller.php`, `add_kos.php`, `edit_kos.php`, `profile_seller.php`)
* **Auto-Detect Koordinat Google Maps:** Pemilik kos cukup menempelkan tautan Google Maps (termasuk tautan pendek `maps.app.goo.gl`) untuk mengekstrak titik `Latitude` dan `Longitude` secara otomatis, menghitung jarak Haversine ke kampus UBB, dan menyimpannya ke database sebagai tipe data spasial `POINT`.
* **Manajemen Properti & Stok Cepat:** Unggah foto properti langsung ke folder `uploads/`, pembaruan sisa kamar kosong secara instan (*Quick Update*), pengaktifan/penonaktifan unit kos, serta pemantauan status validasi admin (`Approved` / `Pending`).
* **Konfirmasi Pesanan & Laporan Penjualan:** Pemilik kos dapat menerima atau menolak pesanan masuk (yang otomatis melakukan *refund* dana rekber ke mahasiswa), memantau saldo tertahan vs saldo dicairkan, serta mengatur rekening bank atau E-Wallet pencairan.

### 6. Otomatisasi Siklus Sewa & Stok Kamar (`koneksi.php`)
* **Sinkronisasi Stok Kamar Otomatis:** Jumlah `available_rooms` berkurang otomatis saat pesanan dibuat dan kembali bertambah (`+1`) apabila pesanan dibatalkan, ditolak pemilik kos, diakhiri lebih awal, atau masa sewanya telah berakhir.

### Akses login/masuk ke website/aplikasi
Jikalau kamu tidak ingin melakukan registrasi/pembuatan akun agar bisa masuk ke web/apk, kamu bisa memakai akun yang telah disiapkan untuk bisa mengakses website/aplikasi
| Role akun | Email | Password |
| :--- | :--- | :--- |
| Pembeli | fazifernaz@gmail.com | admin12 |
| Penjual | hendra@gmail.com | hendra12 |

Yap Selamat sekarang kamu bisa membuka dan mengakses website/aplikasi Marketplace Kos
