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

// Ambil ID Kos dari parameter URL
$kos_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Tarik data kos saat ini dari database (Termasuk memecah koordinat POINT jadi lat & lng; kos ditolak tidak dapat diakses)
$stmtKos = $pdo->prepare("SELECT *, ST_X(koordinat) as lng, ST_Y(koordinat) as lat FROM kos WHERE id = ? AND seller_id = ? AND approval_status != 'Rejected'");
$stmtKos->execute([$kos_id, $seller_id]);
$kos = $stmtKos->fetch();

// Jika kos tidak ditemukan atau bukan milik penjual ini, kembalikan ke dashboard
if (!$kos) {
    header("Location: dashboard_seller.php");
    exit;
}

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

    // 5. Fallback Viewport/Kamera (/@latitude,longitude)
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

    $directCoords = extractCoordsFromGmapsString($url);
    if ($directCoords) {
        return $directCoords;
    }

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

    $resolvedCoords = extractCoordsFromGmapsString($effectiveUrl);
    if ($resolvedCoords) {
        return $resolvedCoords;
    }

    if (!empty($htmlBody)) {
        $bodyCoords = extractCoordsFromGmapsString($htmlBody);
        if ($bodyCoords) {
            return $bodyCoords;
        }

        if (preg_match('/\[null,null,(-?\d+\.\d{4,}),(-?\d+\.\d{4,})\]/', $htmlBody, $jsMatches)) {
            if (isValidGmapsCoords($jsMatches[1], $jsMatches[2])) {
                return ['lat' => (float)$jsMatches[1], 'lng' => (float)$jsMatches[2]];
            }
        }
    }

    return null;
}

// Endpoint AJAX untuk resolve link pendek Google Maps secara real-time saat ditempel di input
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve_gmaps') {
    header('Content-Type: application/json');
    $link = trim($_POST['gmaps_link'] ?? '');
    $coords = parseGmapsLatLng($link);
    if ($coords) {
        $ubbLat = -2.08389;
        $ubbLng = 106.11585;
        $dLat = deg2rad($coords['lat'] - $ubbLat);
        $dLng = deg2rad($coords['lng'] - $ubbLng);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($ubbLat)) * cos(deg2rad($coords['lat'])) *
             sin($dLng / 2) * sin($dLng / 2);
        $dist = round(6371 * (2 * atan2(sqrt($a), sqrt(1 - $a))), 2);

        echo json_encode([
            'status'      => 'success',
            'lat'         => $coords['lat'],
            'lng'         => $coords['lng'],
            'distance_km' => $dist
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// 2. FUNGSI UPLOAD GAMBAR (Timpa foto jika ada, atau simpan foto lama)
function uploadImageToURL($fileKey, $uploadDir, $oldImg) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $cleanFileName = preg_replace('/[^A-Za-z0-9.\-]/', '_', basename($_FILES[$fileKey]['name']));
        $fileName = time() . '_' . rand(100, 999) . '_' . $cleanFileName;
        $targetFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetFile)) {
            if (!empty($oldImg) && strpos($oldImg, 'uploads/') === 0 && file_exists($oldImg)) {
                unlink($oldImg);
            }
            return $targetFile; 
        }
    }
    return $oldImg;
}

// 3. PROSES SUBMIT FORM UPDATE KOS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $area_location = trim($_POST['area_location'] ?? 'Balun Ijuk');
    $gmaps_link = trim($_POST['gmaps_link'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $price = (int)($_POST['price'] ?? 0);
    $type = $_POST['type'] ?? 'Campur';
    $total_rooms = (int)($_POST['total_rooms'] ?? $kos['total_rooms']);
    $available_rooms = (int)($_POST['available_rooms'] ?? $kos['available_rooms']);
    $description = trim($_POST['description'] ?? '');
    $rules = trim($_POST['rules'] ?? '');

    if ($available_rooms > $total_rooms) {
        $available_rooms = $total_rooms;
    }

    $lat = !empty($kos['lat']) ? (float)$kos['lat'] : (($area_location === 'Pagarawan') ? -2.091200 : -2.084500);
    $lng = !empty($kos['lng']) ? (float)$kos['lng'] : (($area_location === 'Pagarawan') ? 106.121500 : 106.116200);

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

    $facilities_array = $_POST['facilities'] ?? [];
    if (!empty($_POST['custom_facilities'])) {
        $custom_facs = array_map('trim', explode(',', $_POST['custom_facilities']));
        $facilities_array = array_merge($facilities_array, $custom_facs);
    }
    $facilities = implode(', ', array_unique($facilities_array));

    $uploadDir = 'uploads/';
    $main_img = uploadImageToURL('main_img_file', $uploadDir, $kos['main_img']);
    $sub_img1 = uploadImageToURL('sub_img1_file', $uploadDir, $kos['sub_img1']);
    $sub_img2 = uploadImageToURL('sub_img2_file', $uploadDir, $kos['sub_img2']);

    if (empty($name) || empty($address) || $price <= 0) {
        $error_msg = "Nama Kos, Alamat Lengkap, dan Harga Sewa wajib diisi!";
    } elseif (!$gmapsValid) {
        $error_msg = "Titik koordinat tidak ditemukan dari link Google Maps baru tersebut. Pastikan menyalin link lokasi/pin yang valid dari Google Maps.";
    } else {
        try {
            $koordinat = sprintf('POINT(%.8F %.8F)', (float)$lng, (float)$lat);
            
            $stmt = $pdo->prepare("
                UPDATE kos SET 
                name = ?, address = ?, area_lokasi = ?, price = ?, type = ?, 
                total_rooms = ?, available_rooms = ?, facilities = ?, rules = ?, description = ?, 
                main_img = ?, sub_img1 = ?, sub_img2 = ?, koordinat = ST_GeomFromText(?)
                WHERE id = ? AND seller_id = ? AND approval_status != 'Rejected'
            ");

            $stmt->execute([
                $name, $address, $area_location, $price, $type, 
                $total_rooms, $available_rooms, $facilities, $rules, $description, 
                $main_img, $sub_img1, $sub_img2, $koordinat, 
                $kos_id, $seller_id
            ]);

            header("Location: dashboard_seller.php?status=edited");
            exit;

        } catch (PDOException $e) {
            $error_msg = "Gagal memperbarui database: " . $e->getMessage();
        }
    }
}

$currentFacilities = array_map('trim', explode(',', $kos['facilities']));
function isFacChecked($val, $arr) {
    return in_array($val, $arr) ? 'checked' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Properti Kos #<?= $kos_id; ?> - NemuKos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { 
                        primary: '#ea580c', 
                        secondary: '#16a34a',
                        slateaccent: '#0f172a'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-100 text-gray-800 font-sans antialiased">

    <!-- Top Navbar Bar (Compact Editor Header) -->
    <header class="bg-slate-900 text-white sticky top-0 z-50 border-b border-slate-800 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="dashboard_seller.php" class="bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left"></i> Dashboard
                </a>
                <div class="h-4 w-px bg-slate-700"></div>
                <span class="text-xs font-semibold text-slate-300 flex items-center gap-1.5">
                    <i class="fa-solid fa-sliders text-amber-500"></i> Editor Properti Kos <span class="bg-slate-800 text-orange-400 px-2 py-0.5 rounded-md font-mono text-[11px]">ID #<?= $kos_id; ?></span>
                </span>
            </div>

            <div class="flex items-center gap-3">
                <a href="index.php" class="text-xs text-slate-400 hover:text-white transition">Lihat Beranda</a>
                <span class="text-slate-600">|</span>
                <span class="text-xs font-bold text-orange-400 flex items-center gap-1">
                    <i class="fa-solid fa-user-check"></i> <?= htmlspecialchars(explode(' ', $seller_name)[0]); ?>
                </span>
            </div>
        </div>
    </header>

    <!-- Main Content Container (2-Column Dashboard Editor) -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <?php if (!empty($error_msg)): ?>
        <div class="mb-6 bg-red-50 border border-red-200 p-4 rounded-2xl flex items-center gap-3 text-red-700 text-xs font-semibold shadow-sm">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span><?= htmlspecialchars($error_msg); ?></span>
        </div>
        <?php endif; ?>

        <form action="edit_kos.php?id=<?= $kos_id; ?>" method="POST" enctype="multipart/form-data">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                
                <!-- KOLOM KIRI (STICKY SIDEBAR PREVIEW & QUICK STATUS) - 4 COLS -->
                <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                    
                    <!-- Card Live Preview Kos -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-5 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <span class="text-[11px] font-black uppercase text-slate-400 tracking-wider">Preview Properti Saat Ini</span>
                            <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2.5 py-0.5 rounded-full">Status: Active</span>
                        </div>

                        <!-- Gambar Cover Saat Ini -->
                        <div class="relative h-44 rounded-2xl overflow-hidden border border-slate-100 bg-slate-100 group">
                            <img src="<?= htmlspecialchars($kos['main_img']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            <div class="absolute bottom-2 left-2 bg-slate-900/80 backdrop-blur text-white text-[10px] font-bold px-2.5 py-1 rounded-lg">
                                Tipe: <?= htmlspecialchars($kos['type']); ?>
                            </div>
                            <div class="absolute top-2 right-2 bg-orange-600 text-white font-black text-xs px-2.5 py-1 rounded-lg shadow">
                                Rp <?= number_format($kos['price'], 0, ',', '.'); ?>
                            </div>
                        </div>

                        <!-- Ringkasan Teks -->
                        <div class="space-y-1">
                            <h2 class="font-black text-base text-slate-900"><?= htmlspecialchars($kos['name']); ?></h2>
                            <p class="text-xs text-slate-500 line-clamp-2"><i class="fa-solid fa-location-dot text-orange-500 mr-1"></i> <?= htmlspecialchars($kos['address']); ?></p>
                        </div>

                        <!-- Mini Badges Stats -->
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 text-center">
                            <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                <span class="block text-[10px] font-bold text-slate-400 uppercase">Total Kamar</span>
                                <span class="font-black text-sm text-slate-800"><?= $kos['total_rooms']; ?> Kamar</span>
                            </div>
                            <div class="bg-orange-50 p-2.5 rounded-xl border border-orange-100">
                                <span class="block text-[10px] font-bold text-orange-600 uppercase">Sisa Kosong</span>
                                <span class="font-black text-sm text-orange-700"><?= $kos['available_rooms']; ?> Kamar</span>
                            </div>
                        </div>

                        <!-- Sub Photos Thumbnail Stack -->
                        <div class="pt-2">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase mb-2">Galeri Pendukung Saat Ini</span>
                            <div class="grid grid-cols-2 gap-2">
                                <img src="<?= htmlspecialchars($kos['sub_img1']); ?>" class="w-full h-16 rounded-xl object-cover border border-slate-200">
                                <img src="<?= htmlspecialchars($kos['sub_img2']); ?>" class="w-full h-16 rounded-xl object-cover border border-slate-200">
                            </div>
                        </div>
                    </div>

                    <!-- Panel Info Quick Help -->
                    <div class="bg-slate-900 text-slate-300 p-5 rounded-3xl shadow-sm space-y-2 text-xs">
                        <div class="flex items-center gap-2 text-amber-400 font-bold">
                            <i class="fa-solid fa-lightbulb text-sm"></i> <span>Tips Pengeditan</span>
                        </div>
                        <p class="text-slate-400 text-[11px] leading-relaxed">
                            Perubahan pada sisa kamar dan harga akan langsung memengaruhi hasil pencarian mahasiswa di beranda secara *real-time*.
                        </p>
                    </div>

                    <!-- Action Submit Side Button -->
                    <div class="flex flex-col gap-2">
                        <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-black text-xs py-4 rounded-2xl shadow-lg shadow-orange-500/20 transition flex items-center justify-center gap-2 cursor-pointer">
                            <i class="fa-solid fa-floppy-disk text-base"></i> SIMPAN PERUBAHAN
                        </button>
                        <a href="dashboard_seller.php" class="w-full bg-white hover:bg-slate-200 text-slate-700 font-bold text-xs py-3 rounded-2xl text-center border border-slate-200 transition">
                            Batal &amp; Kembali
                        </a>
                    </div>
                </div>

                <!-- KOLOM KANAN (FORM CONTROL EDITING PANEL) - 8 COLS -->
                <div class="lg:col-span-8 space-y-6">
                    
                    <!-- TAB 1: PARAMETER KETERSEDIAAN & HARGA -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <div class="w-10 h-10 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-sliders"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-base text-slate-900">1. Parameter Utama &amp; Stok Kamar</h3>
                                <p class="text-xs text-slate-400">Atur harga sewa per bulan dan ketersediaan sisa unit kamar.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nama Properti / Kos</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($kos['name']); ?>" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none font-semibold text-slate-900" required>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Tipe Penghuni Kos</label>
                                <select name="type" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none font-medium">
                                    <option value="Campur" <?= ($kos['type'] == 'Campur') ? 'selected' : ''; ?>>Campur (Putra &amp; Putri)</option>
                                    <option value="Putri" <?= ($kos['type'] == 'Putri') ? 'selected' : ''; ?>>Khusus Putri</option>
                                    <option value="Putra" <?= ($kos['type'] == 'Putra') ? 'selected' : ''; ?>>Khusus Putra</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Tarif Sewa (Rp / Bulan)</label>
                                <input type="number" name="price" value="<?= $kos['price']; ?>" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-sm focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none font-bold text-orange-600" required>
                            </div>

                            <!-- PENGATURAN KAMAR -->
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-1">
                                <label class="block text-[11px] font-extrabold text-slate-500 uppercase">Total Seluruh Kamar</label>
                                <input type="number" name="total_rooms" value="<?= $kos['total_rooms']; ?>" min="1" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold focus:ring-2 focus:ring-orange-500 focus:outline-none" required>
                                <span class="text-[10px] text-slate-400">Jumlah total kapasitas kamar yang Anda miliki.</span>
                            </div>

                            <div class="bg-orange-50/60 p-4 rounded-2xl border border-orange-200 space-y-1">
                                <label class="block text-[11px] font-extrabold text-orange-800 uppercase">Sisa Kamar Kosong Saat Ini</label>
                                <input type="number" name="available_rooms" value="<?= $kos['available_rooms']; ?>" min="0" class="w-full bg-white border border-orange-300 rounded-xl px-3 py-2 text-sm font-black text-orange-600 focus:ring-2 focus:ring-orange-500 focus:outline-none" required>
                                <span class="text-[10px] text-orange-700">Jumlah kamar kosong yang bisa disewa mahasiswa.</span>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: GEOLOKASI & ALAMAT -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <div class="w-10 h-10 rounded-2xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-map-location-dot"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-base text-slate-900">2. Geolokasi &amp; Kawasan UBB</h3>
                                <p class="text-xs text-slate-400">Pembaruan koordinat spasial dan detail alamat kos.</p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Area Kawasan Kos</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200 cursor-pointer hover:bg-orange-50/50 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50/40 transition">
                                        <input type="radio" name="area_location" value="Balun Ijuk" <?= ($kos['area_lokasi'] == 'Balun Ijuk') ? 'checked' : ''; ?> class="text-orange-600 focus:ring-orange-500">
                                        <div>
                                            <span class="font-bold text-xs text-slate-900 block">Balun Ijuk</span>
                                            <span class="text-[10px] text-slate-500">Dekat Kampus UBB</span>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200 cursor-pointer hover:bg-orange-50/50 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-50/40 transition">
                                        <input type="radio" name="area_location" value="Pagarawan" <?= ($kos['area_lokasi'] == 'Pagarawan') ? 'checked' : ''; ?> class="text-orange-600 focus:ring-orange-500">
                                        <div>
                                            <span class="font-bold text-xs text-slate-900 block">Pagarawan</span>
                                            <span class="text-[10px] text-slate-500">Jalur Utama &amp; Pertokoan</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- Auto-Detect Google Maps Link -->
                            <div class="bg-slate-50 p-5 rounded-2xl border border-slate-200 space-y-3">
                                <label class="block text-xs font-bold text-slate-800 uppercase flex items-center justify-between">
                                    <span><i class="fa-solid fa-link text-orange-500 mr-1"></i> Tautkan Link Google Maps Baru</span>
                                    <span class="text-[10px] text-slate-400 font-normal">Opsional (Kosongkan jika lokasi tetap)</span>
                                </label>
                                <input type="url" id="gmapsUrlInput" name="gmaps_link" oninput="detectGmapsCoords(this.value)" placeholder="Tempelkan link Google Maps baru di sini (misal: https://maps.app.goo.gl/...)" class="w-full bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-orange-500 focus:outline-none">
                                
                                <div id="coordsStatusPanel" class="text-xs bg-white p-3 rounded-xl border border-slate-200 text-slate-600 flex flex-wrap items-center justify-between">
                                    <span id="coordsTextInfo"><i class="fa-solid fa-location-crosshairs text-emerald-600 mr-1"></i> Titik Aktif: Lat: <strong><?= $kos['lat']; ?></strong>, Lng: <strong><?= $kos['lng']; ?></strong></span>
                                    <span id="distanceBadgeInfo" class="hidden bg-emerald-600 text-white font-bold px-2 py-0.5 rounded text-[10px]"></span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Alamat Lengkap Kos</label>
                                <textarea name="address" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none" required><?= htmlspecialchars($kos['address']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: FASILITAS & ATURAN -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-list-check"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-base text-slate-900">3. Fasilitas &amp; Deskripsi Detail</h3>
                                <p class="text-xs text-slate-400">Centang fasilitas pendukung dan sesuaikan aturan kos.</p>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-2.5">Fasilitas Utama Kos</label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="AC" <?= isFacChecked('AC', $currentFacilities); ?> class="rounded text-orange-600 focus:ring-orange-500"> AC
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Wi-Fi" <?= isFacChecked('Wi-Fi', $currentFacilities) || isFacChecked('Wi-Fi Gratis', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Wi-Fi Gratis
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="KM Dalam" <?= isFacChecked('KM Dalam', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Kamar Mandi Dalam
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Parkir Motor/Mobil" <?= isFacChecked('Parkir Motor/Mobil', $currentFacilities) || isFacChecked('Area Parkir', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Area Parkir
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Kasur & Bantal" <?= isFacChecked('Kasur & Bantal', $currentFacilities) || isFacChecked('Kasur', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Kasur &amp; Bantal
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Lemari Pakaian" <?= isFacChecked('Lemari Pakaian', $currentFacilities) || isFacChecked('Lemari', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Lemari Pakaian
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Dapur Bersama" <?= isFacChecked('Dapur Bersama', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Dapur Bersama
                                    </label>
                                    <label class="flex items-center gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200 cursor-pointer hover:bg-orange-50/40">
                                        <input type="checkbox" name="facilities[]" value="Air PDAM/Sumur Lancar" <?= isFacChecked('Air PDAM/Sumur Lancar', $currentFacilities) || isFacChecked('Air Lancar', $currentFacilities) ? 'checked' : ''; ?> class="rounded text-orange-600 focus:ring-orange-500"> Air Lancar
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Fasilitas Tambahan Lainnya</label>
                                <input type="text" name="custom_facilities" placeholder="Tambah fasilitas lain dipisah koma..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-2.5 text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Tata Tertib Kos</label>
                                    <textarea name="rules" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><?= htmlspecialchars($kos['rules']); ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Deskripsi Tambahan</label>
                                    <textarea name="description" rows="3" class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-xs focus:bg-white focus:ring-2 focus:ring-orange-500 focus:outline-none"><?= htmlspecialchars($kos['description']); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: MANAGEMENT UNGGAH GAMBAR (FILE UPLOAD ONLY) -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                            <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-camera"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-base text-slate-900">4. Perbarui File Foto Properti</h3>
                                <p class="text-xs text-slate-400">Pilih file foto baru jika ingin mengganti foto yang lama.</p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <!-- Input Upload Main Image -->
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 flex flex-col sm:flex-row items-center gap-4">
                                <img src="<?= htmlspecialchars($kos['main_img']); ?>" class="w-20 h-20 rounded-xl object-cover border border-slate-200 shrink-0">
                                <div class="flex-1 space-y-1 w-full">
                                    <label class="block text-xs font-bold text-slate-700 uppercase">Ganti Foto Utama</label>
                                    <input type="file" name="main_img_file" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-bold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border border-slate-200 rounded-xl bg-white p-1 cursor-pointer">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Upload Sub Image 1 -->
                                <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200 flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($kos['sub_img1']); ?>" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                                    <div class="flex-1 space-y-1 overflow-hidden">
                                        <label class="block text-[11px] font-bold text-slate-700 uppercase">Ganti Foto Pendukung 1</label>
                                        <input type="file" name="sub_img1_file" accept="image/*" class="w-full text-[10px] text-slate-500 file:mr-2 file:py-1 file:px-2 flex-1 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300 border border-slate-200 rounded-lg bg-white p-1 cursor-pointer">
                                    </div>
                                </div>

                                <!-- Upload Sub Image 2 -->
                                <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200 flex items-center gap-3">
                                    <img src="<?= htmlspecialchars($kos['sub_img2']); ?>" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                                    <div class="flex-1 space-y-1 overflow-hidden">
                                        <label class="block text-[11px] font-bold text-slate-700 uppercase">Ganti Foto Pendukung 2</label>
                                        <input type="file" name="sub_img2_file" accept="image/*" class="w-full text-[10px] text-slate-500 file:mr-2 file:py-1 file:px-2 flex-1 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300 border border-slate-200 rounded-lg bg-white p-1 cursor-pointer">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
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

            infoText.innerHTML = `<span class="text-emerald-700 font-bold"><i class="fa-solid fa-circle-check mr-1"></i> Titik Baru Terdeteksi:</span> Lat: <strong>${lat}</strong>, Lng: <strong>${lng}</strong>`;
            distanceBadge.innerHTML = `<i class="fa-solid fa-person-walking mr-1"></i> ~${dist} Km ke UBB`;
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
                infoText.innerHTML = '<i class="fa-solid fa-location-crosshairs text-emerald-600 mr-1"></i> Titik Aktif: Lat: <strong><?= $kos['lat']; ?></strong>, Lng: <strong><?= $kos['lng']; ?></strong>';
                distanceBadge.classList.add('hidden');
                return;
            }

            const coords = extractGmapsCoordsClient(cleanUrl);
            if (coords) {
                renderCoordsPreview(coords.lat, coords.lng);
            } else {
                infoText.innerHTML = `<span class="text-orange-600 font-bold"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Menguraikan Link Google Maps...</span> Mengambil titik koordinat presisi dari server...`;
                distanceBadge.classList.add('hidden');

                resolveTimer = setTimeout(() => {
                    const formData = new URLSearchParams();
                    formData.append('action', 'resolve_gmaps');
                    formData.append('gmaps_link', cleanUrl);

                    fetch('edit_kos.php?id=<?= $kos_id; ?>', {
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
                        infoText.innerHTML = `<span class="text-orange-600 font-bold"><i class="fa-solid fa-bolt mr-1"></i> Link Google Maps Terdeteksi:</span> Server PHP akan menguraikan titik presisi saat disimpan.`;
                    });
                }, 400);
            }
        }
    </script>
</body>
</html>