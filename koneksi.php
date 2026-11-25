<?php
// ==========================================
// koneksi.php - Koneksi Database & Sinkronisasi Masa Sewa
// ==========================================

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_nemukos1';

try {
    // Membuat koneksi database menggunakan PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    // Mengatur mode error PDO ke Exception agar mudah mendebug jika ada kesalahan query
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Sinkronisasi otomatis masa sewa yang sudah habis durasinya
    try {
        $todayDate = date('Y-m-d');
        $stmtExpired = $pdo->query("SELECT id, kos_id, start_date, duration FROM bookings WHERE status = 'Active'");
        $activeRows = $stmtExpired->fetchAll();

        foreach ($activeRows as $row) {
            $startTs = strtotime($row['start_date']);
            $months = max(1, (int)$row['duration']);
            $expiryDate = date('Y-m-d', strtotime("+{$months} months", $startTs));

            if ($todayDate >= $expiryDate) {
                $stmtFinish = $pdo->prepare("UPDATE bookings SET status = 'Masa Sewa Berakhir (Selesai)', escrow_status = 'Released' WHERE id = ? AND status = 'Active'");
                $stmtFinish->execute([$row['id']]);

                if ($stmtFinish->rowCount() > 0) {
                    $stmtRestoreRoom = $pdo->prepare("UPDATE kos SET available_rooms = LEAST(total_rooms, available_rooms + 1) WHERE id = ?");
                    $stmtRestoreRoom->execute([$row['kos_id']]);
                }
            }
        }
    } catch (Exception $e) {
        // Abaikan jika tabel belum tersedia
    }
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>