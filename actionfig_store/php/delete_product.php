<?php
// ============================================================
//  php/delete_product.php  -  Admin deletes a product
// ============================================================
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../admin_dashboard.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_dashboard.php?tab=products'); exit;
}

$product_id = intval($_POST['product_id'] ?? 0);
if (!$product_id) {
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Invalid product.'));
    exit;
}

$conn = getConnection();

// Get image path so we can delete the file too
$stmt = $conn->prepare('SELECT image FROM products WHERE id = ?');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Remove from cart and orders first (to avoid FK constraint errors)
$conn->query("DELETE FROM cart   WHERE product_id = $product_id");
$conn->query("DELETE FROM orders WHERE product_id = $product_id");

// Delete the product
$stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
$stmt->bind_param('i', $product_id);

if ($stmt->execute()) {
    $stmt->close();
    // Delete image file if it exists
    if (!empty($row['image']) && file_exists('../' . $row['image'])) {
        unlink('../' . $row['image']);
    }
    $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&success=' . urlencode('Product deleted successfully.'));
} else {
    $stmt->close(); $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Failed to delete product.'));
}
exit;
?>
