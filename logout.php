<?php
session_start();
$_SESSION = array();

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

if (!isset($_GET['ajax'])) {
    header("Location: index.php");
    exit;
}

header('Content-Type: application/json');
echo json_encode(['status' => 'success', 'message' => 'Berhasil keluar dari akun.']);
exit;