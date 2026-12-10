<?php
session_start();

unset($_SESSION['user_id']);
unset($_SESSION['user_nama']);

session_regenerate_id(true);

header("Location: ../index.php");
exit;
?>