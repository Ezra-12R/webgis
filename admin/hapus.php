<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT foto FROM tb_gereja WHERE id_gereja = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($row && !empty($row['foto'])) {
        $filePath = __DIR__ . '/../uploads/' . $row['foto'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    $del = mysqli_prepare($conn, "DELETE FROM tb_gereja WHERE id_gereja = ?");
    mysqli_stmt_bind_param($del, "i", $id);
    mysqli_stmt_execute($del);
}

header("Location: index.php?msg=" . urlencode("Data gereja berhasil dihapus."));
exit;
?>
