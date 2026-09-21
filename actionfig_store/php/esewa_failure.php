<?php
// ============================================================
//  php/esewa_failure.php  -  eSewa redirects here if payment
//  failed or was cancelled by the user.
// ============================================================
session_start();
require_once 'db_connect.php';
require_once 'esewa_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header('Location: ../index.php'); exit;
}

$transaction_uuid = $_GET['transaction_uuid'] ?? '';
$user_id = $_SESSION['user_id'];

if ($transaction_uuid !== '') {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE orders SET status = 'Failed' WHERE transaction_uuid = ? AND user_id = ? AND status = 'Pending'");
    $stmt->bind_param('si', $transaction_uuid, $user_id);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

header('Location: ../user_dashboard.php?tab=orders&error=' . urlencode('Payment was cancelled or failed. Please try again.'));
exit;
?>
