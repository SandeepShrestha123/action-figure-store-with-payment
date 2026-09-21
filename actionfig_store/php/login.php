<?php
// ============================================================
//  php/login.php  -  Handle login for both users and admins
//  Users  -> checks the USERS table
//  Admins -> checks the ADMINS table
//  No hashing, plain text password comparison
// ============================================================
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$email    = trim($_POST['email']    ?? '');
$password =      $_POST['password'] ?? '';
$role     = trim($_POST['role']     ?? 'user');  // 'user' or 'admin'

if (!$email || !$password) {
    $error = urlencode('Email and password are required.');
    $back  = ($role === 'admin') ? '../admin_login.php' : '../index.php';
    header("Location: $back?error=$error");
    exit;
}

$conn = getConnection();

if ($role === 'admin') {

    // ── Check ADMINS table ────────────────────────────────
    $stmt = $conn->prepare(
        'SELECT id, full_name, email FROM admins WHERE email = ? AND password = ?'
    );
    $stmt->bind_param('ss', $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        $error = urlencode('Incorrect admin email or password.');
        header("Location: ../admin_login.php?error=$error");
        exit;
    }

    $admin = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    // Save admin session
    $_SESSION['user_id']    = $admin['id'];
    $_SESSION['user_name']  = $admin['full_name'];
    $_SESSION['user_email'] = $admin['email'];
    $_SESSION['user_role']  = 'admin';

    header('Location: ../admin_dashboard.php');
    exit;

} else {

    // ── Check USERS table ─────────────────────────────────
    $stmt = $conn->prepare(
        'SELECT id, full_name, email FROM users WHERE email = ? AND password = ?'
    );
    $stmt->bind_param('ss', $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->close();
        $error = urlencode('Incorrect email or password.');
        header("Location: ../index.php?error=$error");
        exit;
    }

    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    // Save user session
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role']  = 'user';

    header('Location: ../user_dashboard.php');
    exit;
}
?>
