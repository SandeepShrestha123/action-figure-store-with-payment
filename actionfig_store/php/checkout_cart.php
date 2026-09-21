<?php
session_start();
require_once 'db_connect.php';
require_once 'esewa_config.php';
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') { header('Location: ../index.php'); exit; }

$user_id = $_SESSION['user_id'];
$conn    = getConnection();

// Get all cart items
$stmt = $conn->prepare("SELECT c.quantity, p.id AS product_id, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
$stmt->bind_param('i', $user_id); $stmt->execute();
$items = $stmt->get_result(); $stmt->close();

if ($items->num_rows === 0) {
    header('Location: ../user_dashboard.php?tab=cart&error=' . urlencode('Your cart is empty.')); exit;
}

// One shared transaction reference covers the whole cart — eSewa charges a single total.
$transaction_uuid = 'CART-' . $user_id . '-' . time() . '-' . random_int(1000, 9999);

// Insert each cart item as an order under the same transaction_uuid
$ins = $conn->prepare("INSERT INTO orders (user_id, product_id, quantity, total_price, status, transaction_uuid) VALUES (?, ?, ?, ?, 'Pending', ?)");
while ($item = $items->fetch_assoc()) {
    $total = $item['price'] * $item['quantity'];
    $ins->bind_param('iiids', $user_id, $item['product_id'], $item['quantity'], $total, $transaction_uuid);
    $ins->execute();
}
$ins->close();

// Clear cart
$del = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
$del->bind_param('i', $user_id); $del->execute(); $del->close();
$conn->close();

header('Location: esewa_pay.php?txn=' . urlencode($transaction_uuid));
exit;
?>
