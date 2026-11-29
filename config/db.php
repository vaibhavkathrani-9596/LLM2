<?php
// ============================================
// Project  : Customer Loyalty Rewards System
// File     : config/db.php
// Purpose  : Database connection
// ============================================

$host     = "localhost";
$user     = "root";
$password = "";
$database = "loyalty_rewards";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("<h3 style='color:red; font-family:sans-serif;'>
        ❌ Database Connection Failed: " . mysqli_connect_error() . "
        <br><small>Please make sure XAMPP MySQL is running.</small>
    </h3>");
}

mysqli_set_charset($conn, "utf8");
?>