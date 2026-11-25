<?php
require_once 'koneksi.php';

// Ambil data kos dari View Database
$stmt = $pdo->query("SELECT * FROM view_kos_lengkap ORDER BY distance_km ASC");
$kosList = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NemuKos - Cari Kos Kampus UBB Balun Ijuk &amp; Pagarawan</title>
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
    
    <!-- Script Cloudflare Turnstile (Anti-Spam CDN) -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</head>
<body class="bg-white text-gray-800 font-sans">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 bg-white border-b border-gray-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="index.php" class="text-2xl font-black text-primary tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-house-chimney"></i> Nemu<span class="text-gray-900">Kos</span>
                </a>
                <span class="hidden md:inline-block text-xs bg-orange-100 text-primary font-semibold px-2.5 py-1 rounded-full">Area UBB &amp; Sekitarnya</span>
            </div>

            <!-- Search Bar Cepat -->
            <div class="hidden lg:flex items-center bg-gray-100 rounded-full px-4 py-2 w-96 border border-gray-200 focus-within:border-primary">
                <i class="fa-solid fa-magnifying-glass text-gray-400 mr-2"></i>
                <input type="text" id="searchInput" placeholder="Cari nama kos atau lokasi..." class="bg-transparent text-sm w-full focus:outline-none" oninput="filterKos()">
            </div>

            <div class="flex items-center space-x-4">
                <!-- Link Dashboard Dinamis -->
                <a id="navDashboardLink" href="dashboard.php" class="text-sm font-medium text-gray-700 hover:text-primary transition hidden sm:inline-block">
                    <i class="fa-solid fa-bookmark mr-1"></i> Dashboard
                </a>
                <!-- Tombol Profil / Login Dinamis -->
                <button id="navLoginBtn" type="button" class="bg-primary hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-md transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-user"></i> <span id="navLoginText">Masuk / Daftar</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Hero / Filter Section -->
    <section class="bg-gradient-to-b from-orange-50 to-white py-8 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-6">
                <h1 class="text-3xl font-extrabold text-gray-900">Temukan Kos Impian di Sekitar Universitas Bangka Belitung</h1>
                <p class="text-gray-600 text-sm mt-1">Cari kos aman, nyaman, dan transparan dengan sistem Rekber terpercaya.</p>
            </div>

            <!-- Filter Kotak Interaktif -->
            <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-100 max-w-5xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Lokasi</label>
                        <select id="filterLocation" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" onchange="filterKos()">
                            <option value="all">Semua Lokasi</option>
                            <option value="balun ijuk">Balun Ijuk</option>
                            <option value="pagarawan">Pagarawan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Rentang Harga</label>
                        <select id="filterPrice" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" onchange="filterKos()">
                            <option value="all">Semua Harga</option>
                            <option value="500-700">Rp 500rb - 700rb</option>
                            <option value="700-1000">Rp 700rb - 1 Juta</option>
                            <option value="1000-1500">Rp 1 Juta - 1.5 Juta</option>
                            <option value="1500-2000">&gt; Rp 1.5 Juta (s/d 2 Juta+)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Jenis Kos</label>
                        <select id="filterType" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" onchange="filterKos()">
                            <option value="all">Semua Jenis</option>
                            <option value="putra">Kos Putra</option>
                            <option value="putri">Kos Putri</option>
                            <option value="campur">Kos Campur</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Jarak ke Kampus</label>
                        <select id="filterDistance" class="w-full bg-gray-50 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" onchange="filterKos()">
                            <option value="all">Semua Jarak</option>
                            <option value="0-1">0 - 1 Km</option>
                            <option value="1-2">1 - 2 Km</option>
                            <option value="2-3">2 - 3 Km</option>
                            <option value="3-4">3 - 4 Km</option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button onclick="resetFilter()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold py-2.5 rounded-xl transition text-sm cursor-pointer">
                            <i class="fa-solid fa-rotate-right mr-2"></i> Reset
                        </button>
                    </div>
                </div>

                <!-- Checkbox Fasilitas -->
                <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap items-center gap-4 text-xs font-medium text-gray-600">
                    <span class="font-bold text-gray-700"><i class="fa-solid fa-list-check text-primary mr-1"></i> Fasilitas:</span>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="ac" onchange="filterKos()"> AC</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="wifi" onchange="filterKos()"> Wi-Fi</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="km_dalam" onchange="filterKos()"> KM Dalam</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="parkir" onchange="filterKos()"> Parkir</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="kasur" onchange="filterKos()"> Kasur</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="lemari" onchange="filterKos()"> Lemari</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="tv" onchange="filterKos()"> TV</label>
                    <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" class="facility-checkbox rounded text-primary focus:ring-primary" value="kompor" onchange="filterKos()"> Kompor</label>
                </div>
            </div>
        </div>
    </section>

    <!-- Katalog Kartu Kos -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-900">Pilihan Kos Tersedia <span class="text-xs text-secondary bg-green-50 border border-green-200 px-2.5 py-1 rounded-full font-medium ml-2">● Real-Time Stok Aktif</span></h2>
            <span id="resultCount" class="text-sm text-gray-500">Menampilkan <?= count($kosList); ?> Kos</span>
        </div>

        <div id="kosContainer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($kosList as $kos): 
                $autoDistance = $kos['distance_km'];
                
                // Gunakan mapping langsung dari area_lokasi database baru
                $locationKeyword = strtolower($kos['area_lokasi'] ?? 'balun ijuk');
                
                $facLower = strtolower($kos['facilities']);
                $facDataAttr = "";
                if(strpos($facLower, 'ac') !== false) $facDataAttr .= "ac ";
                if(strpos($facLower, 'wi-fi') !== false || strpos($facLower, 'wifi') !== false) $facDataAttr .= "wifi ";
                if(strpos($facLower, 'dalam') !== false) $facDataAttr .= "km_dalam ";
                if(strpos($facLower, 'parkir') !== false) $facDataAttr .= "parkir ";
                if(strpos($facLower, 'kasur') !== false) $facDataAttr .= "kasur ";
                if(strpos($facLower, 'lemari') !== false) $facDataAttr .= "lemari ";
                if(strpos($facLower, 'tv') !== false) $facDataAttr .= "tv ";
                if(strpos($facLower, 'kompor') !== false) $facDataAttr .= "kompor ";
            ?>
            <div class="kos-card bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition group" 
                 data-name="<?= strtolower($kos['name']); ?>" 
                 data-location="<?= $locationKeyword; ?>" 
                 data-price="<?= $kos['price']; ?>" 
                 data-type="<?= strtolower($kos['type']); ?>" 
                 data-distance="<?= $autoDistance; ?>" 
                 data-facility="<?= trim($facDataAttr); ?>">
                <div class="relative overflow-hidden aspect-video">
                    <img src="<?= htmlspecialchars($kos['main_img']); ?>" alt="Kos" class="object-cover w-full h-full group-hover:scale-105 transition duration-300">
                    <span class="absolute top-3 left-3 bg-white/90 backdrop-blur text-xs font-bold px-3 py-1 rounded-full text-gray-800 shadow"><?= htmlspecialchars($kos['type']); ?></span>
                    
                    <!-- Ini penyesuaian untuk database baru (available_rooms) -->
                    <span class="absolute bottom-3 left-3 bg-secondary text-white text-xs font-semibold px-2.5 py-1 rounded-lg">Sisa <?= $kos['available_rooms']; ?> Kamar</span>
                </div>
                <div class="p-5">
                    <div class="flex items-center justify-between mb-1">
                        <div class="text-xs text-primary font-bold"><i class="fa-solid fa-location-dot mr-1"></i> <?= ucwords($locationKeyword); ?> (<?= $autoDistance; ?> Km)</div>
                        <div class="flex items-center gap-1 text-xs font-bold text-amber-500 bg-amber-50 px-2 py-0.5 rounded-lg border border-amber-100">
                            <i class="fa-solid fa-star"></i> <?= $kos['rating']; ?> <span class="text-gray-400 font-normal">(<?= $kos['total_reviews']; ?>)</span>
                        </div>
                    </div>
                    <h3 class="font-bold text-lg text-gray-900 group-hover:text-primary transition"><?= htmlspecialchars($kos['name']); ?></h3>
                    <p class="text-gray-500 text-xs mt-1"><?= htmlspecialchars($kos['address']); ?></p>
                    
                    <div class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between">
                        <div>
                            <span class="text-xs text-gray-400">Harga per bulan</span>
                            <div class="text-lg font-black text-gray-900">Rp <?= number_format($kos['price'], 0, ',', '.'); ?></div>
                        </div>
                        <a href="detail.php?id=<?= $kos['id']; ?>" class="bg-orange-50 hover:bg-primary text-primary hover:text-white font-semibold text-sm px-4 py-2 rounded-xl transition border border-orange-200">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="noResult" class="text-center py-12 hidden">
            <i class="fa-solid fa-triangle-exclamation text-4xl text-gray-300 mb-3"></i>
            <p class="text-gray-500 font-medium">Tidak ada kos yang sesuai dengan filter atau pencarian Anda.</p>
        </div>
    </main>

    <!-- Modal Masuk / Daftar Manual -->
    <div id="loginModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-3xl p-8 max-w-md w-full mx-4 shadow-2xl relative max-h-[90vh] overflow-y-auto">
            <button onclick="closeLoginModal()" class="absolute top-5 right-5 text-gray-400 hover:text-gray-700 text-lg cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
            
            <div class="text-center mb-6">
                <h3 id="authModalTitle" class="text-2xl font-black text-gray-900">Masuk ke NemuKos</h3>
                <p id="activeRoleIndicator" class="text-xs text-gray-500 mt-1">Masuk sebagai Pembeli Kos</p>
            </div>

            <!-- Opsi Peran Pembeli & Pemilik Kos -->
            <div class="flex gap-2 mb-6 p-1 bg-gray-100 rounded-2xl">
                <button type="button" id="roleBtnBuyer" onclick="setLoginRole('student')" class="flex-1 py-3 text-xs font-bold rounded-2xl bg-primary text-white shadow-md transition cursor-pointer text-center">
                    <i class="fa-solid fa-user mr-1"></i> Pembeli Kos
                </button>
                <button type="button" id="roleBtnSeller" onclick="setLoginRole('seller')" class="flex-1 py-3 text-xs font-bold rounded-2xl bg-gray-100 text-gray-600 hover:bg-gray-200 transition cursor-pointer text-center">
                    <i class="fa-solid fa-store mr-1"></i> Pemilik Kos
                </button>
            </div>

            <!-- Form Login -->
            <div id="formLoginSection">
                <form onsubmit="handleManualLogin(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email</label>
                        <input type="email" id="loginEmail" required placeholder="fazi.fernanza@student.ubb.ac.id" autocomplete="username"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Kata Sandi</label>
                        <input type="password" id="loginPassword" required placeholder="••••••••" autocomplete="new-password"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>

                    <!-- Widget Cloudflare Turnstile Anti-Spam -->
                    <div class="flex justify-center pt-1">
                        <div class="cf-turnstile" data-sitekey="1x00000000000000000000AA" data-theme="light"></div>
                    </div>

                    <button type="submit" class="w-full bg-primary hover:bg-orange-700 text-white font-bold py-3.5 rounded-2xl transition shadow-lg text-sm cursor-pointer">
                        Masuk Sekarang
                    </button>
                </form>
                
                <div class="mt-6 text-center text-xs text-gray-500">
                    *belum mempunyai akun? <button type="button" onclick="switchAuthMode('register')" class="text-blue-600 font-bold hover:underline cursor-pointer">daftar sekarang</button>
                </div>
            </div>

            <!-- Form Register -->
            <div id="formRegisterSection" class="hidden">
                <form onsubmit="handleManualRegister(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nama Lengkap</label>
                        <input type="text" id="registerName" required placeholder="Fazi Fernanza" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Email Kampus / Utama</label>
                        <input type="email" id="registerEmail" required placeholder="fazi.fernanza@student.ubb.ac.id" autocomplete="username"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Nomor WhatsApp</label>
                        <input type="tel" id="registerPhone" placeholder="081234567890" 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Kata Sandi</label>
                        <input type="password" id="registerPassword" required placeholder="••••••••" autocomplete="new-password"
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    </div>

                    <!-- Widget Cloudflare Turnstile Anti-Spam -->
                    <div class="flex justify-center pt-1">
                        <div class="cf-turnstile" data-sitekey="1x00000000000000000000AA" data-theme="light"></div>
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

    <footer class="bg-gray-900 text-white py-12 mt-16 text-center text-xs">
        &copy; 2026 Fazi Fernanza - Bisnis Digital Universitas Bangka Belitung.
    </footer>

    <script src="auth.js?v=<?php echo time(); ?>"></script>
    <script>
        function filterKos() {
            const searchVal = document.getElementById('searchInput').value.toLowerCase();
            const locationVal = document.getElementById('filterLocation').value;
            const priceVal = document.getElementById('filterPrice').value;
            const typeVal = document.getElementById('filterType').value;
            const distanceVal = document.getElementById('filterDistance').value;
            
            const checkboxes = document.querySelectorAll('.facility-checkbox:checked');
            const selectedFacilities = Array.from(checkboxes).map(cb => cb.value);

            const cards = document.querySelectorAll('.kos-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                const location = card.getAttribute('data-location');
                const price = parseInt(card.getAttribute('data-price'));
                const type = card.getAttribute('data-type');
                const distance = parseFloat(card.getAttribute('data-distance'));
                const facilityStr = card.getAttribute('data-facility');

                let matchSearch = name.includes(searchVal);
                let matchLocation = (locationVal === 'all' || location === locationVal);
                
                let matchPrice = true;
                if (priceVal !== 'all') {
                    if (priceVal === '500-700') matchPrice = (price >= 500000 && price <= 700000);
                    else if (priceVal === '700-1000') matchPrice = (price > 700000 && price <= 1000000);
                    else if (priceVal === '1000-1500') matchPrice = (price > 1000000 && price <= 1500000);
                    else if (priceVal === '1500-2000') matchPrice = (price > 1500000);
                }

                let matchType = (typeVal === 'all' || type === typeVal);

                let matchDistance = true;
                if (distanceVal !== 'all') {
                    if (distanceVal === '0-1') matchDistance = (distance >= 0 && distance <= 1);
                    else if (distanceVal === '1-2') matchDistance = (distance > 1 && distance <= 2);
                    else if (distanceVal === '2-3') matchDistance = (distance > 2 && distance <= 3);
                    else if (distanceVal === '3-4') matchDistance = (distance > 3 && distance <= 4);
                }

                let matchFacility = true;
                selectedFacilities.forEach(fac => {
                    if(!facilityStr.includes(fac)) matchFacility = false;
                });

                if(matchSearch && matchLocation && matchPrice && matchType && matchDistance && matchFacility) {
                    card.style.display = 'block';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            document.getElementById('resultCount').innerText = `Menampilkan ${visibleCount} Kos`;
            const noResult = document.getElementById('noResult');
            if(visibleCount === 0) noResult.classList.remove('hidden');
            else noResult.classList.add('hidden');
        }

        function resetFilter() {
            document.getElementById('searchInput').value = '';
            document.getElementById('filterLocation').value = 'all';
            document.getElementById('filterPrice').value = 'all';
            document.getElementById('filterType').value = 'all';
            document.getElementById('filterDistance').value = 'all';
            document.querySelectorAll('.facility-checkbox').forEach(cb => cb.checked = false);
            filterKos();
        }
    </script>
</body>
</html>