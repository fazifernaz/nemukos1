<?php
session_start();
require_once 'koneksi.php';

// Proteksi Halaman & PENGHAPUSAN CACHE OTOMATIS JIKA SESI HABIS
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'seller') {
    echo "<script>localStorage.clear(); window.location.href='index.php';</script>";
    exit;
}

$seller_id = $_SESSION['user_id'];
$update_success = false;

// HANDLE SIMPAN PERUBAHAN DATA DIRI & REKENING BANK / E-WALLET (POST TO DATABASE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $payment_type = trim($_POST['payment_type'] ?? 'Bank');
    $provider = trim($_POST['provider_name'] ?? 'BCA');
    $acc_num = trim($_POST['bank_num'] ?? '');
    $acc_holder = trim($_POST['bank_holder'] ?? '');

    $bank_account_combined = "$payment_type: $provider - $acc_num (a.n $acc_holder)";

    try {
        $stmtUp = $pdo->prepare("UPDATE users SET name = ?, phone = ?, bank_account = ? WHERE id = ?");
        $stmtUp->execute([$name, $phone, $bank_account_combined, $seller_id]);
    } catch (PDOException $e) {
        $stmtUp = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmtUp->execute([$name, $phone, $seller_id]);
    }
    
    $_SESSION['user_name'] = $name;
    $update_success = true;
}

// Ambil data profil penjual dari DB
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$seller_id]);
$seller = $stmtUser->fetch();

if (!$seller) {
    $seller = [
        'name' => $_SESSION['user_name'] ?? 'Mitra NemuKos',
        'email' => $_SESSION['user_email'] ?? 'mitra@nemukos.id',
        'phone' => '081234567890',
        'bank_account' => ''
    ];
}

// Tarik Data Properti Kos milik Penjual (Kos yang ditolak admin otomatis tidak tampil di tampilan utama penjual)
$stmtKos = $pdo->prepare("SELECT * FROM kos WHERE seller_id = ? AND approval_status != 'Rejected'");
$stmtKos->execute([$seller_id]);
$myKosList = $stmtKos->fetchAll();
$totalKos = count($myKosList);

// Hitung Statistik Kamar (Persis seperti Dashboard Seller)
$totalKamarKosong = 0;
$totalKamar = 0;
foreach ($myKosList as $k) {
    $totalKamarKosong += (int)$k['available_rooms'];
    $totalKamar += (int)$k['total_rooms'];
}

// Tarik total transaksi yang dananya sudah dicairkan (Released)
$stmtRevenue = $pdo->prepare("
    SELECT SUM(total_price - 3000) as total_released 
    FROM bookings b 
    JOIN kos k ON b.kos_id = k.id 
    WHERE k.seller_id = ? AND b.escrow_status = 'Released'
");
$stmtRevenue->execute([$seller_id]);
$revData = $stmtRevenue->fetch();
$totalDanaDicairkan = $revData['total_released'] ?? 0;

// Tarik Riwayat Laporan Penjualan Lengkap
$stmtReport = $pdo->prepare("
    SELECT b.*, p.payment_method, p.payment_status 
    FROM bookings b
    JOIN kos k ON b.kos_id = k.id
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE k.seller_id = ?
    ORDER BY b.created_at DESC
");
$stmtReport->execute([$seller_id]);
$salesReportList = $stmtReport->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pemilik Kos - NemuKos UBB</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#ea580c', secondary: '#16a34a' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Header Navbar -->
    <header class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="index.php" class="text-2xl font-black text-primary tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
                </a>
                <span class="hidden md:inline-block text-xs bg-orange-100 text-primary font-semibold px-2.5 py-1 rounded-full">Area UBB &amp; Sekitarnya</span>
            </div>

            <!-- Search Bar Header -->
            <div class="hidden lg:flex items-center bg-gray-100 rounded-full px-4 py-2 w-96 border border-gray-200">
                <i class="fa-solid fa-magnifying-glass text-gray-400 mr-2"></i>
                <input type="text" placeholder="Cari kos atau lokasi..." class="bg-transparent text-sm w-full focus:outline-none" readonly onclick="window.location.href='index.php'">
            </div>

            <div class="flex items-center space-x-4">
                <a href="dashboard_seller.php" class="text-sm font-medium text-gray-700 hover:text-primary transition flex items-center gap-1.5">
                    <i class="fa-solid fa-store text-primary"></i> Dashboard Mitra
                </a>
                <a href="profile_seller.php" class="bg-primary hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-user-tie"></i> <span><?= htmlspecialchars(explode(' ', $seller['name'])[0]); ?></span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        
        <?php if ($update_success): ?>
        <div class="bg-green-50 border border-green-200 text-green-800 p-4 rounded-2xl flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3 text-xs font-semibold">
                <i class="fa-solid fa-circle-check text-secondary text-lg"></i>
                <span>Data diri dan rekening pencairan mitra berhasil diperbarui di database!</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-gray-400 hover:text-gray-600 text-sm"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <?php endif; ?>

        <!-- A. Header Profil Penjual -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm flex flex-col md:flex-row items-center gap-6">
            <div class="relative">
                <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-orange-100 text-primary flex items-center justify-center text-3xl font-black border-4 border-orange-200 shadow-sm">
                    <?= strtoupper(substr($seller['name'], 0, 2)); ?>
                </div>
                <div class="absolute bottom-1 right-1 bg-secondary text-white p-2 rounded-full text-xs shadow-md" title="Terverifikasi">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="text-center md:text-left flex-1 space-y-2">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <h1 class="text-2xl font-black text-gray-900"><?= htmlspecialchars($seller['name']); ?></h1>
                    <span class="bg-green-100 text-secondary border border-green-200 text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1">
                        <i class="fa-solid fa-shield-halved"></i> Mitra Pemilik Kos Terverifikasi
                    </span>
                </div>
                
                <div class="flex flex-wrap justify-center md:justify-start gap-4 text-xs text-gray-600 font-medium">
                    <p class="flex items-center gap-1.5"><i class="fa-solid fa-envelope text-primary"></i> <?= htmlspecialchars($seller['email']); ?></p>
                    <p class="flex items-center gap-1.5"><i class="fa-brands fa-whatsapp text-secondary font-bold text-sm"></i> <?= htmlspecialchars($seller['phone']); ?></p>
                    <p class="flex items-center gap-1.5"><i class="fa-solid fa-location-dot text-amber-500"></i> Area Balun Ijuk &amp; Pagarawan</p>
                </div>
            </div>
        </div>

        <!-- B. Kartu Ringkasan Ringkas -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-orange-50 text-primary flex items-center justify-center text-2xl font-bold">
                    <i class="fa-solid fa-building-user"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Properti Kos</p>
                    <h3 class="font-black text-xl text-gray-900 mt-0.5"><?= $totalKos; ?> <span class="text-xs font-normal text-gray-500">Unit Kos</span></h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl font-bold">
                    <i class="fa-solid fa-door-open"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Ketersediaan Kamar</p>
                    <h3 class="font-black text-xl text-gray-900 mt-0.5"><?= $totalKamarKosong; ?> <span class="text-xs font-medium text-gray-500">Kosong</span> <span class="text-xs font-normal text-gray-400">/ <?= $totalKamar; ?> Total</span></h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-green-50 text-secondary flex items-center justify-center text-2xl font-bold">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Dana Dicairkan</p>
                    <h3 class="font-black text-xl text-gray-900 mt-0.5">Rp <?= number_format($totalDanaDicairkan, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>

        <!-- C. Navigasi Tab Profil Penjual -->
        <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex flex-wrap border-b border-gray-200 bg-gray-50 px-4 pt-4 gap-2">
                <button onclick="switchSellerTab('bankInfo')" id="tabBtn-bankInfo" class="tab-seller-btn px-5 py-3 text-xs font-bold rounded-2xl bg-white text-primary shadow-sm transition border border-gray-200 cursor-pointer">
                    <i class="fa-solid fa-wallet mr-2"></i> Data Diri &amp; Rekening Bank
                </button>
                <button onclick="switchSellerTab('myProperties')" id="tabBtn-myProperties" class="tab-seller-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-house-flag mr-2"></i> Informasi Kos / Properti Saya
                </button>
                <button onclick="switchSellerTab('salesReport')" id="tabBtn-salesReport" class="tab-seller-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-chart-line mr-2"></i> Laporan Penjualan
                </button>
                <button onclick="switchSellerTab('supportService')" id="tabBtn-supportService" class="tab-seller-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-headset mr-2"></i> Layanan Mitra &amp; Bantuan Rekber
                </button>
            </div>

            <div class="p-6 sm:p-8">

                <!-- TAB 1: INFORMASI DATA DIRI & REKENING BANK / E-WALLET -->
                <div id="tabSellerContent-bankInfo" class="tab-seller-pane space-y-8">
                    <form action="profile_seller.php" method="POST" class="space-y-8">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div>
                            <h3 class="text-base font-black text-gray-900 mb-1 flex items-center gap-2">
                                <i class="fa-solid fa-user-gear text-primary"></i> Informasi Pemilik Kos / Pengelola
                            </h3>
                            <p class="text-xs text-gray-500 mb-6">Data kontak utama yang digunakan calon penyewa untuk menghubungi Anda.</p>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nama Lengkap Pemilik</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($seller['name']); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nomor WhatsApp / Telepon</label>
                                    <input type="tel" name="phone" value="<?= htmlspecialchars($seller['phone']); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email Kampus / Utama</label>
                                    <input type="email" value="<?= htmlspecialchars($seller['email']); ?>" class="w-full bg-gray-100 border border-gray-200 rounded-2xl px-4 py-3 text-sm text-gray-500 cursor-not-allowed" readonly>
                                </div>
                            </div>
                        </div>

                        <hr class="border-gray-100">

                        <div>
                            <h3 class="text-base font-black text-gray-900 mb-1 flex items-center gap-2">
                                <i class="fa-solid fa-building-columns text-secondary"></i> Pilihan Metode Pencairan (Rekening Bank / E-Wallet)
                            </h3>
                            <p class="text-xs text-gray-500 mb-6">Pilih jenis pencairan yang Anda gunakan. Dana Rekber sewa akan dikirim ke akun ini setelah mahasiswa check-in.</p>

                            <div class="space-y-4 bg-orange-50/50 p-6 rounded-3xl border border-orange-200">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-2 uppercase">Kategori Metode Pencairan</label>
                                    <div class="grid grid-cols-2 gap-4">
                                        <label class="flex items-center gap-3 bg-white p-3.5 rounded-2xl border border-gray-200 cursor-pointer hover:border-primary">
                                            <input type="radio" name="payment_type" value="E-Wallet" onclick="togglePaymentFields('E-Wallet')" class="text-primary focus:ring-primary">
                                            <span class="font-bold text-xs text-gray-800"><i class="fa-solid fa-mobile-screen text-primary mr-1"></i> E-Wallet</span>
                                        </label>
                                        <label class="flex items-center gap-3 bg-white p-3.5 rounded-2xl border border-gray-200 cursor-pointer hover:border-primary">
                                            <input type="radio" name="payment_type" value="Bank Transfer" checked onclick="togglePaymentFields('Bank Transfer')" class="text-primary focus:ring-primary">
                                            <span class="font-bold text-xs text-gray-800"><i class="fa-solid fa-building-columns text-secondary mr-1"></i> Virtual Account Bank</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">
                                    <div>
                                        <label id="lblProvider" class="block text-xs font-bold text-gray-700 mb-1 uppercase">Pilih Nama Bank</label>
                                        <select id="providerName" name="provider_name" class="w-full bg-white border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none font-semibold">
                                        </select>
                                    </div>
                                    <div>
                                        <label id="lblAccNum" class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nomor Rekening</label>
                                        <input type="text" name="bank_num" placeholder="Contoh: 1234567890" value="1234567890" class="w-full bg-white border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                    </div>
                                    <div>
                                        <label id="lblAccHolder" class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nama Pemilik Rekening</label>
                                        <input type="text" name="bank_holder" value="<?= htmlspecialchars($seller['name']); ?>" class="w-full bg-white border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="bg-primary hover:bg-orange-700 text-white font-bold text-xs px-8 py-3.5 rounded-2xl shadow-lg shadow-orange-500/30 transition cursor-pointer">
                                Simpan Perubahan Data Mitra
                            </button>
                        </div>
                    </form>

                    <div class="pt-6 border-t border-gray-200 flex justify-between items-center">
                        <span class="text-xs text-gray-400"></span>
                        <button onclick="sellerLogout()" class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold text-xs px-6 py-3 rounded-2xl transition cursor-pointer flex items-center gap-2">
                            <i class="fa-solid fa-right-from-bracket"></i> Keluar dari Akun Mitra
                        </button>
                    </div>
                </div>

                <!-- TAB 2: INFORMASI KOS / PROPERTI SAYA -->
                <div id="tabSellerContent-myProperties" class="tab-seller-pane hidden space-y-6">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-base font-black text-gray-900">Daftar Properti Kos Terdaftar</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Kelola kos yang dipublikasikan di katalog pencarian mahasiswa UBB</p>
                        </div>
                        <a href="add_kos.php" class="bg-primary hover:bg-orange-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow transition flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i> Tambah Kos Baru
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php if (count($myKosList) > 0): ?>
                            <?php foreach($myKosList as $kos): ?>
                            <?php $appStatus = $kos['approval_status'] ?? 'Approved'; ?>
                            <div class="bg-gray-50 border border-gray-200 rounded-3xl p-5 flex gap-4 items-center hover:shadow-md transition">
                                <img src="<?= htmlspecialchars($kos['main_img']); ?>" class="w-24 h-24 rounded-2xl object-cover">
                                <div class="flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[10px] bg-orange-100 text-primary font-bold px-2 py-0.5 rounded-md uppercase"><?= htmlspecialchars($kos['type']); ?></span>
                                        <?php if ($appStatus === 'Approved'): ?>
                                            <span class="text-[10px] bg-green-100 text-secondary font-bold px-2 py-0.5 rounded-md uppercase"><i class="fa-solid fa-circle-check"></i> Tervalidasi</span>
                                        <?php else: ?>
                                            <span class="text-[10px] bg-amber-100 text-amber-700 font-bold px-2 py-0.5 rounded-md uppercase"><i class="fa-solid fa-clock"></i> Menunggu Validasi</span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="font-bold text-sm text-gray-900"><?= htmlspecialchars($kos['name']); ?></h4>
                                    <p class="text-xs text-gray-500"><i class="fa-solid fa-location-dot text-primary mr-1"></i> <?= htmlspecialchars($kos['address']); ?></p>
                                    <p class="text-xs font-black text-gray-900 pt-1">Rp <?= number_format($kos['price'], 0, ',', '.'); ?> <span class="text-[10px] font-normal text-gray-400">/ bln</span></p>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <a href="edit_kos.php?id=<?= $kos['id']; ?>" class="bg-white border border-gray-300 hover:bg-primary hover:text-white text-gray-700 text-xs font-bold p-2.5 rounded-xl text-center transition">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-2 text-center py-10 text-gray-400 text-xs">
                                Belum ada kos yang didaftarkan. Klik tombol "+ Tambah Kos Baru" di atas.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: LAPORAN PENJUALAN MITRA -->
                <div id="tabSellerContent-salesReport" class="tab-seller-pane hidden space-y-6">
                    <div class="flex justify-between items-center border-b border-gray-100 pb-4">
                        <div>
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fa-solid fa-chart-line text-secondary"></i> Laporan Rekapitulasi Penjualan &amp; Penyewaan
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">Ringkasan riwayat transaksi mahasiswa yang menyewa kos di properti Anda.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-gray-600">
                            <thead class="bg-gray-50 border-b border-gray-200 uppercase font-bold text-gray-400">
                                <tr>
                                    <th class="px-5 py-3.5">ID / Penyewa</th>
                                    <th class="px-5 py-3.5">Kos &amp; Durasi</th>
                                    <th class="px-5 py-3.5">Tgl Mulai</th>
                                    <th class="px-5 py-3.5">Total Harga</th>
                                    <th class="px-5 py-3.5">Status Transaksi</th>
                                    <th class="px-5 py-3.5">Status Pencairan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 font-medium">
                                <?php if (count($salesReportList) > 0): ?>
                                    <?php foreach ($salesReportList as $rpt): ?>
                                    <tr class="hover:bg-gray-50/50 transition">
                                        <td class="px-5 py-3.5">
                                            <span class="block font-bold text-gray-900"><?= htmlspecialchars($rpt['user_email']); ?></span>
                                            <span class="text-[10px] text-gray-400 font-mono"><?= $rpt['id']; ?></span>
                                        </td>
                                        <td class="px-5 py-3.5 font-semibold text-gray-900">
                                            <?= htmlspecialchars($rpt['kos_name']); ?>
                                            <span class="block text-[11px] font-normal text-primary"><?= $rpt['duration']; ?> Bulan</span>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap"><?= $rpt['start_date']; ?></td>
                                        <td class="px-5 py-3.5 font-bold text-gray-900">Rp <?= number_format($rpt['total_price'], 0, ',', '.'); ?></td>
                                        
                                        <td class="px-5 py-3.5">
                                            <?php if($rpt['status'] === 'Rejected'): ?>
                                                <span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                                    <i class="fa-solid fa-circle-xmark mr-1"></i> Ditolak Penjual
                                                </span>
                                            <?php elseif($rpt['status'] === 'Cancelled'): ?>
                                                <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                                    <i class="fa-solid fa-ban mr-1"></i> Dibatalkan
                                                </span>
                                            <?php elseif($rpt['status'] === 'Pending_Payment'): ?>
                                                <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                                    <i class="fa-solid fa-wallet mr-1"></i> Menunggu Bayar
                                                </span>
                                            <?php elseif($rpt['escrow_status'] == 'Pending'): ?>
                                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                                    <i class="fa-solid fa-clock mr-1"></i> Menunggu Check-in
                                                </span>
                                            <?php elseif($rpt['escrow_status'] == 'Released'): ?>
                                                <span class="bg-green-100 text-secondary text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                                    <i class="fa-solid fa-circle-check mr-1"></i> Sudah Check-in
                                                </span>
                                            <?php else: ?>
                                                <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase"><?= $rpt['status']; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td class="px-5 py-3.5">
                                            <?php if(in_array($rpt['status'], ['Cancelled', 'Rejected']) || $rpt['escrow_status'] === 'Refunded'): ?>
                                                <span class="bg-gray-100 text-gray-500 text-[10px] font-bold px-2.5 py-0.5 rounded-md italic">Dibatalkan / Refund</span>
                                            <?php elseif($rpt['escrow_status'] === 'Released'): ?>
                                                <span class="bg-green-100 text-secondary text-[10px] font-bold px-2.5 py-0.5 rounded-md"><i class="fa-solid fa-circle-check mr-1"></i> Berhasil Dicairkan</span>
                                            <?php else: ?>
                                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-0.5 rounded-md"><i class="fa-solid fa-lock mr-1"></i> Dana Ditahan</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-6 text-center text-gray-400 text-xs">Belum ada data penjualan tercatat.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 4: LAYANAN MITRA & BANTUAN -->
                <div id="tabSellerContent-supportService" class="tab-seller-pane hidden space-y-6">
                    <div>
                        <h3 class="text-base font-black text-gray-900">Panduan Sistem Rekber &amp; Layanan Bantuan</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Informasi kerja sama dan bantuan teknis pencairan dana NemuKos</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-gray-50 p-6 rounded-3xl border border-gray-200 space-y-3">
                            <h4 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                                <i class="fa-solid fa-shield-check text-secondary"></i> Cara Kerja Rekber NemuKos
                            </h4>
                            <ul class="text-xs text-gray-600 space-y-2 list-disc list-inside leading-relaxed">
                                <li>Mahasiswa membayar sewa kos via Virtual Account / QRIS Rekber.</li>
                                <li>Dana ditahan secara aman oleh sistem NemuKos.</li>
                                <li>Setelah mahasiswa check-in di kos Anda, dana sewa langsung siap dicairkan ke rekening bank Anda.</li>
                            </ul>
                        </div>

                        <div class="bg-orange-50 p-6 rounded-3xl border border-orange-200 space-y-3">
                            <h4 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                                <i class="fa-solid fa-headset text-primary"></i> Kontak Admin Rekber NemuKos
                            </h4>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                Apabila ada kendala pencairan dana sewa atau masalah dengan calon penyewa, hubungi tim support kami:
                            </p>
                            <a href="https://wa.me/6281234567890?text=Halo%20Admin%20NemuKos,%20saya%20mitra%20pemilik%20kos%20butuh%20bantuan" target="_blank" class="inline-flex items-center gap-2 bg-secondary hover:bg-green-700 text-white font-bold text-xs px-5 py-3 rounded-2xl shadow transition">
                                <i class="fa-brands fa-whatsapp text-sm"></i> Chat Admin Rekber Via WA
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            togglePaymentFields('Bank Transfer');
        });

        function switchSellerTab(tabId) {
            document.querySelectorAll('.tab-seller-pane').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-seller-btn').forEach(el => {
                el.classList.remove('bg-white', 'text-primary', 'shadow-sm', 'border', 'border-gray-200');
                el.classList.add('text-gray-600');
            });

            document.getElementById('tabSellerContent-' + tabId).classList.remove('hidden');
            const activeBtn = document.getElementById('tabBtn-' + tabId);
            activeBtn.classList.add('bg-white', 'text-primary', 'shadow-sm', 'border', 'border-gray-200');
            activeBtn.classList.remove('text-gray-600');
        }

        function togglePaymentFields(type) {
            const providerSelect = document.getElementById('providerName');
            const lblProvider = document.getElementById('lblProvider');
            const lblAccNum = document.getElementById('lblAccNum');
            const lblAccHolder = document.getElementById('lblAccHolder');

            if (type === 'E-Wallet') {
                lblProvider.innerText = 'Pilih Nama E-Wallet';
                lblAccNum.innerText = 'Nomor HP / Akun E-Wallet';
                lblAccHolder.innerText = 'Nama Pemilik Akun E-Wallet';
                providerSelect.innerHTML = `
                    <option value="DANA">DANA</option>
                    <option value="GoPay">GoPay</option>
                    <option value="ShopeePay">ShopeePay</option>
                    <option value="OVO">OVO</option>
                `;
            } else {
                lblProvider.innerText = 'Pilih Nama Bank';
                lblAccNum.innerText = 'Nomor Rekening Bank';
                lblAccHolder.innerText = 'Nama Pemilik Rekening';
                providerSelect.innerHTML = `
                    <option value="BCA">Bank BCA</option>
                    <option value="BRI">Bank BRI</option>
                    <option value="Mandiri">Bank Mandiri</option>
                    <option value="BNI">Bank BNI</option>
                    <option value="SumselBabel">Bank Sumsel Babel</option>
                `;
            }
        }

        function sellerLogout() {
            fetch('logout.php?ajax=1').then(() => {
                localStorage.clear();
                window.location.replace('index.php');
            });
        }
    </script>
</body>
</html>