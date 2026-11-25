<?php
session_start();
require_once 'koneksi.php';

// Handle AJAX request untuk menyimpan data ke DUA TABEL (bookings & payments)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_booking') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? 'INV-' . time();
    $user_email = $_SESSION['user_email'] ?? trim($_POST['user_email'] ?? '');
    $kos_id = $_POST['kos_id'] ?? 1;
    $kos_name = $_POST['kos_name'] ?? '';
    $start_date = $_POST['start_date'] ?? date('Y-m-d');
    $duration = $_POST['duration'] ?? 1;
    $total_price = $_POST['total_price'] ?? 0;
    $payment_method = $_POST['payment_method'] ?? 'QRIS';

    if (empty($user_email) || $user_email === 'null' || $user_email === 'undefined') {
        echo json_encode(['status' => 'error', 'message' => 'Silakan masuk terlebih dahulu sebelum melakukan penyewaan kos.']);
        exit;
    }

    try {
        // Validasi apakah pembeli masih memiliki status sewa hunian kos yang aktif/berjalan
        $stmtActiveCheck = $pdo->prepare("SELECT id, kos_name FROM bookings WHERE user_email = ? AND status IN ('Active', 'Disputed', 'Pending_Payment', 'Pending') LIMIT 1");
        $stmtActiveCheck->execute([$user_email]);
        $existingActive = $stmtActiveCheck->fetch();
        if ($existingActive) {
            echo json_encode(['status' => 'error', 'message' => 'Anda masih memiliki status sewa hunian kos yang aktif (' . $existingActive['kos_name'] . '). Selesaikan atau akhiri masa sewa terlebih dahulu sebelum menyewa kos lagi.']);
            exit;
        }

        // Validasi apakah kos sudah disetujui & divalidasi oleh admin sebelum transaksi dibuat
        $stmtCheckKos = $pdo->prepare("SELECT id FROM kos WHERE id = ? AND approval_status = 'Approved'");
        $stmtCheckKos->execute([$kos_id]);
        if (!$stmtCheckKos->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Kos ini belum divalidasi admin atau tidak tersedia untuk disewa.']);
            exit;
        }

        // Gunakan Transaction agar query ke 2 tabel aman
        $pdo->beginTransaction();

        // 1. Insert ke tabel bookings (Status awal Pending_Payment)
        $stmtBooking = $pdo->prepare("INSERT INTO bookings (id, user_email, kos_id, kos_name, start_date, duration, total_price, status, escrow_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending_Payment', 'Pending')");
        $stmtBooking->execute([$id, $user_email, $kos_id, $kos_name, $start_date, $duration, $total_price]);

        // 2. Insert ke tabel payments (Tabel terpisah)
        $stmtPayment = $pdo->prepare("INSERT INTO payments (booking_id, payment_method, amount) VALUES (?, ?, ?)");
        $stmtPayment->execute([$id, $payment_method, $total_price]);

        // 3. [LOGIKA OTOMATIS] Kurangi stok kamar yang tersedia di tabel kos (Mencegah Overselling)
        $stmtUpdateKos = $pdo->prepare("UPDATE kos SET available_rooms = available_rooms - 1 WHERE id = ? AND available_rooms > 0");
        $stmtUpdateKos->execute([$kos_id]);

        $pdo->commit();
        echo json_encode(['status' => 'success', 'booking_id' => $id]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// Proteksi jika yang mengakses adalah penjual atau pembeli masih memiliki sewa kos aktif
$reqKosId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (($_SESSION['user_role'] ?? '') === 'seller') {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION['user_email']) && ($_SESSION['user_role'] ?? '') === 'student') {
    $stmtActivePageCheck = $pdo->prepare("SELECT id FROM bookings WHERE user_email = ? AND status IN ('Active', 'Disputed', 'Pending_Payment', 'Pending') LIMIT 1");
    $stmtActivePageCheck->execute([$_SESSION['user_email']]);
    if ($stmtActivePageCheck->fetch()) {
        header("Location: " . ($reqKosId > 0 ? "detail.php?id=" . $reqKosId : "dashboard.php"));
        exit;
    }
}

// Proteksi jika ID kos yang diakses belum divalidasi / ditolak admin
if ($reqKosId > 0) {
    $stmtValid = $pdo->prepare("SELECT id FROM kos WHERE id = ? AND approval_status = 'Approved'");
    $stmtValid->execute([$reqKosId]);
    if (!$stmtValid->fetch()) {
        header("Location: index.php");
        exit;
    }
}

$stmtAll = $pdo->query("SELECT * FROM kos WHERE approval_status = 'Approved'");
$allKos = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
$jsKos = [];
foreach($allKos as $k) {
    $jsKos[$k['id']] = ['name' => $k['name'], 'price' => (int)$k['price']];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pembayaran - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }</script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800">
    <header class="bg-white border-b border-gray-200 py-4 shadow-sm">
        <div class="max-w-4xl mx-auto px-4 flex items-center justify-between">
            <a id="backLink" href="detail.php" class="text-sm font-semibold text-gray-600 hover:text-primary transition"><i class="fa-solid fa-arrow-left mr-1"></i> Kembali</a>
            <h1 class="text-lg font-black text-gray-900">Checkout &amp; Rekber</h1>
            <span></span>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-2 space-y-6">
                <!-- Konfirmasi Tanggal -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm">
                    <h3 class="font-bold text-base text-gray-900 mb-4"><i class="fa-solid fa-calendar-days text-primary mr-2"></i> Konfirmasi Tanggal Masuk</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Tanggal Mulai</label>
                            <input type="date" id="checkoutDateInput" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-sm" readonly>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Durasi</label>
                            <input type="text" id="checkoutDurationInput" readonly class="w-full bg-gray-100 border border-gray-300 rounded-xl px-3 py-2 text-sm text-gray-600">
                        </div>
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm">
                    <h3 class="font-bold text-base text-gray-900 mb-4"><i class="fa-solid fa-wallet text-secondary mr-2"></i> Pilih Metode Pembayaran (Rekber)</h3>
                    <div class="space-y-3">
                        <label class="flex items-center justify-between p-4 border-2 border-primary bg-orange-50/50 rounded-2xl cursor-pointer">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="payment" value="QRIS" checked class="text-primary w-4 h-4">
                                <span class="font-bold text-sm text-gray-900">QRIS (Semua E-Wallet & M-Banking)</span>
                            </div>
                            <span class="text-[10px] bg-primary text-white px-2 py-1 rounded-md font-bold uppercase">Otomatis Dicek</span>
                        </label>
                        <label class="flex items-center justify-between p-4 border border-gray-200 hover:bg-gray-50 rounded-2xl cursor-pointer">
                            <div class="flex items-center gap-3"><input type="radio" name="payment" value="GoPay" class="text-primary w-4 h-4"><span class="font-semibold text-sm text-gray-700">GoPay</span></div>
                        </label>
                        <label class="flex items-center justify-between p-4 border border-gray-200 hover:bg-gray-50 rounded-2xl cursor-pointer">
                            <div class="flex items-center gap-3"><input type="radio" name="payment" value="DANA" class="text-primary w-4 h-4"><span class="font-semibold text-sm text-gray-700">DANA</span></div>
                        </label>
                        <label class="flex items-center justify-between p-4 border border-gray-200 hover:bg-gray-50 rounded-2xl cursor-pointer">
                            <div class="flex items-center gap-3"><input type="radio" name="payment" value="ShopeePay" class="text-primary w-4 h-4"><span class="font-semibold text-sm text-gray-700">ShopeePay</span></div>
                        </label>
                        <label class="flex items-center justify-between p-4 border border-gray-200 hover:bg-gray-50 rounded-2xl cursor-pointer">
                            <div class="flex items-center gap-3"><input type="radio" name="payment" value="Transfer Bank / VA" class="text-primary w-4 h-4"><span class="font-semibold text-sm text-gray-700">Transfer Bank / Virtual Account</span></div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Invoice Ringkas -->
            <div>
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-lg sticky top-6">
                    <h3 class="font-bold text-base text-gray-900 mb-4">Rincian Invoice</h3>
                    <div class="space-y-3 text-sm text-gray-600 pb-4 border-b border-gray-100">
                        <div class="flex justify-between">
                            <span id="invoiceItemLabel">Sewa Kos</span>
                            <span id="invoiceRentPrice" class="font-semibold text-gray-900">Rp 0</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Biaya Layanan Admin</span>
                            <span class="font-semibold text-gray-900">Rp 3.000</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center py-4">
                        <span class="font-bold text-gray-900">Total Pembayaran</span>
                        <span id="invoiceTotalPrice" class="text-xl font-black text-primary">Rp 0</span>
                    </div>
                    <p class="text-xs text-gray-400 mb-6">*Uang aman di Rekber NemuKos.</p>
                    
                    <button type="button" onclick="goToPaymentGateway()" class="w-full text-center bg-primary hover:bg-orange-700 text-white font-bold py-3.5 rounded-2xl shadow-lg shadow-orange-500/30 transition cursor-pointer">
                        Lanjut ke Pembayaran
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>
        const kosDatabase = <?= json_encode($jsKos); ?>;
        let currentBookingData = {};
        let currentKosId = "1";

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            const kosId = urlParams.get('id') || "1";
            currentKosId = kosId;
            const durationMonths = parseInt(urlParams.get('duration') || "1", 10);
            const startDate = urlParams.get('date') || "2026-10-05";

            document.getElementById('backLink').href = `detail.php?id=${kosId}`;
            document.getElementById('checkoutDateInput').value = startDate;
            document.getElementById('checkoutDurationInput').value = `${durationMonths} Bulan`;

            const kos = kosDatabase[kosId] || kosDatabase["1"];
            const rentTotal = kos.price * durationMonths;
            const grandTotal = rentTotal + 3000;

            document.getElementById('invoiceItemLabel').innerText = `Sewa ${kos.name}`;
            document.getElementById('invoiceRentPrice').innerText = 'Rp ' + rentTotal.toLocaleString('id-ID');
            document.getElementById('invoiceTotalPrice').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');

            currentBookingData = {
                id: 'INV-' + Date.now(), kosId: kosId, kosName: kos.name, startDate: startDate, duration: durationMonths, totalPrice: grandTotal
            };
        }

        function goToPaymentGateway() {
            const selectedPayment = document.querySelector('input[name="payment"]:checked').value;
            const userEmail = localStorage.getItem('nemukos_email');
            
            const formData = new FormData();
            formData.append('action', 'save_booking');
            formData.append('id', currentBookingData.id);
            formData.append('user_email', userEmail);
            formData.append('kos_id', currentKosId);
            formData.append('kos_name', currentBookingData.kosName);
            formData.append('start_date', currentBookingData.startDate);
            formData.append('duration', currentBookingData.duration);
            formData.append('total_price', currentBookingData.totalPrice);
            formData.append('payment_method', selectedPayment);

            fetch('checkout.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    // Alihkan ke Payment Gateway
                    window.location.href = `payment.php?id=${data.booking_id}`;
                } else {
                    alert('Gagal membuat pesanan: ' + data.message);
                }
            });
        }
    </script>
</body>
</html>