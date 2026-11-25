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
$error_msg = '';

// Validasi rentang koordinat geografis yang sah
function isValidGmapsCoords($lat, $lng) {
    if (!is_numeric($lat) || !is_numeric($lng)) return false;
    $lat = (float)$lat;
    $lng = (float)$lng;
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) return false;
    if ($lat == 0.0 && $lng == 0.0) return false;
    return true;
}

// Ekstraksi koordinat dari string URL (prioritas pin akurat terlebih dahulu)
function extractCoordsFromGmapsString($rawStr) {
    if (empty($rawStr)) return null;

    // Jika URL terbungkus parameter redirect Google (misal consent.google.com?continue=... atau google.com/url?q=...)
    if (preg_match('/[?&](?:continue|url|q)=(https?%3A%2F%2F[^&]+)/i', $rawStr, $wrapMatch)) {
        $rawStr = urldecode($wrapMatch[1]);
    }

    $decoded = urldecode($rawStr);

    // 1. Prioritas Tertinggi: Pin tempat spesifik (!8m2!3dLAT!4dLNG)
    if (preg_match('/!8m2!3d(-?\d+\.\d{3,})!4d(-?\d+\.\d{3,})/', $decoded, $matches)) {
        if (isValidGmapsCoords($matches[1], $matches[2])) {
            return ['lat' => (float)$matches[1], 'lng' => (float)$matches[2]];
        }
    }

    // 2. Pin data protobuf (!3dLAT!4dLNG - ambil kemunculan terakhir sebagai titik tujuan utama)
    if (preg_match_all('/!3d(-?\d+\.\d{3,})!4d(-?\d+\.\d{3,})/', $decoded, $allMatches) && !empty($allMatches[1])) {
        $lastIdx = count($allMatches[1]) - 1;
        $lat = $allMatches[1][$lastIdx];
        $lng = $allMatches[2][$lastIdx];
        if (isValidGmapsCoords($lat, $lng)) {
            return ['lat' => (float)$lat, 'lng' => (float)$lng];
        }
    }

    // 3. Parameter query eksplisit (q=, ll=, query=, destination=, center=, sll=)
    if (preg_match('/(?:q|ll|query|destination|center|sll)=(?:loc:)?(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/i', $decoded, $matches)) {
        if (isValidGmapsCoords($matches[1], $matches[2])) {
            return ['lat' => (float)$matches[1], 'lng' => (float)$matches[2]];
        }
    }

    // 4. Path koordinat langsung (/place/lat,lng atau /search/lat,lng atau /dir//lat,lng)
    if (preg_match('/\/(?:place|search|dir)\/[^\/@]*?(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/i', $decoded, $matches)) {
        if (isValidGmapsCoords($matches[1], $matches[2])) {
            return ['lat' => (float)$matches[1], 'lng' => (float)$matches[2]];
        }
    }

    // 5. Fallback Viewport/Kamera (/@latitude,longitude) jika pin spesifik tidak tersedia di URL
    if (preg_match('/@(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/', $decoded, $matches)) {
        if (isValidGmapsCoords($matches[1], $matches[2])) {
            return ['lat' => (float)$matches[1], 'lng' => (float)$matches[2]];
        }
    }

    return null;
}

// 1. FUNGSI PARSER KOORDINAT GOOGLE MAPS (PHP SERVER-SIDE)
function parseGmapsLatLng($url) {
    $url = trim($url);
    if (empty($url)) return null;

    // Cek langsung jika URL sudah memuat koordinat lengkap
    $directCoords = extractCoordsFromGmapsString($url);
    if ($directCoords) {
        return $directCoords;
    }

    // Ikuti redirect & ambil konten halaman untuk link pendek (maps.app.goo.gl / goo.gl) atau link tempat tanpa koordinat di URL
    $effectiveUrl = $url;
    $htmlBody = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7']
        ]);
        $response = curl_exec($ch);
        if ($response !== false) {
            $htmlBody = $response;
        }
        $infoUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        if (!empty($infoUrl)) {
            $effectiveUrl = $infoUrl;
        }
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'follow_location' => 1,
                'max_redirects'   => 10,
                'timeout'         => 8,
                'header'          => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)\r\n"
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false
            ]
        ]);
        $headers = @get_headers($url, 1, $ctx);
        if ($headers && isset($headers['Location'])) {
            $effectiveUrl = is_array($headers['Location']) ? end($headers['Location']) : $headers['Location'];
        }
        $body = @file_get_contents($effectiveUrl, false, $ctx);
        if ($body !== false) {
            $htmlBody = $body;
        }
    }

    // Cek koordinat dari URL hasil redirect
    $resolvedCoords = extractCoordsFromGmapsString($effectiveUrl);
    if ($resolvedCoords) {
        return $resolvedCoords;
    }

    // Jika URL hasil redirect belum memuat angka koordinat, ekstrak dari body HTML Google Maps
    if (!empty($htmlBody)) {
        // Pola pin dalam HTML / canonical / meta
        $bodyCoords = extractCoordsFromGmapsString($htmlBody);
        if ($bodyCoords) {
            return $bodyCoords;
        }

        // Pola APP_INITIALIZATION_STATE Google Maps: [null,null,LAT,LNG]
        if (preg_match('/\[null,null,(-?\d+\.\d{4,}),(-?\d+\.\d{4,})\]/', $htmlBody, $jsMatches)) {
            if (isValidGmapsCoords($jsMatches[1], $jsMatches[2])) {
                return ['lat' => (float)$jsMatches[1], 'lng' => (float)$jsMatches[2]];
            }
        }
    }

    return null;
}

// 2. FUNGSI HITUNG JARAK KE UBB BALUN IJUK (HAVERSINE FORMULA)
function calculateDistanceToUBB($lat, $lng) {
    $ubbLat = -2.08389; // Koordinat Kampus UBB Balun Ijuk
    $ubbLng = 106.11585;
    $earthRadius = 6371; // Radius bumi (Km)

    $dLat = deg2rad($lat - $ubbLat);
    $dLng = deg2rad($lng - $ubbLng);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($ubbLat)) * cos(deg2rad($lat)) *
         sin($dLng / 2) * sin($dLng / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 2);
}

// Endpoint AJAX untuk resolve link pendek Google Maps secara real-time saat ditempel di input
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve_gmaps') {
    header('Content-Type: application/json');
    $link = trim($_POST['gmaps_link'] ?? '');
    $coords = parseGmapsLatLng($link);
    if ($coords) {
        echo json_encode([
            'status'      => 'success',
            'lat'         => $coords['lat'],
            'lng'         => $coords['lng'],
            'distance_km' => calculateDistanceToUBB($coords['lat'], $coords['lng'])
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// FUNGSI UPLOAD GAMBAR MENJADI LINK URL / PATH LOKAL
function uploadImageToURL($fileKey, $uploadDir, $defaultImg) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        
        // Membersihkan nama file agar aman dijadikan URL
        $cleanFileName = preg_replace('/[^A-Za-z0-9.\-]/', '_', basename($_FILES[$fileKey]['name']));
        $fileName = time() . '_' . rand(100, 999) . '_' . $cleanFileName;
        $targetFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetFile)) {
            return $targetFile; // Mengembalikan path sebagai URL (otomatis masuk ke Database)
        }
    }
    return $defaultImg; // Kembali ke gambar default jika tidak ada file yang diunggah
}

// 3. PROSES SUBMIT FORM KOS BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $area_location = trim($_POST['area_location'] ?? 'Balun Ijuk');
    $gmaps_link = trim($_POST['gmaps_link'] ?? '');
    $raw_address = trim($_POST['address'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $type = $_POST['type'] ?? 'Campur';
    $rooms_count = (int)($_POST['rooms_count'] ?? 1);
    $description = trim($_POST['description'] ?? '');
    $rules = trim($_POST['rules'] ?? '');

    // Gabungkan area lokasi ke alamat agar filter lokasi di index.php bekerja 100% akurat
    if (strpos(strtolower($raw_address), strtolower($area_location)) === false) {
        $address = $raw_address . ", Area " . $area_location;
    } else {
        $address = $raw_address;
    }

    // Default Koordinat Lokasi (Jika link maps tidak diisi)
    $lat = ($area_location === 'Pagarawan') ? -2.091200 : -2.084500;
    $lng = ($area_location === 'Pagarawan') ? 106.121500 : 106.116200;

    // Auto-detect koordinat presisi dari link Google Maps (Menarik Titik Secara Akurat)
    $gmapsValid = true;
    if (!empty($gmaps_link)) {
        $parsedCoords = parseGmapsLatLng($gmaps_link);
        if ($parsedCoords) {
            $lat = $parsedCoords['lat'];
            $lng = $parsedCoords['lng'];
        } else {
            $gmapsValid = false;
        }
    }

    // Hitung jarak ke UBB
    $distance_km = calculateDistanceToUBB($lat, $lng);

    // Olah Fasilitas
    $facilities_array = $_POST['facilities'] ?? [];
    if (!empty($_POST['custom_facilities'])) {
        $custom_facs = array_map('trim', explode(',', $_POST['custom_facilities']));
        $facilities_array = array_merge($facilities_array, $custom_facs);
    }
    $facilities = implode(', ', array_unique($facilities_array));
    if (empty($facilities)) {
        $facilities = 'Kasur, Lemari, Parkir';
    }

    // PROSES UPLOAD FILE MENJADI TAUTAN OTOMATIS
    $uploadDir = 'uploads/';
    $defaultMain = 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=800&q=80';
    $defaultSub1 = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80';
    $defaultSub2 = 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80';

    $main_img = uploadImageToURL('main_img_file', $uploadDir, $defaultMain);
    $sub_img1 = uploadImageToURL('sub_img1_file', $uploadDir, $defaultSub1);
    $sub_img2 = uploadImageToURL('sub_img2_file', $uploadDir, $defaultSub2);

    if (empty($name) || empty($raw_address) || $price <= 0) {
        $error_msg = "Nama Kos, Alamat Lengkap, dan Harga Sewa wajib diisi!";
    } elseif (!$gmapsValid) {
        $error_msg = "Titik koordinat tidak ditemukan dari link Google Maps tersebut. Pastikan Anda menyalin link lokasi/pin yang valid dari Google Maps.";
    } else {
        try {
            $koordinat = sprintf('POINT(%.8F %.8F)', (float)$lng, (float)$lat);
            
            // Query Insert ke Database MySQL
            $stmt = $pdo->prepare("
                INSERT INTO kos 
                (seller_id, name, address, area_lokasi, price, type, total_rooms, available_rooms, facilities, rules, description, main_img, sub_img1, sub_img2, owner, koordinat) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ST_GeomFromText(?))
            ");

            $stmt->execute([
                $seller_id,
                $name,
                $address,
                $area_location,
                $price,
                $type,
                $rooms_count, // Set total_rooms
                $rooms_count, // Set available_rooms
                $facilities,
                $rules,
                $description,
                $main_img,    // Masuk sebagai URL lokal (uploads/...)
                $sub_img1,    // Masuk sebagai URL lokal (uploads/...)
                $sub_img2,    // Masuk sebagai URL lokal (uploads/...)
                $seller_name,
                $koordinat    // Masuk sebagai Spatial Data
            ]);

            // Berhasil: Pengalihan ke Dashboard Penjual (Notifikasi Sukses)
            header("Location: dashboard_seller.php?status=added");
            exit;

        } catch (PDOException $e) {
            try {
                // Fallback jika Point Geometry gagal
                $stmtFallback = $pdo->prepare("
                    INSERT INTO kos 
                    (seller_id, name, address, area_lokasi, price, type, total_rooms, available_rooms, facilities, rules, description, main_img, sub_img1, sub_img2, owner) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmtFallback->execute([
                    $seller_id,
                    $name,
                    $address,
                    $area_location,
                    $price,
                    $type,
                    $rooms_count,
                    $rooms_count,
                    $facilities,
                    $rules,
                    $description,
                    $main_img,
                    $sub_img1,
                    $sub_img2,
                    $seller_name
                ]);

                header("Location: dashboard_seller.php?status=added");
                exit;
            } catch (PDOException $e2) {
                $error_msg = "Gagal menyimpan ke database: " . $e2->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kos Baru - NemuKos Mitra</title>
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
    <style>
        /* Custom Styling Scrollbar untuk Pilihan Lokasi Area */
        .location-scroll-list::-webkit-scrollbar {
            width: 6px;
        }
        .location-scroll-list::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }
    </style>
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
                    <i class="fa-solid fa-user-tie"></i> <span><?= htmlspecialchars(explode(' ', $seller_name)[0]); ?></span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content Form -->
    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="mb-6 flex items-center justify-between">
            <div>
                <a href="dashboard_seller.php" class="text-xs font-bold text-gray-500 hover:text-primary transition flex items-center gap-1 mb-1">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard Mitra
                </a>
                <h1 class="text-2xl font-black text-gray-900">Tambah Properti Kos Baru</h1>
                <p class="text-xs text-gray-500 mt-0.5">Isikan detail lengkap kos Anda agar otomatis terpublikasi di katalog utama mahasiswa UBB.</p>
            </div>
        </div>

        <?php if (!empty($error_msg)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 p-4 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-semibold">
            <i class="fa-solid fa-triangle-exclamation text-base"></i>
            <span><?= htmlspecialchars($error_msg); ?></span>
        </div>
        <?php endif; ?>

        <!-- Form Input Kos -->
        <form action="add_kos.php" method="POST" enctype="multipart/form-data" class="space-y-8">
            
            <!-- 1. Informasi Utama Kos -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm space-y-6">
                <h3 class="text-base font-black text-gray-900 border-b border-gray-100 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-house-user text-primary"></i> 1. Informasi Utama Kos
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Nama Kos / Properti <span class="text-red-500">*</span></label>
                        <input type="text" name="name" placeholder="Contoh: Kos Student Pavilion UBB Balun Ijuk" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                    </div>

                    <!-- PENAMBAHAN: Pilihan Area Lokasi Kos (Scrolling Option Box) -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">
                            Pilih Area Lokasi Kos <span class="text-red-500">*</span>
                        </label>
                        <p class="text-[11px] text-gray-500 mb-2">Pilih kawasan lokasi utama agar kos Anda mudah ditemukan di filter pencarian mahasiswa.</p>
                        
                        <!-- Box Scroll Pilihan Lokasi -->
                        <div class="location-scroll-list bg-gray-50 border border-gray-200 rounded-2xl p-2 max-h-40 overflow-y-auto space-y-2">
                            <label class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200 cursor-pointer hover:border-primary hover:bg-orange-50/40 transition">
                                <div class="flex items-center gap-3">
                                    <input type="radio" name="area_location" value="Balun Ijuk" checked class="text-primary focus:ring-primary">
                                    <div>
                                        <span class="font-bold text-xs text-gray-900 block">Balun Ijuk</span>
                                        <span class="text-[10px] text-gray-500">Kawasan utama dekat Gerbang Utama &amp; Fakultas UBB</span>
                                    </div>
                                </div>
                                <span class="text-xs bg-orange-100 text-primary font-bold px-2.5 py-1 rounded-lg">Sangat Dekat Kampus</span>
                            </label>

                            <label class="flex items-center justify-between p-3 bg-white rounded-xl border border-gray-200 cursor-pointer hover:border-primary hover:bg-orange-50/40 transition">
                                <div class="flex items-center gap-3">
                                    <input type="radio" name="area_location" value="Pagarawan" class="text-primary focus:ring-primary">
                                    <div>
                                        <span class="font-bold text-xs text-gray-900 block">Pagarawan</span>
                                        <span class="text-[10px] text-gray-500">Akses jalan raya utama, pertokoan &amp; warung makan</span>
                                    </div>
                                </div>
                                <span class="text-xs bg-blue-100 text-blue-700 font-bold px-2.5 py-1 rounded-lg">Akses Jalur Utama</span>
                            </label>
                        </div>
                    </div>

                    <!-- Auto-Detect Link Google Maps -->
                    <div class="md:col-span-2 bg-orange-50/70 p-5 rounded-3xl border border-orange-200 space-y-3">
                        <label class="block text-xs font-bold text-gray-800 uppercase flex items-center gap-2">
                            <i class="fa-solid fa-map-location-dot text-primary text-base"></i> Link Google Maps Kos (Auto-Detect Titik Koordinat)
                        </label>
                        <input type="url" id="gmapsUrlInput" name="gmaps_link" oninput="detectGmapsCoords(this.value)" placeholder="Tempelkan link Google Maps di sini (Contoh: https://maps.app.goo.gl/... atau https://www.google.com/maps/place/...)" class="w-full bg-white border border-orange-300 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        
                        <div id="coordsStatusPanel" class="text-xs flex flex-wrap items-center justify-between bg-white/80 p-3 rounded-2xl border border-orange-200 text-gray-600">
                            <span id="coordsTextInfo"><i class="fa-solid fa-info-circle text-amber-500 mr-1"></i> Tempelkan link Google Maps untuk mendeteksi Latitude &amp; Longitude secara presisi.</span>
                            <span id="distanceBadgeInfo" class="hidden bg-secondary text-white font-bold px-2.5 py-1 rounded-lg"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Tipe Penghuni <span class="text-red-500">*</span></label>
                        <select name="type" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="Campur">Campur (Putra &amp; Putri)</option>
                            <option value="Putri">Khusus Putri</option>
                            <option value="Putra">Khusus Putra</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Tarif Sewa Per Bulan (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="price" placeholder="Contoh: 850000" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Jumlah Total Kamar Kos <span class="text-red-500">*</span></label>
                        <input type="number" name="rooms_count" value="3" min="1" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Alamat Lengkap Kos <span class="text-red-500">*</span></label>
                        <textarea name="address" rows="2" placeholder="Contoh: Jl. Raya Kampus Terpadu UBB, Merawang, Bangka Belitung" class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required></textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Fasilitas & Kebijakan Kos -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm space-y-6">
                <h3 class="text-base font-black text-gray-900 border-b border-gray-100 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-secondary"></i> 2. Fasilitas &amp; Tata Tertib Kos
                </h3>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-3 uppercase">Pilih Fasilitas yang Tersedia</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-medium text-gray-700">
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="AC" checked class="rounded text-primary focus:ring-primary"> AC
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Wi-Fi" checked class="rounded text-primary focus:ring-primary"> Wi-Fi Gratis
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="KM Dalam" checked class="rounded text-primary focus:ring-primary"> Kamar Mandi Dalam
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Parkir Motor/Mobil" checked class="rounded text-primary focus:ring-primary"> Area Parkir
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Kasur & Bantal" checked class="rounded text-primary focus:ring-primary"> Kasur &amp; Bantal
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Lemari Pakaian" checked class="rounded text-primary focus:ring-primary"> Lemari Pakaian
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Dapur Bersama" class="rounded text-primary focus:ring-primary"> Dapur Bersama
                        </label>
                        <label class="flex items-center gap-2 p-3 bg-gray-50 rounded-xl border border-gray-200 cursor-pointer hover:bg-orange-50/50">
                            <input type="checkbox" name="facilities[]" value="Air PDAM/Sumur Lancar" checked class="rounded text-primary focus:ring-primary"> Air Lancar
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Fasilitas Tambahan Lainnya (Dipisah Koma)</label>
                    <input type="text" name="custom_facilities" placeholder="Contoh: Meja Belajar, Mesin Cuci, Kulkas Bersama" class="w-full bg-gray-50 border border-gray-200 rounded-2xl px-4 py-3 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Kebijakan &amp; Tata Tertib Kos</label>
                    <textarea name="rules" rows="3" class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none">Jam bertamu maksimal pukul 22.00 WIB. Dilarang membawa hewan peliharaan. Menjaga ketenangan dan kebersihan kos.</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Deskripsi Detail Kos</label>
                    <textarea name="description" rows="4" class="w-full bg-gray-50 border border-gray-200 rounded-2xl p-3.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none">Kos nyaman, tenang, dan sangat aman berjarak dekat dengan kampus Universitas Bangka Belitung. Cocok untuk mahasiswa yang menginginkan suasana belajar yang kondusif.</textarea>
                </div>
            </div>

            <!-- 3. Galeri Foto Kos -->
            <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200 shadow-sm space-y-6">
                <h3 class="text-base font-black text-gray-900 border-b border-gray-100 pb-3 flex items-center gap-2">
                    <i class="fa-solid fa-camera text-amber-500"></i> 3. Foto &amp; Galeri Properti Kos
                </h3>

                <div class="space-y-4">
                    <!-- FOTO HANYA BISA MELALUI UPLOAD FILE -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Unggah Foto Utama <span class="text-red-500">*</span></label>
                        <input type="file" name="main_img_file" accept="image/*" required class="w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-primary hover:file:bg-orange-100 border border-gray-200 rounded-2xl p-2 bg-gray-50 cursor-pointer">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Unggah Foto Pendukung 1</label>
                            <input type="file" name="sub_img1_file" accept="image/*" class="w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-primary hover:file:bg-orange-100 border border-gray-200 rounded-2xl p-2 bg-gray-50 cursor-pointer">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5 uppercase">Unggah Foto Pendukung 2</label>
                            <input type="file" name="sub_img2_file" accept="image/*" class="w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-2xl file:border-0 file:text-xs file:font-bold file:bg-orange-50 file:text-primary hover:file:bg-orange-100 border border-gray-200 rounded-2xl p-2 bg-gray-50 cursor-pointer">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tombol Submit -->
            <div class="flex items-center justify-end gap-4 pt-4">
                <a href="dashboard_seller.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs px-6 py-3.5 rounded-2xl transition">
                    Batal
                </a>
                <button type="submit" class="bg-primary hover:bg-orange-700 text-white font-bold text-xs px-8 py-3.5 rounded-2xl shadow-lg shadow-orange-500/30 transition flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Publikasikan Kos Sekarang
                </button>
            </div>
        </form>
    </main>

    <!-- SCRIPT AUTO DETECT GMAPS REAL-TIME -->
    <script>
        let resolveTimer = null;

        function renderCoordsPreview(lat, lng, customDist = null) {
            const infoText = document.getElementById('coordsTextInfo');
            const distanceBadge = document.getElementById('distanceBadgeInfo');
            let dist = customDist;

            if (dist === null) {
                const ubbLat = -2.08389;
                const ubbLng = 106.11585;
                const R = 6371;
                const dLat = (lat - ubbLat) * Math.PI / 180;
                const dLng = (lng - ubbLng) * Math.PI / 180;
                const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                          Math.cos(ubbLat * Math.PI / 180) * Math.cos(lat * Math.PI / 180) *
                          Math.sin(dLng/2) * Math.sin(dLng/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
                dist = (R * c).toFixed(2);
            }

            infoText.innerHTML = `<span class="text-secondary font-bold"><i class="fa-solid fa-circle-check mr-1"></i> Koordinat Terdeteksi:</span> Lat: <strong>${lat}</strong>, Lng: <strong>${lng}</strong>`;
            distanceBadge.innerHTML = `<i class="fa-solid fa-person-walking mr-1"></i> ~${dist} Km ke Kampus UBB`;
            distanceBadge.classList.remove('hidden');
        }

        function extractGmapsCoordsClient(rawUrl) {
            let decoded = rawUrl;
            try { decoded = decodeURIComponent(rawUrl); } catch (e) {}

            // 1. Pin spesifik (!8m2!3dLAT!4dLNG)
            const matchPin8 = decoded.match(/!8m2!3d(-?\d+\.\d{3,})!4d(-?\d+\.\d{3,})/);
            if (matchPin8) return { lat: parseFloat(matchPin8[1]), lng: parseFloat(matchPin8[2]) };

            // 2. Pin protobuf terakhir (!3dLAT!4dLNG)
            const allPins = [...decoded.matchAll(/!3d(-?\d+\.\d{3,})!4d(-?\d+\.\d{3,})/g)];
            if (allPins.length > 0) {
                const lastPin = allPins[allPins.length - 1];
                return { lat: parseFloat(lastPin[1]), lng: parseFloat(lastPin[2]) };
            }

            // 3. Query params (q=, ll=, query=, destination=, center=)
            const matchQ = decoded.match(/(?:q|ll|query|destination|center|sll)=(?:loc:)?(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/i);
            if (matchQ) return { lat: parseFloat(matchQ[1]), lng: parseFloat(matchQ[2]) };

            // 4. Path koordinat (/place/lat,lng atau /search/lat,lng)
            const matchPath = decoded.match(/\/(?:place|search|dir)\/[^\/@]*?(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/i);
            if (matchPath) return { lat: parseFloat(matchPath[1]), lng: parseFloat(matchPath[2]) };

            // 5. Fallback kamera (@lat,lng)
            const matchAt = decoded.match(/@(-?\d+\.\d{3,})\s*,\s*(-?\d+\.\d{3,})/);
            if (matchAt) return { lat: parseFloat(matchAt[1]), lng: parseFloat(matchAt[2]) };

            return null;
        }

        function detectGmapsCoords(url) {
            const infoText = document.getElementById('coordsTextInfo');
            const distanceBadge = document.getElementById('distanceBadgeInfo');
            const cleanUrl = url.trim();

            if (resolveTimer) clearTimeout(resolveTimer);

            if (!cleanUrl) {
                infoText.innerHTML = '<i class="fa-solid fa-info-circle text-amber-500 mr-1"></i> Tempelkan link Google Maps untuk mendeteksi Latitude & Longitude secara presisi.';
                distanceBadge.classList.add('hidden');
                return;
            }

            const coords = extractGmapsCoordsClient(cleanUrl);
            if (coords) {
                renderCoordsPreview(coords.lat, coords.lng);
            } else {
                infoText.innerHTML = `<span class="text-primary font-bold"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Menguraikan Link Google Maps...</span> Mengambil titik koordinat presisi dari server...`;
                distanceBadge.classList.add('hidden');

                resolveTimer = setTimeout(() => {
                    const formData = new URLSearchParams();
                    formData.append('action', 'resolve_gmaps');
                    formData.append('gmaps_link', cleanUrl);

                    fetch('add_kos.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: formData
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            renderCoordsPreview(data.lat, data.lng, data.distance_km);
                        } else {
                            infoText.innerHTML = `<span class="text-red-600 font-bold"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Koordinat belum terbaca:</span> Pastikan link yang ditempel adalah link lokasi/pin Google Maps yang valid.`;
                            distanceBadge.classList.add('hidden');
                        }
                    })
                    .catch(() => {
                        infoText.innerHTML = `<span class="text-primary font-bold"><i class="fa-solid fa-bolt mr-1"></i> Link Google Maps Terdeteksi:</span> Koordinat akhir akan diselesaikan secara otomatis oleh server PHP saat disimpan.`;
                    });
                }, 400);
            }
        }
    </script>
</body>
</html>