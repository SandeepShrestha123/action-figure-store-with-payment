<?php
// ============================================================
//  php/register.php  -  Save new user to the USERS table
//  Plain text password, no hashing
// ============================================================
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email']     ?? '');
$password =      $_POST['password'] ?? '';
$phone    = trim($_POST['phone']     ?? '');
$address  = trim($_POST['address']   ?? '');
$city     = trim($_POST['city']      ?? '');
$country  = trim($_POST['country']   ?? '');

// Basic validation
if (!$fullName || !$email || !$password) {
    $error = urlencode('Full name, email and password are required.');
    header("Location: ../index.php?tab=register&error=$error");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = urlencode('Invalid email address.');
    header("Location: ../index.php?tab=register&error=$error");
    exit;
}

$conn = getConnection();

// Check if email already exists in users table
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    $error = urlencode('This email is already registered.');
    header("Location: ../index.php?tab=register&error=$error");
    exit;
}
$stmt->close();

// Insert into USERS table - password stored as plain text
$stmt = $conn->prepare(
    'INSERT INTO users (full_name, email, password, phone, address, city, country)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param('sssssss', $fullName, $email, $password, $phone, $address, $city, $country);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    $success = urlencode('Account created successfully! Please sign in.');
    header("Location: ../index.php?success=$success");
} else {
    $stmt->close();
    $conn->close();
    $error = urlencode('Registration failed. Please try again.');
    header("Location: ../index.php?tab=register&error=$error");
}
exit;
?>
