<?php
// ============================================================
//  php/add_to_cart.php  -  Add a product to the user's cart
// ============================================================
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') {
    header('Location: ../index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../user_dashboard.php'); exit;
}

$user_id    = $_SESSION['user_id'];
$product_id = intval($_POST['product_id'] ?? 0);
$quantity   = intval($_POST['quantity']   ?? 1);
$redirect   = $_POST['redirect']          ?? '../user_dashboard.php';

if (!$product_id || $quantity < 1) {
    $sep = (strpos($redirect, '?') !== false) ? '&' : '?';
    header('Location: ' . $redirect . $sep . 'error=' . urlencode('Invalid product.'));
    exit;
}

$conn = getConnection();

// Check if already in cart — if yes, increase quantity
$stmt = $conn->prepare('SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?');
$stmt->bind_param('ii', $user_id, $product_id);
$stmt->execute();
$existing = $stmt->get_result();
$stmt->close();

if ($existing->num_rows > 0) {
    $row     = $existing->fetch_assoc();
    $newQty  = $row['quantity'] + $quantity;
    $stmt2   = $conn->prepare('UPDATE cart SET quantity = ? WHERE id = ?');
    $stmt2->bind_param('ii', $newQty, $row['id']);
    $stmt2->execute();
    $stmt2->close();
} else {
    $stmt2 = $conn->prepare('INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)');
    $stmt2->bind_param('iii', $user_id, $product_id, $quantity);
    $stmt2->execute();
    $stmt2->close();
}

$conn->close();
$sep = (strpos($redirect, '?') !== false) ? '&' : '?';
header('Location: ' . $redirect . $sep . 'success=' . urlencode('Item added to your cart!'));
exit;
?>
