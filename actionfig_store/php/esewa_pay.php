<?php
// ============================================================
//  php/esewa_pay.php  -  Builds & auto-submits the signed eSewa form
//  for one or more orders that share a transaction_uuid.
// ============================================================
session_start();
require_once 'db_connect.php';
require_once 'esewa_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header('Location: ../index.php'); exit;
}

$transaction_uuid = $_GET['txn'] ?? '';
if ($transaction_uuid === '') {
    header('Location: ../user_dashboard.php?error=' . urlencode('Missing transaction reference.')); exit;
}

$user_id = $_SESSION['user_id'];
$conn    = getConnection();

// Only pull orders that belong to this user, this transaction, and are still unpaid.
$stmt = $conn->prepare("SELECT total_price FROM orders WHERE transaction_uuid = ? AND user_id = ? AND status = 'Pending'");
$stmt->bind_param('si', $transaction_uuid, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$amount = 0.0;
while ($row = $result->fetch_assoc()) {
    $amount += (float) $row['total_price'];
}
$stmt->close();
$conn->close();

if ($amount <= 0) {
    header('Location: ../user_dashboard.php?error=' . urlencode('Order not found or already processed.')); exit;
}

// eSewa expects amount / tax_amount / total_amount as separate fields.
// Product prices already include the final price the customer sees, so tax is 0 here
// (change this if you want to break out a separate tax line).
$base_amount  = round($amount, 2);
$tax_amount   = 0;
$total_amount = round($base_amount + $tax_amount, 2);

$signature = esewa_signature($total_amount, $transaction_uuid, ESEWA_PRODUCT_CODE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to eSewa…</title>
</head>
<body>
    <p>Redirecting you to eSewa, please wait…</p>
    <form id="esewaForm" action="<?= htmlspecialchars(ESEWA_FORM_URL) ?>" method="POST">
        <input type="hidden" name="amount" value="<?= htmlspecialchars($base_amount) ?>">
        <input type="hidden" name="tax_amount" value="<?= htmlspecialchars($tax_amount) ?>">
        <input type="hidden" name="total_amount" value="<?= htmlspecialchars($total_amount) ?>">
        <input type="hidden" name="transaction_uuid" value="<?= htmlspecialchars($transaction_uuid) ?>">
        <input type="hidden" name="product_code" value="<?= htmlspecialchars(ESEWA_PRODUCT_CODE) ?>">
        <input type="hidden" name="product_service_charge" value="0">
        <input type="hidden" name="product_delivery_charge" value="0">
        <input type="hidden" name="success_url" value="<?= htmlspecialchars(ESEWA_SUCCESS_URL) ?>">
        <input type="hidden" name="failure_url" value="<?= htmlspecialchars(ESEWA_FAILURE_URL) ?>">
        <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
        <input type="hidden" name="signature" value="<?= htmlspecialchars($signature) ?>">
        <noscript><button type="submit">Continue to eSewa</button></noscript>
    </form>
    <script>document.getElementById('esewaForm').submit();</script>
</body>
</html>
