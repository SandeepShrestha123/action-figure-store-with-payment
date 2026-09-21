<?php
// ============================================================
//  php/place_order.php  -  User buys a product
// ============================================================
session_start();
require_once 'db_connect.php';
require_once 'esewa_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header('Location: ../index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../user_dashboard.php'); exit;
}

$user_id    = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);
$quantity   = intval($_POST['quantity']   ?? 1);

if (!$product_id || $quantity < 1) {
    header('Location: ../user_dashboard.php?error=' . urlencode('Invalid order.'));
    exit;
}

$conn = getConnection();

// Get product price
$stmt = $conn->prepare('SELECT id, price, name FROM products WHERE id = ?');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close(); $conn->close();
    header('Location: ../user_dashboard.php?error=' . urlencode('Product not found.'));
    exit;
}
$product     = $result->fetch_assoc();
$total_price = $product['price'] * $quantity;
$stmt->close();

// Insert order, tagged with a unique transaction reference for eSewa
$transaction_uuid = 'ORD-' . $product_id . '-' . time() . '-' . random_int(1000, 9999);

$stmt = $conn->prepare(
    'INSERT INTO orders (user_id, product_id, quantity, total_price, status, transaction_uuid) VALUES (?, ?, ?, ?, "Pending", ?)'
);
$stmt->bind_param('iiids', $user_id, $product_id, $quantity, $total_price, $transaction_uuid);

if ($stmt->execute()) {
    $stmt->close(); $conn->close();
    header('Location: esewa_pay.php?txn=' . urlencode($transaction_uuid));
} else {
    $stmt->close(); $conn->close();
    header('Location: ../user_dashboard.php?error=' . urlencode('Failed to place order. Please try again.'));
}
exit;
?>
