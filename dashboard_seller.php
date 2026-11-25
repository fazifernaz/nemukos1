<?php
session_start();
require_once 'koneksi.php';

// Proteksi Halaman & PENGHAPUSAN CACHE OTOMATIS JIKA SESI HABIS
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'seller') {
    echo "<script>localStorage.clear(); window.location.href='index.php';</script>";
    exit;
}

$seller_id = $_SESSION['user_id'];
$seller_name = $_SESSION['user_name'] ?? 'Mitra NemuKos';

// 1. Handle Update Stok Kamar Cepat (Quick Stock Update via POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_stock_update') {
    $kosId = $_POST['kos_id'];
    $newStock = (int)$_POST['stock_text'];
    
    $stmtUpdate = $pdo->prepare("UPDATE kos SET available_rooms = ? WHERE id = ? AND seller_id = ? AND approval_status != 'Rejected'");
    $stmtUpdate->execute([$newStock, $kosId, $seller_id]);
    header("Location: dashboard_seller.php");
    exit;
}

// 2. Handle Toggle Status Aktif/Nonaktif Kos (Hanya untuk kos yang sudah divalidasi Approved oleh admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $kosId = $_POST['kos_id'];
    $currentStatus = $_POST['current_status'];
    $newStatus = ($currentStatus === 'Aktif') ? 'Nonaktif' : 'Aktif';
    
    $stmtToggle = $pdo->prepare("UPDATE kos SET status = ? WHERE id = ? AND seller_id = ? AND approval_status = 'Approved'");
    $stmtToggle->execute([$newStatus, $kosId, $seller_id]);
    header("Location: dashboard_seller.php");
    exit;
}

// 3. Handle TERIMA Transaksi oleh Penjual (DIPERBAIKI DENGAN AJAX & CONFIRMED_AT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'accept_order') {
    $bookingId = $_POST['booking_id'];
    // Update confirmed_at agar terdeteksi sudah disetujui penjual
    $stmtAccept = $pdo->prepare("UPDATE bookings SET status = 'Active', confirmed_at = CURRENT_DATE, cancel_reason = NULL WHERE id = ?");
    $stmtAccept->execute([$bookingId]);
    
    if (isset($_POST['ajax'])) {
        echo json_encode(['status' => 'success']);
        exit;
    }
    header("Location: dashboard_seller.php?status=accepted");
    exit;
}

// 4. Handle TOLAK Transaksi oleh Penjual (DIPERBAIKI DENGAN AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject_order') {
    $bookingId = $_POST['booking_id'];
    $rejectReason = "Transaksi anda tidak diterima oleh pemilik kos";
    
    // [LOGIKA OTOMATIS] Ambil data sebelum diubah untuk memastikan ketersediaan kamar ditambahkan kembali
    $stmtCheck = $pdo->prepare("SELECT status, kos_id FROM bookings WHERE id = ?");
    $stmtCheck->execute([$bookingId]);
    $currentBooking = $stmtCheck->fetch();
    
    // Set status transaksi menjadi Rejected & escrow Refunded
    $stmtReject = $pdo->prepare("UPDATE bookings SET status = 'Rejected', escrow_status = 'Refunded', cancel_reason = ? WHERE id = ?");
    $stmtReject->execute([$rejectReason, $bookingId]);

    // Kembalikan ketersediaan kamar +1 jika belum pernah ditambahkan sebelumnya
    if ($currentBooking && !in_array($currentBooking['status'], ['Cancelled', 'Rejected', 'Terminated_Early', 'Masa Sewa Berakhir (Selesai)'])) {
        $stmtRestore = $pdo->prepare("UPDATE kos SET available_rooms = available_rooms + 1 WHERE id = ?");
        $stmtRestore->execute([$currentBooking['kos_id']]);
    }
    
    if (isset($_POST['ajax'])) {
        echo json_encode(['status' => 'success']);
        exit;
    }
    header("Location: dashboard_seller.php?status=rejected");
    exit;
}

// 5. Tarik Data Properti Kos milik Penjual (Kos yang ditolak admin otomatis tidak tampil di tampilan utama penjual)
$stmtKos = $pdo->prepare("SELECT * FROM kos WHERE seller_id = ? AND approval_status != 'Rejected' ORDER BY id DESC");
$stmtKos->execute([$seller_id]);
$myKosList = $stmtKos->fetchAll();

// Hitung Total Kos Aktif (Tervalidasi), Total Kamar Kosong & Total Kamar
$totalKosAktif = 0;
$totalKamarKosong = 0;
$totalKamar = 0;
foreach($myKosList as $k) {
    if (($k['approval_status'] ?? 'Approved') === 'Approved') {
        $totalKosAktif++;
    }
    $totalKamarKosong += (int)$k['available_rooms'];
    $totalKamar += (int)$k['total_rooms'];
}

// 6. Tarik Data Pemesanan Masuk (Booking Request)
$stmtOrders = $pdo->prepare("
    SELECT b.*, p.payment_status, p.receipt_code 
    FROM bookings b 
    JOIN kos k ON b.kos_id = k.id 
    LEFT JOIN payments p ON b.id = p.booking_id
    WHERE k.seller_id = ? 
    ORDER BY b.created_at DESC
");
$stmtOrders->execute([$seller_id]);
$incomingOrders = $stmtOrders->fetchAll();

// Hitung Widget Statistik Pemesanan, Saldo Tertahan, & Saldo Berhasil Dicairkan
$pesananMenunggu = 0;
$saldoTertahan = 0;
$saldoDicairkan = 0;

foreach($incomingOrders as $ord) {
    if($ord['status'] === 'Active' && $ord['escrow_status'] === 'Pending' && ($ord['payment_status'] ?? '') === 'Paid' && $ord['confirmed_at'] === null) {
        $pesananMenunggu++;
    }
    if($ord['escrow_status'] === 'Pending' && ($ord['payment_status'] ?? '') === 'Paid' && !in_array($ord['status'], ['Cancelled', 'Rejected', 'Terminated_Early'])) {
        $saldoTertahan += ($ord['total_price'] - 3000);
    }
    if($ord['escrow_status'] === 'Released') {
        $saldoDicairkan += ($ord['total_price'] - 3000);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pemilik Kos - NemuKos UBB</title>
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
<body class="bg-gray-50 text-gray-800 font-sans relative">

    <header class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="index.php" class="text-2xl font-black text-primary tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
                </a>
                <span class="hidden md:inline-block text-xs bg-orange-100 text-primary font-semibold px-2.5 py-1 rounded-full">Area UBB &amp; Sekitarnya</span>
            </div>

            <div class="hidden lg:flex items-center bg-gray-100 rounded-full px-4 py-2 w-96 border border-gray-200">
                <i class="fa-solid fa-magnifying-glass text-gray-400 mr-2"></i>
                <input type="text" placeholder="Cari kos atau lokasi..." class="bg-transparent text-sm w-full focus:outline-none" readonly onclick="window.location.href='index.php'">
            </div>

            <div class="flex items-center space-x-4">
                <a href="dashboard_seller.php" class="text-sm font-medium text-primary font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-store"></i> Dashboard Mitra
                </a>
                <a href="profile_seller.php" class="bg-primary hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-user-tie"></i> <span><?= htmlspecialchars(explode(' ', $seller_name)[0]); ?></span>
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900">Dashboard Pemilik Kos - NemuKos</h1>
                <p class="text-xs text-gray-500 mt-1">Pusat kendali properti kos, pengelolaan ketersediaan kamar, dan pemantauan transaksi Rekber.</p>
            </div>
            <a href="add_kos.php" class="bg-primary hover:bg-orange-700 text-white font-bold text-xs px-6 py-3 rounded-2xl shadow-lg shadow-orange-500/30 transition flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-plus text-sm"></i> Tambah Kos Baru
            </a>
        </div>

        <!-- Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-primary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-building"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Total Kos Aktif</p>
                    <h3 class="font-black text-lg text-gray-900 mt-0.5"><?= $totalKosAktif; ?> <span class="text-xs font-normal text-gray-500">Unit</span></h3>
                </div>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-door-open"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Ketersediaan Kamar</p>
                    <h3 class="font-black text-lg text-gray-900 mt-0.5"><?= $totalKamarKosong; ?> <span class="text-xs font-medium text-gray-500">Kosong</span> <span class="text-[10px] font-normal text-gray-400">/ <?= $totalKamar; ?> Total</span></h3>
                </div>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-user-clock"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Pesanan Menunggu</p>
                    <h3 class="font-black text-lg text-amber-600 mt-0.5"><?= $pesananMenunggu; ?> <span class="text-xs font-medium text-gray-500">Mahasiswa</span></h3>
                </div>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wider">Saldo Tertahan</p>
                    <h3 class="font-black text-base text-gray-900 mt-0.5">Rp <?= number_format($saldoTertahan, 0, ',', '.'); ?></h3>
                </div>
            </div>
            <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-green-50 text-secondary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold text-secondary uppercase tracking-wider">Saldo Dicairkan</p>
                    <h3 class="font-black text-base text-gray-900 mt-0.5">Rp <?= number_format($saldoDicairkan, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>

        <div class="space-y-8">
            
            <!-- Manajemen Properti Kos (Daftar Kos Saya) -->
            <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden p-6 sm:p-8 space-y-6">
                <div class="flex justify-between items-center border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                            <i class="fa-solid fa-house-chimney-window text-primary"></i> Manajemen Properti Kos Saya
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Atur sisa kamar kosong secara cepat atau nonaktifkan tampilan kos.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php if (count($myKosList) > 0): ?>
                        <?php foreach($myKosList as $kos): 
                            $isAktif = ($kos['status'] ?? 'Aktif') === 'Aktif';
                            $approvalStatus = $kos['approval_status'] ?? 'Approved';
                            $isApproved = ($approvalStatus === 'Approved');
                        ?>
                        <div class="bg-gray-50 rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="relative h-44">
                                    <img src="<?= htmlspecialchars($kos['main_img']); ?>" class="w-full h-full object-cover">
                                    <span class="absolute top-3 left-3 bg-white/90 backdrop-blur text-xs font-bold px-3 py-1 rounded-full text-gray-800 shadow"><?= htmlspecialchars($kos['type']); ?></span>
                                    <?php if (!$isApproved): ?>
                                        <span class="absolute top-3 right-3 bg-amber-500 text-white text-[10px] font-bold px-2.5 py-1 rounded-lg shadow">
                                            Menunggu Validasi Admin
                                        </span>
                                    <?php else: ?>
                                        <span class="absolute top-3 right-3 <?= $isAktif ? 'bg-secondary text-white' : 'bg-gray-600 text-white'; ?> text-[10px] font-bold px-2.5 py-1 rounded-lg">
                                            <?= $isAktif ? 'Dipublikasikan' : 'Nonaktif'; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="p-5 space-y-3">
                                    <h4 class="font-bold text-base text-gray-900"><?= htmlspecialchars($kos['name']); ?></h4>
                                    <p class="text-xs text-gray-500 line-clamp-1"><i class="fa-solid fa-location-dot text-primary mr-1"></i> <?= htmlspecialchars($kos['address']); ?></p>
                                    <div class="text-sm font-black text-primary">
                                        Rp <?= number_format($kos['price'], 0, ',', '.'); ?> <span class="text-xs font-normal text-gray-400">/ bulan</span>
                                    </div>
                                    <form method="POST" class="bg-white p-3 rounded-2xl border border-gray-200 space-y-2">
                                        <input type="hidden" name="action" value="quick_stock_update">
                                        <input type="hidden" name="kos_id" value="<?= $kos['id']; ?>">
                                        <label class="block text-[10px] font-bold text-gray-400 uppercase">Perbarui Sisa Kamar (Quick Update)</label>
                                        <div class="flex gap-2">
                                            <input type="number" name="stock_text" value="<?= $kos['available_rooms']; ?>" min="0" max="<?= $kos['total_rooms']; ?>" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-1.5 text-xs focus:ring-1 focus:ring-primary focus:outline-none" required>
                                            <button type="submit" class="bg-primary hover:bg-orange-700 text-white text-xs font-bold px-3 py-1.5 rounded-xl transition cursor-pointer">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <div class="p-5 pt-0 flex items-center justify-between gap-2">
                                <a href="edit_kos.php?id=<?= $kos['id']; ?>" class="flex-1 bg-white hover:bg-gray-100 text-gray-700 border border-gray-200 text-xs font-bold py-2.5 rounded-xl text-center transition flex items-center justify-center gap-1">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <?php if (!$isApproved): ?>
                                    <span class="flex-1 bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold py-2.5 rounded-xl text-center cursor-not-allowed">
                                        Dicek Admin
                                    </span>
                                <?php else: ?>
                                    <form method="POST" class="flex-1">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="kos_id" value="<?= $kos['id']; ?>">
                                        <input type="hidden" name="current_status" value="<?= $isAktif ? 'Aktif' : 'Nonaktif'; ?>">
                                        <button type="submit" class="w-full <?= $isAktif ? 'bg-red-50 text-red-600 hover:bg-red-600 hover:text-white' : 'bg-green-50 text-secondary hover:bg-secondary hover:text-white'; ?> border border-transparent text-xs font-bold py-2.5 rounded-xl text-center transition cursor-pointer">
                                            <?= $isAktif ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-span-3 text-center py-12 text-gray-400 text-xs">
                            Belum ada properti kos terdaftar. Klik "+ Tambah Kos Baru" untuk mempublikasikan kos Anda.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kelola Pesanan Masuk & Penyewa -->
            <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden p-6 sm:p-8 space-y-4">
                <div class="flex justify-between items-center border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                            <i class="fa-solid fa-receipt text-secondary"></i> Kelola Pesanan Masuk &amp; Penyewa (Rekber)
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">Daftar pemesanan masuk. Anda dapat menerima atau menolak pesanan mahasiswa UBB.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase font-bold text-gray-400">
                            <tr>
                                <th class="px-5 py-4">ID Transaksi / Mahasiswa</th>
                                <th class="px-5 py-4">Nama Kos &amp; Durasi</th>
                                <th class="px-5 py-4">Tgl Masuk</th>
                                <th class="px-5 py-4 text-center">Kontak Penyewa</th>
                                <th class="px-5 py-4 text-center">Bukti Pembayaran</th>
                                <th class="px-5 py-4">Status Transaksi</th>
                                <th class="px-5 py-4 text-center">Aksi / Konfirmasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php if (count($incomingOrders) > 0): ?>
                                <?php foreach ($incomingOrders as $order): ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="px-5 py-4">
                                        <span class="block font-bold text-gray-900"><?= htmlspecialchars($order['user_email']); ?></span>
                                        <span class="text-[11px] text-gray-400 font-mono">ID: <?= $order['id']; ?></span>
                                    </td>
                                    <td class="px-5 py-4 font-semibold text-gray-900">
                                        <?= htmlspecialchars($order['kos_name']); ?>
                                        <span class="block text-xs font-bold text-primary"><?= $order['duration']; ?> Bulan (Rp <?= number_format($order['total_price'], 0, ',', '.'); ?>)</span>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-gray-700 whitespace-nowrap">
                                        <i class="fa-solid fa-calendar-day text-primary mr-1"></i> <?= $order['start_date']; ?>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <a href="https://wa.me/6281234567890?text=Halo%20penyewa%20<?= urlencode($order['user_email']); ?>,%20terima%20kasih%20sudah%20memesan%20<?= urlencode($order['kos_name']); ?>" target="_blank" class="inline-flex items-center gap-1.5 bg-green-600 hover:bg-green-700 text-white font-bold px-3 py-1.5 rounded-xl transition shadow-sm text-xs">
                                            <i class="fa-brands fa-whatsapp"></i> Chat WA
                                        </a>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <?php if(($order['payment_status'] ?? '') === 'Paid' && !empty($order['receipt_code'])): ?>
                                        <a href="receipt.php?id=<?= $order['id']; ?>" target="_blank" class="inline-flex items-center gap-1.5 bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white border border-blue-200 font-bold px-3 py-1.5 rounded-xl transition shadow-sm text-xs">
                                            <i class="fa-solid fa-file-invoice"></i> Struk
                                        </a>
                                        <?php else: ?>
                                        <span class="text-gray-400 italic text-[11px]">Belum Ada</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- KOLOM STATUS REKBER -->
                                    <td class="px-5 py-4 whitespace-nowrap" id="status-badge-<?= $order['id']; ?>">
                                        <?php if($order['status'] === 'Rejected'): ?>
                                            <span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Ditolak Penjual</span>
                                        <?php elseif($order['status'] === 'Cancelled'): ?>
                                            <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Dibatalkan</span>
                                        <?php elseif($order['status'] === 'Pending_Payment'): ?>
                                            <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Menunggu Bayar</span>
                                        <?php elseif($order['escrow_status'] == 'Pending' && $order['confirmed_at'] === null): ?>
                                            <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase"><i class="fa-solid fa-hourglass-half mr-1"></i> Menunggu Konfirmasi</span>
                                        <?php elseif($order['escrow_status'] == 'Pending' && $order['confirmed_at'] !== null): ?>
                                            <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase"><i class="fa-solid fa-clock mr-1"></i> Tunggu Check-in</span>
                                        <?php elseif($order['escrow_status'] == 'Released'): ?>
                                            <span class="bg-green-100 text-secondary text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Sudah Check-in</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- KOLOM AKSI PENJUAL -->
                                    <td class="px-5 py-4 text-center">
                                        <?php if($order['status'] === 'Rejected'): ?>
                                            <span class="text-red-500 font-bold text-[11px] bg-red-50 px-3 py-1 rounded-lg">Ditolak</span>
                                        <?php elseif($order['status'] === 'Cancelled'): ?>
                                            <span class="text-gray-400 italic text-[11px]">Batal</span>
                                        <?php elseif($order['status'] === 'Active' && $order['confirmed_at'] !== null): ?>
                                            <span class="text-green-600 font-bold text-[11px] bg-green-50 px-3 py-1 rounded-lg"><i class="fa-solid fa-check-double"></i> Diterima</span>
                                        <?php elseif($order['escrow_status'] === 'Released'): ?>
                                            <span class="text-green-600 font-bold text-[11px] bg-green-50 px-3 py-1 rounded-lg"><i class="fa-solid fa-check-double"></i> Selesai</span>
                                        <?php else: ?>
                                            <div class="flex items-center justify-center gap-1.5" id="action-buttons-<?= $order['id']; ?>">
                                                <button type="button" onclick="handleOrderAction(event, 'accept_order', '<?= $order['id']; ?>')" class="bg-green-600 hover:bg-green-700 text-white font-bold px-3 py-1.5 rounded-xl transition shadow-sm text-xs flex items-center gap-1 cursor-pointer" title="Terima Pesanan Ini">
                                                    <i class="fa-solid fa-check"></i> Terima
                                                </button>
                                                <!-- MEMANGGIL MODAL KUSTOM UNTUK TOLAK, BUKAN CONFIRM BAWAAN BROWSER -->
                                                <button type="button" onclick="openRejectModal('<?= $order['id']; ?>', '<?= htmlspecialchars($order['user_email']); ?>')" class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 font-bold px-3 py-1.5 rounded-xl transition text-xs flex items-center gap-1 cursor-pointer" title="Tolak Pesanan Ini">
                                                    <i class="fa-solid fa-xmark"></i> Tolak
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-400 text-xs">
                                        Belum ada transaksi sewa yang masuk ke properti Anda.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <!-- MODAL KUSTOM UNTUK KONFIRMASI TOLAK TRANSAKSI (MENGGANTIKAN ALERT BAWAAN BROWSER) -->
    <div id="rejectConfirmationModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-3xl p-8 max-w-sm w-full mx-4 shadow-2xl relative transform scale-95 transition-transform duration-300" id="rejectModalContent">
            <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-5 text-2xl border-4 border-red-100">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            
            <h3 class="text-lg font-black text-gray-900 text-center mb-2">Tolak Transaksi Ini?</h3>
            <p class="text-xs text-gray-500 text-center mb-6 leading-relaxed">
                Anda akan menolak pesanan kos dari mahasiswa <strong id="rejectModalEmail" class="text-gray-800"></strong>. <br><br>
                Dana yang telah dibayar akan otomatis <span class="font-bold text-red-600">di-refund (dikembalikan)</span> kepada pembeli oleh sistem Rekber NemuKos.
            </p>
            
            <!-- Hidden input untuk menyimpan ID transaksi yang sedang diproses -->
            <input type="hidden" id="rejectModalBookingId">

            <div class="flex gap-3">
                <button onclick="closeRejectModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 rounded-2xl text-xs transition cursor-pointer">
                    Batal
                </button>
                <button onclick="confirmRejectOrder()" class="flex-1 bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-2xl text-xs shadow-lg shadow-red-600/30 transition cursor-pointer flex items-center justify-center gap-1">
                    <i class="fa-solid fa-xmark"></i> Ya, Tolak Pesanan
                </button>
            </div>
        </div>
    </div>

    <script>
        // --- LOGIKA MODAL KUSTOM TOLAK PESANAN ---
        function openRejectModal(bookingId, userEmail) {
            const modal = document.getElementById('rejectConfirmationModal');
            const modalContent = document.getElementById('rejectModalContent');
            
            document.getElementById('rejectModalEmail').innerText = userEmail;
            document.getElementById('rejectModalBookingId').value = bookingId;
            
            modal.classList.remove('hidden');
            // Sedikit delay agar efek transisi CSS muncul mulus
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
            }, 10);
        }

        function closeRejectModal() {
            const modal = document.getElementById('rejectConfirmationModal');
            const modalContent = document.getElementById('rejectModalContent');
            
            modal.classList.add('opacity-0');
            modalContent.classList.add('scale-95');
            
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        // Fungsi yang dipanggil saat tombol "Ya, Tolak" di dalam modal diklik
        function confirmRejectOrder() {
            const bookingId = document.getElementById('rejectModalBookingId').value;
            closeRejectModal();
            handleOrderAction(new Event('click'), 'reject_order', bookingId);
        }

        // FUNGSI NOTIFIKASI TOAST CANTIK
        function showSellerToast(title, message, type = 'success') {
            const existing = document.getElementById('nemukos-seller-toast');
            if (existing) existing.remove();

            const isSuccess = type === 'success';
            const borderColor = isSuccess ? 'border-emerald-500/20' : 'border-rose-500/20';
            const iconBg = isSuccess ? 'bg-emerald-50 text-emerald-600 ring-4 ring-emerald-50/50' : 'bg-rose-50 text-rose-600 ring-4 ring-rose-50/50';
            const iconClass = isSuccess ? 'fa-circle-check' : 'fa-triangle-exclamation';

            const toast = document.createElement('div');
            toast.id = 'nemukos-seller-toast';
            toast.className = `fixed top-6 right-6 z-50 bg-white/95 backdrop-blur-md border ${borderColor} shadow-[0_20px_50px_rgba(0,0,0,0.12)] rounded-3xl p-4 flex items-center gap-4 transform translate-y-[-30px] opacity-0 transition-all duration-400 ease-out max-w-sm w-full`;
            toast.innerHTML = `
                <div class="w-11 h-11 rounded-2xl ${iconBg} flex items-center justify-center font-bold text-lg flex-shrink-0">
                    <i class="fa-solid ${iconClass}"></i>
                </div>
                <div class="flex-1 pr-2">
                    <h4 class="font-black text-gray-900 text-sm tracking-tight">${title}</h4>
                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">${message}</p>
                </div>
            `;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.remove('translate-y-[-30px]', 'opacity-0');
                toast.classList.add('translate-y-0', 'opacity-100');
            }, 20);

            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-[-30px]', 'opacity-0');
                setTimeout(() => { toast.remove(); }, 400);
            }, 2500);
        }

        // FUNGSI AJAX TERIMA/TOLAK PESANAN (MURNI JS, TANPA ALERT BAWAAN)
        function handleOrderAction(event, actionType, bookingId) {
            if(event) event.preventDefault();
            
            const actionContainer = document.getElementById('action-buttons-' + bookingId);
            if (!actionContainer) return;

            const originalHTML = actionContainer.innerHTML;
            actionContainer.innerHTML = '<span class="text-gray-500 font-bold text-[11px]"><i class="fa-solid fa-spinner fa-spin"></i> Memproses...</span>';

            const formData = new URLSearchParams();
            formData.append('action', actionType);
            formData.append('booking_id', bookingId);
            formData.append('ajax', '1');

            fetch('dashboard_seller.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    if(actionType === 'accept_order') {
                        // Tampilan aksi setelah DITERIMA
                        actionContainer.innerHTML = '<span class="text-green-600 font-bold text-[11px] bg-green-50 px-3 py-1 rounded-lg"><i class="fa-solid fa-check-double"></i> Diterima</span>';
                        showSellerToast('Berhasil Diterima!', 'Pesanan telah disetujui. Mahasiswa sekarang dapat melakukan Check-in.', 'success');
                        
                        const statusBadge = document.getElementById('status-badge-' + bookingId);
                        if (statusBadge) statusBadge.innerHTML = `<span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase"><i class="fa-solid fa-clock mr-1"></i> Tunggu Check-in</span>`;
                        
                    } else {
                        // Tampilan aksi setelah DITOLAK
                        actionContainer.innerHTML = '<span class="text-red-500 font-bold text-[11px] bg-red-50 px-3 py-1 rounded-lg">Ditolak</span>';
                        showSellerToast('Pesanan Ditolak!', 'Transaksi dibatalkan. Dana otomatis di-refund ke mahasiswa.', 'error');
                        
                        const statusBadge = document.getElementById('status-badge-' + bookingId);
                        if (statusBadge) statusBadge.innerHTML = `<span class="bg-red-100 text-red-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Ditolak Penjual</span>`;
                    }
                }
            })
            .catch(err => {
                actionContainer.innerHTML = originalHTML; // Kembalikan tombol jika error
                showSellerToast('Error Sistem', 'Gagal memproses aksi. Coba lagi.', 'error');
            });
        }
    </script>
</body>
</html>