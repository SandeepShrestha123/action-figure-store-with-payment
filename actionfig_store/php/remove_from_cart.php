<?php
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'user') { header('Location: ../index.php'); exit; }

$cart_id = intval($_POST['cart_id'] ?? 0);
$user_id = $_SESSION['user_id'];

if ($cart_id) {
    $conn = getConnection();
    $stmt = $conn->prepare('DELETE FROM cart WHERE id = ? AND user_id = ?');
    $stmt->bind_param('ii', $cart_id, $user_id);
    $stmt->execute();
    $stmt->close(); $conn->close();
}
header('Location: ../user_dashboard.php?tab=cart&success=' . urlencode('Item removed from cart.'));
exit;
?>
