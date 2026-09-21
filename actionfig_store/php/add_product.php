<?php
// ============================================================
//  php/add_product.php  -  Admin adds a new product
// ============================================================
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../admin_dashboard.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_dashboard.php'); exit;
}

$name        = trim($_POST['name']        ?? '');
$category    = trim($_POST['category']    ?? '');
$description = trim($_POST['description'] ?? '');
$price       = trim($_POST['price']       ?? '');

if (!$name || !$category || !$price) {
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Name, category and price are required.'));
    exit;
}

// Handle image upload
$imagePath = '';
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext       = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Only JPG, PNG, GIF, WEBP images allowed.'));
        exit;
    }
    $fileName  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image']['name']));
    $uploadDir = '../uploads/products/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
        $imagePath = 'uploads/products/' . $fileName;
    }
}

$conn = getConnection();
$stmt = $conn->prepare(
    'INSERT INTO products (name, category, description, price, image) VALUES (?, ?, ?, ?, ?)'
);
$stmt->bind_param('sssds', $name, $category, $description, $price, $imagePath);

if ($stmt->execute()) {
    $stmt->close(); $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&success=' . urlencode('Product added successfully!'));
} else {
    $stmt->close(); $conn->close();
    header('Location: ../admin_dashboard.php?tab=products&error=' . urlencode('Failed to add product.'));
}
exit;
?>
