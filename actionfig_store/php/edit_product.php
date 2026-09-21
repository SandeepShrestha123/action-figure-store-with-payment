<?php
// ============================================================
//  php/edit_product.php  -  Admin edits an existing product
// ============================================================
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../admin_dashboard.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_dashboard.php?tab=products'); exit;
}

$product_id  = intval($_POST['product_id']  ?? 0);
$name        = trim($_POST['name']          ?? '');
$category    = trim($_POST['category']      ?? '');
$price       = trim($_POST['price']         ?? '');
$description = trim($_POST['description']   ?? '');

if (!$product_id || !$name || !$category || !$price) {
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('All required fields must be filled.'));
    exit;
}

$conn = getConnection();

// Handle new image upload (optional)
$imageSql   = '';
$imageParam = '';

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($ext, $allowed)) {
        $conn->close();
        header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Only JPG, PNG, GIF, WEBP images allowed.'));
        exit;
    }
    $fileName  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
    $uploadDir = '../uploads/products/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
        $imageSql   = ', image = ?';
        $imageParam = 'uploads/products/' . $fileName;
    }
}

if ($imageParam) {
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, description=?$imageSql WHERE id=?");
    $stmt->bind_param('ssdssi', $name, $category, $price, $description, $imageParam, $product_id);
} else {
    $stmt = $conn->prepare("UPDATE products SET name=?, category=?, price=?, description=? WHERE id=?");
    $stmt->bind_param('ssdsi', $name, $category, $price, $description, $product_id);
}

if ($stmt->execute()) {
    $stmt->close(); $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&success=' . urlencode('Product updated successfully!'));
} else {
    $stmt->close(); $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Failed to update product.'));
}
exit;
?>
