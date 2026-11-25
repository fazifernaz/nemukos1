<?php
session_start();
require_once 'koneksi.php';

if (!isset($_GET['id'])) { header("Location: index.php"); exit; }
$booking_id = $_GET['id'];

// Ambil data gabungan dari bookings dan payments
$stmt = $pdo->prepare("SELECT b.*, p.payment_method, p.amount, p.payment_status FROM bookings b JOIN payments p ON b.id = p.booking_id WHERE b.id = ?");
$stmt->execute([$booking_id]);
$data = $stmt->fetch();

if (!$data || $data['status'] !== 'Pending_Payment') {
    header("Location: dashboard.php");
    exit;
}

$paymentSuccess = false;

// Proses ketika tombol bayar ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_now'])) {
    // Validasi pengaman agar akun tidak memiliki hunian aktif ganda
    $stmtCheckOtherActive = $pdo->prepare("SELECT id FROM bookings WHERE user_email = ? AND id != ? AND status IN ('Active', 'Disputed', 'Pending') LIMIT 1");
    $stmtCheckOtherActive->execute([$data['user_email'], $booking_id]);
    if ($stmtCheckOtherActive->fetch()) {
        header("Location: dashboard.php");
        exit;
    }

    $receipt_code = 'NMK-REC-' . strtoupper(substr(md5(time()), 0, 8));
    $payment_date = date('Y-m-d H:i:s');
    
    try {
        $pdo->beginTransaction();
        
        $stmtPay = $pdo->prepare("UPDATE payments SET payment_status = 'Paid', receipt_code = ?, payment_date = ? WHERE booking_id = ?");
        $stmtPay->execute([$receipt_code, $payment_date, $booking_id]);
        
        $stmtBook = $pdo->prepare("UPDATE bookings SET status = 'Active', escrow_status = 'Pending' WHERE id = ?");
        $stmtBook->execute([$booking_id]);
        
        $pdo->commit();
        $paymentSuccess = true; // Flag untuk menampilkan layar sukses
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selesaikan Pembayaran - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }</script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen py-10 px-4 font-sans">
    
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl overflow-hidden">
        <div class="bg-gray-900 text-white p-6 text-center">
            <h1 class="text-xl font-black mb-1">Nemu<span class="text-primary">Pay</span> Gateway</h1>
            <p class="text-xs text-gray-400">ID Transaksi: <?= htmlspecialchars($booking_id); ?></p>
        </div>

        <div class="p-8">
            
            <?php if ($paymentSuccess): ?>
                <!-- Notifikasi Berhasil (Sesuai Permintaan) -->
                <div class="text-center space-y-4">
                    <div class="w-20 h-20 bg-green-100 text-secondary rounded-full flex items-center justify-center mx-auto text-4xl shadow-inner">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <h2 class="text-2xl font-black text-gray-900">Pembayaran Berhasil!</h2>
                    <p class="text-sm text-gray-500">Terima kasih. Dana sewa Anda telah kami amankan di Rekber NemuKos.</p>
                    
                    <div class="pt-6">
                        <a href="dashboard.php" class="block w-full bg-primary hover:bg-orange-700 text-white font-bold py-4 rounded-2xl shadow-lg transition text-sm cursor-pointer">
                            Kembali ke Dashboard & Lihat Struk
                        </a>
                    </div>
                </div>

            <?php else: ?>
                <!-- Layar Instruksi Pembayaran -->
                <div class="text-center mb-6">
                    <p class="text-sm font-bold text-gray-500 uppercase tracking-wide">Total Tagihan</p>
                    <h2 class="text-3xl font-black text-primary mt-1">Rp <?= number_format($data['amount'], 0, ',', '.'); ?></h2>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-2xl p-6 text-center shadow-inner mb-6">
                    <h3 class="font-bold text-gray-900 mb-4 text-sm flex justify-center items-center gap-2">
                        <i class="fa-solid fa-wallet text-secondary"></i> Metode: <?= htmlspecialchars($data['payment_method']); ?>
                    </h3>
                    
                    <!-- KONDISI METODE PEMBAYARAN -->
                    <?php if($data['payment_method'] === 'QRIS'): ?>
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=NEMUKOS-<?= $booking_id; ?>" alt="QR Code" class="mx-auto border-4 border-white shadow-sm rounded-xl w-48 h-48 mb-3">
                        <p class="text-[11px] text-gray-500">Scan QR Code ini menggunakan aplikasi e-Wallet atau M-Banking Anda.</p>
                    
                    <?php elseif(in_array($data['payment_method'], ['GoPay', 'DANA', 'ShopeePay'])): ?>
                        <div class="bg-white border border-gray-200 p-4 rounded-xl shadow-sm mb-3">
                            <p class="text-xs text-gray-400 mb-1">Nomor Handphone <?= $data['payment_method']; ?></p>
                            <p class="text-2xl font-mono font-black text-gray-900 tracking-wider">0812 3456 7890</p>
                            <p class="text-[10px] text-gray-400 mt-1">a.n NemuKos UBB</p>
                        </div>
                        <p class="text-[11px] text-gray-500">Silakan lakukan transfer ke nomor e-wallet di atas.</p>
                    
                    <?php else: ?>
                        <div class="bg-white border border-gray-200 p-4 rounded-xl shadow-sm mb-3">
                            <p class="text-xs text-gray-400 mb-1">Nomor Virtual Account (VA)</p>
                            <p class="text-2xl font-mono font-black text-gray-900 tracking-wider">8800 1234 5678</p>
                            <p class="text-[10px] text-gray-400 mt-1">NemuKos Gateway (Semua Bank)</p>
                        </div>
                        <p class="text-[11px] text-gray-500">Transfer dari ATM, Internet Banking, atau Mobile Banking ke nomor VA di atas.</p>
                    <?php endif; ?>
                </div>

                <form method="POST">
                    <button type="submit" name="pay_now" class="w-full bg-secondary hover:bg-green-700 text-white font-bold py-4 rounded-2xl shadow-lg shadow-green-600/30 transition text-sm flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-bolt"></i> Simulasikan Pembayaran Berhasil
                    </button>
                </form>

                <div class="text-center mt-4">
                    <a href="dashboard.php" class="text-xs text-gray-400 hover:text-gray-600 underline">Bayar Nanti (Batalkan sementara)</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

</body>
</html>