<?php
$password = 'admin@123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Hash: " . $hash;

// Also update the database automatically
require_once __DIR__ . '/config/db.php';
$stmt = mysqli_prepare($conn, "UPDATE admin_users SET password = ? WHERE username = 'admin'");
mysqli_stmt_bind_param($stmt, 's', $hash);
mysqli_stmt_execute($stmt);
echo "<br>✅ Admin password updated successfully!";
echo "<br><a href='/LLM2/admin/login.php'>Go to Admin Login</a>";
?>