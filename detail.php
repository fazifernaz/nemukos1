<?php
session_start();
require_once 'koneksi.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;

$stmt = $pdo->prepare("SELECT * FROM view_kos_lengkap WHERE id = ?");
$stmt->execute([$id]);
$kos = $stmt->fetch();

if (!$kos || (($kos['approval_status'] ?? 'Approved') !== 'Approved')) {
    header("Location: index.php");
    exit;
}

// Ambil titik koordinat kampus Universitas Bangka Belitung langsung dari tabel campus_info
$stmtCampus = $pdo->query("SELECT campus_name, ST_X(koordinat) AS lng, ST_Y(koordinat) AS lat FROM campus_info WHERE id = 1 LIMIT 1");
$campus = $stmtCampus ? $stmtCampus->fetch() : null;
$ubbName = $campus['campus_name'] ?? 'Universitas Bangka Belitung (UBB)';
$ubbLat  = isset($campus['lat']) ? (float)$campus['lat'] : -2.08389;
$ubbLng  = isset($campus['lng']) ? (float)$campus['lng'] : 106.11585;

// Cek apakah pembeli saat ini masih memiliki status sewa hunian kos yang aktif/berjalan
$activeUserBooking = null;
if (isset($_SESSION['user_email']) && ($_SESSION['user_role'] ?? '') === 'student') {
    $stmtCheckActive = $pdo->prepare("SELECT id, kos_id, kos_name, status FROM bookings WHERE user_email = ? AND status IN ('Active', 'Disputed', 'Pending_Payment', 'Pending') ORDER BY created_at DESC LIMIT 1");
    $stmtCheckActive->execute([$_SESSION['user_email']]);
    $activeUserBooking = $stmtCheckActive->fetch() ?: null;
}

$autoDistance = $kos['distance_km'];

$stmtRev = $pdo->prepare("SELECT * FROM reviews WHERE kos_id = ? ORDER BY id DESC");
$stmtRev->execute([$id]);
$reviews = $stmtRev->fetchAll();

if (empty($reviews)) {
    $reviews = [
        [
            'user_name' => 'Siti Rahmawati',
            'user_role' => 'Mahasiswi Agroteknologi UBB',
            'rating' => 5,
            'comment' => 'Sangat dekat dengan Fakultas Pertanian, jalan kaki cuma 3 menit.',
            'date_str' => '2 hari lalu'
        ]
    ];
}

$facilities = array_map('trim', explode(',', $kos['facilities']));
$rules = array_filter(array_map('trim', explode('.', $kos['rules'])));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($kos['name']); ?> - NemuKos UBB</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#ea580c', secondary: '#16a34a' } } } }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <!-- Header Navbar -->
    <header class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="index.php" class="text-2xl font-black text-primary tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
                </a>
            </div>

            <div class="flex items-center space-x-3">
                <a href="index.php" class="text-sm font-semibold text-gray-600 hover:text-primary transition flex items-center gap-1.5 mr-2">
                    <i class="fa-solid fa-arrow-left"></i> Kembali
                </a>
                <div id="authNavContainer" class="flex items-center space-x-3">
                    <!-- Dirender via JavaScript auth.js -->
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <div class="text-xs text-gray-500 mb-1">Beranda &gt; Balun Ijuk &amp; Pagarawan &gt; <span id="breadcrumbName" class="font-semibold text-gray-700"><?= htmlspecialchars($kos['name']); ?></span></div>
            <h1 id="kosTitle" class="text-2xl md:text-3xl font-black text-gray-900"><?= htmlspecialchars($kos['name']); ?></h1>
            <p id="kosAddressSubtitle" class="text-sm text-gray-600 mt-1 flex items-center gap-1.5">
                <i class="fa-solid fa-location-dot text-primary"></i> <span id="subtextLocation"><?= htmlspecialchars($kos['address']); ?></span>
            </p>
        </div>

        <!-- Galeri Foto Dinamis -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-10">
            <div class="md:col-span-2 relative rounded-2xl overflow-hidden shadow-sm aspect-video bg-gray-200">
                <img id="mainPhoto" src="<?= htmlspecialchars($kos['main_img']); ?>" alt="Foto Utama Kos" class="w-full h-full object-cover">
                <span id="kosTypeBadge" class="absolute top-4 left-4 bg-white/90 backdrop-blur text-xs font-bold px-3 py-1 rounded-full text-gray-800 shadow"><?= htmlspecialchars($kos['type']); ?></span>
            </div>
            <div class="rounded-2xl overflow-hidden shadow-sm aspect-video bg-gray-200 hidden md:block">
                <img id="subPhoto1" src="<?= htmlspecialchars($kos['sub_img1']); ?>" alt="Foto Pendukung 1" class="w-full h-full object-cover">
            </div>
            <div class="rounded-2xl overflow-hidden shadow-sm aspect-video bg-gray-200 hidden md:block relative">
                <img id="subPhoto2" src="<?= htmlspecialchars($kos['sub_img2']); ?>" alt="Foto Pendukung 2" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/40 flex items-center justify-center text-white font-bold text-sm">
                    + Galeri Lainnya
                </div>
            </div>
        </div>

        <!-- Layout 2 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-orange-50 border border-orange-200 p-4 rounded-2xl flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center font-bold">
                            <i class="fa-solid fa-door-open"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-gray-900">Ketersediaan Kamar Real-Time</h4>
                            <p id="roomStockText" class="text-xs text-gray-600">Sisa <?= htmlspecialchars($kos['available_rooms']); ?> Kamar</p>
                        </div>
                    </div>
                    <span class="bg-secondary text-white text-xs font-bold px-3.5 py-1.5 rounded-xl shadow-sm">Aktif</span>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-3">Tentang Kos Ini</h3>
                    <p id="kosDescription" class="text-sm text-gray-600 leading-relaxed"><?= nl2br(htmlspecialchars($kos['description'])); ?></p>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Fasilitas Utama</h3>
                    <div id="facilityContainer" class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs font-semibold text-gray-700">
                        <?php foreach($facilities as $fac): ?>
                        <div class="p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-secondary"></i> <?= htmlspecialchars($fac); ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm">
                    <h3 class="text-lg font-bold text-gray-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-file-shield text-primary"></i> Kebijakan &amp; Tata Tertib Kos
                    </h3>
                    <p class="text-xs text-gray-500 mb-4">Aturan khusus yang wajib dipatuhi oleh seluruh penghuni demi kenyamanan bersama.</p>
                    <ul id="rulesContainer" class="space-y-3 text-xs text-gray-700">
                        <?php foreach($rules as $rule): ?>
                        <li class="flex items-start gap-2.5 bg-gray-50 p-3 rounded-xl border border-gray-100">
                            <i class="fa-solid fa-circle-exclamation text-amber-500 mt-0.5 flex-shrink-0 text-sm"></i>
                            <span class="text-gray-700 leading-relaxed"><?= htmlspecialchars($rule); ?>.</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-6 border-b border-gray-100">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Ulasan &amp; Penilaian Penghuni</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Pengalaman nyata dari mahasiswa UBB yang pernah ngekos di sini</p>
                        </div>
                        <div class="flex items-center gap-3 bg-orange-50 px-4 py-2.5 rounded-2xl border border-orange-200 w-fit">
                            <i class="fa-solid fa-star text-yellow-500 text-xl"></i>
                            <div>
                                <div id="avgRatingText" class="text-sm font-black text-gray-900 leading-tight"><?= $kos['rating']; ?> <span class="text-xs font-normal text-gray-500">/ 5.0</span></div>
                                <div id="totalReviewsText" class="text-[10px] text-gray-500 font-medium"><?= count($reviews); ?> Ulasan</div>
                            </div>
                        </div>
                    </div>

                    <div id="reviewsListContainer" class="space-y-4 mb-6">
                        <?php foreach($reviews as $rev): ?>
                        <div class="p-4 bg-gray-50 rounded-2xl border border-gray-100 space-y-2">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h5 class="font-bold text-gray-900 text-sm"><?= htmlspecialchars($rev['user_name'] ?? $rev['name']); ?></h5>
                                    <span class="text-[11px] text-gray-500 font-medium"><?= htmlspecialchars($rev['user_role'] ?? $rev['role']); ?></span>
                                </div>
                                <div class="text-right">
                                    <div class="flex items-center gap-1 mb-0.5">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <?php if($i <= (int)($rev['rating'])): ?>
                                                <i class="fa-solid fa-star text-yellow-400 text-xs"></i>
                                            <?php else: ?>
                                                <i class="fa-regular fa-star text-yellow-400 text-xs"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="text-[10px] text-gray-400"><?= htmlspecialchars($rev['date_str'] ?? $rev['date']); ?></span>
                                </div>
                            </div>
                            <p class="text-xs text-gray-600 leading-relaxed"><?= htmlspecialchars($rev['comment']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button onclick="handleOpenReviewModal()" class="w-full bg-gray-50 hover:bg-gray-100 text-gray-700 font-semibold py-3.5 rounded-2xl border border-gray-200 text-xs transition flex items-center justify-center gap-2 cursor-pointer shadow-sm">
                        <i class="fa-solid fa-pen-to-square text-primary"></i> Tulis Ulasan Pengalaman Kos Ini
                    </button>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">Lokasi &amp; Jarak ke Kampus UBB</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Titik koordinat akurat di kawasan Balun Ijuk &amp; Pagarawan</p>
                        </div>
                        <span id="distanceBadge" class="bg-orange-100 text-primary text-xs font-bold px-3 py-1 rounded-full">
                            <i class="fa-solid fa-person-walking mr-1"></i> <?= $autoDistance; ?> Km ke UBB
                        </span>
                    </div>

                    <div id="map" class="w-full h-72 rounded-2xl border border-gray-300 shadow-inner z-10 mb-4"></div>

                    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 flex items-start gap-3 text-xs text-gray-600">
                        <i class="fa-solid fa-map-pin text-primary text-base mt-0.5"></i>
                        <div>
                            <strong class="text-gray-900 block mb-0.5">Alamat Lengkap:</strong>
                            <span id="fullAddressDetail"><?= htmlspecialchars($kos['address']); ?> (<?= $autoDistance; ?> Km dari UBB)</span>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80" class="w-14 h-14 rounded-full object-cover border-2 border-primary" alt="Pemilik">
                        <div>
                            <h4 id="ownerName" class="font-bold text-gray-900 text-base"><?= htmlspecialchars($kos['owner']); ?></h4>
                            <p class="text-xs text-gray-500">Mitra Pemilik Terverifikasi NemuKos</p>
                        </div>
                    </div>
                    <a href="https://wa.me/6281234567890" target="_blank" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2.5 rounded-xl text-xs font-semibold shadow transition flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Chat Mitra
                    </a>
                </div>
            </div>

            <!-- Panel Booking -->
            <div>
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-xl sticky top-28">
                    <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-100">
                        <div>
                            <span class="text-xs text-gray-400 block font-medium">Tarif Sewa</span>
                            <div id="kosPrice" class="text-2xl font-black text-gray-900">Rp <?= number_format($kos['price'], 0, ',', '.'); ?> <span class="text-xs font-normal text-gray-500">/ bulan</span></div>
                        </div>
                        <span class="bg-green-50 text-secondary border border-green-200 text-xs font-bold px-2.5 py-1 rounded-lg">Harga Pasti</span>
                    </div>

                    <div class="space-y-4 mb-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Tanggal Masuk Kos</label>
                            <input type="date" id="startDateInput" value="<?= date('Y-m-d'); ?>" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Durasi Sewa</label>
                            <select id="durationSelect" onchange="updateTotalPrice()" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                                <option value="1">1 Bulan (Bulanan)</option>
                                <option value="3">3 Bulan</option>
                                <option value="6">6 Bulan (Hemat)</option>
                                <option value="12">1 Tahun (Tahunan)</option>
                            </select>
                        </div>
                    </div>

                    <?php if ($activeUserBooking): ?>
                        <button type="button" disabled class="w-full text-center bg-gray-300 text-gray-500 font-bold py-4 rounded-2xl transition flex items-center justify-center gap-2 cursor-not-allowed">
                            <i class="fa-solid fa-ban"></i> Sewa Kos Sedang Aktif
                        </button>
                        <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-800 leading-relaxed">
                            <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
                            Anda masih memiliki status sewa aktif di <strong><?= htmlspecialchars($activeUserBooking['kos_name']); ?></strong>. Anda baru dapat menyewa kos kembali setelah masa sewa berakhir atau diakhiri di <a href="dashboard.php" class="underline font-bold text-primary">Dashboard</a>.
                        </div>
                    <?php else: ?>
                        <button onclick="handleBooking()" class="w-full text-center bg-primary hover:bg-orange-700 text-white font-bold py-4 rounded-2xl shadow-lg shadow-orange-500/30 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-shield-halved"></i> Sewa &amp; Rekber Sekarang
                        </button>
                    <?php endif; ?>
                    
                    <div class="mt-4 pt-4 border-t border-gray-100 text-center">
                        <p class="text-xs text-gray-400 flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-lock text-secondary"></i> Dana ditahan Rekber aman hingga Anda masuk kos.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Ulasan -->
    <div id="reviewModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full mx-4 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeReviewModal()" class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="mb-5">
                <h3 class="text-xl font-black text-gray-900">Tulis Ulasan &amp; Penilaian</h3>
                <p class="text-xs text-gray-500 mt-1">Bagikan pengalaman nyata Anda tinggal di kos ini kepada mahasiswa UBB.</p>
            </div>

            <form onsubmit="submitUserReview(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Bintang Penilaian</label>
                    <select id="inputReviewRating" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="5">⭐⭐⭐⭐⭐ (5/5 - Sangat Memuaskan &amp; Nyaman)</option>
                        <option value="4">⭐⭐⭐⭐ (4/5 - Bagus, Bersih &amp; Strategis)</option>
                        <option value="3">⭐⭐⭐ (3/5 - Cukup Standar)</option>
                        <option value="2">⭐⭐ (2/5 - Kurang Memuaskan)</option>
                        <option value="1">⭐ (1/5 - Buruk)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Komentar Pengalaman</label>
                    <textarea id="inputReviewComment" rows="4" required placeholder="Contoh: Ibu kos ramah banget, dekat sekali dengan fakultas pertanian, air lancar dan wifi kencang..." class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none"></textarea>
                </div>
                <button type="submit" class="w-full bg-primary hover:bg-orange-700 text-white font-bold py-3.5 rounded-2xl text-sm transition shadow-lg shadow-orange-500/30 cursor-pointer">
                    Kirim Ulasan Sekarang
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Login/Register -->
    <div id="loginModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full mx-4 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeLoginModal()" class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            
            <div class="text-center mb-6">
                <h3 id="authModalTitle" class="text-2xl font-black text-gray-900">Masuk ke NemuKos</h3>
                <p id="activeRoleIndicator" class="text-xs text-gray-500 mt-1">Masuk sebagai Pembeli Kos</p>
            </div>

            <div class="flex gap-2 mb-6 p-1 bg-gray-100 rounded-2xl">
                <button type="button" id="roleBtnBuyer" onclick="setLoginRole('student')" class="flex-1 py-3 text-xs font-bold rounded-2xl bg-primary text-white shadow-md transition cursor-pointer text-center">
                    <i class="fa-solid fa-user mr-1"></i> Pembeli Kos
                </button>
                <button type="button" id="roleBtnSeller" onclick="setLoginRole('seller')" class="flex-1 py-3 text-xs font-bold rounded-2xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer text-center">
                    <i class="fa-solid fa-store mr-1"></i> Pemilik Kos
                </button>
            </div>

            <div id="formLoginSection">
                <form onsubmit="handleManualLogin(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email</label>
                        <input type="email" id="loginEmail" required placeholder="fazi.fernanza@student.ubb.ac.id" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Kata Sandi</label>
                        <input type="password" id="loginPassword" required placeholder="••••••••" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <button type="submit" class="w-full bg-primary hover:bg-orange-700 text-white font-bold py-3.5 rounded-2xl transition shadow-lg text-sm cursor-pointer">
                        Masuk Sekarang
                    </button>
                </form>
                
                <div class="mt-6 text-center text-xs text-gray-500">
                    *belum mempunyai akun? <button type="button" onclick="switchAuthMode('register')" class="text-blue-600 font-bold hover:underline cursor-pointer">daftar sekarang</button>
                </div>
            </div>

            <div id="formRegisterSection" class="hidden">
                <form onsubmit="handleManualRegister(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nama Lengkap</label>
                        <input type="text" id="registerName" required placeholder="Fazi Fernanza" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email Kampus / Utama</label>
                        <input type="email" id="registerEmail" required placeholder="fazi.fernanza@student.ubb.ac.id" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nomor WhatsApp</label>
                        <input type="tel" id="registerPhone" placeholder="081234567890" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Kata Sandi</label>
                        <input type="password" id="registerPassword" required placeholder="••••••••" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <button type="submit" class="w-full bg-secondary hover:bg-green-700 text-white font-bold py-3.5 rounded-2xl transition shadow-lg text-sm cursor-pointer">
                        Daftar Akun Baru
                    </button>
                </form>
                
                <div class="mt-6 text-center text-xs text-gray-500">
                    Sudah punya akun? <button type="button" onclick="switchAuthMode('login')" class="text-blue-600 font-bold hover:underline cursor-pointer">Masuk di sini</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="auth.js?v=<?php echo time(); ?>"></script>

    <script>
        const baseMonthlyPrice = <?= $kos['price']; ?>;
        const kosLat = <?= (float)$kos['lat']; ?>;
        const kosLng = <?= (float)$kos['lng']; ?>;
        const kosName = "<?= htmlspecialchars($kos['name'], ENT_QUOTES); ?>";
        const kosAddress = "<?= htmlspecialchars($kos['address'], ENT_QUOTES); ?>";
        const ubbLat = <?= $ubbLat; ?>;
        const ubbLng = <?= $ubbLng; ?>;
        const ubbName = <?= json_encode($ubbName); ?>;
        const hasActiveBooking = <?= $activeUserBooking ? 'true' : 'false'; ?>;
        const activeBookingKosName = <?= json_encode($activeUserBooking['kos_name'] ?? ''); ?>;

        window.onload = function() {
            renderAuthNav();
            initMap();
            updateTotalPrice();
        }

        function renderAuthNav() {
            updateNavbarAuth(); // Panggil fungsi terpusat dari auth.js
        }

        function updateTotalPrice() {
            const durationSelect = document.getElementById('durationSelect');
            const selectedMonths = parseInt(durationSelect.value, 10);
            
            let label = '/ bulan';
            if (selectedMonths === 3) label = '/ 3 bulan';
            else if (selectedMonths === 6) label = '/ 6 bulan';
            else if (selectedMonths === 12) label = '/ tahun';

            const totalPrice = baseMonthlyPrice * selectedMonths;
            const formattedPrice = 'Rp ' + totalPrice.toLocaleString('id-ID');

            document.getElementById('kosPrice').innerHTML = `${formattedPrice} <span class="text-xs font-normal text-gray-500">${label}</span>`;
        }

        function initMap() {
            const googleMap = L.map('map').setView([kosLat, kosLng], 15);

            // Tampilan Peta Google Maps
            L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&hl=id&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['0', '1', '2', '3'],
                attribution: '&copy; Google Maps'
            }).addTo(googleMap);

            // Pin Merah Google Maps untuk Titik Lokasi Kos
            const kosPinIcon = L.divIcon({
                className: '',
                html: `<div style="position:relative;width:30px;height:40px;display:flex;align-items:center;justify-content:center;">
                        <svg viewBox="0 0 24 36" width="30" height="40" style="filter:drop-shadow(0 2px 4px rgba(0,0,0,0.35));">
                            <path d="M12 0C5.37 0 0 5.37 0 12c0 9 12 24 12 24s12-15 12-24C24 5.37 18.63 0 12 0z" fill="#EA4335"/>
                            <circle cx="12" cy="12" r="4.5" fill="#811411"/>
                        </svg>
                       </div>`,
                iconSize: [30, 40],
                iconAnchor: [15, 40],
                popupAnchor: [0, -36]
            });

            // Pin Biru/Tujuan untuk Universitas Bangka Belitung
            const ubbPinIcon = L.divIcon({
                className: '',
                html: `<div style="position:relative;width:30px;height:40px;display:flex;align-items:center;justify-content:center;">
                        <svg viewBox="0 0 24 36" width="30" height="40" style="filter:drop-shadow(0 2px 4px rgba(0,0,0,0.35));">
                            <path d="M12 0C5.37 0 0 5.37 0 12c0 9 12 24 12 24s12-15 12-24C24 5.37 18.63 0 12 0z" fill="#1A73E8"/>
                            <circle cx="12" cy="12" r="4.5" fill="#FFFFFF"/>
                        </svg>
                       </div>`,
                iconSize: [30, 40],
                iconAnchor: [15, 40],
                popupAnchor: [0, -36]
            });

            const kosMarker = L.marker([kosLat, kosLng], { icon: kosPinIcon }).addTo(googleMap)
                .bindPopup(`<b>${kosName}</b><br>${kosAddress}`);

            const ubbMarker = L.marker([ubbLat, ubbLng], { icon: ubbPinIcon }).addTo(googleMap)
                .bindPopup(`<b>${ubbName}</b><br>Titik Tujuan Kampus`);

            // Gambar Rute Biru Google Maps dari Titik Kos ke Universitas Bangka Belitung
            const routeApiUrl = `https://router.project-osrm.org/route/v1/driving/${kosLng},${kosLat};${ubbLng},${ubbLat}?overview=full&geometries=geojson`;

            fetch(routeApiUrl)
                .then(res => res.json())
                .then(data => {
                    if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                        const latLngs = data.routes[0].geometry.coordinates.map(coord => [coord[1], coord[0]]);

                        // Garis tepi biru tua & garis utama biru Google Maps (#4285F4)
                        L.polyline(latLngs, {
                            color: '#185ABC',
                            weight: 8,
                            opacity: 0.9,
                            lineCap: 'round',
                            lineJoin: 'round'
                        }).addTo(googleMap);

                        const routeLine = L.polyline(latLngs, {
                            color: '#4285F4',
                            weight: 5,
                            opacity: 1,
                            lineCap: 'round',
                            lineJoin: 'round'
                        }).addTo(googleMap);

                        googleMap.fitBounds(routeLine.getBounds(), { padding: [45, 45] });
                        kosMarker.openPopup();
                    } else {
                        throw new Error('Route unavailable');
                    }
                })
                .catch(() => {
                    // Fallback garis rute biru langsung jika layanan routing sedang tidak terjangkau
                    const fallbackCoords = [[kosLat, kosLng], [ubbLat, ubbLng]];
                    L.polyline(fallbackCoords, {
                        color: '#185ABC',
                        weight: 8,
                        opacity: 0.9
                    }).addTo(googleMap);

                    const fallbackLine = L.polyline(fallbackCoords, {
                        color: '#4285F4',
                        weight: 5,
                        opacity: 1
                    }).addTo(googleMap);

                    googleMap.fitBounds(fallbackLine.getBounds(), { padding: [45, 45] });
                    kosMarker.openPopup();
                });
        }

        function handleOpenReviewModal() {
            const isLoggedIn = localStorage.getItem('nemukos_logged_in');
            if(isLoggedIn !== 'true') {
                showToast('Akses Dibatasi', 'Silakan masuk terlebih dahulu untuk menulis ulasan kos.', 'error', function() {
                    openLoginModal();
                });
            } else {
                document.getElementById('reviewModal').classList.remove('hidden');
            }
        }

        function closeReviewModal() {
            document.getElementById('reviewModal').classList.add('hidden');
        }

        function submitUserReview(event) {
            event.preventDefault();
            const comment = document.getElementById('inputReviewComment').value;
            if(!comment.trim()) return;

            closeReviewModal();
            showToast('Berhasil!', 'Ulasan dan penilaian Anda berhasil dikirimkan.', 'success');
            setTimeout(() => { location.reload(); }, 1000);
        }

        function handleBooking() {
            const isLoggedIn = localStorage.getItem('nemukos_logged_in');
            const userRole = localStorage.getItem('nemukos_role');
            const urlParams = new URLSearchParams(window.location.search);
            const kosId = urlParams.get('id') || "1";
            const durationMonths = document.getElementById('durationSelect').value;
            const startDate = document.getElementById('startDateInput').value;

            if(isLoggedIn !== 'true') {
                showToast('Akses Dibatasi', 'Silakan masuk atau daftar terlebih dahulu untuk menyewa kos.', 'error', function() {
                    openLoginModal();
                });
                return;
            }

            if(userRole === 'seller') {
                showToast('Akses Ditolak', 'Akun Mitra (Penjual) tidak dapat melakukan transaksi penyewaan kos.', 'error');
                return;
            }

            if(hasActiveBooking) {
                showToast('Sewa Tidak Dapat Dilakukan', `Anda masih memiliki status sewa aktif di ${activeBookingKosName}. Selesaikan atau akhiri masa sewa di Dashboard terlebih dahulu.`, 'error');
                return;
            }

            window.location.href = `checkout.php?id=${kosId}&duration=${durationMonths}&date=${startDate}`;
        }
    </script>
</body>
</html>
