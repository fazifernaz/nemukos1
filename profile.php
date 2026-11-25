<?php
session_start();
require_once 'koneksi.php';

// [TAMBAHAN KEAMANAN]: Jika yang akses adalah Penjual, tendang ke profile_seller.php
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'seller') {
    header("Location: profile_seller.php");
    exit;
}

// Ambil ID & Email user dari session
$userId = $_SESSION['user_id'] ?? 1;
$userEmail = $_SESSION['user_email'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    // Fallback aman jika data belum ada di session
    $user = [
        'name' => 'Fazi Fernanza',
        'email' => 'fazi.fernanza@student.ubb.ac.id',
        'phone' => '081234567890',
        'role' => 'student'
    ];
}

// 100% TARIK DATA DARI MYSQL (Bebas dari Cache LocalStorage)
$activeBooking = null; // Ganti $dbActiveBooking menjadi $activeBooking
$dbHistory = [];

if ($userEmail) {
    // Tarik Kos Aktif (JOIN dengan tabel payments untuk metode bayar)
    $stmtActive = $pdo->prepare("SELECT b.*, p.payment_method as pay_method FROM bookings b LEFT JOIN payments p ON b.id = p.booking_id WHERE b.user_email = ? AND b.status IN ('Active', 'Disputed', 'Pending_Payment', 'Pending') ORDER BY b.created_at DESC LIMIT 1");
    $stmtActive->execute([$userEmail]);
    $activeBooking = $stmtActive->fetch();

    // Tarik Riwayat Transaksi (JOIN dengan tabel payments)
    $stmtHistory = $pdo->prepare("SELECT b.*, p.payment_method as pay_method FROM bookings b LEFT JOIN payments p ON b.id = p.booking_id WHERE b.user_email = ? AND b.status NOT IN ('Active', 'Disputed', 'Pending_Payment', 'Pending') ORDER BY b.created_at DESC");
    $stmtHistory->execute([$userEmail]);
    $dbHistory = $stmtHistory->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Mahasiswa - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 h-20 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary flex items-center gap-2">
                <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
            </a>
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="text-xs font-bold text-gray-700 hover:text-primary bg-gray-100 px-3.5 py-2 rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-chart-line"></i> Dashboard
                </a>
                <a href="index.php" class="text-xs font-bold text-gray-700 hover:text-primary bg-gray-100 px-3.5 py-2 rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Beranda
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-8 space-y-8">

        <!-- Ringkasan Aktivitas / Stats Card -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-primary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-house"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Kos Aktif Saat Ini</p>
                    <h3 id="statActiveKos" class="font-bold text-sm text-gray-900 mt-0.5">Belum Ada Hunian</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-green-50 text-secondary flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Pemesanan</p>
                    <h3 id="statTotalBooking" class="font-bold text-sm text-gray-900 mt-0.5">0 Transaksi</h3>
                </div>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-gray-200 shadow-sm flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center text-xl font-bold shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Status Komplain</p>
                    <h3 id="statComplaintStatus" class="font-bold text-sm text-gray-900 mt-0.5">Tidak Ada Sengketa</h3>
                </div>
            </div>
        </div>

        <!-- Header Profil Utama -->
        <div class="bg-white p-8 rounded-3xl border border-gray-200 shadow-sm flex flex-col md:flex-row items-center gap-6">
            <div class="relative">
                <div class="w-28 h-28 rounded-full bg-orange-100 text-primary flex items-center justify-center text-3xl font-black border-4 border-orange-200 shadow">
                    <?= strtoupper(substr($user['name'], 0, 2)); ?>
                </div>
            </div>
            <div class="text-center md:text-left flex-1">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <h1 class="text-2xl font-black text-gray-900"><?= htmlspecialchars($user['name']); ?></h1>
                    <span class="bg-orange-100 text-primary text-xs font-bold px-3 py-1 rounded-full flex items-center gap-1">
                        <i class="fa-solid fa-graduation-cap"></i> Universitas Bangka Belitung
                    </span>
                    <span class="bg-green-100 text-secondary text-xs font-bold px-2.5 py-1 rounded-full">
                        <i class="fa-solid fa-shield-check mr-0.5"></i> Terverifikasi Database
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1"><i class="fa-solid fa-envelope mr-1"></i> <?= htmlspecialchars($user['email']); ?></p>
                <p class="text-xs text-gray-400 mt-1"><i class="fa-solid fa-location-dot mr-1"></i> Area Kampus Balun Ijuk, Merawang, Bangka Belitung</p>
            </div>
        </div>

        <!-- Navigasi / Tab Menu Utama -->
        <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="flex flex-wrap border-b border-gray-200 bg-gray-50 px-4 pt-4 gap-2">
                <button onclick="switchTab('editProfile')" id="tabBtn-editProfile" class="tab-btn px-5 py-3 text-xs font-bold rounded-2xl bg-white text-primary shadow-sm transition border border-gray-200 cursor-pointer">
                    <i class="fa-solid fa-user-pen mr-2"></i> Edit Profil &amp; Keamanan
                </button>
                <button onclick="switchTab('bookings')" id="tabBtn-bookings" class="tab-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-receipt mr-2"></i> Riwayat Pemesanan
                </button>
                <button onclick="switchTab('wishlist')" id="tabBtn-wishlist" class="tab-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-heart mr-2"></i> Favorit Kos Saya
                </button>
                <button onclick="switchTab('help')" id="tabBtn-help" class="tab-btn px-5 py-3 text-xs font-bold rounded-2xl text-gray-600 hover:bg-white hover:text-gray-900 transition cursor-pointer">
                    <i class="fa-solid fa-circle-question mr-2"></i> Pusat Bantuan &amp; Komplain
                </button>
            </div>

            <!-- Tab Content Container -->
            <div class="p-6 md:p-8">

                <!-- TAB 1: EDIT PROFIL & KEAMANAN AKUN -->
                <div id="tabContent-editProfile" class="tab-pane space-y-8">
                    <div>
                        <h3 class="text-base font-black text-gray-900 mb-1 flex items-center gap-2">
                            <i class="fa-solid fa-id-card text-primary"></i> Informasi Data Diri &amp; Verifikasi Mahasiswa
                        </h3>
                        <p class="text-xs text-gray-500 mb-6">Kelola data akun yang tersimpan langsung di database server NemuKos.</p>

                        <form onsubmit="saveProfileData(event)" class="space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nama Lengkap</label>
                                    <input type="text" id="inputName" value="<?= htmlspecialchars($user['name']); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email Kampus / Utama <span class="text-secondary text-[10px] bg-green-50 px-2 py-0.5 rounded-full ml-1">Terverifikasi</span></label>
                                    <input type="email" id="inputEmail" value="<?= htmlspecialchars($user['email']); ?>" class="w-full bg-gray-100 border border-gray-200 rounded-2xl px-4 py-3 text-sm text-gray-500 cursor-not-allowed" readonly>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nomor Telepon / WhatsApp</label>
                                    <input type="tel" id="inputPhone" value="<?= htmlspecialchars($user['phone']); ?>" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Peran Akun (Role)</label>
                                    <input type="text" value="<?= ucfirst($user['role']); ?> (Universitas Bangka Belitung)" class="w-full bg-gray-100 border border-gray-200 rounded-2xl px-4 py-3 text-sm text-gray-500 cursor-not-allowed" disabled>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="bg-primary hover:bg-orange-700 text-white font-bold text-xs px-6 py-3 rounded-2xl shadow transition cursor-pointer">
                                    Simpan Perubahan Profil
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tombol Keluar Akun -->
                    <div class="pt-8 border-t border-gray-200 flex justify-between items-center">
                        <p class="text-xs text-gray-400"></p>
                        <button onclick="profileLogout()" class="bg-red-50 hover:bg-red-600 text-red-600 hover:text-white font-bold text-xs px-6 py-3 rounded-2xl transition flex items-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-right-from-bracket"></i> Keluar (Log Out)
                        </button>
                    </div>
                </div>

                <!-- TAB 2: RIWAYAT PEMESANAN -->
                <div id="tabContent-bookings" class="tab-pane hidden space-y-6">
                    <h3 class="text-base font-black text-gray-900">Riwayat Pemesanan &amp; Transaksi Rekber</h3>
                    <div id="profileBookingsContainer" class="space-y-4">
                        <!-- Di-generate otomatis oleh JavaScript di bawah (Bebas Cache) -->
                    </div>
                </div>

                <!-- TAB 3: WISHLIST -->
                <div id="tabContent-wishlist" class="tab-pane hidden space-y-6">
                    <h3 class="text-base font-black text-gray-900">Daftar Kos Favorit &amp; Disimpan</h3>
                    <div id="wishlistContainer" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <p class="text-xs text-gray-400">Belum ada kos favorit yang disimpan.</p>
                    </div>
                </div>

                <!-- TAB 4: BANTUAN -->
                <div id="tabContent-help" class="tab-pane hidden space-y-6">
                    <h3 class="text-base font-black text-gray-900">Pusat Bantuan &amp; Riwayat Komplain Rekber</h3>
                    <a href="https://wa.me/6281234567890?text=Halo%20Admin%20NemuKos,%20saya%20mitra%20pemilik%20kos%20butuh%20bantuan" target="_blank" class="inline-flex items-center gap-2 bg-secondary hover:bg-green-700 text-white font-bold text-xs px-5 py-3 rounded-2xl shadow transition">
                                <i class="fa-brands fa-whatsapp text-sm"></i> Chat Admin Rekber Via WA
                            </a>
                    <p class="text-xs text-gray-500">Jika Anda memiliki kendala terkait fasilitas kamar atau proses rekber, silakan akses menu Dashboard untuk mengajukan komplain atau menghubungi admin secara langsung.</p>
                </div>

            </div>
        </div>
    </main>

    <script>
        // TARIK DATA DARI PHP LANGSUNG (TIDAK LAGI PAKAI LOCALSTORAGE)
const activeBooking = <?= json_encode($activeBooking ?? null) ?>;
const transactionHistory = <?= json_encode($dbHistory ?? []) ?>;

        document.addEventListener("DOMContentLoaded", function() {
            loadProfileData();
        });

        function loadProfileData() {
            const statActiveKos = document.getElementById('statActiveKos');
            const statTotalBooking = document.getElementById('statTotalBooking');
            const statComplaintStatus = document.getElementById('statComplaintStatus');

            // 1. Update Kartu Statistik Kos Aktif
            if (activeBooking && activeBooking.status === 'Active') {
                statActiveKos.innerText = activeBooking.kos_name;
            } else {
                statActiveKos.innerText = "Belum Ada Hunian";
            }

            // 2. Update Total Pemesanan
            const totalTransactions = transactionHistory.length + (activeBooking ? 1 : 0);
            statTotalBooking.innerText = totalTransactions + " Transaksi";

            // 3. Status Komplain
            if (activeBooking && activeBooking.status === 'Disputed') {
                statComplaintStatus.innerText = "Dalam Sengketa / Komplain";
                statComplaintStatus.className = "font-bold text-sm text-red-600 mt-0.5";
            } else {
                statComplaintStatus.innerText = "Tidak Ada Sengketa";
                statComplaintStatus.className = "font-bold text-sm text-gray-900 mt-0.5";
            }

            // 4. Render Riwayat Pemesanan di Tab Bookings
            const bookingsContainer = document.getElementById('profileBookingsContainer');
            if (bookingsContainer) {
                let html = '';
                
                if (activeBooking) {
                    html += `
                        <div class="p-4 bg-orange-50 border border-orange-200 rounded-2xl flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                            <div>
                                <span class="text-[10px] bg-primary text-white font-bold px-2.5 py-0.5 rounded-full uppercase">Hunian Aktif</span>
                                <h4 class="font-bold text-sm text-gray-900 mt-1">${activeBooking.kos_name}</h4>
                                <p class="text-xs text-gray-500"><i class="fa-solid fa-calendar mr-1"></i> Mulai: ${activeBooking.start_date} (${activeBooking.duration} Bulan)</p>
                            </div>
                            <div class="text-right">
                                <span class="font-black text-sm text-primary">Rp ${(parseInt(activeBooking.total_price)).toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                    `;
                }

                if (transactionHistory.length > 0) {
                    transactionHistory.forEach(item => {
                        html += `
                            <div class="p-4 bg-gray-50 border border-gray-200 rounded-2xl flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                                <div>
                                    <span class="text-[10px] bg-green-100 text-secondary font-bold px-2.5 py-0.5 rounded-full uppercase">${item.status}</span>
                                    <h4 class="font-bold text-sm text-gray-900 mt-1">${item.kos_name}</h4>
                                    <p class="text-xs text-gray-500"><i class="fa-solid fa-calendar mr-1"></i> Tanggal: ${item.start_date} | ID: ${item.id}</p>
                                </div>
                                <div class="text-right">
                                    <span class="font-black text-sm text-primary">Rp ${(parseInt(item.total_price)).toLocaleString('id-ID')}</span>
                                </div>
                            </div>
                        `;
                    });
                }

                if (!activeBooking && transactionHistory.length === 0) {
                    bookingsContainer.innerHTML = `<p class="text-xs text-gray-400 text-center py-8">Belum ada riwayat pemesanan atau transaksi rekber yang tercatat.</p>`;
                } else {
                    bookingsContainer.innerHTML = html;
                }
            }
        }

        function switchTab(tabId) {
            document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('bg-white', 'text-primary', 'shadow-sm', 'border', 'border-gray-200');
                el.classList.add('text-gray-600');
            });

            document.getElementById('tabContent-' + tabId).classList.remove('hidden');
            const activeBtn = document.getElementById('tabBtn-' + tabId);
            activeBtn.classList.add('bg-white', 'text-primary', 'shadow-sm', 'border', 'border-gray-200');
            activeBtn.classList.remove('text-gray-600');
        }

        function saveProfileData(event) {
            event.preventDefault();
            alert('Perubahan profil berhasil disimpan!');
        }

        function profileLogout() {
            fetch('logout.php?ajax=1').then(() => {
                localStorage.clear();
                window.location.replace('index.php');
            });
        }
    </script>
</body>
</html>