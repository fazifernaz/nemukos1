<?php
session_start();
header('Content-Type: application/json');
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak valid.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email = trim($data['email'] ?? '');
$password = trim($data['password'] ?? '');
$loginRole = trim($data['role'] ?? 'student'); // 'student' (pembeli) atau 'seller' (penjual)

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
    echo json_encode(['status' => 'error', 'message' => 'Aktivitas tidak wajar terdeteksi. Harap muat ulang halaman.']);
    exit;
}
// ==============================================================

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $hashedInput = md5($password);
        if ($user['password'] === $password || $user['password'] === $hashedInput) {
            
            // Validasi kesesuaian role login
            if ($loginRole === 'seller' && $user['role'] !== 'seller') {
                echo json_encode(['status' => 'error', 'message' => 'Akun ini bukan akun Penjual. Silakan masuk sebagai Pembeli.']);
                exit;
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            echo json_encode([
                'status' => 'success',
                'message' => 'Berhasil masuk sebagai ' . ucfirst($user['role']) . '!',
                'user' => [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]);
            exit;
        }
    }

    echo json_encode(['status' => 'error', 'message' => 'Email atau kata sandi salah.']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
}
exit;