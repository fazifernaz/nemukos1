# NemuKos 

NemuKos adalah platform marketplace kos yang dirancang khusus untuk mahasiswa di sekitar kampus Universitas Bangka Belitung (UBB)—mencakup kawasan Balun Ijuk dan Pagarawan. Aplikasi berbasis web ini mempertemukan mahasiswa pencari hunian kos/tempat tinggal dengan mitra pemilik kos melalui informasi ketersediaan kamar real-time, pemetaan rute dan kalkulasi jarak otomatis ke gerbang kampus lalu dilengkapi dengan fitur filter (lokasi, rentang harga, jenis kos dan jarak kekampus) dan search  serta sistem pembayaran Rekening Bersama  yang mengamankan dana sewa hingga mahasiswa selesai melakukan check-in tanpa terkendala.---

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
2. Buat folder baru di dalam `C:\laragon\www\` dengan nama **`nemukos1`** (sehingga path lengkapnya menjadi `This PC > Windows C:\laragon\www\nemukos1`).
3. Kembali ke halaman utama repositori **[`fazifernaz/nemukos1`](https://github.com/fazifernaz/nemukos1)**, klik tombol hijau **`<> Code`** lalu klik logo **Download**, notes: download semua file meliputi:
   * **[Folder Uploads](https://github.com/fazifernaz/nemukos1/tree/41a9d206be24dcc6f82ab0eb2f043dd8a0245a76)**,
   * **[index.php](https://github.com/fazifernaz/nemukos1/blob/main/index.php)**,**[detail.php](https://github.com/fazifernaz/nemukos1/blob/main/detail.php)**, **[checkout.php](https://github.com/fazifernaz/nemukos1/blob/main/checkout.php)**, **[payment.php](https://github.com/fazifernaz/nemukos1/blob/main/payment.php)**, **[receipt.php](https://github.com/fazifernaz/nemukos1/blob/main/receipt.php)**
   * **[dashboard.php](https://github.com/fazifernaz/nemukos1/blob/main/dashboard.php)**, **[profile.php](https://github.com/fazifernaz/nemukos1/blob/main/profile.php)**
   * **[dashboard_seller.php](https://github.com/fazifernaz/nemukos1/blob/main/dashboard_seller.php)**, **[profile_seller.php](https://github.com/fazifernaz/nemukos1/blob/main/profile_seller.php)**, **[add_kos.php](https://github.com/fazifernaz/nemukos1/blob/main/add_kos.php)**, **[edit_kos.php](https://github.com/fazifernaz/nemukos1/blob/main/edit_kos.php)**
   * **[login.php](https://github.com/fazifernaz/nemukos1/blob/main/login.php)**, **[register.php](https://github.com/fazifernaz/nemukos1/blob/main/register.php)**, **[logout.php](https://github.com/fazifernaz/nemukos1/blob/main/logout.php)**, **[auth.js](https://github.com/fazifernaz/nemukos1/blob/main/auth.js)**, dan **[koneksi.php](https://github.com/fazifernaz/nemukos1/blob/main/koneksi.php)**) kecuali folder database
4. Teruntuk tutorial download folder uploads, silahkan klik code>pilih download zip
5. Setelah selesai mendownload semua file dan folder codingan tadi pindahkan file dan folder codingan aplikasi nya ke `C:\laragon\www\nemukos1` KECUALI folder `Database`**,, notes: sebelum memindahkan folder "uploads" harap di unzip terlebih dahulu
6. Kemudian lakukan start pada apk Laragon agar bisa mengakses web tersebut
7. Buka browser Anda dan akses aplikasi melalui alamat:
   ```text
   http://localhost/nemukos1/
   ```

---

## Fitur Utama Marketplace Kos (`NemuKos`)

### Fitur akun role pembeli/penyewa kos
### 1. Autentikasi Peran Ganda & Keamanan login dan registrasi akun 
* **Pemisahan Peran (`student` & `seller`):** Pengguna dapat masuk atau mendaftar sebagai **Pembeli Kos (Mahasiswa)** maupun **Pemilik Kos (Mitra)** dengan pengalihan halaman dashboard dan profil yang terpisah otomatis.
* **Proteksi Anti-Spam:** Dilengkapi validasi token sisi klien (`secure_js_token`), *honeypot field*, serta widget **Cloudflare Turnstile** pada form masuk dan pendaftaran.
**Enkripsi Password dengan enkripsi md5**.

### 2. Dilengkapi dengan fitur filter (lokasi, rentang harga, jenis kos dan jarak kekampus) dan fitur searching untuk memudahkan pengguna mencari hunian/tempat tinggal yang sesuai 
### 3. **Detail Properti Lengkap:** Galeri foto utama dan pendukung,  tentang kos, informasi ketersediaan kamar real-time, tata tertib kos, ulasan penghuni terdahulu, fitur gmaps yang akurat berdasar pada titik detail kos dan rute nya ke kampus, serta kalkulasi tarif otomatis untuk durasi sewa `1`, `3`, `6`, hingga `12` bulan dan pengguna bisa melakukan kontak wa ke pemilik kos.

### 3. Transaksi Sewa & Rekening Bersama 
**Tidak bisa melakukan transaksi jikalau belum login**
* **Pembatasan Satu Hunian Aktif:** Sistem mencegah akun mahasiswa melakukan pemesanan ganda apabila masih memiliki status hunian aktif atau pesanan yang sedang berjalan.
* **Simulasi Gateway Pembayaran (`NemuPay`):** Mendukung metode **QRIS**, **GoPay**, **DANA**, **ShopeePay**, serta **Transfer Bank / Virtual Account** dengan rincian biaya sewa ditambah biaya layanan admin `Rp 3.000`.
* **Cetak Kuitansi Resmi:** Penerbitan kode referensi kuitansi otomatis (`NMK-REC-...`) setelah pembayaran lunas (`Paid`) yang dapat dicetak langsung melalui halaman `receipt.php`.

### 4. Dashboard Mahasiswa / Penyewa
* **Konfirmasi Check-In & Pencairan Rekber:** Dana sewa ditahan aman di sistem rekber hingga mahasiswa menekan tombol konfirmasi sudah masuk kos (`Released`).
* **Komplain & Sengketa (`Disputed`):** Fitur pelaporan kendala atau komplain terhadap fasilitas atau ketidaksesuaian kamar disertai unggahan bukti kepada admin rekber.
* **Akhiri Sewa Lebih Awal (`Terminated_Early`) & Pembatalan:** Mahasiswa dapat mengakhiri masa sewa sebelum durasi habis jika ingin pindah kos sehingga akun kembali terbuka untuk menyewa kos baru.
 **Fitur Lihat Bukti bayar yang telah dilakukan/receipt**
 **Mencatat status hunian kos dan status transaksi**
 **Mencatat Riwayat transaksi terdahulu pengguna**

### **Profile pembeli/penyewa**
* **Informasi data diri pengguna**
* **riwayat transaksi lama**
* **Pusat bantuan dengan menghubungi admin jikalau pengguna mengalami masalah atau kendala didalam website/aplikasi marketplace Kos**

### Fitur akun role penjual
### 1. Portal Mitra Pemilik Kos 
* **Memanage properti kos:**
* **1). Fitur pengeditan Kos yang telah terdaftar, contoh: bisa melakukan penggantian nama kos, mengatur ulang sisa kamar kosong, mengganti gambar kos, serta merubah harga kos dll**
* **2). Fitur Penambahan/pendaftaran kos, penjual bisa melakukan pendaftaran kos lalu mengisi formulir pendafataran dg benar agar pendaftaran nya diterima, Notes: penjual cukup menambahkan link gmaps untuk mengisi titik lokasi kosnya, sistem otomatis mencatat titik koordinat dari link gmaps secara akurat lalu dilengkapi dengan perhitungan jarak otomatis nya ke kampus**

* **Mencatat Total kos yang didaftarkan, ketersediaan kamar kosong, status pesanan yang menunggu dan mencatat total dana yang ditahan dan cair secara real time dan update**
* **Penjual bisa melihat daftar pesanan yang masuk (melihat bukti bayar, id transaksi, kos yang disewa, melakukan kontak ke penyewa, status transaksi) lalu mengelola pesanan tersebut dan mengkonfirmasi apakah transaksi tersebut ingin diterima dan ditolak

### 2. Profile Mitra Pemilik Kos 
* **Mengatur data diri dan tempat/lokasi pencairan dari transaksi sewa kos miliknya yang berhasil**
* **melihat dan mengatur properti kos**
* **Mencatat laporan penjualan dari transaksi yang masuk dan berhasil**
* **Melakukan kontak dengan admin jikalau terjadi masalah didalam website/aplikasi Marketplace kos**

### Akses login/masuk ke website/aplikasi
Jikalau kamu tidak ingin melakukan registrasi/pembuatan akun agar bisa masuk ke web/apk, kamu bisa memakai akun yang telah disiapkan untuk bisa mengakses website/aplikasi
| Role akun | Email | Password |
| :--- | :--- | :--- |
| Pembeli | fazifernaz@gmail.com | admin12 |
| Penjual | hendra@gmail.com | hendra12 |

Yap Selamat sekarang kamu bisa membuka dan mengakses website/aplikasi Marketplace Kos
