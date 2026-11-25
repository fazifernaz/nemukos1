<?php
session_start();
require_once 'koneksi.php';

// [TAMBAHAN KEAMANAN]: Jika yang akses adalah Penjual, tendang ke dashboard_seller.php
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'seller') {
    header("Location: dashboard_seller.php");
    exit;
}

$userEmail = $_SESSION['user_email'] ?? null;

// Handle request AJAX untuk update database (Mematikan cache, langsung ke DB)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status' && $userEmail) {
    $status = $_POST['status'];
    $escrow = $_POST['escrow_status'] ?? 'Pending';
    $reason = $_POST['cancel_reason'] ?? '';
    $bookingId = $_POST['booking_id'];
    
    // [LOGIKA OTOMATIS] Cek status saat ini sebelum diupdate untuk mencegah kamar ditambahkan double
    $stmtCheck = $pdo->prepare("SELECT status, kos_id FROM bookings WHERE id = ? AND user_email = ?");
    $stmtCheck->execute([$bookingId, $userEmail]);
    $currentBooking = $stmtCheck->fetch();

    $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = ?, escrow_status = ?, cancel_reason = ? WHERE id = ? AND user_email = ?");
    $stmtUpdate->execute([$status, $escrow, $reason, $bookingId, $userEmail]);

    // Jika status diubah menjadi status yang mengakhiri sewa, kembalikan ketersediaan kamar +1
    if ($currentBooking && !in_array($currentBooking['status'], ['Cancelled', 'Rejected', 'Terminated_Early', 'Masa Sewa Berakhir (Selesai)'])) {
        if (in_array($status, ['Cancelled', 'Terminated_Early', 'Masa Sewa Berakhir (Selesai)'])) {
            $stmtRestore = $pdo->prepare("UPDATE kos SET available_rooms = available_rooms + 1 WHERE id = ?");
            $stmtRestore->execute([$currentBooking['kos_id']]);
        }
    }
    
    exit; // Berhenti di sini agar AJAX berjalan mulus
}

// Tarik data langsung dari MySQL (JOIN dengan payments DAN kos untuk mengambil main_img asli)
$dbActiveBooking = null;
$dbHistory = [];

if ($userEmail) {
    // Cari data kos aktif (DITAMBAHKAN JOIN KOS)
    $stmtActive = $pdo->prepare("SELECT b.*, p.payment_method as pay_method, p.receipt_code, k.main_img FROM bookings b LEFT JOIN payments p ON b.id = p.booking_id LEFT JOIN kos k ON b.kos_id = k.id WHERE b.user_email = ? AND b.status IN ('Active', 'Disputed', 'Pending_Payment', 'Pending', 'Rejected') ORDER BY b.created_at DESC LIMIT 1");
    $stmtActive->execute([$userEmail]);
    $active = $stmtActive->fetch();
    
    if ($active) {
        $dbActiveBooking = [
            'id' => $active['id'], 'kosId' => $active['kos_id'], 'kosName' => $active['kos_name'], 
            'startDate' => $active['start_date'], 'duration' => $active['duration'], 'totalPrice' => $active['total_price'], 
            'status' => $active['status'], 'escrowStatus' => $active['escrow_status'], 'paymentMethod' => $active['pay_method'] ?? 'Transfer Bank / Virtual Account', 'cancelReason' => $active['cancel_reason'], 'receiptCode' => $active['receipt_code'],
            'mainImg' => $active['main_img'] // Menarik gambar asli dari DB
        ];
    }

    // Cari riwayat transaksi (DITAMBAHKAN JOIN KOS)
    $stmtHistory = $pdo->prepare("SELECT b.*, p.payment_method as pay_method, k.main_img FROM bookings b LEFT JOIN payments p ON b.id = p.booking_id LEFT JOIN kos k ON b.kos_id = k.id WHERE b.user_email = ? AND b.status NOT IN ('Active', 'Disputed', 'Pending_Payment', 'Pending', 'Rejected') ORDER BY b.created_at DESC");
    $stmtHistory->execute([$userEmail]);
    $historyData = $stmtHistory->fetchAll();
    foreach ($historyData as $tx) {
        $dbHistory[] = [
            'id' => $tx['id'], 'kosName' => $tx['kos_name'], 'date' => $tx['start_date'], 
            'amount' => $tx['total_price'], 'status' => $tx['status'], 'paymentMethod' => $tx['pay_method'] ?? 'Transfer Bank / Virtual Account',
            'mainImg' => $tx['main_img'] // Menarik gambar asli dari DB
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        // Cek login
        if (localStorage.getItem('nemukos_logged_in') !== 'true') {
            window.location.replace('index.php');
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-800">

    <header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 h-20 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary flex items-center gap-2">
                <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
            </a>
            <div class="flex items-center gap-3">
                <a href="profile.php" class="flex items-center gap-2 font-semibold text-sm text-gray-700 hover:text-primary bg-gray-100 px-3.5 py-2 rounded-2xl transition">
                    <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=100&q=80" class="w-7 h-7 rounded-full object-cover">
                    <span id="headerUserName">Fazi Fernanza</span>
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8 space-y-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl font-black text-gray-900">Dashboard Mahasiswa &amp; Pencari Kos</h1>
                <p class="text-xs text-gray-500 mt-1">Kelola status hunian, durasi sewa, transaksi rekber, dan daftar kos favorit di area kampus UBB.</p>
            </div>
            <a href="index.php" class="bg-primary hover:bg-orange-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow flex items-center gap-2">
                <i class="fa-solid fa-magnifying-glass"></i> Cari Kos Lain
            </a>
        </div>

        <!-- 1. Ringkasan Status (Stat Cards / Widget) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-primary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-house"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Status Hunian Saat Ini</p>
                    <h3 id="statHousing" class="font-bold text-sm text-gray-900 mt-0.5">Belum Ada Hunian Aktif</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-green-50 text-secondary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Status Transaksi Rekber</p>
                    <h3 id="statTransaction" class="font-bold text-sm text-gray-900 mt-0.5">Tidak Ada Transaksi</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-heart"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Total Kos Favorit</p>
                    <h3 id="statWishlist" class="font-bold text-sm text-gray-900 mt-0.5">2 Kos Disimpan</h3>
                </div>
            </div>
        </div>

        <!-- 2. Banner / Alert Notifikasi Sistem -->
        <div class="bg-amber-50 border border-amber-200 p-5 rounded-3xl flex items-start gap-4 shadow-sm">
            <div class="text-amber-600 text-xl mt-0.5 shrink-0">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="flex-1">
                <h4 class="font-bold text-sm text-amber-900">Sistem Keamanan Rekber &amp; Kebijakan Pindah Kos</h4>
                <p class="text-xs text-amber-700 mt-0.5 leading-relaxed">
                    Maksimal 1 hunian aktif per akun. Jika Anda merasa tidak betah atau ingin pindah sebelum masa sewa habis, gunakan fitur <strong>"Akhiri Sewa Lebih Awal"</strong> untuk membuka kunci akun Anda.
                </p>
            </div>
        </div>

        <!-- 3. Kartu Pesanan / Hunian Aktif -->
        <div>
            <h3 class="font-bold text-base text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-primary"></i> Status Hunian Kos Aktif &amp; Durasi Sewa
            </h3>
            <div id="activeBookingContainer"></div>
        </div>

        <!-- 4. Riwayat Transaksi Terdahulu -->
        <div>
            <h3 class="font-bold text-base text-gray-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-secondary"></i> Riwayat Transaksi &amp; Pembayaran Selesai
            </h3>
            <div id="transactionHistoryContainer" class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm">
                <!-- Diisi via JavaScript -->
            </div>
        </div>

        <!-- 5. Rekomendasi / Kos Favorit Terbaru -->
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-base text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-heart text-red-500"></i> Kos Favorit &amp; Rekomendasi Terdekat Kampus
                </h3>
                <a href="index.php" class="text-xs font-bold text-primary hover:underline">Lihat Semua</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition">
                    <div class="relative h-48">
                        <img src="https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=400&q=80" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 bg-white/90 backdrop-blur-sm text-[10px] font-bold text-primary px-2.5 py-1 rounded-lg">Putri / Campur</span>
                    </div>
                    <div class="p-5 space-y-2">
                        <h4 class="font-bold text-sm text-gray-900">Kos Griya Mahasiswi UBB</h4>
                        <p class="text-[11px] text-gray-500 flex items-center gap-1"><i class="fa-solid fa-location-dot text-primary"></i> Balun Ijuk, Merawang</p>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                            <span class="font-black text-sm text-primary">Rp 650.000 <span class="text-[10px] font-normal text-gray-400">/bulan</span></span>
                            <a href="detail.php?id=1" class="bg-gray-100 hover:bg-primary hover:text-white text-gray-700 text-xs font-bold px-3 py-1.5 rounded-xl transition">Detail</a>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition">
                    <div class="relative h-48">
                        <img src="https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=400&q=80" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 bg-white/90 backdrop-blur-sm text-[10px] font-bold text-primary px-2.5 py-1 rounded-lg">Putra</span>
                    </div>
                    <div class="p-5 space-y-2">
                        <h4 class="font-bold text-sm text-gray-900">Wisma Pemuda Cendekia</h4>
                        <p class="text-[11px] text-gray-500 flex items-center gap-1"><i class="fa-solid fa-location-dot text-primary"></i> Dekat Gerbang UBB</p>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                            <span class="font-black text-sm text-primary">Rp 800.000 <span class="text-[10px] font-normal text-gray-400">/bulan</span></span>
                            <a href="detail.php?id=2" class="bg-gray-100 hover:bg-primary hover:text-white text-gray-700 text-xs font-bold px-3 py-1.5 rounded-xl transition">Detail</a>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition">
                    <div class="relative h-48">
                        <img src="https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=400&q=80" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 bg-white/90 backdrop-blur-sm text-[10px] font-bold text-primary px-2.5 py-1 rounded-lg">Campur</span>
                    </div>
                    <div class="p-5 space-y-2">
                        <h4 class="font-bold text-sm text-gray-900">Kontrakan &amp; Kos Al-Barokah</h4>
                        <p class="text-[11px] text-gray-500 flex items-center gap-1"><i class="fa-solid fa-location-dot text-primary"></i> Jada Bahrin</p>
                        <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                            <span class="font-black text-sm text-primary">Rp 550.000 <span class="text-[10px] font-normal text-gray-400">/bulan</span></span>
                            <a href="detail.php?id=3" class="bg-gray-100 hover:bg-primary hover:text-white text-gray-700 text-xs font-bold px-3 py-1.5 rounded-xl transition">Detail</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Konfirmasi Check-in -->
    <div id="confirmMoveInModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-8 max-w-sm w-full mx-4 shadow-2xl text-center">
            <div class="w-16 h-16 bg-green-100 text-secondary rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-house-circle-check"></i>
            </div>
            <h3 class="text-lg font-black text-gray-900 mb-2">Konfirmasi Sudah Masuk Kos?</h3>
            <p class="text-xs text-gray-500 mb-6 leading-relaxed">
                Tindakan ini akan mencairkan dana dari Rekber ke pemilik kos. Status hunian Anda akan tetap aktif berjalan sesuai durasi masa sewa.
            </p>
            <div class="flex gap-3">
                <button onclick="closeConfirmMoveInModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 rounded-2xl text-xs transition cursor-pointer">
                    Batal
                </button>
                <button onclick="executeMoveIn()" class="flex-1 bg-secondary hover:bg-green-700 text-white font-bold py-3 rounded-2xl text-xs shadow-lg shadow-green-600/30 transition cursor-pointer">
                    Ya, Sudah Masuk
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Komplain -->
    <div id="complaintModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-6 max-w-md w-full mx-4 shadow-2xl relative">
            <button onclick="closeComplaintModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-base cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 class="text-lg font-black text-gray-900 mb-1">Ajukan Komplain / Sengketa</h3>
            <p class="text-xs text-gray-500 mb-4">Laporkan kendala fasilitas, kamar tidak sesuai, atau masalah mendesak lainnya ke Admin Rekber.</p>
            
            <form onsubmit="submitComplaint(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Kategori Kendala</label>
                    <select id="complaintCategory" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="Fasilitas kamar tidak sesuai deskripsi">Fasilitas kamar tidak sesuai deskripsi</option>
                        <option value="Pemilik kos sulit dihubungi / Berbeda orang">Pemilik kos sulit dihubungi / Beda orang</option>
                        <option value="Kamar kotor / Rusak saat pertama masuk">Kamar kotor / Rusak saat pertama masuk</option>
                        <option value="Lainnya">Kendala Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Deskripsi Masalah</label>
                    <textarea id="complaintDesc" rows="3" placeholder="Jelaskan kendala secara rinci..." required class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Unggah Bukti Foto / Dokumen</label>
                    <input type="file" id="complaintFile" accept="image/*" class="w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-primary hover:file:bg-orange-100 cursor-pointer border border-gray-200 rounded-2xl p-2 bg-gray-50">
                </div>
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-2xl text-xs transition shadow cursor-pointer">
                    Kirim Komplain ke Admin Rekber
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Berhenti Dini / Pindah Kos -->
    <div id="earlyTerminationModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-6 max-w-md w-full mx-4 shadow-2xl relative">
            <button onclick="closeEarlyTerminationModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-base cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 class="text-lg font-black text-gray-900 mb-1">Akhiri Sewa Lebih Awal (Pindah Kos)</h3>
            <p class="text-xs text-gray-500 mb-4">Jika Anda merasa tidak betah atau ingin pindah sebelum masa sewa habis, ajukan pengakhiran dini agar status akun kembali aktif untuk mencari kos baru.</p>
            
            <form onsubmit="submitEarlyTermination(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Alasan Pindah / Tidak Betah</label>
                    <select id="terminationReason" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="Tidak betah dengan lingkungan / tetangga kos">Tidak betah dengan lingkungan / tetangga kos</option>
                        <option value="Pindah kampus / pindah daerah kuliah">Pindah kampus / pindah daerah kuliah</option>
                        <option value="Ada urusan mendesak / kembali ke rumah keluarga">Ada urusan mendesak / kembali ke rumah</option>
                        <option value="Lainnya">Alasan Pribadi Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Catatan Tambahan untuk Pemilik &amp; Admin</label>
                    <textarea id="terminationNote" rows="3" placeholder="Keterangan tambahan..." required class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none"></textarea>
                </div>
                <div class="bg-amber-50 p-3 rounded-2xl text-[11px] text-amber-800 leading-relaxed">
                    <strong>Catatan Sistem:</strong> Pengajuan ini akan menutup masa sewa saat ini secara resmi dan langsung <strong>membuka blokir akun Anda</strong> sehingga Anda bisa memesan kos baru di NemuKos.
                </div>
                <button type="submit" class="w-full bg-primary hover:bg-orange-700 text-white font-bold py-3 rounded-2xl text-xs transition shadow cursor-pointer">
                    Konfirmasi Akhiri Sewa &amp; Pindah Kos
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Pembatalan Pesanan Awal -->
    <div id="cancelModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-6 max-w-md w-full mx-4 shadow-2xl relative">
            <button onclick="closeCancelModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-base cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <h3 class="text-lg font-black text-gray-900 mb-1">Batalkan Pesanan Kos</h3>
            <p class="text-xs text-gray-500 mb-4">Pilih alasan pembatalan Anda.</p>
            
            <form onsubmit="submitCancellation(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Alasan Pembatalan</label>
                    <select id="cancelReasonSelect" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="Berubah pikiran / Mencari lokasi lain">Berubah pikiran / Mencari lokasi lain</option>
                        <option value="Salah memilih tanggal masuk kos">Salah memilih tanggal masuk kos</option>
                        <option value="Kendala biaya atau pembayaran">Kendala biaya / pembayaran</option>
                        <option value="Lainnya">Alasan Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Catatan Tambahan</label>
                    <textarea id="cancelReasonNote" rows="3" placeholder="Keterangan..." class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none"></textarea>
                </div>
                <button type="submit" class="w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-3 rounded-2xl text-xs transition shadow cursor-pointer">
                    Konfirmasi Batalkan Sewa
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Notifikasi / Alert Kustom -->
    <div id="customAlertModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-8 max-w-sm w-full mx-4 shadow-2xl text-center">
            <div id="alertIconContainer" class="w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl"></div>
            <h3 id="alertTitle" class="text-lg font-black text-gray-900 mb-2">Notifikasi</h3>
            <p id="alertMessage" class="text-xs text-gray-500 mb-6 leading-relaxed">Pesan...</p>
            <button onclick="closeCustomAlert()" class="w-full bg-primary hover:bg-orange-700 text-white font-bold py-3 rounded-2xl text-xs shadow-lg shadow-orange-500/30 transition cursor-pointer">
                Mengerti / Tutup
            </button>
        </div>
    </div>

    <script>
        // DATA DARI DATABASE (TIDAK PERLU LOAD ULANG, JS AKAN UPDATE SECARA INSTAN)
        let activeBooking = <?= json_encode($dbActiveBooking) ?>;
        let historyData = <?= json_encode($dbHistory) ?>;

        // FUNGSI UPDATE DATABASE SECARA BACKGROUND (TANPA REFRESH)
        function syncToDatabase(bookingId, status, escrow, reason = '') {
            const formData = new URLSearchParams();
            formData.append('action', 'update_status');
            formData.append('booking_id', bookingId);
            formData.append('status', status);
            formData.append('escrow_status', escrow);
            formData.append('cancel_reason', reason);

            fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            }).catch(err => console.error(err));
        }

        // FUNGSI UNTUK MEMINDAHKAN STATUS AKTIF KE RIWAYAT SECARA INSTAN (OPTIMISTIC UI UPDATE)
        function moveToHistory(newStatus, reason) {
            if (activeBooking) {
                // Tambahkan ke array historyData teratas
                historyData.unshift({
                    id: activeBooking.id,
                    kosName: activeBooking.kosName,
                    date: activeBooking.startDate, 
                    amount: activeBooking.totalPrice,
                    status: newStatus,
                    paymentMethod: activeBooking.paymentMethod,
                    mainImg: activeBooking.mainImg
                });
                
                // Ubah status aktif saat ini agar terbaca "Selesai/Batal" oleh fungsi load UI
                activeBooking.status = newStatus; 
                activeBooking.cancelReason = reason;
                
                // Render Ulang secara Real-Time tanpa Refresh
                checkLeaseExpirationAndLoad();
                loadTransactionHistory();
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            const savedEmail = localStorage.getItem('nemukos_email');
            if (savedEmail) {
                const prefix = savedEmail.split('@')[0];
                const formattedName = prefix.charAt(0).toUpperCase() + prefix.slice(1).replace(/[._]/g, ' ');
                document.getElementById('headerUserName').innerText = formattedName;
            }
            checkLeaseExpirationAndLoad();
            loadTransactionHistory();
        });

        function checkLeaseExpirationAndLoad() {
            const container = document.getElementById('activeBookingContainer');
            const statHousing = document.getElementById('statHousing');
            const statTransaction = document.getElementById('statTransaction');

            // Jika status dibatalkan atau masa sewa habis
            if (!activeBooking || activeBooking.status === 'Cancelled' || activeBooking.status === 'Terminated_Early') {
                statHousing.innerText = "Belum Ada Hunian Aktif";
                statTransaction.innerText = "Tidak Ada Transaksi";
                container.innerHTML = `
                    <div class="bg-white p-8 rounded-3xl border border-gray-200 shadow-sm text-center">
                        <div class="w-16 h-16 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-3 text-primary text-xl">
                            <i class="fa-solid fa-house-chimney-slash"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 text-base">Tidak Ada Sewa Kos Aktif</h3>
                        <p class="text-xs text-gray-500 mt-1 mb-4">Anda belum melakukan checkout pesanan kos atau masa sewa telah selesai.</p>
                        <a href="index.php" class="inline-block bg-primary text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow transition">Cari Kos Sekarang</a>
                    </div>
                `;
                return;
            }

            // Jika Ditolak Pemilik Kos
            if (activeBooking.status === 'Rejected') {
                statHousing.innerText = "Transaksi Ditolak Pemilik Kos";
                statTransaction.innerText = "Pesanan Ditolak";
                container.innerHTML = `
                    <div class="bg-red-50 border border-red-200 p-8 rounded-3xl text-center space-y-4">
                        <div class="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto text-2xl">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </div>
                        <div>
                            <h3 class="font-black text-gray-900 text-lg">Transaksi Anda Tidak Diterima oleh Pemilik Kos</h3>
                            <p class="text-xs text-red-700 mt-1">Maaf, pemilik kos saat ini menolak pesanan hunian Anda untuk kos <strong>${activeBooking.kosName}</strong>. Uang pembayaran Anda akan otomatis dikembalikan (Refunded).</p>
                        </div>
                        <div class="pt-2 flex gap-3 justify-center">
                            <!-- TOMBOL UNTUK TUTUP PEMBERITAHUAN -->
                            <button type="button" onclick="closeRejectedNotification('${activeBooking.id}')" class="bg-white text-gray-700 border border-gray-300 text-xs font-bold px-6 py-3 rounded-xl shadow-sm transition hover:bg-gray-50 cursor-pointer">
                                Tutup Pemberitahuan
                            </button>
                            <a href="index.php" class="inline-block bg-primary text-white text-xs font-bold px-6 py-3 rounded-xl shadow transition">
                                Cari Kos Lain di NemuKos
                            </a>
                        </div>
                    </div>
                `;
                return;
            }

            const startDateObj = new Date(activeBooking.startDate || Date.now());
            const durationMonths = parseInt(activeBooking.duration) || 1;
            const expiryDateObj = new Date(startDateObj);
            expiryDateObj.setMonth(startDateObj.getMonth() + durationMonths);
            const expiryDateStr = expiryDateObj.toISOString().split('T')[0];

            const todayObj = new Date();
            if (todayObj >= expiryDateObj && activeBooking.status !== 'Disputed') {
                syncToDatabase(activeBooking.id, 'Masa Sewa Berakhir (Selesai)', 'Released');
                statHousing.innerText = "Belum Ada Hunian Aktif";
                statTransaction.innerText = "Selesai (Durasi Habis)";
                container.innerHTML = `
                    <div class="bg-white p-8 rounded-3xl border border-gray-200 shadow-sm text-center">
                        <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-3 text-secondary text-xl">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        <h3 class="font-bold text-gray-900 text-base">Masa Sewa Kos Telah Berakhir</h3>
                        <p class="text-xs text-gray-500 mt-1 mb-4">Durasi sewa ${durationMonths} bulan telah selesai.</p>
                        <a href="index.php" class="inline-block bg-primary text-white text-xs font-bold px-5 py-2.5 rounded-xl shadow transition">Cari Kos Lain</a>
                    </div>
                `;
                return;
            }

            statHousing.innerText = activeBooking.kosName;
            
            let statusBadge = '';
            let actionButtons = '';
            
            let strukBtn = activeBooking.receiptCode ? `<a href="receipt.php?id=${activeBooking.id}" target="_blank" class="bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white border border-blue-200 text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer"><i class="fa-solid fa-file-invoice"></i> Bukti Bayar</a>` : '';

            if (activeBooking.status === 'Pending_Payment') {
                statusBadge = `<span class="text-[10px] bg-red-100 text-red-600 font-bold px-3 py-1 rounded-full uppercase"><i class="fa-solid fa-wallet mr-1"></i> Menunggu Pembayaran</span>`;
                statTransaction.innerText = "Belum Dibayar";
                actionButtons = `
                    <a href="payment.php?id=${activeBooking.id}" class="bg-primary hover:bg-orange-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-wallet"></i> Bayar Sekarang
                    </a>
                    <button onclick="openCancelModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        Batalkan
                    </button>
                `;
            } else if (activeBooking.escrowStatus === 'Released' && activeBooking.status !== 'Disputed') {
                statusBadge = `<span class="text-[10px] bg-green-100 text-secondary font-bold px-3 py-1 rounded-full uppercase"><i class="fa-solid fa-circle-check mr-1"></i> Hunian Aktif (Berjalan)</span>`;
                statTransaction.innerText = "Selesai (Dana Dicairkan)";
                actionButtons = `
                    ${strukBtn}
                    <a href="https://wa.me/628123456789?text=Halo%20pemilik%20kos,%20saya%20penyewa%20${encodeURIComponent(activeBooking.kosName)}" target="_blank" class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi Pemilik Kos
                    </a>
                    <button onclick="openComplaintModal()" class="bg-white hover:bg-red-50 text-red-600 border border-red-200 text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-triangle-exclamation"></i> Ajukan Komplain
                    </button>
                    <button onclick="openEarlyTerminationModal()" class="bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-person-walking-arrow-right"></i> Akhiri Sewa Lebih Awal (Pindah)
                    </button>
                `;
            } else if (activeBooking.status === 'Disputed') {
                statusBadge = `<span class="text-[10px] bg-red-100 text-red-600 font-bold px-3 py-1 rounded-full uppercase"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Sengketa / Komplain Aktif</span>`;
                statTransaction.innerText = "Dalam Sengketa / Komplain";
                actionButtons = `
                    ${strukBtn}
                    <button onclick="cancelComplaint()" class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer shadow-sm">
                        <i class="fa-solid fa-rotate-left"></i> Batalkan Komplain
                    </button>
                    <button onclick="openEarlyTerminationModal()" class="bg-gray-800 hover:bg-gray-900 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-person-walking-arrow-right"></i> Akhiri Sewa Lebih Awal (Pindah)
                    </button>
                `;
            } else {
                statusBadge = `<span class="text-[10px] bg-amber-100 text-amber-700 font-bold px-3 py-1 rounded-full uppercase">Menunggu Konfirmasi Check-in</span>`;
                statTransaction.innerText = "Menunggu Check-in (Rekber Ditahan)";
                actionButtons = `
                    <button onclick="openConfirmMoveInModal()" class="bg-secondary hover:bg-green-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer shadow-sm">
                        <i class="fa-solid fa-circle-check"></i> Konfirmasi Sudah Masuk Kos
                    </button>
                    ${strukBtn}
                    <a href="https://wa.me/628123456789?text=Halo%20pemilik%20kos,%20saya%20sudah%20booking%20${encodeURIComponent(activeBooking.kosName)}" target="_blank" class="bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Hubungi Pemilik Kos
                    </a>
                    <button onclick="openComplaintModal()" class="bg-white hover:bg-red-50 text-red-600 border border-red-200 text-xs font-bold px-3 py-2.5 rounded-xl transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-triangle-exclamation"></i> Komplain
                    </button>
                    <button onclick="openCancelModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3 py-2.5 rounded-xl transition cursor-pointer">
                        Batalkan
                    </button>
                `;
            }

            const kosImg = activeBooking.mainImg || "https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=400&q=80";
            const rentPrice = activeBooking.totalPrice - 3000;
            const paymentMethodText = activeBooking.paymentMethod || 'Transfer Bank / Virtual Account (Escrow Rekber)';

            container.innerHTML = `
                <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm space-y-6">
                    <div class="flex flex-col md:flex-row gap-6 items-start md:items-center">
                        <img src="${kosImg}" class="w-full md:w-48 h-36 rounded-2xl object-cover shadow-sm">
                        <div class="flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                ${statusBadge}
                                <span class="text-xs bg-orange-50 text-primary font-bold px-3 py-1 rounded-full">Durasi: ${activeBooking.duration} Bulan</span>
                            </div>
                            <h4 class="font-black text-lg text-gray-900">${activeBooking.kosName}</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs text-gray-600">
                                <p class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-calendar-days text-primary"></i> Mulai Sewa: <strong class="text-gray-900">${activeBooking.startDate}</strong>
                                </p>
                                <p class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-calendar-xmark text-red-500"></i> Berakhir S.d.: <strong class="text-gray-900">${expiryDateStr}</strong>
                                </p>
                            </div>
                            <div class="bg-gray-50 p-3 rounded-2xl border border-gray-100 text-xs space-y-1">
                                <div class="flex justify-between text-gray-600">
                                    <span>Harga Sewa (${activeBooking.duration} Bulan)</span>
                                    <span class="font-semibold text-gray-900">Rp ${rentPrice.toLocaleString('id-ID')}</span>
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <span>Biaya Layanan Rekber Admin</span>
                                    <span class="font-semibold text-gray-900">Rp 3.000</span>
                                </div>
                                <div class="flex justify-between text-gray-600 pt-1 border-t border-gray-200">
                                    <span><i class="fa-solid fa-wallet text-secondary mr-1"></i> Metode Pembayaran</span>
                                    <span class="font-bold text-gray-900">${paymentMethodText}</span>
                                </div>
                                <div class="flex justify-between pt-1 border-t border-gray-200 font-bold text-gray-900">
                                    <span>Total Pembayaran</span>
                                    <span class="text-primary">Rp ${activeBooking.totalPrice.toLocaleString('id-ID')}</span>
                                </div>
                            </div>
                            ${activeBooking.cancelReason ? `<p class="text-xs text-red-600 bg-red-50 p-2.5 rounded-xl border border-red-100"><strong>Catatan/Komplain:</strong> ${activeBooking.cancelReason}</p>` : ''}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-100">
                        <div class="flex flex-wrap gap-2">
                            ${actionButtons}
                        </div>
                    </div>
                </div>
            `;
        }

        function loadTransactionHistory() {
            const container = document.getElementById('transactionHistoryContainer');

            if (!historyData || historyData.length === 0) {
                container.innerHTML = `
                    <div class="p-8 text-center text-gray-400 text-xs">
                        Belum ada riwayat transaksi rekber yang selesai. Transaksi yang telah dikonfirmasi atau selesai masa sewanya akan otomatis muncul di sini.
                    </div>
                `;
                return;
            }

            let html = `<div class="divide-y divide-gray-100">`;
            historyData.forEach(item => {
                const itemPayment = item.paymentMethod || 'Transfer Bank / Virtual Account';
                html += `
                    <div class="p-5 flex flex-col md:flex-row justify-between items-start md:items-center gap-3 hover:bg-gray-50/50 transition">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] bg-green-100 text-secondary font-bold px-2.5 py-0.5 rounded-md uppercase"><i class="fa-solid fa-check mr-1"></i> ${item.status}</span>
                                <span class="text-[11px] text-gray-400 font-mono">ID: ${item.id}</span>
                            </div>
                            <h4 class="font-bold text-sm text-gray-900">${item.kosName}</h4>
                            <div class="flex flex-wrap items-center gap-3 text-[11px] text-gray-500">
                                <span><i class="fa-solid fa-calendar mr-1"></i> Tanggal Selesai: ${item.date}</span>
                                <span><i class="fa-solid fa-wallet text-secondary mr-1"></i> ${itemPayment}</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="font-black text-sm text-primary">Rp ${item.amount.toLocaleString('id-ID')}</span>
                        </div>
                    </div>
                `;
            });
            html += `</div>`;
            container.innerHTML = html;
        }

        // AKSI: TUTUP NOTIFIKASI TOLAK (INSTAN & REAL-TIME UPDATE)
        function closeRejectedNotification(bookingId) {
            syncToDatabase(bookingId, 'Cancelled', 'Refunded', 'Ditolak dan ditutup oleh pengguna');
            moveToHistory('Cancelled', 'Ditolak dan ditutup oleh pengguna');
        }

        // AKSI: Modal Check-In (INSTAN & REAL-TIME UPDATE)
        function openConfirmMoveInModal() { document.getElementById('confirmMoveInModal').classList.remove('hidden'); }
        function closeConfirmMoveInModal() { document.getElementById('confirmMoveInModal').classList.add('hidden'); }
        
        function executeMoveIn() {
            closeConfirmMoveInModal();
            syncToDatabase(activeBooking.id, 'Active', 'Released');
            
            // Render ulang instant tanpa loading web
            activeBooking.status = 'Active';
            activeBooking.escrowStatus = 'Released';
            checkLeaseExpirationAndLoad();
            
            showCustomAlert('Berhasil Dikonfirmasi!', '🎉 Dana telah dicairkan ke pemilik kos dan tercatat di riwayat transaksi. Status hunian Anda tetap aktif berjalan.', 'success');
        }

        // AKSI: Modal Komplain (INSTAN & REAL-TIME UPDATE)
        function openComplaintModal() { document.getElementById('complaintModal').classList.remove('hidden'); }
        function closeComplaintModal() { document.getElementById('complaintModal').classList.add('hidden'); }
        
        function submitComplaint(event) {
            event.preventDefault();
            const category = document.getElementById('complaintCategory').value;
            const desc = document.getElementById('complaintDesc').value;
            const fileInput = document.getElementById('complaintFile');
            const fileName = fileInput.files.length > 0 ? fileInput.files[0].name : 'Tanpa Lampiran File';
            
            const fullReason = `Komplain: [${category}] ${desc} (Lampiran: ${fileName})`;
            syncToDatabase(activeBooking.id, 'Disputed', activeBooking.escrowStatus, fullReason);
            closeComplaintModal();
            
            // Render ulang instant
            activeBooking.status = 'Disputed';
            activeBooking.cancelReason = fullReason;
            checkLeaseExpirationAndLoad();

            showCustomAlert('Komplain Diajukan', '⚠ Komplain/Sengketa berhasil dikirim ke admin rekber untuk ditinjau.', 'warning');
        }

        function cancelComplaint() {
            syncToDatabase(activeBooking.id, 'Active', activeBooking.escrowStatus, '');
            
            // Render ulang instant
            activeBooking.status = 'Active';
            activeBooking.cancelReason = '';
            checkLeaseExpirationAndLoad();
            
            showCustomAlert('Komplain Dibatalkan', 'Komplain Anda telah ditutup dan status hunian aktif kembali normal.', 'success');
        }

        // AKSI: Modal Berhenti Dini / Pindah Kos (INSTAN & REAL-TIME UPDATE)
        function openEarlyTerminationModal() { document.getElementById('earlyTerminationModal').classList.remove('hidden'); }
        function closeEarlyTerminationModal() { document.getElementById('earlyTerminationModal').classList.add('hidden'); }

        function submitEarlyTermination(event) {
            event.preventDefault();
            const reason = document.getElementById('terminationReason').value;
            const note = document.getElementById('terminationNote').value;
            const fullReason = `Berhenti Dini/Pindah: [${reason}] ${note}`;

            syncToDatabase(activeBooking.id, 'Terminated_Early', 'Released', fullReason);
            closeEarlyTerminationModal();
            
            // Pindahkan ke riwayat secara instant
            moveToHistory('Terminated_Early', fullReason);
            
            showCustomAlert('Sewa Diakhiri', '🏠 Pengakhiran sewa dini berhasil dicatat. Status akun Anda kini telah dibuka kembali dan bebas memesan kos baru.', 'success');
        }

        // AKSI: Modal Pembatalan Awal (INSTAN & REAL-TIME UPDATE)
        function openCancelModal() { document.getElementById('cancelModal').classList.remove('hidden'); }
        function closeCancelModal() { document.getElementById('cancelModal').classList.add('hidden'); }
        
        function submitCancellation(event) {
            event.preventDefault();
            const reason = document.getElementById('cancelReasonSelect').value;
            const note = document.getElementById('cancelReasonNote').value;
            const fullReason = note.trim() ? `${reason} (${note})` : reason;
            
            syncToDatabase(activeBooking.id, 'Cancelled', 'Refunded', fullReason);
            closeCancelModal();
            
            // Pindahkan ke riwayat secara instant
            moveToHistory('Cancelled', fullReason);

            showCustomAlert('Pesanan Dibatalkan', 'Pesanan kos berhasil dibatalkan melalui sistem.', 'warning');
        }

        // FUNGSI: Alert Kustom
        function showCustomAlert(title, message, type = 'success') {
            document.getElementById('alertTitle').innerText = title;
            document.getElementById('alertMessage').innerText = message;
            const iconContainer = document.getElementById('alertIconContainer');
            if (type === 'success') {
                iconContainer.className = "w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl bg-green-100 text-secondary";
                iconContainer.innerHTML = '<i class="fa-solid fa-check"></i>';
            } else {
                iconContainer.className = "w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl bg-orange-100 text-primary";
                iconContainer.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
            }
            document.getElementById('customAlertModal').classList.remove('hidden');
        }

        function closeCustomAlert() {
            document.getElementById('customAlertModal').classList.add('hidden');
        }
    </script>
</body>
</html>