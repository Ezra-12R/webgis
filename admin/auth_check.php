
<?php
session_start();

// Hanya admin yang boleh masuk
if (
    !isset($_SESSION['admin_id']) ||
    !isset($_SESSION['admin_nama'])
) {
    header("Location: login.php");
    exit;
}
?>
