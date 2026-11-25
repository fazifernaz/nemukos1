<?php
session_start();
require_once 'koneksi.php';

if (!isset($_GET['id'])) { 
    header("Location: index.php"); 
    exit; 
}
$booking_id = $_GET['id'];

// Tarik data lengkap untuk struk (Booking + Payment)
$stmt = $pdo->prepare("
    SELECT b.*, p.payment_method, p.amount, p.payment_status, p.receipt_code, p.payment_date 
    FROM bookings b 
    JOIN payments p ON b.id = p.booking_id 
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$data = $stmt->fetch();

// Jika data tidak ada atau belum dibayar, blokir akses
if (!$data || $data['payment_status'] !== 'Paid') {
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'><h2>Struk Tidak Ditemukan</h2><p>Pesanan belum dibayar atau ID tidak valid.</p></div>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }</script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background-color: white !important; }
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen py-10 px-4 font-sans">
    
    <div class="max-w-lg w-full">
        <!-- Tombol Aksi (Disembunyikan saat print) -->
        <div class="flex justify-end gap-3 mb-4 no-print">
            <button onclick="window.close()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2.5 px-4 rounded-xl text-xs transition">Tutup</button>
            <button onclick="window.print()" class="bg-primary hover:bg-orange-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs shadow transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Cetak Struk
            </button>
        </div>

        <!-- Kertas Struk -->
        <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-200">
            <!-- Header Struk -->
            <div class="bg-gray-900 text-white p-6 md:p-8 text-center border-b-[6px] border-primary">
                <h1 class="text-3xl font-black mb-1">Nemu<span class="text-primary">Kos</span></h1>
                <p class="text-xs text-gray-400 font-mono tracking-widest uppercase">Bukti Pembayaran Resmi</p>
            </div>

            <!-- Detail Transaksi -->
            <div class="p-6 md:p-8 space-y-6">
                <div class="flex justify-between items-start pb-6 border-b border-dashed border-gray-300">
                    <div>
                        <p class="text-[10px] text-gray-400 font-bold uppercase mb-1">Kode Referensi / Struk</p>
                        <p class="text-sm font-black text-gray-900 font-mono"><?= htmlspecialchars($data['receipt_code']); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] text-gray-400 font-bold uppercase mb-1">Tanggal Bayar</p>
                        <p class="text-xs font-semibold text-gray-800"><?= date('d M Y, H:i', strtotime($data['payment_date'])); ?> WIB</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <p class="text-[10px] text-gray-400 font-bold uppercase">Rincian Penyewaan</p>
                    <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200">
                        <h3 class="font-black text-base text-gray-900 mb-1"><?= htmlspecialchars($data['kos_name']); ?></h3>
                        <p class="text-xs text-gray-600">Penyewa: <strong><?= htmlspecialchars($data['user_email']); ?></strong></p>
                        <p class="text-xs text-gray-600 mt-0.5">Durasi Sewa: <strong><?= $data['duration']; ?> Bulan</strong></p>
                    </div>
                </div>

                <!-- Rincian Biaya -->
                <div class="space-y-3 pt-2">
                    <div class="flex justify-between text-xs text-gray-600">
                        <span>Metode Pembayaran</span>
                        <span class="font-bold text-gray-900"><?= htmlspecialchars($data['payment_method']); ?></span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600">
                        <span>Status Saldo (Rekber)</span>
                        <span class="font-bold text-secondary bg-green-100 px-2 py-0.5 rounded">Telah Diamankan</span>
                    </div>
                    <div class="flex justify-between text-xs text-gray-600 pb-4 border-b border-gray-200">
                        <span>Biaya Layanan Aplikasi</span>
                        <span class="font-bold text-gray-900">Rp 3.000</span>
                    </div>
                    <div class="flex justify-between items-center pt-2">
                        <span class="font-bold text-sm text-gray-900 uppercase">Total Dibayar</span>
                        <span class="font-black text-xl text-primary">Rp <?= number_format($data['amount'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Footer Struk -->
            <div class="bg-gray-50 p-6 text-center border-t border-gray-200">
                <div class="w-12 h-12 bg-green-100 text-secondary rounded-full flex items-center justify-center mx-auto text-xl mb-3">
                    <i class="fa-solid fa-check"></i>
                </div>
                <p class="text-xs font-bold text-gray-900">LUNAS / PAID</p>
                <p class="text-[10px] text-gray-500 mt-1">Struk ini adalah bukti pembayaran yang sah yang diterbitkan oleh sistem NemuKos.</p>
            </div>
        </div>
    </div>

</body>
</html>