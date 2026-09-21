<?php
// ============================================================
//  php/esewa_success.php  -  eSewa redirects here after payment.
//  eSewa appends ?data=<base64 JSON>. We decode it, RE-VERIFY the
//  signature ourselves (never trust the redirect blindly), and only
//  then mark the matching orders as Paid.
// ============================================================
session_start();
require_once 'db_connect.php';
require_once 'esewa_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header('Location: ../index.php'); exit;
}

$raw = $_GET['data'] ?? '';
$payload = $raw !== '' ? json_decode(base64_decode($raw), true) : null;

if (!$payload || !isset($payload['signature'], $payload['signed_field_names'])) {
    header('Location: ../user_dashboard.php?tab=orders&error=' . urlencode('Invalid payment response.')); exit;
}

// Rebuild the exact message eSewa signed, using the field order it tells us.
$fields = explode(',', $payload['signed_field_names']);
$parts  = [];
foreach ($fields as $f) {
    $parts[] = $f . '=' . ($payload[$f] ?? '');
}
$message = implode(',', $parts);
$expected = base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET_KEY, true));

if (!hash_equals($expected, $payload['signature'])) {
    header('Location: ../user_dashboard.php?tab=orders&error=' . urlencode('Payment signature mismatch — could not verify payment.')); exit;
}

if (($payload['status'] ?? '') !== 'COMPLETE') {
    header('Location: ../user_dashboard.php?tab=orders&error=' . urlencode('Payment was not completed.')); exit;
}

$transaction_uuid = $payload['transaction_uuid'];
$user_id = $_SESSION['user_id'];

$conn = getConnection();
$stmt = $conn->prepare("UPDATE orders SET status = 'Paid' WHERE transaction_uuid = ? AND user_id = ? AND status = 'Pending'");
$stmt->bind_param('si', $transaction_uuid, $user_id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: ../user_dashboard.php?tab=orders&success=' . urlencode('Payment successful! Your order is confirmed.'));
exit;
?>
