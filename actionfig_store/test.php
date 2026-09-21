<?php
// ============================================================
//  test.php  -  Quick diagnostic to check everything works
//  Open: http://localhost/action_figure_store/test.php
//  DELETE this file after testing!
// ============================================================

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'action_figure_store';

echo "<style>body{font-family:sans-serif;padding:30px;} p{margin:6px 0;}</style>";
echo "<h2>Action Figure Store - Diagnostic</h2>";

// 1. PHP running
echo "<p>✅ PHP is working (version: " . phpversion() . ")</p>";

// 2. DB connection
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo "<p>❌ Database connection FAILED: " . $conn->connect_error . "</p>";
    echo "<p>👉 Start MySQL in XAMPP and import database.sql in MySQLyog</p>";
    exit;
}
echo "<p>✅ Connected to database <strong>$db</strong></p>";

// 3. Check users table
$r = $conn->query("SHOW TABLES LIKE 'users'");
echo $r->num_rows > 0
    ? "<p>✅ Table <strong>users</strong> exists</p>"
    : "<p>❌ Table <strong>users</strong> missing - import database.sql</p>";

// 4. Check admins table
$r = $conn->query("SHOW TABLES LIKE 'admins'");
echo $r->num_rows > 0
    ? "<p>✅ Table <strong>admins</strong> exists</p>"
    : "<p>❌ Table <strong>admins</strong> missing - import database.sql</p>";

// 5. Check default admin
$r = $conn->query("SELECT full_name, email, password FROM admins WHERE email='admin@store.com'");
if ($r->num_rows > 0) {
    $a = $r->fetch_assoc();
    echo "<p>✅ Default admin found: <strong>{$a['email']}</strong> | Password: <strong>{$a['password']}</strong></p>";
} else {
    echo "<p>❌ Default admin not found - re-import database.sql</p>";
}

// 6. Count registered users
$r = $conn->query("SELECT COUNT(*) as total FROM users");
$count = $r->fetch_assoc()['total'];
echo "<p>✅ Registered users in database: <strong>$count</strong></p>";

$conn->close();

echo "<hr>";
echo "<p><strong>Admin Login:</strong> <a href='http://localhost/action_figure_store/admin_login.php'>http://localhost/action_figure_store/admin_login.php</a></p>";
echo "<p><strong>User Login:</strong> <a href='http://localhost/action_figure_store/index.php'>http://localhost/action_figure_store/index.php</a></p>";
echo "<p style='color:red; margin-top:20px;'>⚠ Delete this test.php file after testing!</p>";
?>
