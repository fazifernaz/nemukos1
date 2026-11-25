<?php
session_start();
header('Content-Type: application/json');
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak valid.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');
$phone = trim($data['phone'] ?? '081234567890');
$role = trim($data['role'] ?? 'student'); // 'student' atau 'seller'

if (empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Email dan kata sandi wajib diisi!']);
    exit;
}

// ==============================================================
// INVISIBLE ANTI-SPAM (Tanpa Captcha & Tidak Ribet)
// Jika bot mengeksekusi POST langsung tanpa browser, ini akan menolaknya.
// ==============================================================
$honeypot = $data['honeypot_field'] ?? 'filled_by_bot';
$jsToken = $data['secure_js_token'] ?? '';

if ($honeypot !== '' || $jsToken !== 'NEMUKOS_SECURE_VALID') {
    echo json_encode(['status' => 'error', 'message' => 'Aktivitas spam terdeteksi. Pendaftaran dibatalkan.']);
    exit;
}
// ==============================================================

if (empty($name)) {
    $prefix = explode('@', $email)[0];
    $name = ucfirst(str_replace(['.', '_'], ' ', $prefix));
}

try {
    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmtCheck->execute([$email]);
    if ($stmtCheck->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Email sudah terdaftar. Silakan langsung masuk.']);
        exit;
    }

    $hashedPassword = md5($password);
    $stmtIns = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
    $stmtIns->execute([$name, $email, $hashedPassword, $phone, $role]);

    $newId = $pdo->lastInsertId();

    $_SESSION['user_id'] = $newId;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role'] = $role;

    echo json_encode([
        'status' => 'success',
        'message' => 'Pendaftaran akun ' . ($role === 'seller' ? 'Penjual' : 'Pembeli') . ' berhasil!',
        'user' => [
            'name' => $name,
            'email' => $email,
            'role' => $role
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal mendaftarkan akun: ' . $e->getMessage()]);
}
exit;