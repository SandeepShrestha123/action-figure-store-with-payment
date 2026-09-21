<?php
// ============================================================
//  php/logout.php  –  Destroy session and redirect to login
// ============================================================
session_start();
session_destroy();
header('Location: ../index.php');
exit;
?>
